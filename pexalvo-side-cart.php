<?php
/**
 * Plugin Name: Pexalvo Side Cart
 * Description: Side cart for WooCommerce with AJAX, coupons and complete WordPress settings. Optional Divi 5 integration.
 * Version: 1.19.12
 * Author: pixelmedias.ca
 * Author URI: https://www.pexalvo.com/
 * Text Domain: pexalvo-side-cart
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * WC requires at least: 8.0
 * WC tested up to: 11.3
 * Requires Plugins: woocommerce
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PEXALVO_VERSION', '1.19.12' );
define( 'PEXALVO_FILE', __FILE__ );
define( 'PEXALVO_PATH', plugin_dir_path( __FILE__ ) );
define( 'PEXALVO_URL', plugin_dir_url( __FILE__ ) );
define( 'PEXALVO_BASENAME', plugin_basename( __FILE__ ) );

require_once PEXALVO_PATH . 'includes/class-pexalvo-plugin.php';
require_once PEXALVO_PATH . 'includes/class-pexalvo-divi5.php';
require_once PEXALVO_PATH . 'includes/class-pexalvo-admin.php';
require_once PEXALVO_PATH . 'includes/class-pexalvo-translations.php';

register_activation_hook( __FILE__, array( 'PEXALVO_Translations', 'install' ) );
add_action( 'admin_init', array( 'PEXALVO_Translations', 'maybe_install' ), 0 );
add_action( 'admin_notices', array( 'PEXALVO_Translations', 'installation_notice' ) );
add_action( 'woocommerce_blocks_loaded', array( 'PEXALVO_Plugin', 'register_quantity_update' ) );

add_action( 'before_woocommerce_init', static function() {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
    }
} );

add_action( 'plugins_loaded', static function() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', static function() {
            if ( current_user_can( 'activate_plugins' ) ) {
                echo '<div class="notice notice-error"><p>' . esc_html__( 'Pexalvo Side Cart requires WooCommerce to be installed and active.', 'pexalvo-side-cart' ) . '</p></div>';
            }
        } );
        return;
    }

    PEXALVO_Plugin::instance();
    PEXALVO_Admin::init();
    PEXALVO_Divi5::init();
} );
