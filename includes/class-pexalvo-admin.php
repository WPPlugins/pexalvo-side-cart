<?php
defined( 'ABSPATH' ) || exit;

/** WordPress editor for the same global options used by the optional Divi module. */
final class PEXALVO_Admin {
    public static function init(): void {
        add_action( 'admin_post_pexalvo_save_settings', array( __CLASS__, 'save' ) );
    }

    /**
     * Use the same edition for the WordPress menu and the shared settings screens.
     *
     * @return array{name:string, menu_title:string, version:string, description:string}
     */
    public static function identity(): array {
        $defaults = array(
            'name'        => __( 'Pexalvo Side Cart', 'pexalvo-side-cart' ),
            'menu_title'  => '',
            'version'     => PEXALVO_VERSION,
            'description' => __( 'Review the settings for your WooCommerce side cart.', 'pexalvo-side-cart' ),
        );
        $identity = wp_parse_args( apply_filters( 'pexalvo_admin_identity', $defaults ), $defaults );
        foreach ( $defaults as $key => $default ) {
            if ( is_string( $identity[ $key ] ) ) {
                $defaults[ $key ] = $identity[ $key ];
            }
        }
        return $defaults;
    }

    /** @return array<string, array{title:string, render:callable, version?:string, description?:string, icon?:string}> */
    private static function extensions(): array {
        return apply_filters( 'pexalvo_admin_sections', array() );
    }

    /** @return array<string, string> */
    public static function tabs(): array {
        $tabs = array(
            'overview' => __( 'Overview', 'pexalvo-side-cart' ),
            'behavior' => __( 'Content', 'pexalvo-side-cart' ),
            'design'   => __( 'Design', 'pexalvo-side-cart' ),
            'texts'    => __( 'Texts and translations', 'pexalvo-side-cart' ),
        );
        foreach ( self::extensions() as $slug => $section ) {
            $tabs[ $slug ] = $section['title'];
        }
        return $tabs;
    }

    /** @param mixed $value */
    private static function tab( $value ): string {
        $value = is_string( $value ) ? sanitize_key( $value ) : '';
        return array_key_exists( $value, self::tabs() ) ? $value : 'overview';
    }

    private static function url( string $tab ): string {
        return add_query_arg( array( 'page' => 'pexalvo-side-cart', 'tab' => self::tab( $tab ) ), admin_url( 'admin.php' ) );
    }

