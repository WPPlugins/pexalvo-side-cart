=== Pexalvo Side Cart ===
Tags: woocommerce, side cart, ajax cart, mini cart, divi
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.19.12
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add a WooCommerce side cart with AJAX updates, coupon codes, free shipping progress, cross-sells and automatic gifts. Divi 5 is optional.

== Description ==

**Let shoppers edit their WooCommerce cart without leaving the product page.**

A shopper adds a mug, decides to buy a pair and enters a coupon. Pexalvo Side Cart shows the new total in a sliding cart drawer. They can keep browsing or go straight to checkout.

Select **Side Cart** in the WordPress admin menu to configure and preview the cart. WooCommerce is required. Divi 5 is optional.

= Give customers a mini cart they can edit =

* Open the drawer from a floating cart button, a menu item or the `[pexalvosidecart]` shortcode.
* Update quantities, remove items and apply or remove coupon codes with AJAX. WooCommerce checks the rules and recalculates the total.
* Show shipping options, totals and links to the cart and checkout.

= Show shoppers what their order qualifies for =

* Display progress toward free shipping using the minimum set in the customer's WooCommerce shipping zone.
* Suggest complementary products in a cross-sell carousel. Show sale prices alongside the original prices.
* Add a free gift automatically when the order reaches your chosen amount.

= Match the drawer to your shop =

**Overview** shows saved settings and previews of a full or empty cart. In **Content**, choose when the drawer opens, which features appear and what qualifies for a gift. In **Design**, choose the side, width and colors. The icon you choose under **Launcher** also appears on the floating button, in the cart header and in the empty cart. Customize labels and messages in **Texts and translations**.

On new sites, a 480 px drawer opens on the left with a bag icon, purple accents and yellow counters. Updates keep your settings. If you previously used different icons, the launcher icon now takes precedence.

The responsive cart supports desktop, tablet and phone, keyboard focus management, accessible labels and reduced motion.

= Requirements and compatibility =

