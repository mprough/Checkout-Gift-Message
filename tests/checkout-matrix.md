# Checkout Gift Message 2.0.9 regression checklist

Use isolated test stores with test accounts, mail delivery disabled and offline payments. Repeat with PA-DSS Ajax Checkout on and off. Confirm the plugin upgrades from both 2.0.7 and 2.0.8 through Plugin Manager. Match the deployed plugin files to the archive.

## Browser tests

On Responsive Classic and ZCA Bootstrap, start each order with a new browser session. Use a message containing an apostrophe, angle bracket, ampersand, Japanese characters and a line break. Check the displayed review and the UTF-8 bytes stored in orders.gift_message. Confirm a new order ID for each case.

| Case | Expected result |
| --- | --- |
| On-site card, blank shipping message | Text added at payment appears at confirmation and in the order. |
| On-site card, shipping message edited | Only the revised text is displayed and saved. |
| On-site card, shipping message removed | Confirmation has no stale message and the order stores an empty value. |
| On-site card, virtual product | Payment-only text is saved without shipping. |
| Standard Check/Money Order | The normal confirmation page still displays and saves the text. |
| One Page Checkout, signed in | The editor stays beside comments and the order retains the message. |
| One Page Checkout, guest | Submit guest details and address, wait for recalculation, add text and verify the guest order. |

With AJAX enabled for an on-site card case, require a successful AJAX prepareConfirmation response. A full-page fallback cannot count as an AJAX pass. Complete orders using a local test payment module that collects synthetic data on-site and has no gateway. Separately test the bundled Authorize.net AIM module through AJAX confirmation. Check the revised text on screen and in the PHP session, then stop before payment processing.

## Repeatable repository tests

Run `bash tests/check-package.sh` for packaging, syntax, capture, email and admin output checks. Run `python tests/browser-layout-test.py` with Python Playwright and Chromium installed. The latter renders the plugin's own PHP fragment, tests both a narrow and a desktop viewport, replaces the OPC comments block, and exercises successive in-page confirmation forms. Set PHP_BIN or CHROMIUM_BIN for non-default executable paths. These layout fixtures supplement the full store checks.
