<?php

define('IS_ADMIN_FLAG', false);
define('TABLE_ORDERS', 'orders');
define('CHECKOUT_GIFT_MESSAGE_STATUS', 'true');
define('CHECKOUT_GIFT_MESSAGE_NAME', 'Card message');
define('CHECKOUT_GIFT_MESSAGE_MAX_LENGTH', '10');
define('CHECKOUT_GIFT_MESSAGE_DIRECTIONS', 'Enter a message.');
define('CHECKOUT_GIFT_MESSAGE_PLACEHOLDER', 'Your message');

class base
{
    public array $events = [];
    public function attach($observer, array $events): void
    {
        $this->events = array_merge($this->events, $events);
    }
}

class TestDatabase
{
    public array $queries = [];

    public function Execute(string $sql): object
    {
        $this->queries[] = $sql;
        return (object)['EOF' => true, 'fields' => []];
    }
}

function zen_db_prepare_input($value)
{
    return $value;
}

function zen_db_input(string $value): string
{
    return addslashes($value);
}

function zen_output_string_protected(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
}

$db = new TestDatabase();
$_SESSION = [];
$_POST = ['checkout_gift_message' => "  1234567890EXTRA  "];

require dirname(__DIR__) . '/files/zc_plugins/CheckoutGiftMessage/v2.0.8/catalog/includes/classes/observers/auto.checkout_gift_message.php';
$observer = new zcObserverCheckoutGiftMessage();
$nothing = null;
$current_page_base = 'checkout_one';
ob_start();
$observer->update($nothing, 'NOTIFY_HTML_HEAD_END');
$checkoutScript = ob_get_clean();
assertTrue(str_contains($checkoutScript, 'checkoutGiftMessage'), 'Checkout field script did not render.');
assertTrue(str_contains($checkoutScript, "comments.after(buildEditor())"), 'OPC comments placement is missing.');
foreach (['pointerdown', 'mousedown', 'touchstart', 'beforeunload'] as $event) {
    assertTrue(!str_contains($checkoutScript, "addEventListener('$event'"), 'Premature transition on ' . $event);
}
foreach (['pagehide', 'pageshow'] as $event) {
    assertTrue(str_contains($checkoutScript, "window.addEventListener('$event'"), 'Missing transition event ' . $event);
}
assertTrue(str_contains($checkoutScript, 'checkout-gift-message-transition'), 'Transition CSS guard is missing.');

$observer->update($nothing, 'NOTIFY_HEADER_START_CHECKOUT_SHIPPING');
assertTrue($_SESSION['checkout_gift_message'] === '1234567890', 'Server length enforcement failed.');

foreach ([
    ["I <3  A\\B", "I <3  A\\B"],
    ["1234\r\n56789", "1234\n56789"],
    ["bad\xff", "bad\u{FFFD}"],
    [[], ''],
    ['1234567890', '1234567890'],
] as [$input, $expected]) {
    $_POST['checkout_gift_message'] = $input;
    $observer->update($nothing, 'NOTIFY_HEADER_START_CHECKOUT_PAYMENT');
    assertTrue($_SESSION['checkout_gift_message'] === $expected, 'Checkout message capture failed.');
}

// A card module can confirm an order without entering checkout_confirmation.
$event = 'NOTIFY_ORDER_CART_AFTER_ADDRESSES_SET';
assertTrue(!in_array($event, $observer->events, true), 'Unrelated page subscribed to AJAX capture.');
$_SERVER['SCRIPT_NAME'] = '/shop/ajax.php';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_GET = ['act'=>'ajaxPayment', 'method'=>'doesCollectsCardDataOnsite'];
$probe = new zcObserverCheckoutGiftMessage();
assertTrue(!in_array($event, $probe->events, true), 'Card detection must not change the message.');
$_GET['method'] = 'prepareConfirmation';
$card = new zcObserverCheckoutGiftMessage();
assertTrue(in_array($event, $card->events, true), 'Missing AJAX order observer.');
foreach (['First', 'Edit <3', '', '1234567890EXTRA'] as $input) {
    $_POST = ['checkout_gift_message'=>$input];
    $card->update($nothing, $event);
    assertTrue($_SESSION['checkout_gift_message'] === substr($input, 0, 10), 'AJAX message mismatch.');
}
$_POST = [];
$card->update($nothing, $event);
assertTrue($_SESSION['checkout_gift_message'] === '1234567890', 'Absent field erased a gift message.');

$ordersId = 42;
$observer->update($nothing, 'NOTIFY_ORDER_DURING_CREATE_ADDED_ORDER_HEADER', [], $ordersId);
assertTrue(str_contains($db->queries[0] ?? '', 'orders_id = 42'), 'Order storage query was not created.');

$textEmail = '';
$htmlEmail = [];
$observer->update($nothing, 'NOTIFY_ORDER_EMAIL_BEFORE_PRODUCTS', [], $textEmail, $htmlEmail);
assertTrue(str_contains($textEmail, "Card message:\n1234567890"), 'Text email output failed.');
assertTrue(str_contains($htmlEmail['ORDER_COMMENTS'] ?? '', '<strong>Card message:</strong>'), 'HTML email output failed.');

$observer->update($nothing, 'NOTIFY_CHECKOUT_PROCESS_BEFORE_CART_RESET');
assertTrue(!isset($_SESSION['checkout_gift_message']), 'Checkout session cleanup failed.');

echo 'Runtime checks passed.' . PHP_EOL;