WordPress 6.4+, PHP 8.0+ and [WooCommerce](https://wordpress.org/plugins/woocommerce/) 8.0+ are required. Check your WooCommerce version’s requirements too. The plugin supports classic carts and Blocks synchronization. It declares compatibility with HPOS and Cart and Checkout blocks. Divi 5 is sold separately.

[Visit Pexalvo](https://www.pexalvo.com/) | [Get support](https://wordpress.org/support/plugin/pexalvo-side-cart/)

== Installation ==

1. Install and activate WooCommerce.
2. In **Plugins > Add New**, search for **Pexalvo Side Cart** or upload the plugin ZIP. Install and activate it.
3. Open **Side Cart** in the WordPress admin sidebar. Adjust the content, design and labels. Save each tab.
4. Test quantities and totals on desktop and mobile.

Upgrading from a pre-directory version older than 1.15.20? Reconfigure the settings and replace old modules and shortcodes with the Pexalvo Side Cart module and `[pexalvosidecart]`. Version 1.15.20 introduced new identifiers without automatic migration or legacy aliases.

== Screenshots ==

1. Desktop cart with quantity controls, a sale item, shipping costs and checkout.
2. Mobile storefront with the floating cart button and the open drawer.
3. Side Cart in the WordPress admin menu opens the overview with your saved settings and a cart preview.
4. Design settings for the drawer position, width and colors.
5. Editable cart labels and messages in Texts and translations.
6. The optional Divi 5 Visual Builder controls for drawer width and color.
7. A 10% coupon applied to the products, with the discount and new total shown before checkout.
8. The free shipping bar shows $24 remaining, then confirms free shipping at $100 for the example destination.
9. Use the carousel arrows to browse cross-sells and add a simple product to the cart.
10. The subtotal rises from $100 to $124, qualifying the order for a free postcard at $120.

== Frequently Asked Questions ==

= Do I need Divi or a page builder? =

No. WooCommerce is required. Changing themes keeps your settings.

= Where can I place the cart button? =

Use the floating button, **Appearance > Menus** for classic menus, or `[pexalvosidecart]` where shortcodes are supported.

= Can the drawer open automatically? =

Yes. Enable automatic opening in Content. It runs after successful AJAX and Blocks additions and after a classic product form reload. Cached pages retrieve the current setting with the cart. Failed additions, quantity edits and ordinary reloads do not trigger it.

= Can I change quantities without reloading? =

Yes. Use the + and − buttons or enter a quantity. WooCommerce checks purchase increments. Use the trash icon to remove an item.

= Can customers use coupons? =

Enable coupons in WooCommerce and the field in Content. Shoppers can apply or remove codes above the totals.

= Where do I set the free shipping amount? =

In **WooCommerce > Settings > Shipping > Shipping zones**, edit the free shipping method. The bar uses that zone's minimum and its before or after coupon rule. There is no second amount to enter.

= Why is the progress bar missing? =

Enable it in Content. It hides when there is no reliable target, for example with a coupon-only rule or combined conditions without a free rate. WooCommerce must calculate a free shipping rate for every package. If required destination details such as a postcode are missing, the cart can show “Calculated at checkout” until the shipping cost is confirmed. The plugin does not create rates or interpret third-party methods with other identifiers.

= How do I choose recommendations? =

Link cross-sells in WooCommerce. In Content, set a limit and enable AJAX for eligible simple products. Other products link to their options.

= Can the carousel rotate on its own? =

Yes. Enable automatic rotation in Content or manual slide animation in Design. Both default to off. Rotation pauses on hover, keyboard focus or hidden pages, then resumes. Reduced motion disables rotation and sliding.

= How do automatic gifts work? =

Choose an available simple product and a threshold. The threshold uses current prices times quantities before coupons, taxes and shipping, excluding gifts. A non-gift item is required even at zero. The gift is removed when eligibility ends. This rule works even when the drawer is hidden.

= Can I customize the mobile cart? =

WordPress design settings apply across screen sizes. Divi 5 can override them at individual breakpoints. Existing responsive overrides and Divi color references are retained.

= Does Divi use separate settings? =

No. Open the native module or click the floating button in the Visual Builder. Both editors share one configuration and refresh saved settings while preserving local edits.

= Which languages are included? =

English, French (France) and French (Canada). WordPress selects the site or administrator language. Saved custom wording stays unchanged.

== Privacy ==

WordPress and WooCommerce handle cart contents and sessions on your site. Pexalvo Side Cart has no analytics or telemetry and sends no customer, cart, usage or diagnostic data to Pexalvo.

The localStorage key `pexalvo_cart_changed` stores a timestamp and cart hash to sync tabs, without cart HTML or personal details. Changes overwrite it. It remains until site storage is cleared.

Optional WooCommerce diagnostic logs contain product or variation IDs and technical results. They exclude names, email and postal addresses, IP addresses and payment details.

Divi may contact Google if you select a Google font. Use Divi's local font options where needed. This plugin bundles no remote fonts or tracking service.

== Trademarks ==

Pexalvo Side Cart is an independent product by pixelmedias.ca. It is not affiliated with or endorsed by Automattic Inc. or Elegant Themes, Inc. WooCommerce and Divi are trademarks of their respective owners.

Code and supplied project artwork are licensed under GPLv2 or later. See LICENSE.txt and THIRD-PARTY-NOTICES.txt for terms and credits. Trademark rights are separate.

== Development ==

Copy the readable JavaScript from `divi-5/visual-builder/src/woo-side-cart.js` to `divi-5/visual-builder/build/woo-side-cart.js` with LF endings. No compiler, bundler or npm dependency is required. Development scripts are excluded.

The ZIP includes packs in `resources/translations`. The WordPress Filesystem API installs them in `WP_LANG_DIR/plugins` on activation or the first admin visit after updates. Only global catalogs load. Admin visits repair missing packs and preserve custom ones. If a notice appears, fix file permissions and reload.

== Changelog ==

= 1.19.12 =
* New sites start with a 480 px left drawer, a transparent launcher with a navy bag and a purple floating button. Updates preserve existing settings.

= 1.19.11 =
* Use the launcher icon throughout the cart and keep separate colors and sizes.

= 1.19.10 =
* Choose the empty cart icon and background colors.

= 1.19.0 =
* Use compact quantity controls, carousel arrows and a detailed order summary.

= 1.18.7 =
* Open Side Cart directly from the WordPress admin menu.

See CHANGELOG.md for the complete release history.
