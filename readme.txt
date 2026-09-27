=== Pexalvo Side Cart ===
Tags: woocommerce, side cart, ajax cart, mini cart, divi
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.15.28
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Side cart for WooCommerce with AJAX updates and coupons. Divi 5 is required to configure the plugin settings.

== Description ==

**Keep shopping with a convenient WooCommerce side cart.**

Pexalvo Side Cart lets customers review their items, change quantities and apply coupons without leaving the current page. A responsive cart drawer keeps the order summary and checkout button within reach.

**Requirements:** WooCommerce is required. The cart works without Divi using default or previously saved settings. **Divi 5 is required to configure all settings**, including behavior and appearance. There is no separate WordPress settings editor. Divi is a third-party commercial product and is not included.

= A cart that stays close to your customers =

* Update quantities, remove products and apply coupons with AJAX.
* Open the cart from a floating button, a menu item or the [pexalvosidecart] shortcode.
* Review the order total and continue to WooCommerce checkout.
* Use the cart on desktop, tablet and mobile.

= More useful details inside the drawer =

* Show free-shipping progress based on your WooCommerce shipping configuration.
* Display WooCommerce cross-sell recommendations.
* Offer an automatic gift when a configured threshold is reached.

= Configure it with native Divi 5 controls =

Use the Pexalvo Side Cart module to adjust behavior under Content and appearance under Design. Responsive controls let you adapt the drawer and launchers to different screen sizes. The floating cart button in the Visual Builder opens the same native settings.

= Built for your WooCommerce workflow =

* WooCommerce Blocks synchronization adapter.
* Keyboard focus management, ARIA labels and reduced-motion support.
* Optional diagnostic logging without analytics or telemetry.
* Translation-ready English source; available language packs are managed by WordPress.org.

