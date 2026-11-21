=== Pexalvo Side Cart ===
Tags: woocommerce, side cart, ajax cart, mini cart, divi
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.16.20
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce side cart with AJAX updates, coupons, cross-sells and free-shipping progress. Configure it in WooCommerce. Divi 5 is optional.

== Description ==

Pexalvo Side Cart lets customers review their items, change quantities and apply coupons without leaving the current page. The responsive cart drawer shows available shipping options, the order summary and a link to WooCommerce checkout.

**Requirements:** WooCommerce is required. Configure the plugin from **WooCommerce > Pexalvo Side Cart** with or without a page builder. The optional Divi 5 module edits the same global settings when Divi 5 is active. Divi is a third-party commercial product and is not included.

= A cart that stays close to your customers =

* Update quantities, remove products and apply or remove coupons with AJAX. When enabled, the coupon field stays visible above the totals.
* Open the cart from a floating button, a menu item or the [pexalvosidecart] shortcode.
* Optionally open the drawer after a successful add to cart. Review totals and continue to the WooCommerce cart or checkout.
* Use the cart on desktop, tablet and mobile.

= More useful details inside the drawer =

* Show free-shipping progress based on your WooCommerce shipping configuration.
* Show products linked as WooCommerce cross-sells. Eligible simple products can be added from the drawer via AJAX. Products that require a selection link to their product page. Sale prices show the original price crossed out alongside the current price.
* Offer an automatic gift when a configured threshold is reached.

= Configure it in WordPress or Divi 5 =

= Settings in WooCommerce =

* **Content:** Enable the drawer, automatic opening and optional diagnostic logging. Show or hide the floating button, coupons, free-shipping progress and cross-sells. Set the cross-sell count, AJAX add and automatic rotation. Configure the gift product and spending threshold.
* **Design:** Set the drawer side, width and primary color. Customize the launcher, counter, floating button, carousel and coupon notices. These settings apply across screen sizes. Existing Divi responsive overrides are retained.
* **Texts and translations:** Customize customer-facing labels and messages. Default wording follows the WordPress language, and saved custom texts are retained when the language changes.

With Divi 5, the Pexalvo Side Cart module keeps its native Content and Design controls. The floating button in the Visual Builder still opens these settings. Both editors share one saved configuration.

= Built for your WooCommerce workflow =

* Synchronization with the classic WooCommerce cart and checkout, plus an adapter for WooCommerce Blocks.
* Keyboard focus management, ARIA labels and reduced-motion support.
* Optional diagnostic logging without analytics or telemetry.
* English source and complete French (France and Canada) language packs for wp-content/languages/plugins, selected automatically by WordPress.

