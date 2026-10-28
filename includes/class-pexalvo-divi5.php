<?php
defined( 'ABSPATH' ) || exit;

final class PEXALVO_Divi5 {
    private static $module_loaded = false;

    public static function init() {
        add_action( 'after_setup_theme', array( __CLASS__, 'load_module' ), 20 );
        add_action( 'divi_visual_builder_assets_before_enqueue_scripts', array( __CLASS__, 'visual_builder_assets' ) );
        add_action( 'wp_ajax_pexalvo_divi_get_settings', array( __CLASS__, 'ajax_get_settings' ) );
        add_action( 'wp_ajax_pexalvo_divi_save_settings', array( __CLASS__, 'ajax_save_settings' ) );
        add_filter( 'divi_visual_builder_settings_data', array( __CLASS__, 'visual_builder_settings_data' ), 20 );
        add_action( 'admin_notices', array( __CLASS__, 'dependency_notice' ) );
        add_filter( 'plugin_action_links_' . PEXALVO_BASENAME, array( __CLASS__, 'action_links' ) );
    }

    public static function visual_builder_settings_data( $settings ) {
        $switched = switch_to_locale( get_user_locale() );
        try {
            $translations = self::builder_i18n();
        } finally {
            if ( $switched ) restore_previous_locale();
        }
        $settings['pexalvoWooSideCart'] = array(
            'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'pexalvo_divi_settings' ),
            'settings' => PEXALVO_Plugin::instance()->settings(),
            'i18n'     => $translations,
            'canEdit'  => current_user_can( 'manage_woocommerce' ),
        );

        return $settings;
    }

    public static function is_divi_active() {
        $theme = wp_get_theme();
        return 'Divi' === $theme->get_template()
            || 'Divi' === $theme->get( 'Name' )
            || defined( 'ET_BUILDER_PLUGIN_ACTIVE' )
            || function_exists( 'et_builder_d5_enabled' );
    }

    public static function is_divi5_active() {
        return function_exists( 'et_builder_d5_enabled' ) && et_builder_d5_enabled();
    }

    public static function load_module() {
        if ( self::$module_loaded || ! self::is_divi5_active() ) {
            return;
        }

        $interface = get_template_directory() . '/includes/builder-5/server/Framework/DependencyManagement/Interfaces/DependencyInterface.php';
        if ( ! interface_exists( '\\ET\\Builder\\Framework\\DependencyManagement\\Interfaces\\DependencyInterface' ) && is_readable( $interface ) ) {
            require_once $interface;
        }

        if ( ! interface_exists( '\\ET\\Builder\\Framework\\DependencyManagement\\Interfaces\\DependencyInterface' ) ) {
            return;
        }

        require_once PEXALVO_PATH . 'divi-5/server/index.php';
        self::$module_loaded = true;
    }