[Visit Pexalvo](https://www.pexalvo.com/) | [Get support](https://wordpress.org/support/plugin/pexalvo-side-cart/)

== Installation ==

1. Install and activate WooCommerce.
2. In Plugins > Add New, search for Pexalvo Side Cart, then install and activate it. You can also upload its ZIP through Upload Plugin.
3. Activate Divi 5 and add the Pexalvo Side Cart module to a page or global header to configure the plugin.
4. Set behavior under Content and appearance under Design, then save in Divi.
5. Add other launchers through Appearance > Menus or the [pexalvosidecart] shortcode.

Updating a pre-directory version older than 1.15.20? Reconfigure your settings and replace previously saved modules and shortcodes with the Pexalvo Side Cart module and [pexalvosidecart]. Version 1.15.20 introduced new identifiers without automatic migration or legacy aliases.

== Frequently Asked Questions ==

= Does the plugin require Divi? =

Divi 5 is required to configure all plugin settings, not just styles. Without Divi the cart operates with default or previously saved settings. Divi is not bundled.

= Does it work on mobile? =

Yes. The cart drawer supports desktop, tablet and mobile. Divi 5 provides responsive settings for its appearance and launchers.

= Can customers use coupons without leaving the page? =

Yes. Customers can apply or remove WooCommerce coupons inside the drawer. WooCommerce validates the coupon rules and recalculates the totals.

= Where are the settings? =

Open the Pexalvo Side Cart module in Divi 5. Clicking the floating cart button in the Visual Builder opens the same native settings.

= How is free-shipping progress calculated? =

Configure the free-shipping method in WooCommerce > Settings > Shipping > Shipping zones. The plugin uses the matching zone's minimum amount and before/after coupon rule. Enable or disable the bar with Show free shipping progress in Divi. There is no separate amount to configure in this plugin.

Free shipping is confirmed only when every calculated package offers a free-shipping rate. The bar is hidden when no reliable monetary target exists, including coupon-only or combined requirements without an available free rate. The plugin does not create shipping methods. Third-party shipping methods with different identifiers are not interpreted as WooCommerce free-shipping methods.

= How does the automatic gift work? =

The gift threshold uses the current product price multiplied by quantity for non-gift items, before coupons, taxes and shipping. At least one non-gift item with positive quantity is required, even at a zero threshold. Removing the last non-gift item removes the gift.

== Privacy ==

Pexalvo Side Cart contains no analytics or telemetry and does not send cart, customer, usage or diagnostic data to Pexalvo. Cart contents and sessions are handled by WordPress and WooCommerce on your website.

Optional diagnostic logging records product or variation identifiers and technical results in WooCommerce logs, not names, email addresses, postal addresses, IP addresses or payment information.

If a Google font is selected in Divi, Divi may contact Google depending on its font configuration. Use Divi's local font options where required. The plugin bundles no remote fonts or tracking service.

== Trademarks ==

Pexalvo Side Cart is an independent product by pixelmedias.ca. It is not affiliated with or endorsed by Automattic Inc. or Elegant Themes, Inc. WooCommerce and Divi are trademarks of their respective owners.

Code and supplied project artwork are distributed under GPLv2 or later. LICENSE.txt and THIRD-PARTY-NOTICES.txt contain the license and asset notices. Trademark rights are separate from copyright permissions.

== Development ==

All runtime JavaScript is readable. The canonical Divi source is included at divi-5/visual-builder/src/woo-side-cart.js. The distributed file at divi-5/visual-builder/build/woo-side-cart.js is an identical copy with LF line endings; no compiler, bundler or npm dependency is required.

To reproduce it from the plugin directory, copy the source to the build location. For example, with Node.js:

    node -e "const fs=require('fs'); const p='divi-5/visual-builder/'; fs.writeFileSync(p+'build/woo-side-cart.js',fs.readFileSync(p+'src/woo-side-cart.js','utf8').replace(/\r\n/g,'\n'));"

Development-only PowerShell scripts and translation catalogs are excluded from this distribution. WordPress loads available language packs automatically. French translations are not bundled and are only available when the corresponding language packs have been published on WordPress.org.

== Screenshots ==

1. Generic desktop illustration: side cart with quantity controls, free-shipping progress, coupon entry and cross-sell recommendations.
2. Generic storefront illustration: floating cart button and header launcher with the drawer closed.
3. Mobile demonstration cart with two products, free-shipping progress, coupon entry and checkout access.
4. WooCommerce coupon applied in a demonstration cart, with the discount reflected in the total.

== Changelog ==

= 1.15.28 =
* Update the author URL to https://www.pexalvo.com/ while retaining pixelmedias.ca as the author.

= 1.15.27 =
* Keep every rapid add-to-cart event synchronized, including events received within 500 milliseconds.
* Preserve coupon drafts, keyboard focus and text selection during cart refreshes.
* Clear a successfully applied coupon only if its input still contains the submitted code.

= 1.15.26 =
* Exclude development scripts and translation catalogs from the WordPress.org package.
* Use automatic WordPress translation loading without load_plugin_textdomain().
* Document reproduction of the included readable JavaScript without bundled build scripts.

= 1.15.25 =
* Queue cart refreshes when an external add finishes during another cart request.
* Refresh the public cart on page load and drawer opening, including cached pages.
* Recover expired page nonces through WooCommerce cart fragments before retrying a read. Cart mutations are never replayed automatically.

= 1.15.24 =
* Preserve the WooCommerce formatted price when adding a Divi module.
* Keep cart state available with no launcher or floating button displayed.
* Prevent incomplete Builder messages from clearing the count or price.

= 1.15.23 =
* Keep the menu cart icon visible when the total requires more space.
* Size menu launchers to fit the icon, counter and total without overlap.
* Reduce the menu counter to 18px and improve its spacing from the total.

= 1.15.22 =
* Fix Divi Builder translations and respect the administrator's language.
* Keep floating and menu icon previews synchronized with Divi's selected device.
* Restore every device's floating icon when discarding changes.
* Preserve independent tablet and phone cart positions in the Builder.
* Bind native responsive editor rows to their own device and retain the selected settings tab.
* Position the settings window so the native responsive editor stays visible.
* Open an existing module through Divi's native modal API from the floating button.
* Preview native normal/hover colors on floating and menu launchers.
* Reject missing, nonnumeric or infinite quantities without removing the cart item.
* Require an explicit zero quantity for removal, preventing accidental removal during numeric conversion.
* Ignore malformed nested setting values while preserving saved settings.

= 1.15.21 =
* Restore pixelmedias.ca as the author while retaining the Pexalvo identity and shortcode.

= 1.15.20 =
* Use Pexalvo identifiers throughout the plugin; remove legacy aliases and migration logic.
* Use [pexalvosidecart] as the only shortcode.
* Keep the original supplied logo unchanged.
