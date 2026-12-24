# Change history

## v2.0.9, 2026-12-24

- Keep the hidden gift message out of confirmation forms that submit to other origins. Keep the shopper's review visible.
- Prefer the checkout submit control when custom layouts put a coupon button after Continue.
- List stable Zen Cart releases and clarify the AJAX checkout guidance.

## v2.0.8, 2026-12-23

- Save the latest payment-page gift message during AJAX card confirmation, including edits, a cleared field and orders without shipping.
- Show the gift message in the in-page confirmation step.
- Place the editor next to checkout controls in Responsive Classic and after comments in One Page Checkout.

## v2.0.7, 2026-12-22

- Keep checkout buttons still during clicks and taps. Keep the message available after validation errors and One Page Checkout address changes.
- Preserve punctuation, backslashes and internal spacing. Count line breaks consistently and replace malformed UTF-8 before saving.
- Use 500 characters when the configured limit is blank or invalid.
- Update installation for Zen Cart 2.0.0 and list 2.0.2 explicitly.

## v2.0.6, 2026-12-21

- List Zen Cart 2.1.1 and 2.2.3 explicitly in the manifest. Retain plugin ID 1678.
- Check registration of all three admin display hooks in the automated tests. Checkout, saved messages and print output are unchanged.

## v2.0.5

- Fixed saved gift messages missing from invoices and packing slips.
- Added standard print observers without core edits. Existing order messages, configured labels, line breaks, and other observers' output are preserved.

## v2.0.4, 2026-09-09

- Hid the field and confirmation review for every checkout submission and page transition.
- Prevented the plugin text from appearing while `checkout_confirmation` processes the order.

## v2.0.3, 2026-09-09

- Placed the One Page Checkout field directly beneath the order comments area.
- Added a compact responsive layout that does not inherit checkout label and legend widths.
- Hid the field as soon as checkout review or order submission begins so it cannot appear on the OPC loading screen.

## v2.0.2, 2026-09-09

- Loaded the checkout field through the storefront observer so encapsulated template fallback works with Bootstrap and other installed templates.

## v2.0.1, 2026-09-09

- Corrected the storefront script filename so Zen Cart loads the gift message field during standard checkout, guest checkout, and One Page Checkout.

## v2.0.0, 2026-09-09

- Rebuilt the 2012 customization as an encapsulated Plugin Manager package.
- Removed the need for core file edits and template replacements.
- Added standard checkout, guest checkout, and One Page Checkout support.
- Added configurable field name, directions, placeholder, enabled status, and maximum entry length.
- Added browser and server length enforcement.
- Added confirmation, order email, and admin order display.
- Added safe migration that preserves legacy order messages.
- Added clean uninstall behavior that preserves saved order records.
- Added PHP 8.0 through 8.5 automated syntax checks.

## v1.1, 2012-10-24

- Initial PRO-Webs release for Zen Cart 1.5.0 and 1.5.1.
