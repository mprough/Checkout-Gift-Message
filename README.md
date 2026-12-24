# Checkout Gift Message for Zen Cart

Checkout Gift Message adds a configurable message field to Zen Cart checkout without replacing core files or template files. It supports standard checkout, guest checkout, and One Page Checkout (OPC), including physical and virtual orders.

Download [Checkout Gift Message from the Zen Cart Plugins Library](https://www.zen-cart.com/plugins/checkout-gift-message-vb1678).

## Version 2.0.9

This release keeps the latest gift message when an on-site payment module opens confirmation on the payment page. Shoppers can add, correct or clear the message before placing an order. The gift message stays visible for review when the confirmation form posts to a payment gateway. The plugin includes its hidden field only for same-origin confirmation forms. Keep your existing payment module and store checkout settings.

## Features

- Custom field name
- Custom directions
- Custom placeholder
- Configurable maximum entry length from 1 through 5,000 characters
- Browser and server length enforcement
- Checkout confirmation review
- Order email display
- Admin order display
- Invoice and packing slip display, including existing saved messages
- Existing `orders.gift_message` data preserved during migration
- Encapsulated Plugin Manager installation with no core edits

## Compatibility

- Zen Cart 2.0.0, 2.0.1 and 2.0.2 with the PHP versions supported by that Zen Cart branch
- Zen Cart 2.1.x including 2.1.1 with the PHP versions supported by that Zen Cart branch
- Zen Cart 2.2.1, 2.2.2 and 2.2.3 with the PHP versions supported by that Zen Cart branch
- PHP 8.0 through 8.3 for Zen Cart 2.0.x and 2.1.x, PHP 8.2 through 8.5 for 2.2.1 and 2.2.2, and PHP 8.2 through 8.6 for 2.2.3. Use a PHP version supported by your store.
- One Page Checkout, including OPC guest checkout
- Standard Zen Cart checkout, including guest checkout

## Installation

1. Back up the store files and database.
2. Copy the contents of `files` to the store root.
3. In admin, open Modules, Plugin Manager.
4. Install Checkout Gift Message v2.0.9.
5. Open Configuration, Customer Details to set the field name, directions, placeholder, and maximum length.

The installer adds the `gift_message` column only when it is absent. A legacy installation is detected through that existing column, and its order data is left intact.

## Configuration

Open Configuration, Customer Details after installation.

- Enable or disable the checkout field
- Set the field name shown during checkout, in order details, and in email
- Set checkout directions
- Set the textarea placeholder
- Set the maximum entry length from 1 through 5,000 characters

The configured maximum is enforced in the browser and again on the server. Line breaks count as one character. A blank or invalid limit defaults to 500. Leading and trailing whitespace is trimmed. Saved messages appear during checkout review, in order email, in the admin order display, and on invoices and packing slips. Print output preserves line breaks and safely escapes message text. Custom print replacements must retain the standard Zen Cart additional-data notifiers.

## Upgrade

To upgrade from v2.0.0 through v2.0.8, upload the contents of `files/` to the store root and select **Upgrade** in Plugin Manager. Do not uninstall first. Existing settings and saved order messages are preserved.

For a legacy v1.1 installation, remove the old loose files by comparing them with the [legacy v1.1 files on GitHub](https://github.com/mprough/Checkout-Gift-Message/tree/main/legacy/v1.1). Do not copy the archived legacy files into a current store. Install v2.0.9 through Plugin Manager. The new package uses observers and the existing database column.

## Uninstall

Uninstall the plugin in Modules, Plugin Manager. Its configuration settings are removed. The `orders.gift_message` column and saved order messages remain because they are store business records.

## Database changes

The plugin adds a nullable `gift_message` text column to the Zen Cart `orders` table when needed. No separate tables are created.

## Support and license

[Checkout Gift Message support thread #207588](https://www.zen-cart.com/threads/207588) on the Zen Cart forum.

Maintained by Melanie Prough, [PRO-Webs, Inc.](https://pro-webs.net/). Report bugs through the [PRO-Webs helpdesk](https://prowebsinc.zohodesk.com/portal/en/newticket).

Free distribution is provided under GPL 2.0 without warranty. Installation, configuration, customization, and compatibility work for third party checkout replacements are not included.

Copyright (C) 2012-2026 Melanie Prough, PRO-Webs, Inc.

Original Zen Cart listing: [Checkout Gift Message](https://www.zen-cart.com/plugins/checkout-gift-message-vb1678)

Source repository: [mprough/Checkout-Gift-Message](https://github.com/mprough/Checkout-Gift-Message)