    private static function builder_i18n() {
        return array(
            'AJAX configuration is unavailable. Reload the Builder and try again.' => __( 'AJAX configuration is unavailable. Reload the Builder and try again.', 'pexalvo-side-cart' ),
            'Pexalvo Side Cart' => __( 'Pexalvo Side Cart', 'pexalvo-side-cart' ),
            'This control requires a compatible Divi 5 version. Update Divi and reload the Builder. Your saved value is unchanged.' => __( 'This control requires a compatible Divi 5 version. Update Divi and reload the Builder. Your saved value is unchanged.', 'pexalvo-side-cart' ),
            'Content' => __( 'Content', 'pexalvo-side-cart' ),
            'Design' => __( 'Design', 'pexalvo-side-cart' ),
            'State' => __( 'State', 'pexalvo-side-cart' ),
            'Normal' => __( 'Normal', 'pexalvo-side-cart' ),
            'Hover' => __( 'Hover', 'pexalvo-side-cart' ),
            'Enable side cart' => __( 'Enable side cart', 'pexalvo-side-cart' ),
            'Open after an AJAX add' => __( 'Open after an AJAX add', 'pexalvo-side-cart' ),
            'WooCommerce diagnostic log' => __( 'WooCommerce diagnostic log', 'pexalvo-side-cart' ),
            'Elements' => __( 'Elements', 'pexalvo-side-cart' ),
            'Show floating button' => __( 'Show floating button', 'pexalvo-side-cart' ),
            'Show coupon field' => __( 'Show coupon field', 'pexalvo-side-cart' ),
            'Show free shipping progress from WooCommerce zones' => __( 'Show free shipping progress from WooCommerce zones', 'pexalvo-side-cart' ),
            'Show cross-sells' => __( 'Show cross-sells', 'pexalvo-side-cart' ),
            'AJAX add for simple recommendations' => __( 'AJAX add for simple recommendations', 'pexalvo-side-cart' ),
            'Cart and promotions' => __( 'Cart and promotions', 'pexalvo-side-cart' ),
            'Free shipping threshold' => __( 'Free shipping threshold', 'pexalvo-side-cart' ),
            'Number of recommendations' => __( 'Number of recommendations', 'pexalvo-side-cart' ),
            'Automatic gift' => __( 'Automatic gift', 'pexalvo-side-cart' ),
            'Enable automatic gift' => __( 'Enable automatic gift', 'pexalvo-side-cart' ),
            'Gift product ID' => __( 'Gift product ID', 'pexalvo-side-cart' ),
            'Gift threshold' => __( 'Gift threshold', 'pexalvo-side-cart' ),
            'Texts and translations' => __( 'Texts and translations', 'pexalvo-side-cart' ),
            'Cart title' => __( 'Cart title', 'pexalvo-side-cart' ),
            'Checkout button' => __( 'Checkout button', 'pexalvo-side-cart' ),
            'View cart button' => __( 'View cart button', 'pexalvo-side-cart' ),
            'Empty cart message' => __( 'Empty cart message', 'pexalvo-side-cart' ),
            'Product details link' => __( 'Product details link', 'pexalvo-side-cart' ),
            'Coupon title' => __( 'Coupon title', 'pexalvo-side-cart' ),
            'Coupon field text' => __( 'Coupon field text', 'pexalvo-side-cart' ),
            'Coupon button' => __( 'Coupon button', 'pexalvo-side-cart' ),
            'Recommendations title' => __( 'Recommendations title', 'pexalvo-side-cart' ),
            'Add button' => __( 'Add button', 'pexalvo-side-cart' ),
            'Select options button' => __( 'Select options button', 'pexalvo-side-cart' ),
            'Shipping label' => __( 'Shipping label', 'pexalvo-side-cart' ),
            'Total label' => __( 'Total label', 'pexalvo-side-cart' ),
            'Discount label' => __( 'Discount label', 'pexalvo-side-cart' ),
            'Gift label' => __( 'Gift label', 'pexalvo-side-cart' ),
            'Free label' => __( 'Free label', 'pexalvo-side-cart' ),
            'Continue shopping link' => __( 'Continue shopping link', 'pexalvo-side-cart' ),
            'Free shipping remaining message' => __( 'Free shipping remaining message', 'pexalvo-side-cart' ),
            'Free shipping unlocked message' => __( 'Free shipping unlocked message', 'pexalvo-side-cart' ),
            'Side cart' => __( 'Side cart', 'pexalvo-side-cart' ),
            'Cart position' => __( 'Cart position', 'pexalvo-side-cart' ),
            'Right' => __( 'Right', 'pexalvo-side-cart' ),
            'Left' => __( 'Left', 'pexalvo-side-cart' ),
            'Drawer width (px)' => __( 'Drawer width (px)', 'pexalvo-side-cart' ),
            'Primary color' => __( 'Primary color', 'pexalvo-side-cart' ),
            'Launcher' => __( 'Launcher', 'pexalvo-side-cart' ),
            'Background' => __( 'Background', 'pexalvo-side-cart' ),
            'Icon and price color' => __( 'Icon and price color', 'pexalvo-side-cart' ),
            'Launcher icon' => __( 'Launcher icon', 'pexalvo-side-cart' ),
            'Cart' => __( 'Cart', 'pexalvo-side-cart' ),
            'Bag' => __( 'Bag', 'pexalvo-side-cart' ),
            'Basket' => __( 'Basket', 'pexalvo-side-cart' ),
            'Width (px)' => __( 'Width (px)', 'pexalvo-side-cart' ),
            'Height (px)' => __( 'Height (px)', 'pexalvo-side-cart' ),
            'Price size (px)' => __( 'Price size (px)', 'pexalvo-side-cart' ),
            'Counter' => __( 'Counter', 'pexalvo-side-cart' ),
            'Counter background' => __( 'Counter background', 'pexalvo-side-cart' ),
            'Counter text' => __( 'Counter text', 'pexalvo-side-cart' ),
            'Floating button' => __( 'Floating button', 'pexalvo-side-cart' ),
            'Icon color' => __( 'Icon color', 'pexalvo-side-cart' ),
            'Icon' => __( 'Icon', 'pexalvo-side-cart' ),
            'Icon size (px)' => __( 'Icon size (px)', 'pexalvo-side-cart' ),
            'Button size (px)' => __( 'Button size (px)', 'pexalvo-side-cart' ),
            'Cross-sells' => __( 'Cross-sells', 'pexalvo-side-cart' ),
            'Border color' => __( 'Border color', 'pexalvo-side-cart' ),
            'Dots color' => __( 'Dots color', 'pexalvo-side-cart' ),
            'Active dot color' => __( 'Active dot color', 'pexalvo-side-cart' ),
            'Coupon notifications' => __( 'Coupon notifications', 'pexalvo-side-cart' ),
            'Font' => __( 'Font', 'pexalvo-side-cart' ),
            'Text size (px)' => __( 'Text size (px)', 'pexalvo-side-cart' ),
            'Success background' => __( 'Success background', 'pexalvo-side-cart' ),
            'Success text' => __( 'Success text', 'pexalvo-side-cart' ),
            'Error background' => __( 'Error background', 'pexalvo-side-cart' ),
            'Error text' => __( 'Error text', 'pexalvo-side-cart' ),
            'Unable to load settings.' => __( 'Unable to load settings.', 'pexalvo-side-cart' ),
            'Unable to save settings.' => __( 'Unable to save settings.', 'pexalvo-side-cart' ),
            'Save changes' => __( 'Save changes', 'pexalvo-side-cart' ),
            'Discard changes' => __( 'Discard changes', 'pexalvo-side-cart' ),
            'Saving…' => __( 'Saving…', 'pexalvo-side-cart' ),
            'Settings saved.' => __( 'Settings saved.', 'pexalvo-side-cart' ),
            'You cannot modify these settings.' => __( 'You cannot modify these settings.', 'pexalvo-side-cart' ),
        );
    }

