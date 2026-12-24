<?php

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

class zcObserverCheckoutGiftMessage extends base
{
    public function __construct()
    {
        // On-site payments construct an order inside ajax.php instead of
        // entering the confirmation page. Limit capture to that specific request.
        if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'ajax.php'
            && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
            && ($_GET['act'] ?? '') === 'ajaxPayment'
            && ($_GET['method'] ?? '') === 'prepareConfirmation') {
            $this->attach($this, ['NOTIFY_ORDER_CART_AFTER_ADDRESSES_SET']);
        }

        $this->attach($this, [
            'NOTIFY_HEADER_START_CHECKOUT_SHIPPING',
            'NOTIFY_HEADER_START_CHECKOUT_PAYMENT',
            'NOTIFY_HEADER_START_CHECKOUT_CONFIRMATION',
            'NOTIFY_HEADER_START_CHECKOUT_ONE',
            'NOTIFY_HEADER_START_CHECKOUT_ONE_CONFIRMATION',
            'NOTIFY_HTML_HEAD_END',
            'NOTIFY_ORDER_DURING_CREATE_ADDED_ORDER_HEADER',
            'NOTIFY_ORDER_EMAIL_BEFORE_PRODUCTS',
            'NOTIFY_CHECKOUT_PROCESS_BEFORE_CART_RESET',
        ]);
    }

    public function update(&$class, $eventID, $paramsArray = [], &$param1 = null, &$param2 = null)
    {
        if (!$this->enabled()) {
            return;
        }

        switch ($eventID) {
            case 'NOTIFY_ORDER_CART_AFTER_ADDRESSES_SET':
            case 'NOTIFY_HEADER_START_CHECKOUT_SHIPPING':
            case 'NOTIFY_HEADER_START_CHECKOUT_PAYMENT':
            case 'NOTIFY_HEADER_START_CHECKOUT_CONFIRMATION':
            case 'NOTIFY_HEADER_START_CHECKOUT_ONE':
            case 'NOTIFY_HEADER_START_CHECKOUT_ONE_CONFIRMATION':
                $this->capturePost();
                break;

            case 'NOTIFY_HTML_HEAD_END':
                global $current_page_base;
                $giftMessageMaxLength = $this->maxLength();
                require dirname(__DIR__, 2) . '/modules/checkout_gift_message.php';
                break;

            case 'NOTIFY_ORDER_DURING_CREATE_ADDED_ORDER_HEADER':
                $this->saveToOrder((int)$param1);
                break;

            case 'NOTIFY_ORDER_EMAIL_BEFORE_PRODUCTS':
                $this->addToEmail($param1, $param2);
                break;

            case 'NOTIFY_CHECKOUT_PROCESS_BEFORE_CART_RESET':
                unset($_SESSION['checkout_gift_message']);
                break;
        }
    }

    private function enabled(): bool
    {
        return defined('CHECKOUT_GIFT_MESSAGE_STATUS') && CHECKOUT_GIFT_MESSAGE_STATUS === 'true';
    }

    private function maxLength(): int
    {
        $setting = defined('CHECKOUT_GIFT_MESSAGE_MAX_LENGTH') ? trim((string)CHECKOUT_GIFT_MESSAGE_MAX_LENGTH) : '';
        return ctype_digit($setting) && (int)$setting > 0 ? min(5000, (int)$setting) : 500;
    }

    private function capturePost(): void
    {
        if (!array_key_exists('checkout_gift_message', $_POST)) {
            return;
        }

        // Preserve the original form text. Escape only at the SQL and display boundaries.
        $posted = filter_input(INPUT_POST, 'checkout_gift_message', FILTER_UNSAFE_RAW);
        $posted = $posted ?? $_POST['checkout_gift_message'];
        $message = is_string($posted) ? str_replace(["\r\n", "\r"], "\n", $posted) : '';
        if (preg_match('//u', $message) !== 1) {
            $message = json_decode(json_encode($message, JSON_INVALID_UTF8_SUBSTITUTE), true);
        }
        $message = trim($message);
        $limit = $this->maxLength();
        if (function_exists('mb_substr')) {
            $message = mb_substr($message, 0, $limit, 'UTF-8');
        } else {
            preg_match('/^.{0,' . $limit . '}/us', $message, $prefix);
            $message = $prefix[0] ?? '';
        }
        $_SESSION['checkout_gift_message'] = $message;
    }

    private function saveToOrder(int $ordersId): void
    {
        global $db;

        if ($ordersId < 1) {
            return;
        }

        $message = (string)($_SESSION['checkout_gift_message'] ?? '');
        $db->Execute(
            "UPDATE " . TABLE_ORDERS . " SET gift_message = '" . zen_db_input($message) . "' WHERE orders_id = " . $ordersId . " LIMIT 1"
        );
    }

    private function addToEmail(&$textEmail, &$htmlEmail): void
    {
        $message = (string)($_SESSION['checkout_gift_message'] ?? '');
        if ($message === '') {
            return;
        }

        $name = defined('CHECKOUT_GIFT_MESSAGE_NAME') && trim(CHECKOUT_GIFT_MESSAGE_NAME) !== ''
            ? CHECKOUT_GIFT_MESSAGE_NAME
            : 'Gift message';
        $safeName = zen_output_string_protected($name);
        // zen_mail removes one layer of backslashes from both message parts.
        $safeMessage = str_replace('\\', '\\\\', zen_output_string_protected($message));
        $textEmail .= $safeName . ":\n" . $safeMessage . "\n\n";
        $htmlEmail['ORDER_COMMENTS'] = ($htmlEmail['ORDER_COMMENTS'] ?? '')
            . (($htmlEmail['ORDER_COMMENTS'] ?? '') !== '' ? '<br><br>' : '')
            . '<strong>' . $safeName . ':</strong><br>' . nl2br($safeMessage);
    }
}
