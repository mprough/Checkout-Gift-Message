<?php
if (PHP_SAPI !== 'cli' || !isset($argv[1])) exit;
const IS_ADMIN_FLAG = false, CHECKOUT_GIFT_MESSAGE_STATUS='true', CHECKOUT_GIFT_MESSAGE_NAME='Gift <3', CHECKOUT_GIFT_MESSAGE_DIRECTIONS='', CHECKOUT_GIFT_MESSAGE_PLACEHOLDER='';
$giftMessageMaxLength=500;
$current_page_base=$argv[1];
$_SESSION=['checkout_gift_message'=>'earlier'];
require dirname(__DIR__) . '/files/zc_plugins/CheckoutGiftMessage/v2.0.9/catalog/includes/modules/checkout_gift_message.php';