    public static function visual_builder_assets() {
        if ( ! self::is_divi5_active() || ! class_exists( '\\ET\\Builder\\VisualBuilder\\Assets\\PackageBuildManager' ) ) {
            return;
        }

        $builder_data = self::visual_builder_settings_data( array() )['pexalvoWooSideCart'];
        \ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
            array(
                'name'    => 'pexalvo-woo-side-cart-visual-builder',
                'version' => PEXALVO_VERSION,
                'script'  => array(
                    'src'                => PEXALVO_URL . 'divi-5/visual-builder/build/woo-side-cart.js',
                    'deps'               => array( 'divi-module-library', 'divi-vendor-wp-hooks', 'divi-settings', 'divi-rest', 'divi-global-data' ),
                    'data_app_window'    => $builder_data,
                    'enqueue_top_window' => false,
                    'enqueue_app_window' => true,
                ),
            )
        );

        \ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
            array(
                'name'    => 'pexalvo-woo-side-cart-visual-builder-style',
                'version' => PEXALVO_VERSION,
                'style'   => array(
                    'src'                => PEXALVO_URL . 'assets/css/divi-builder.css',
                    'deps'               => array(),
                    'enqueue_top_window' => false,
                    'enqueue_app_window' => true,
                ),
            )
        );
    }

    public static function ajax_get_settings() {
        check_ajax_referer( 'pexalvo_divi_settings', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'You cannot edit these settings.', 'pexalvo-side-cart' ) ), 403 );
        }

        wp_send_json_success(
            array(
                'settings' => PEXALVO_Plugin::instance()->settings(),
                'nonce'    => wp_create_nonce( 'pexalvo_divi_settings' ),
            )
        );
    }

    public static function ajax_save_settings() {
        check_ajax_referer( 'pexalvo_divi_settings', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'You cannot edit these settings.', 'pexalvo-side-cart' ) ), 403 );
        }

        $input = isset( $_POST['settings'] ) && is_array( $_POST['settings'] )
            ? map_deep( wp_unslash( $_POST['settings'] ), 'sanitize_text_field' )
            : array();
        $settings = PEXALVO_Plugin::instance()->save_settings( $input );
        if ( is_wp_error( $settings ) ) {
            wp_send_json_error( array( 'message' => $settings->get_error_message() ), 500 );
        }

        wp_send_json_success(
            array(
                'settings' => $settings,
                'nonce'    => wp_create_nonce( 'pexalvo_divi_settings' ),
                'message'  => __( 'Global settings saved.', 'pexalvo-side-cart' ),
            )
        );
    }

    public static function dependency_notice() {
        $screen = get_current_screen();
        if ( ! $screen || 'woocommerce_page_pexalvo-side-cart' !== $screen->id ) {
            return;
        }
        if ( ! current_user_can( 'activate_plugins' ) || ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        if ( ! self::is_divi_active() ) {
            echo '<div class="notice notice-warning"><p>' . esc_html__( 'Pexalvo Side Cart works as a WooCommerce cart, but the “Pexalvo Side Cart” module requires Divi 5 to be active.', 'pexalvo-side-cart' ) . '</p></div>';
        } elseif ( ! self::is_divi5_active() ) {
            echo '<div class="notice notice-warning"><p>' . esc_html__( 'The cart remains active, but the “Pexalvo Side Cart” module requires the Divi 5 Builder to be enabled.', 'pexalvo-side-cart' ) . '</p></div>';
        }
    }

    public static function action_links( $links ) {
        array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=pexalvo-side-cart' ) ) . '">' . esc_html__( 'Dashboard', 'pexalvo-side-cart' ) . '</a>' );
        return $links;
    }
}
