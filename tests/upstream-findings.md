# Checkout Gift Message 2.0.9 test notes

The 33 Zen Cart and PHP combinations listed in the README covered 410 completed physical orders on Responsive Classic and Bootstrap 3.8.1 using offline payments, standard checkout, AJAX confirmation and OPC 2.7.1. Eight fresh installs and 23 upgrades passed. Version 2.0.5 could not be installed on Zen Cart 2.0.0 because its installer calls addConfigurationKey. Upgrades from 2.0.7 and 2.0.8 passed on all eight stores.

Browser checks used Chromium at 375 and 1280 pixels on 2.0.0, 2.1.0 and 2.2.3 with PHP 8.3. The on-site payment path used a local payment stub. External form posts were intercepted in browser fixtures. No live processor, Authorize.net AIM transaction or outbound email delivery was tested.

## Separate store experiments

These changes were tested only in isolated store copies. None are installed by this plugin.

- Zen Cart 2.2.1 through 2.2.3 logged 32 buffer notices with output buffering disabled. In includes/classes/ajax/zcAjaxPayment.php remove the extra ob_flush() after ob_get_clean() closes the capture buffer.
- An empty gift voucher balance generated invalid JavaScript such as submitFunction(,total). In older includes/modules/pages/checkout_payment/header_php.php use $customer->getData('gv_balance') ?? 0. In Bootstrap templates/tpl_checkout_payment_default.php cast zen_user_has_gv_account() to float before concatenation.
- Rejected coupons could reload Bootstrap jscript/jscript_bs4_matching_heights.php and redeclare the global matchHeight constant. Wrap the script body in an immediately invoked function to keep that declaration local.

Both JavaScript errors also occurred with Gift Message disabled. After the separate changes, 24 on-site browser orders and 12 rejected coupon checks ran without those errors. The 132 virtual orders on these modified stores had clean logs.

## Guest checkout

Of 96 guest submissions, 32 direct redirects and 32 with an intervening OPC getOrderTotal AJAX call reached checkout_success. Forcing a shopping_cart page request after the order was saved but before following the success redirect produced 32 timeouts, 16 with the plugin enabled and 16 disabled.

The OPC observer clears guest state on unrelated page navigation after checkout. The success page then sees no logged-in customer. This demonstrates one sequence, without establishing the cause of the intermittent report. Preserve guest cleanup. To investigate recurrence, trace page names, redirect destinations without query strings, and request ordering without recording customer data or session IDs.