    /**
     * Labels are literal gettext calls; responsive keys keep the existing schema.
     *
     * @return array<string, list<array{title:string, column?:int, fields:array<string, array{0:string, 1:string, 2?:array<string, mixed>}>}>>
     */
    public static function groups(): array {
        $icons = array( 'cart' => __( 'Cart', 'pexalvo-side-cart' ), 'bag' => __( 'Bag', 'pexalvo-side-cart' ), 'basket' => __( 'Basket', 'pexalvo-side-cart' ) );
        return array(
            'behavior' => array(
                array( 'title' => __( 'Cart behavior', 'pexalvo-side-cart' ), 'fields' => array(
                    'enabled' => array( __( 'Enable side cart', 'pexalvo-side-cart' ), 'toggle' ),
                    'auto_open' => array( __( 'Open after adding a product', 'pexalvo-side-cart' ), 'toggle' ),
                    'show_floating_button' => array( __( 'Show floating button', 'pexalvo-side-cart' ), 'toggle' ),
                ) ),
                array( 'column' => 1, 'title' => __( 'Coupons and shipping', 'pexalvo-side-cart' ), 'fields' => array(
                    'show_coupon' => array( __( 'Show coupon field', 'pexalvo-side-cart' ), 'toggle' ),
                    'show_shipping_progress' => array( __( 'Show progress toward free shipping', 'pexalvo-side-cart' ), 'toggle' ),
                ) ),
                array( 'title' => __( 'Cross-sells', 'pexalvo-side-cart' ), 'fields' => array(
                    'show_cross_sells' => array( __( 'Show cross-sells', 'pexalvo-side-cart' ), 'toggle' ),
                    'ajax_recommendations' => array( __( 'Add simple products without reloading the page', 'pexalvo-side-cart' ), 'toggle' ),
                    'cross_sell_limit' => array( __( 'Number of cross-sells', 'pexalvo-side-cart' ), 'number', array( 'min' => 0, 'max' => 12 ) ),
                    'cross_sell_autoplay' => array( __( 'Automatically rotate cross-sells', 'pexalvo-side-cart' ), 'toggle' ),
                ) ),
                array( 'column' => 1, 'title' => __( 'Automatic gift', 'pexalvo-side-cart' ), 'fields' => array(
                    'gift_enabled' => array( __( 'Enable automatic gift', 'pexalvo-side-cart' ), 'toggle' ),
                    'gift_product_id' => array( __( 'Gift product ID', 'pexalvo-side-cart' ), 'number', array( 'min' => 0 ) ),
                    'gift_threshold' => array( __( 'Gift threshold', 'pexalvo-side-cart' ), 'number', array( 'min' => 0, 'step' => '0.01' ) ),
                ) ),
                array( 'column' => 1, 'title' => __( 'Diagnostics', 'pexalvo-side-cart' ), 'fields' => array(
                    'debug_enabled' => array( __( 'WooCommerce diagnostic log', 'pexalvo-side-cart' ), 'toggle' ),
                ) ),
            ),
            'design' => array(
                array( 'title' => __( 'Side cart', 'pexalvo-side-cart' ), 'fields' => array(
                    'position' => array( __( 'Cart position', 'pexalvo-side-cart' ), 'select', array( 'responsive' => true, 'options' => array( 'right' => __( 'Right', 'pexalvo-side-cart' ), 'left' => __( 'Left', 'pexalvo-side-cart' ) ) ) ),
                    'width' => array( __( 'Drawer width (px)', 'pexalvo-side-cart' ), 'number', array( 'min' => 300, 'max' => 700, 'responsive' => true ) ),
                    'accent_color' => array( __( 'Primary color', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                ) ),
                array( 'title' => __( 'Empty cart', 'pexalvo-side-cart' ), 'fields' => array(
                    'empty_icon_color' => array( __( 'Icon color', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'empty_icon_bg' => array( __( 'Circle background', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                ) ),
                array( 'title' => __( 'Launcher', 'pexalvo-side-cart' ), 'fields' => array(
                    'launcher_background' => array( __( 'Background', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'launcher_hover' => array( __( 'Hover', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'launcher_foreground' => array( __( 'Icon and price color', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'launcher_icon' => array( __( 'Launcher icon', 'pexalvo-side-cart' ), 'select', array( 'responsive' => true, 'options' => $icons ) ),
                    'launcher_width' => array( __( 'Width (px)', 'pexalvo-side-cart' ), 'number', array( 'min' => 44, 'max' => 320, 'responsive' => true ) ),
                    'launcher_height' => array( __( 'Height (px)', 'pexalvo-side-cart' ), 'number', array( 'min' => 36, 'max' => 180, 'responsive' => true ) ),
                    'launcher_font_desktop' => array( __( 'Price size (px)', 'pexalvo-side-cart' ), 'number', array( 'min' => 8, 'max' => 72, 'responsive' => true ) ),
                ) ),
                array( 'title' => __( 'Counter', 'pexalvo-side-cart' ), 'fields' => array(
                    'launcher_badge_bg' => array( __( 'Counter background', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'launcher_badge_text' => array( __( 'Counter text', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                ) ),
                array( 'title' => __( 'Floating button', 'pexalvo-side-cart' ), 'fields' => array(
                    'floating_background' => array( __( 'Background', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'floating_hover' => array( __( 'Hover', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'floating_foreground' => array( __( 'Icon color', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'floating_badge_bg' => array( __( 'Counter background', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'floating_badge_text' => array( __( 'Counter text', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'floating_icon_size' => array( __( 'Icon size (px)', 'pexalvo-side-cart' ), 'number', array( 'min' => 12, 'max' => 100, 'responsive' => true ) ),
                    'floating_size' => array( __( 'Button size (px)', 'pexalvo-side-cart' ), 'number', array( 'min' => 48, 'max' => 140, 'responsive' => true ) ),
                ) ),
                array( 'title' => __( 'Cross-sells', 'pexalvo-side-cart' ), 'fields' => array(
                    'cross_sell_animation' => array( __( 'Animate cross-sells in manual mode', 'pexalvo-side-cart' ), 'toggle' ),
                    'cross_border_color' => array( __( 'Border color', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'cross_dot_color' => array( __( 'Dots color', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'cross_dot_active_color' => array( __( 'Active dot color', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                ) ),
                array( 'title' => __( 'Coupon notifications', 'pexalvo-side-cart' ), 'fields' => array(
                    'coupon_notice_font' => array( __( 'Font', 'pexalvo-side-cart' ), 'font' ),
                    'coupon_notice_font_size' => array( __( 'Text size (px)', 'pexalvo-side-cart' ), 'number', array( 'min' => 8, 'max' => 72, 'responsive' => true ) ),
                    'coupon_notice_success_bg' => array( __( 'Success background', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'coupon_notice_success_text' => array( __( 'Success text', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'coupon_notice_error_bg' => array( __( 'Error background', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                    'coupon_notice_error_text' => array( __( 'Error text', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
                ) ),
            ),
            'texts' => array(
                array( 'title' => __( 'Cart and checkout', 'pexalvo-side-cart' ), 'fields' => array(
                    'title' => array( __( 'Cart title', 'pexalvo-side-cart' ), 'text' ),
                    'checkout_text' => array( __( 'Checkout button', 'pexalvo-side-cart' ), 'text' ),
                    'view_cart_text' => array( __( 'View cart button', 'pexalvo-side-cart' ), 'text' ),
                    'empty_text' => array( __( 'Empty cart message', 'pexalvo-side-cart' ), 'text' ),
                    'details_text' => array( __( 'Product details link', 'pexalvo-side-cart' ), 'text' ),
                    'continue_text' => array( __( 'Continue shopping link', 'pexalvo-side-cart' ), 'text' ),
                ) ),
                array( 'title' => __( 'Coupon field', 'pexalvo-side-cart' ), 'fields' => array(
                    'coupon_title' => array( __( 'Coupon title', 'pexalvo-side-cart' ), 'text' ),
                    'coupon_placeholder' => array( __( 'Coupon field text', 'pexalvo-side-cart' ), 'text' ),
                    'coupon_button' => array( __( 'Coupon button', 'pexalvo-side-cart' ), 'text' ),
                ) ),
                array( 'title' => __( 'Cross-sells', 'pexalvo-side-cart' ), 'fields' => array(
                    'recommendations_title' => array( __( 'Cross-sells title', 'pexalvo-side-cart' ), 'text' ),
                    'recommendation_add' => array( __( 'Cross-sell add button', 'pexalvo-side-cart' ), 'text' ),
                    'recommendation_options' => array( __( 'Cross-sell options button', 'pexalvo-side-cart' ), 'text' ),
                ) ),
                array( 'title' => __( 'Order summary', 'pexalvo-side-cart' ), 'fields' => array(
                    'shipping_label' => array( __( 'Shipping label', 'pexalvo-side-cart' ), 'text' ),
                    'total_label' => array( __( 'Total label', 'pexalvo-side-cart' ), 'text' ),
                    'discount_label' => array( __( 'Discount label', 'pexalvo-side-cart' ), 'text' ),
                    'gift_label' => array( __( 'Gift label', 'pexalvo-side-cart' ), 'text' ),
                    'free_label' => array( __( 'Free label', 'pexalvo-side-cart' ), 'text' ),
                ) ),
                array( 'title' => __( 'Free shipping', 'pexalvo-side-cart' ), 'fields' => array(
                    'shipping_remaining' => array( __( 'Free shipping remaining message', 'pexalvo-side-cart' ), 'text' ),
                    'shipping_unlocked' => array( __( 'Free shipping unlocked message', 'pexalvo-side-cart' ), 'text' ),
                ) ),
            ),
        );
    }

    /**
     * @param string $key
     * @param string $device
     */
    public static function responsive_key( $key, $device ): string {
        if ( 'desktop' === $device ) return $key;
        return 'launcher_font_desktop' === $key ? 'launcher_font_' . $device : $key . '_' . $device;
    }

    /**
     * Only submit keys belonging to the current tab; keep all other options intact.
     *
     * @param mixed $input
     * @param string $tab
     * @param array<string, mixed> $reset_colors
     * @return array<string, string>
     */
    public static function prepare_input( $input, $tab, $reset_colors = array() ): array {
        $input = is_array( $input ) ? array_filter( $input, 'is_scalar' ) : array();
        $saved = PEXALVO_Plugin::instance()->settings();
        $out = array();
        foreach ( self::groups()[ self::tab( $tab ) ] ?? array() as $group ) {
            foreach ( $group['fields'] as $base_key => $field ) {
                // This editor changes common values only. Divi keeps ownership
                // of its existing tablet/phone overrides, which remain stored.
                $devices = array( 'desktop' );
                foreach ( $devices as $device ) {
                    $key = self::responsive_key( $base_key, $device );
                    if ( ! array_key_exists( $key, $input ) ) continue;
                    $value = sanitize_text_field( (string) $input[ $key ] );
                    if ( 'color' === $field[1] && '1' === ( $reset_colors[ $key ] ?? '' ) ) $value = '';
                    if ( 'color' === $field[1] && '' === $value && 0 === strpos( (string) ( $saved[ $key ] ?? '' ), '$variable(' )
                        && '1' !== ( $reset_colors[ $key ] ?? '' ) ) continue;
                    if ( 'font' === $field[1] ) {
                        $value = '' === $value ? 'Default' : $value;
                        if ( $value === strtok( (string) $saved[ $key ], '|' ) ) continue;
                    }
                    $out[ $key ] = $value;
                }
            }
        }
        return $out;
    }

    public static function save(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'pexalvo-side-cart' ), '', array( 'response' => 403 ) );
        }
        check_admin_referer( 'pexalvo_save_settings' );
        $tab = self::tab( isset( $_POST['pexalvo_tab'] ) && is_string( $_POST['pexalvo_tab'] ) ? sanitize_key( wp_unslash( $_POST['pexalvo_tab'] ) ) : '' );
        $input = isset( $_POST['pexalvo_settings'] ) && is_array( $_POST['pexalvo_settings'] ) ? map_deep( wp_unslash( $_POST['pexalvo_settings'] ), 'sanitize_text_field' ) : array();
        $reset = isset( $_POST['pexalvo_reset_color'] ) && is_array( $_POST['pexalvo_reset_color'] ) ? map_deep( wp_unslash( $_POST['pexalvo_reset_color'] ), 'sanitize_text_field' ) : array();
        $result = PEXALVO_Plugin::instance()->save_settings( self::prepare_input( $input, $tab, $reset ) );
        set_transient( 'pexalvo_settings_notice_' . get_current_user_id(), is_wp_error( $result ) ? 'error' : 'success', MINUTE_IN_SECONDS );
        wp_safe_redirect( self::url( $tab ) );
        exit;
    }

    public static function enqueue(): void {
        wp_enqueue_script( 'pexalvo-admin-ui', PEXALVO_URL . 'assets/js/admin-ui.js', array(), PEXALVO_VERSION, true );
        $tab = self::current_tab();
        if ( 'overview' === $tab || isset( self::extensions()[ $tab ] ) ) return;
        $dependencies = array( 'jquery' );
        if ( 'design' === $tab ) {
            wp_enqueue_style( 'wp-color-picker' );
            wp_enqueue_script( 'pexalvo-admin', PEXALVO_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), PEXALVO_VERSION, true );
            $dependencies[] = 'pexalvo-admin';
        }
        wp_enqueue_script( 'pexalvo-admin-settings-sync', PEXALVO_URL . 'assets/js/admin-settings-sync.js', $dependencies, PEXALVO_VERSION, true );
        wp_add_inline_script( 'pexalvo-admin-settings-sync', 'window.PEXALVO_ADMIN = ' . wp_json_encode( array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'pexalvo_divi_settings' ),
            'keepDiviColor' => __( 'Keep existing Divi color', 'pexalvo-side-cart' ),
        ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
    }

    private static function current_tab(): string {
        // Read-only navigation. Only registered tabs can select a screen.
        $requested = filter_input( INPUT_GET, 'tab', FILTER_SANITIZE_FULL_SPECIAL_CHARS, FILTER_REQUIRE_SCALAR );
        return self::tab( is_string( $requested ) ? sanitize_key( $requested ) : '' );
    }

    private static function icon( string $name ): void {
        $paths = array(
            'overview' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
            'behavior' => 'M3 7h5m4 0h9M3 17h9m4 0h5M12 7a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm4 10a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z',
            'design'   => 'M12 3a9 9 0 1 0 0 18c2 0 2-2 1-3.5S13 14 15 14h2a4 4 0 0 0 4-4c0-4-5-7-9-7ZM7 12h.4M9 8h.4m4-1h.4m3 3h.4',
            'texts'    => 'M3 5h13M9.5 3v2M6 8c1 3 4 6 6 7M14 5c-.8 5-5 10-10 12m9 4 4.5-11L22 21m-7-4h5',
            'cart'     => 'M2 4h3l3 12h11l2-9H6m5 13a1 1 0 1 1-2 0 1 1 0 0 1 2 0Zm8 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0Z',
            'drawer'   => 'M5 4h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2ZM14 4v16',
            'open'     => 'M14 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5M3 12h13m-5-5 5 5-5 5',
            'button'   => 'M12 21a9 9 0 1 1 9-9M11 11l10 4-4 2-2 4Z',
            'coupon'   => 'M3 4h8l10 10-7 7L3 10ZM7 8h.5',
            'truck'    => 'M6 17H2V5h12v12H9m5-9h4l4 5v4h-2m-6 0h2m-6.5.5a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm10.5 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z',
            'gift'     => 'M3 8h18v4H3zM5 12v9h14v-9M12 8v13m0-13c-8 0-8-5-5-5s5 5 5 5 2-5 5-5 3 5-5 5Z',
            'products' => 'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10M7.5 5l9 4',
            'code'     => 'm8 7-5 5 5 5m8-10 5 5-5 5M14 4l-4 16',
            'copy'     => 'M9 9h12v12H9zM5 15H3V3h12v2',
            'edit'     => 'M4 16 17 3l4 4L8 20l-5 1zM14 6l4 4',
            'down'     => 'm6 9 6 6 6-6',
            'menu'     => 'M3 6h18M3 12h18M3 18h18',
            'check'    => 'm4 12 5 5L20 6',
            'close'    => 'm6 6 12 12M18 6 6 18',
        );
        if ( isset( $paths[ $name ] ) ) {
            echo '<svg class="pexalvo-admin__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr( $paths[ $name ] ) . '"/></svg>';
        }
    }

    public static function render(): void {
        $tab = self::current_tab();
        $tabs = self::tabs();
        // Keep all routes available even when an extension has its own navigation.
        $navigation = apply_filters( 'pexalvo_admin_navigation_tabs', $tabs );
        $sections = self::extensions();
        $section = $sections[ $tab ] ?? null;
        $settings = PEXALVO_Plugin::instance()->settings();
        $identity = self::identity();
        $descriptions = array(
            'overview' => $identity['description'],
            'behavior' => __( 'Choose when the cart opens and what customers see inside.', 'pexalvo-side-cart' ),
            'design'   => __( 'These styles apply to all screen sizes. Existing responsive overrides set in Divi are preserved.', 'pexalvo-side-cart' ),
            'texts'    => __( 'Default texts follow the WordPress language. Your custom texts stay unchanged when the language changes.', 'pexalvo-side-cart' ),
        );
        $notice_key = 'pexalvo_settings_notice_' . get_current_user_id();
        $notice = get_transient( $notice_key );
        if ( $notice ) {
            delete_transient( $notice_key );
            add_settings_error( 'pexalvo_settings', 'pexalvo_saved', 'success' === $notice ? __( 'Settings saved.', 'pexalvo-side-cart' ) : __( 'Unable to save settings.', 'pexalvo-side-cart' ), 'success' === $notice ? 'success' : 'error' );
        }
        ?>
        <div class="wrap pexalvo-admin">
            <header class="pexalvo-admin__hero">
                <div class="pexalvo-admin__hero-copy">
                    <div class="pexalvo-admin__title-group">
                        <h1><?php echo esc_html( 'overview' === $tab ? $identity['name'] : $tabs[ $tab ] ); ?></h1>
                        <span class="pexalvo-version">v<?php echo esc_html( $section['version'] ?? $identity['version'] ); ?></span>
                    </div>
                    <p><?php echo esc_html( $section['description'] ?? $descriptions[ $tab ] ); ?></p>
                </div>
            </header>
            <hr class="wp-header-end">
            <?php settings_errors( 'pexalvo_settings' ); ?>
            <div class="pexalvo-admin__bar">
                <button type="button" class="pexalvo-admin__menu" aria-expanded="false" aria-controls="pexalvo-tabs" hidden>
                    <?php self::icon( 'menu' ); esc_html_e( 'Navigation', 'pexalvo-side-cart' ); ?>
                </button>
                <nav id="pexalvo-tabs" aria-label="<?php esc_attr_e( 'Plugin settings', 'pexalvo-side-cart' ); ?>">
                    <?php foreach ( $navigation as $key => $label ) : ?>
                        <a href="<?php echo esc_url( self::url( $key ) ); ?>" <?php if ( $tab === $key ) : ?>aria-current="page"<?php endif; ?>>
                            <?php self::icon( $sections[ $key ]['icon'] ?? $key ); echo esc_html( $label ); ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
                <?php if ( 'overview' === $tab ) : ?>
                    <span class="pexalvo-admin__state" data-enabled="<?php echo esc_attr( (string) $settings['enabled'] ); ?>">
                        <?php echo 'yes' === $settings['enabled'] ? esc_html__( 'Cart active', 'pexalvo-side-cart' ) : esc_html__( 'Cart inactive', 'pexalvo-side-cart' ); ?>
                    </span>
                <?php else : ?>
                    <div class="pexalvo-admin__save">
                        <span role="status"><span class="pexalvo-admin__dirty" hidden><?php esc_html_e( 'Unsaved changes', 'pexalvo-side-cart' ); ?></span></span>
                        <button type="submit" class="button button-primary" form="pexalvo-settings-form" id="submit">
                            <?php self::icon( 'check' ); esc_html_e( 'Save changes', 'pexalvo-side-cart' ); ?>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            <?php
            do_action( 'pexalvo_after_admin_navigation', $tab );
            if ( 'overview' === $tab ) :
                do_action( 'pexalvo_before_admin_overview' );
                self::overview( $settings );
                do_action( 'pexalvo_admin_overview' );
            elseif ( $section ) :
                call_user_func( $section['render'], $tab );
            else : ?>
                <form id="pexalvo-settings-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="pexalvo-settings-form" data-tab="<?php echo esc_attr( $tab ); ?>">
                    <input type="hidden" name="action" value="pexalvo_save_settings">
                    <input type="hidden" name="pexalvo_tab" value="<?php echo esc_attr( $tab ); ?>">
                    <?php wp_nonce_field( 'pexalvo_save_settings' ); ?>
                    <?php
                    $columns = array();
                    foreach ( self::groups()[ $tab ] as $group ) {
                        $columns[ $group['column'] ?? 0 ][] = $group;
                    }
                    foreach ( $columns as $groups ) : ?>
                        <div class="pexalvo-settings-column">
                            <?php foreach ( $groups as $index => $group ) :
                                $expanded = 'design' === $tab ? 0 === $index : ! isset( $group['fields']['debug_enabled'] );
                                ?>
                                <details class="pexalvo-admin__panel pexalvo-settings-group" <?php if ( $expanded ) : ?>open<?php endif; ?>>
                                    <summary><?php echo esc_html( $group['title'] ); self::icon( 'down' ); ?></summary>
                                    <div class="pexalvo-settings-fields">
                                        <?php if ( isset( $group['fields']['empty_icon_bg'] ) ) : ?>
                                            <div class="pexalvo-settings__empty-preview">
                                                <?php self::empty_icon_preview( $settings, true ); ?>
                                                <p class="description"><?php esc_html_e( 'The icon selected under Launcher also appears on the floating button, in the cart header and in the empty cart.', 'pexalvo-side-cart' ); ?></p>
                                            </div>
                                        <?php endif; ?>
                                        <?php foreach ( $group['fields'] as $key => $field ) : self::field( $key, $field, $settings ); endforeach; ?>
                                    </div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }

    /** @param array<string, scalar> $settings */
    private static function overview( array $settings ): void {
        $position = 'left' === $settings['position'] ? __( 'Left', 'pexalvo-side-cart' ) : __( 'Right', 'pexalvo-side-cart' );
        $rows = array(
            'position'               => array( 'drawer', __( 'Cart position', 'pexalvo-side-cart' ) ),
            'auto_open'              => array( 'open', __( 'Open after adding a product', 'pexalvo-side-cart' ) ),
            'show_floating_button'   => array( 'button', __( 'Floating button', 'pexalvo-side-cart' ) ),
            'show_coupon'            => array( 'coupon', __( 'Coupon field', 'pexalvo-side-cart' ) ),
            'show_shipping_progress' => array( 'truck', __( 'Free shipping progress', 'pexalvo-side-cart' ) ),
            'show_cross_sells'       => array( 'products', __( 'Cross-sells', 'pexalvo-side-cart' ) ),
            'gift_enabled'           => array( 'gift', __( 'Automatic gift', 'pexalvo-side-cart' ) ),
        );
        ?>
        <div class="pexalvo-dashboard">
            <section class="pexalvo-admin__panel">
                <div class="pexalvo-admin__heading">
                    <h2><?php esc_html_e( 'Cart settings', 'pexalvo-side-cart' ); ?></h2>
                    <a class="button button-primary" href="<?php echo esc_url( self::url( 'behavior' ) ); ?>"><?php self::icon( 'edit' ); esc_html_e( 'Edit content', 'pexalvo-side-cart' ); ?></a>
                </div>
                <dl class="pexalvo-dashboard__list">
                    <?php foreach ( $rows as $key => $row ) : ?>
                        <div>
                            <dt><?php self::icon( $row[0] ); echo esc_html( $row[1] ); ?></dt>
                            <dd>
                                <?php if ( 'position' === $key ) : ?>
                                    <a href="<?php echo esc_url( self::url( 'design' ) ); ?>"><?php echo esc_html( $position . ' · ' . $settings['width'] . ' px' ); ?></a>
                                <?php else : ?>
                                    <?php $on = 'yes' === $settings[ $key ] && ( 'show_cross_sells' !== $key || (int) $settings['cross_sell_limit'] > 0 ); ?>
                                    <span class="pexalvo-admin__value" data-enabled="<?php echo $on ? 'yes' : 'no'; ?>">
                                        <?php echo $on ? esc_html__( 'On', 'pexalvo-side-cart' ) : esc_html__( 'Off', 'pexalvo-side-cart' ); ?>
                                    </span>
                                <?php endif; ?>
                            </dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>
            <?php self::preview( $settings ); ?>
        </div>
        <section class="pexalvo-admin__panel pexalvo-dashboard__embed">
            <div>
                <h2><?php self::icon( 'code' ); esc_html_e( 'Add the cart to your site', 'pexalvo-side-cart' ); ?></h2>
                <p><?php esc_html_e( 'Insert the shortcode on a page or add the cart through Appearance > Menus.', 'pexalvo-side-cart' ); ?></p>
                <p><?php esc_html_e( 'The optional Divi 5 module shares these settings and offers responsive controls.', 'pexalvo-side-cart' ); ?></p>
            </div>
            <div class="pexalvo-dashboard__code">
                <code>[pexalvosidecart]</code>
                <button type="button" class="button" data-copy-shortcode hidden
                    data-success="<?php esc_attr_e( 'Copied', 'pexalvo-side-cart' ); ?>"
                    data-failure="<?php esc_attr_e( 'Select and copy the shortcode manually.', 'pexalvo-side-cart' ); ?>">
                    <?php self::icon( 'copy' ); esc_html_e( 'Copy', 'pexalvo-side-cart' ); ?>
                </button>
                <span role="status"></span>
            </div>
        </section>
        <p class="pexalvo-dashboard__trademark"><?php esc_html_e( 'Pexalvo Side Cart is an independent pixelmedias.ca product designed to work with WooCommerce and Divi. WooCommerce and Divi are trademarks of their respective owners.', 'pexalvo-side-cart' ); ?></p>
        <?php
    }

    /** @param array<string, scalar> $settings */
    private static function empty_icon_preview( array $settings, bool $interactive = false ): void {
        $plugin = PEXALVO_Plugin::instance();
        $bg = $plugin->resolve_css_color( $settings['empty_icon_bg'], '#f5f5f5' );
        $color = $plugin->resolve_css_color( $settings['empty_icon_color'], '#111111' );
        $icons = array( 'cart', 'bag', 'basket' );
        $selected = in_array( $settings['launcher_icon'], $icons, true ) ? $settings['launcher_icon'] : 'cart';
        ?>
        <span class="pexalvo-preview__empty-icon" aria-hidden="true" style="background-color:<?php echo esc_attr( $bg ); ?>;color:<?php echo esc_attr( $color ); ?>">
            <?php foreach ( $interactive ? $icons : array( $selected ) as $icon ) : ?>
                <span data-empty-icon="<?php echo esc_attr( $icon ); ?>" <?php if ( $icon !== $selected ) : ?>hidden<?php endif; ?>>
                    <?php echo wp_kses( $plugin->launcher_icon( $icon ), PEXALVO_Plugin::ICON_MARKUP ); ?>
                </span>
            <?php endforeach; ?>
        </span>
        <?php
    }

    /**
     * Illustrative product only. Never load a shopper's cart or start a WooCommerce session here.
     *
     * @param array<string, scalar> $settings
     */
    private static function preview( array $settings ): void {
        $accent = PEXALVO_Plugin::instance()->resolve_css_color( $settings['accent_color'], '#111111' );
        $price = wc_price( 24 );
        ?>
        <section class="pexalvo-admin__panel pexalvo-preview">
            <div class="pexalvo-admin__heading">
                <h2><?php esc_html_e( 'Cart preview', 'pexalvo-side-cart' ); ?></h2>
                <div class="pexalvo-preview__switch" role="group" aria-label="<?php esc_attr_e( 'Example cart', 'pexalvo-side-cart' ); ?>" hidden>
                    <button type="button" aria-pressed="true" data-preview="filled"><?php esc_html_e( 'Filled', 'pexalvo-side-cart' ); ?></button>
                    <button type="button" aria-pressed="false" data-preview="empty"><?php esc_html_e( 'Empty', 'pexalvo-side-cart' ); ?></button>
                </div>
            </div>
            <div class="pexalvo-preview__stage">
                <div class="pexalvo-preview__cart" style="--pexalvo-sample-color:<?php echo esc_attr( $accent ); ?>">
                    <div class="pexalvo-preview__title">
                        <span class="pexalvo-preview__header-icon" aria-hidden="true"><?php echo wp_kses( PEXALVO_Plugin::instance()->launcher_icon( $settings['launcher_icon'] ), PEXALVO_Plugin::ICON_MARKUP ); ?></span>
                        <span><?php echo esc_html( (string) $settings['title'] ); ?></span>
                        <?php self::icon( 'close' ); ?>
                    </div>
                    <div data-sample="filled">
                        <div class="pexalvo-preview__product">
                            <span class="pexalvo-preview__image" aria-hidden="true">
                                <svg width="42" height="42" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round">
                                    <path d="M10 14h28l3 29H7z" fill="#fff9ee"/><path d="M17 20v-9a7 7 0 0 1 14 0v9" stroke-linecap="round"/>
                                    <path d="M24 36c-10-6-6-13 0-8 6-5 10 2 0 8Z" fill="currentColor" stroke="none"/>
                                </svg>
                            </span>
                            <span><strong><?php esc_html_e( 'Canvas tote', 'pexalvo-side-cart' ); ?></strong><small><?php esc_html_e( 'Quantity', 'pexalvo-side-cart' ); ?> 1</small></span>
                            <?php echo wp_kses_post( $price ); ?>
                        </div>
                        <?php if ( 'yes' === $settings['show_coupon'] && wc_coupons_enabled() ) : ?>
                            <div class="pexalvo-preview__coupon"><span><?php echo esc_html( (string) $settings['coupon_placeholder'] ); ?></span><b><?php echo esc_html( (string) $settings['coupon_button'] ); ?></b></div>
                        <?php endif; ?>
                        <div class="pexalvo-preview__total"><strong><?php echo esc_html( (string) $settings['total_label'] ); ?></strong><?php echo wp_kses_post( $price ); ?></div>
                        <div class="pexalvo-preview__action"><?php echo esc_html( (string) $settings['checkout_text'] ); ?></div>
                        <div class="pexalvo-preview__link"><?php echo esc_html( (string) $settings['view_cart_text'] ); ?></div>
                    </div>
                    <div data-sample="empty" hidden>
                        <?php self::empty_icon_preview( $settings ); ?>
                        <p><?php echo esc_html( (string) $settings['empty_text'] ); ?></p>
                        <div class="pexalvo-preview__action"><?php echo esc_html( (string) $settings['continue_text'] ); ?></div>
                    </div>
                </div>
            </div>
            <div class="pexalvo-preview__foot">
                <span><?php esc_html_e( 'Illustrative example', 'pexalvo-side-cart' ); ?></span>
                <a href="<?php echo esc_url( self::url( 'design' ) ); ?>"><?php esc_html_e( 'Edit design', 'pexalvo-side-cart' ); ?></a>
            </div>
        </section>
        <?php
    }

    /**
     * @param array{0:string, 1:string, 2?:array<string, mixed>} $field
     * @param array<string, scalar> $settings
     */
    private static function field( string $base_key, array $field, array $settings ): void {
        $devices = array( 'desktop' => $field[0] );
        ?>
        <fieldset class="pexalvo-settings-field" data-pexalvo-key="<?php echo esc_attr( $base_key ); ?>" data-pexalvo-type="<?php echo esc_attr( $field[1] ); ?>">
            <legend><label for="pexalvo-setting-<?php echo esc_attr( $base_key ); ?>"><?php echo esc_html( $field[0] ); ?></label></legend>
            <div class="pexalvo-settings-values">
            <?php foreach ( $devices as $device => $label ) :
                $key = self::responsive_key( $base_key, $device );
                $id = 'pexalvo-setting-' . $key;
                $value = (string) ( $settings[ $key ] ?? '' );
                $options = $field[2] ?? array();
                $global_color = 'color' === $field[1] && 0 === strpos( $value, '$variable(' );
                if ( 'font' === $field[1] ) { $value = (string) strtok( $value, '|' ); if ( 'Default' === $value ) $value = ''; }
            ?>
                <div class="pexalvo-settings-value">
                    <?php if ( 'toggle' === $field[1] ) : ?>
                        <input type="hidden" name="pexalvo_settings[<?php echo esc_attr( $key ); ?>]" value="no">
                        <label class="pexalvo-toggle"><input id="<?php echo esc_attr( $id ); ?>" type="checkbox" role="switch" name="pexalvo_settings[<?php echo esc_attr( $key ); ?>]" value="yes" <?php checked( 'yes', $value ); ?>><span aria-hidden="true"></span></label>
                    <?php elseif ( 'select' === $field[1] ) : ?>
                        <select id="<?php echo esc_attr( $id ); ?>" name="pexalvo_settings[<?php echo esc_attr( $key ); ?>]">
                            <?php foreach ( $options['options'] as $option => $text ) : ?><option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>><?php echo esc_html( $text ); ?></option><?php endforeach; ?>
                        </select>
                    <?php else : ?>
                        <input id="<?php echo esc_attr( $id ); ?>" name="pexalvo_settings[<?php echo esc_attr( $key ); ?>]" type="<?php echo 'number' === $field[1] ? 'number' : 'text'; ?>" value="<?php echo esc_attr( $global_color ? '' : $value ); ?>" class="<?php echo 'color' === $field[1] ? 'pexalvo-color-field' : 'regular-text'; ?>" <?php if ( $global_color ) : ?>placeholder="<?php esc_attr_e( 'Keep existing Divi color', 'pexalvo-side-cart' ); ?>"<?php elseif ( 'font' === $field[1] ) : ?>placeholder="<?php esc_attr_e( 'Default', 'pexalvo-side-cart' ); ?>"<?php endif; ?> <?php if ( 'number' === $field[1] ) : ?>min="<?php echo esc_attr( $options['min'] ?? 0 ); ?>" step="<?php echo esc_attr( $options['step'] ?? 1 ); ?>" <?php if ( isset( $options['max'] ) ) : ?>max="<?php echo esc_attr( $options['max'] ); ?>"<?php endif; ?><?php endif; ?>>
                        <?php if ( 'color' === $field[1] ) : ?><p class="description pexalvo-color-note" <?php if ( ! $global_color ) : ?>hidden<?php endif; ?>><?php esc_html_e( 'This color is linked to Divi. Leave empty to keep it, or enter a color to replace it.', 'pexalvo-side-cart' ); ?></p><label class="pexalvo-color-reset" <?php if ( ! $global_color ) : ?>hidden<?php endif; ?>><input type="checkbox" name="pexalvo_reset_color[<?php echo esc_attr( $key ); ?>]" value="1"> <?php esc_html_e( 'Use inherited/default color', 'pexalvo-side-cart' ); ?></label><?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            </div>
            <?php if ( 'font' === $field[1] ) : ?><p class="description"><?php esc_html_e( 'Leave this field empty to inherit the theme font, or enter the name of a font already loaded on your website. No font is downloaded by this editor.', 'pexalvo-side-cart' ); ?></p><?php endif; ?>
            <?php if ( 'gift_product_id' === $base_key ) : ?><p class="description"><?php esc_html_e( 'Use the ID of a published simple product. WooCommerce still checks its stock and availability.', 'pexalvo-side-cart' ); ?></p><?php endif; ?>
            <?php if ( 'shipping_remaining' === $base_key ) : ?><p class="description"><?php esc_html_e( 'Keep {amount} where the remaining amount should appear.', 'pexalvo-side-cart' ); ?></p><?php endif; ?>
            <?php if ( 'gift_enabled' === $base_key ) : ?><p class="description"><?php esc_html_e( 'The automatic gift works even when the side cart is disabled.', 'pexalvo-side-cart' ); ?></p><?php endif; ?>
            <?php if ( 'debug_enabled' === $base_key ) : ?><p class="description"><?php esc_html_e( 'Enable logging temporarily to troubleshoot cart updates.', 'pexalvo-side-cart' ); ?></p><?php endif; ?>
        </fieldset>
        <?php
    }
}
