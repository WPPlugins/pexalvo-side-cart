<?php
defined( 'ABSPATH' ) || exit;

/** WordPress editor for the same global options used by the optional Divi module. */
final class PEXALVO_Admin {
    public static function init() {
        add_action( 'admin_post_pexalvo_save_settings', array( __CLASS__, 'save' ) );
    }

    public static function tabs() {
        return array(
            'overview' => __( 'Overview', 'pexalvo-side-cart' ),
            'behavior' => __( 'Content', 'pexalvo-side-cart' ),
            'design'   => __( 'Design', 'pexalvo-side-cart' ),
            'texts'    => __( 'Texts and translations', 'pexalvo-side-cart' ),
        );
    }

    private static function tab( $value ) {
        $value = is_string( $value ) ? sanitize_key( $value ) : '';
        return array_key_exists( $value, self::tabs() ) ? $value : 'overview';
    }

    private static function url( $tab ) {
        return add_query_arg( array( 'page' => 'pexalvo-side-cart', 'tab' => self::tab( $tab ) ), admin_url( 'admin.php' ) );
    }

    /** Labels are literal gettext calls; responsive keys keep the existing schema. */
    public static function groups() {
        $icons = array( 'cart' => __( 'Cart', 'pexalvo-side-cart' ), 'bag' => __( 'Bag', 'pexalvo-side-cart' ), 'basket' => __( 'Basket', 'pexalvo-side-cart' ) );
        return array(
            'behavior' => array(
                array( 'title' => __( 'Content', 'pexalvo-side-cart' ), 'fields' => array(
                    'enabled' => array( __( 'Enable side cart', 'pexalvo-side-cart' ), 'toggle' ),
                    'auto_open' => array( __( 'Open after an AJAX add', 'pexalvo-side-cart' ), 'toggle' ),
                    'debug_enabled' => array( __( 'WooCommerce diagnostic log', 'pexalvo-side-cart' ), 'toggle' ),
                ) ),
                array( 'title' => __( 'Elements', 'pexalvo-side-cart' ), 'fields' => array(
                    'show_floating_button' => array( __( 'Show floating button', 'pexalvo-side-cart' ), 'toggle' ),
                    'show_coupon' => array( __( 'Show coupon field', 'pexalvo-side-cart' ), 'toggle' ),
                    'show_shipping_progress' => array( __( 'Show progress toward free shipping', 'pexalvo-side-cart' ), 'toggle' ),
                    'show_cross_sells' => array( __( 'Show cross-sells', 'pexalvo-side-cart' ), 'toggle' ),
                    'ajax_recommendations' => array( __( 'AJAX add for simple cross-sells', 'pexalvo-side-cart' ), 'toggle' ),
                    'cross_sell_limit' => array( __( 'Number of cross-sells', 'pexalvo-side-cart' ), 'number', array( 'min' => 0, 'max' => 12 ) ),
                    'cross_sell_autoplay' => array( __( 'Automatically rotate cross-sells', 'pexalvo-side-cart' ), 'toggle' ),
                ) ),
                array( 'title' => __( 'Automatic gift', 'pexalvo-side-cart' ), 'fields' => array(
                    'gift_enabled' => array( __( 'Enable automatic gift', 'pexalvo-side-cart' ), 'toggle' ),
                    'gift_product_id' => array( __( 'Gift product ID', 'pexalvo-side-cart' ), 'number', array( 'min' => 0 ) ),
                    'gift_threshold' => array( __( 'Gift threshold', 'pexalvo-side-cart' ), 'number', array( 'min' => 0, 'step' => '0.01' ) ),
                ) ),
            ),
            'design' => array(
                array( 'title' => __( 'Side cart', 'pexalvo-side-cart' ), 'fields' => array(
                    'position' => array( __( 'Cart position', 'pexalvo-side-cart' ), 'select', array( 'responsive' => true, 'options' => array( 'right' => __( 'Right', 'pexalvo-side-cart' ), 'left' => __( 'Left', 'pexalvo-side-cart' ) ) ) ),
                    'width' => array( __( 'Drawer width (px)', 'pexalvo-side-cart' ), 'number', array( 'min' => 300, 'max' => 700, 'responsive' => true ) ),
                    'accent_color' => array( __( 'Primary color', 'pexalvo-side-cart' ), 'color', array( 'responsive' => true ) ),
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
                    'floating_icon' => array( __( 'Icon', 'pexalvo-side-cart' ), 'select', array( 'responsive' => true, 'options' => $icons ) ),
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
            'texts' => array( array( 'title' => __( 'Texts and translations', 'pexalvo-side-cart' ), 'fields' => array(
                'title' => array( __( 'Cart title', 'pexalvo-side-cart' ), 'text' ),
                'checkout_text' => array( __( 'Checkout button', 'pexalvo-side-cart' ), 'text' ),
                'view_cart_text' => array( __( 'View cart button', 'pexalvo-side-cart' ), 'text' ),
                'empty_text' => array( __( 'Empty cart message', 'pexalvo-side-cart' ), 'text' ),
                'details_text' => array( __( 'Product details link', 'pexalvo-side-cart' ), 'text' ),
                'coupon_title' => array( __( 'Coupon title', 'pexalvo-side-cart' ), 'text' ),
                'coupon_placeholder' => array( __( 'Coupon field text', 'pexalvo-side-cart' ), 'text' ),
                'coupon_button' => array( __( 'Coupon button', 'pexalvo-side-cart' ), 'text' ),
                'recommendations_title' => array( __( 'Cross-sells title', 'pexalvo-side-cart' ), 'text' ),
                'recommendation_add' => array( __( 'Cross-sell add button', 'pexalvo-side-cart' ), 'text' ),
                'recommendation_options' => array( __( 'Cross-sell options button', 'pexalvo-side-cart' ), 'text' ),
                'shipping_label' => array( __( 'Shipping label', 'pexalvo-side-cart' ), 'text' ),
                'total_label' => array( __( 'Total label', 'pexalvo-side-cart' ), 'text' ),
                'discount_label' => array( __( 'Discount label', 'pexalvo-side-cart' ), 'text' ),
                'gift_label' => array( __( 'Gift label', 'pexalvo-side-cart' ), 'text' ),
                'free_label' => array( __( 'Free label', 'pexalvo-side-cart' ), 'text' ),
                'continue_text' => array( __( 'Continue shopping link', 'pexalvo-side-cart' ), 'text' ),
                'shipping_remaining' => array( __( 'Free shipping remaining message', 'pexalvo-side-cart' ), 'text' ),
                'shipping_unlocked' => array( __( 'Free shipping unlocked message', 'pexalvo-side-cart' ), 'text' ),
            ) ) ),
        );
    }

    public static function responsive_key( $key, $device ) {
        if ( 'desktop' === $device ) return $key;
        return 'launcher_font_desktop' === $key ? 'launcher_font_' . $device : $key . '_' . $device;
    }

    /** Only submit keys belonging to the current tab; keep all other options intact. */
    public static function prepare_input( $input, $tab, $reset_colors = array() ) {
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
                    $value = sanitize_text_field( $input[ $key ] );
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

    public static function save() {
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

    public static function enqueue() {
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'pexalvo-admin', PEXALVO_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), PEXALVO_VERSION, true );
        wp_enqueue_script( 'pexalvo-admin-settings-sync', PEXALVO_URL . 'assets/js/admin-settings-sync.js', array( 'pexalvo-admin' ), PEXALVO_VERSION, true );
        wp_add_inline_script( 'pexalvo-admin-settings-sync', 'window.PEXALVO_ADMIN = ' . wp_json_encode( array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'pexalvo_divi_settings' ),
            'keepDiviColor' => __( 'Keep existing Divi color', 'pexalvo-side-cart' ),
        ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
    }

    public static function render() {
        $tab = self::tab( isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
        $settings = PEXALVO_Plugin::instance()->settings();
        $notice_key = 'pexalvo_settings_notice_' . get_current_user_id();
        $notice = get_transient( $notice_key );
        if ( $notice ) {
            delete_transient( $notice_key );
            add_settings_error( 'pexalvo_settings', 'pexalvo_saved', 'success' === $notice ? __( 'Settings saved.', 'pexalvo-side-cart' ) : __( 'Unable to save settings.', 'pexalvo-side-cart' ), 'success' === $notice ? 'success' : 'error' );
        }
        ?>
        <div class="wrap pexalvo-admin">
            <hr class="wp-header-end">
            <?php settings_errors( 'pexalvo_settings' ); ?>
            <div class="pexalvo-admin__hero">
                <div class="pexalvo-admin__hero-copy">
                    <div class="pexalvo-admin__title-group"><h1><?php esc_html_e( 'Pexalvo Side Cart', 'pexalvo-side-cart' ); ?></h1><span class="pexalvo-version">v<?php echo esc_html( PEXALVO_VERSION ); ?></span></div>
                    <p><?php esc_html_e( 'Configure your WooCommerce cart here or in the optional Divi 5 module.', 'pexalvo-side-cart' ); ?></p>
                </div>
                <div class="pexalvo-admin__hero-brand"><img class="pexalvo-admin__brand-logo" src="<?php echo esc_url( PEXALVO_URL . 'assets/images/pexalvo-logo.jpg' ); ?>" alt="<?php esc_attr_e( 'Pexalvo', 'pexalvo-side-cart' ); ?>"></div>
            </div>
            <nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Plugin settings', 'pexalvo-side-cart' ); ?>">
                <?php foreach ( self::tabs() as $key => $label ) : ?>
                    <a class="nav-tab<?php echo $tab === $key ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( self::url( $key ) ); ?>" <?php if ( $tab === $key ) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html( $label ); ?></a>
                <?php endforeach; ?>
            </nav>
            <?php if ( 'overview' === $tab ) : self::overview( $settings ); else : ?>
                <form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="pexalvo-settings-form">
                    <input type="hidden" name="action" value="pexalvo_save_settings">
                    <input type="hidden" name="pexalvo_tab" value="<?php echo esc_attr( $tab ); ?>">
                    <?php wp_nonce_field( 'pexalvo_save_settings' ); ?>
                    <p class="pexalvo-admin__help"><?php esc_html_e( 'These global settings are shared with Divi. Saving this tab preserves the other tabs.', 'pexalvo-side-cart' ); ?></p>
                    <?php if ( 'design' === $tab ) : ?><p class="pexalvo-admin__help"><?php esc_html_e( 'These styles apply to all screen sizes. Existing responsive overrides set in Divi are preserved.', 'pexalvo-side-cart' ); ?></p><?php endif; ?>
                    <?php if ( 'texts' === $tab ) : ?><p class="pexalvo-admin__help"><?php esc_html_e( 'Default texts follow the WordPress language. Your custom texts stay unchanged when the language changes. Keep {amount} in the free-shipping remaining message.', 'pexalvo-side-cart' ); ?></p><?php endif; ?>
                    <?php if ( 'behavior' === $tab ) : ?>
                        <div class="pexalvo-admin__panel pexalvo-settings-group pexalvo-settings-list">
                            <?php foreach ( self::groups()[ $tab ] as $group ) : ?>
                                <?php foreach ( $group['fields'] as $key => $field ) : self::field( $key, $field, $settings ); endforeach; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php else : foreach ( self::groups()[ $tab ] as $index => $group ) : ?>
                        <details class="pexalvo-admin__panel pexalvo-settings-group" <?php if ( 0 === $index || 'design' !== $tab ) : ?>open<?php endif; ?>>
                            <summary><?php echo esc_html( $group['title'] ); ?></summary>
                            <?php foreach ( $group['fields'] as $key => $field ) : self::field( $key, $field, $settings ); endforeach; ?>
                        </details>
                    <?php endforeach; endif; ?>
                    <div class="pexalvo-settings-save"><?php submit_button( __( 'Save changes', 'pexalvo-side-cart' ), 'primary', 'submit', false ); ?></div>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }

    private static function overview( $settings ) {
        ?>
        <div class="pexalvo-admin__panel pexalvo-dashboard">
            <div class="pexalvo-dashboard__notice"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span><div>
                <h2><?php esc_html_e( 'One cart, shared settings', 'pexalvo-side-cart' ); ?></h2>
                <p><?php esc_html_e( 'Divi is optional. Configure every cart setting from the tabs above. If you use Divi 5, its native module continues to edit the same settings.', 'pexalvo-side-cart' ); ?></p>
            </div></div>
            <div class="pexalvo-dashboard__grid">
                <section class="pexalvo-dashboard__card"><h2><?php esc_html_e( 'Content', 'pexalvo-side-cart' ); ?></h2><p><?php esc_html_e( 'Cart behavior, coupons, free shipping, gifts, cross-sells and translations.', 'pexalvo-side-cart' ); ?></p><p><a class="button" href="<?php echo esc_url( self::url( 'behavior' ) ); ?>"><?php esc_html_e( 'Edit settings', 'pexalvo-side-cart' ); ?></a></p></section>
                <section class="pexalvo-dashboard__card"><h2><?php esc_html_e( 'Design', 'pexalvo-side-cart' ); ?></h2><p><?php esc_html_e( 'Drawer, launcher, counter, floating button, colors and responsive settings.', 'pexalvo-side-cart' ); ?></p><p><a class="button" href="<?php echo esc_url( self::url( 'design' ) ); ?>"><?php esc_html_e( 'Edit settings', 'pexalvo-side-cart' ); ?></a></p></section>
                <section class="pexalvo-dashboard__card"><h2><?php esc_html_e( 'Status', 'pexalvo-side-cart' ); ?></h2><p><?php echo 'yes' === $settings['enabled'] ? esc_html__( 'The side cart is enabled.', 'pexalvo-side-cart' ) : esc_html__( 'The side cart is disabled. Enable it in the Content tab.', 'pexalvo-side-cart' ); ?></p></section>
            </div>
            <div class="pexalvo-dashboard__steps"><h2><?php esc_html_e( 'Open the cart anywhere', 'pexalvo-side-cart' ); ?></h2><p><?php esc_html_e( 'Use the floating button, add the cart to Appearance > Menus, or insert this shortcode:', 'pexalvo-side-cart' ); ?> <code>[pexalvosidecart]</code></p><p><?php esc_html_e( 'With Divi 5, you can also use the existing Pexalvo Side Cart module and its native responsive controls.', 'pexalvo-side-cart' ); ?></p></div>
            <p class="pexalvo-dashboard__trademark"><?php esc_html_e( 'Pexalvo Side Cart is an independent pixelmedias.ca product designed to work with WooCommerce and Divi. WooCommerce and Divi are trademarks of their respective owners.', 'pexalvo-side-cart' ); ?></p>
        </div>
        <?php
    }

    private static function field( $base_key, $field, $settings ) {
        $devices = array( 'desktop' => $field[0] );
        ?>
        <fieldset class="pexalvo-settings-field" data-pexalvo-key="<?php echo esc_attr( $base_key ); ?>" data-pexalvo-type="<?php echo esc_attr( $field[1] ); ?>">
            <legend><?php echo esc_html( $field[0] ); ?></legend>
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
                    <label for="<?php echo esc_attr( $id ); ?>" class="screen-reader-text"><?php echo esc_html( $label ); ?></label>
                    <?php if ( 'toggle' === $field[1] ) : ?>
                        <input type="hidden" name="pexalvo_settings[<?php echo esc_attr( $key ); ?>]" value="no">
                        <label class="pexalvo-toggle"><input id="<?php echo esc_attr( $id ); ?>" type="checkbox" name="pexalvo_settings[<?php echo esc_attr( $key ); ?>]" value="yes" <?php checked( 'yes', $value ); ?>><span aria-hidden="true"></span></label>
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
        </fieldset>
        <?php
    }
}