[Visit Pexalvo](https://www.pexalvo.com/) | [Get support](https://wordpress.org/support/plugin/pexalvo-side-cart/)

== Installation ==

1. Install and activate WooCommerce.
2. Install and activate Pexalvo Side Cart through Plugins > Add New or Upload Plugin. Its single ZIP includes translations, installed in WP_LANG_DIR/plugins on activation or the first administrator visit after an update.
3. Open WooCommerce > Pexalvo Side Cart to configure the plugin.
4. Optionally use the Pexalvo Side Cart module in Divi 5 to edit the same settings.
5. Add other launchers through Appearance > Menus or the [pexalvosidecart] shortcode.

Updating a pre-directory version older than 1.15.20? Reconfigure your settings and replace previously saved modules and shortcodes with the Pexalvo Side Cart module and [pexalvosidecart]. Version 1.15.20 introduced new identifiers without automatic migration or legacy aliases.

== Frequently Asked Questions ==

= When does automatic opening occur? =

Enable "Open after an AJAX add" to open after successful WooCommerce AJAX or Blocks additions, and after a classic product form reload. Cached pages retrieve the current setting with the cart. Failed additions, quantity changes and ordinary reloads do not open the drawer.

The shop or product page provides its own add-to-cart buttons. To add a simple product from a shop listing without a full reload, the theme or builder must display a compatible WooCommerce AJAX button. A product that requires a selection may open its product page first.

= Can cross-sells rotate automatically? =

Use "Automatically rotate cross-sells" in Content or "Animate cross-sells in manual mode" in Design > Cross-sells. Both options default to off. Rotation pauses on hover, keyboard focus and hidden pages. Reduced-motion preferences disable sliding and automatic rotation.

= How is free-shipping progress calculated? =

Configure the free-shipping method in WooCommerce > Settings > Shipping > Shipping zones. The plugin uses the matching zone's minimum amount and before/after coupon rule. You can toggle the bar in Content or in the Divi module.

Free shipping is confirmed only when every calculated package offers a free-shipping rate. The bar is hidden when no reliable monetary target exists, including coupon-only or combined requirements without an available free rate. The plugin does not create shipping methods. Third-party shipping methods with different identifiers are not interpreted as WooCommerce free-shipping methods.

= How does the automatic gift work? =

The gift threshold uses the current product price multiplied by quantity for non-gift items, before coupons, taxes and shipping. At least one non-gift item with positive quantity is required, even at a zero threshold. Removing the last non-gift item removes the gift.

== Privacy ==

Pexalvo Side Cart contains no analytics or telemetry and does not send cart, customer, usage or diagnostic data to Pexalvo. Cart contents and sessions are handled by WordPress and WooCommerce on your website.

The localStorage key pexalvo_cart_changed stores a timestamp and WooCommerce cart hash to synchronize tabs, without cart HTML or customer details. It is overwritten on mutations and remains until site storage is cleared.

Optional diagnostic logging records product or variation identifiers and technical results in WooCommerce logs, not names, email addresses, postal addresses, IP addresses or payment information.

If a Google font is selected in Divi, Divi may contact Google depending on its font configuration. Use Divi's local font options where required. The plugin bundles no remote fonts or tracking service.

== Trademarks ==

Pexalvo Side Cart is an independent product by pixelmedias.ca. It is not affiliated with or endorsed by Automattic Inc. or Elegant Themes, Inc. WooCommerce and Divi are trademarks of their respective owners.

Code and supplied project artwork are distributed under GPLv2 or later. LICENSE.txt and THIRD-PARTY-NOTICES.txt contain the license and asset notices. Trademark rights are separate from copyright permissions.

== Development ==

All runtime JavaScript is readable. The canonical Divi source is included at divi-5/visual-builder/src/woo-side-cart.js. The distributed file at divi-5/visual-builder/build/woo-side-cart.js is an identical copy with LF line endings; no compiler, bundler or npm dependency is required.

To reproduce it from the plugin directory, copy the source to the build location. For example, with Node.js:

    node -e "const fs=require('fs'); const p='divi-5/visual-builder/'; fs.writeFileSync(p+'build/woo-side-cart.js',fs.readFileSync(p+'src/woo-side-cart.js','utf8').replace(/\r\n/g,'\n'));"

Development scripts are excluded. Language resources ship in resources/translations and are installed in WP_LANG_DIR/plugins through WordPress's Filesystem API. If installation fails, the settings page shows a notice: fix filesystem access and reload. WordPress loads only the global catalogs. Custom texts are preserved.

== Screenshots ==

1. Desktop side cart with quantity controls, a cross-sell on sale, shipping, coupon entry and checkout.
2. Mobile side cart with two products and checkout access.
3. Content settings in WooCommerce for automatic opening, visibility and cross-sells.
4. Design settings in WooCommerce for drawer position, width and colors.
5. Texts and translations settings in WooCommerce for customizing the cart labels.
6. Native Divi 5 design controls for the same global side cart settings.

== Changelog ==

= 1.16.20 =
* Document the current WooCommerce settings and optional Divi 5 integration, and refresh the directory screenshots.
* Slightly reduce the size of the item removal icons while preserving their click targets.

= 1.16.19 =
* Show the crossed-out original price and the active sale price clearly in cross-sell cards.

= 1.16.12 =
* Keep the drawer coupon field visible with its Apply button above the totals.

= 1.16.8 =
* Add optional cross-sell sliding and autoplay, with pausing during interaction and reduced-motion support.

= 1.16.4 =
* Include French (France and Canada) translations in the same download, installed in the standard WordPress languages directory.

= 1.16.0 =
* Make Divi 5 optional and make the cart configurable from WooCommerce. Share the saved settings with the Divi module.

See CHANGELOG.md for the complete release history.
