<?php
use Automattic\WooCommerce\Proxies\ActionsProxy;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PEXALVO_Plugin {
    public const ICON_MARKUP = array(
        'span' => array( 'class' => true ),
        'svg'  => array( 'viewbox' => true, 'aria-hidden' => true ),
        'path' => array( 'd' => true ),
    );

    private const RESPONSIVE_DEVICES = array(
        'desktop' => 'desktop',
        'tabletWide' => 'tablet-wide',
        'tablet' => 'tablet',
        'phoneWide' => 'phone-wide',
        'phone' => 'mobile',
        'widescreen' => 'widescreen',
        'ultraWide' => 'ultra-wide',
    );

    private static ?self $instance = null;
    private string $option_key = 'pexalvo_settings';
    private bool $syncing_gift = false;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->maybe_upgrade();
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'wp_footer', array( $this, 'render_cart' ), 40 );
        add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'cart_fragments' ) );
        add_action( 'woocommerce_add_to_cart', array( $this, 'remember_classic_add' ), 10, 6 );
        add_shortcode( 'pexalvosidecart', array( $this, 'launcher_shortcode' ) );
        add_action( 'admin_head-nav-menus.php', array( $this, 'register_nav_menu_meta_box' ) );
        add_filter( 'walker_nav_menu_start_el', array( $this, 'render_nav_menu_launcher' ), 10, 4 );

        add_action( 'wp_ajax_pexalvo_refresh', array( $this, 'ajax_refresh' ) );
        add_action( 'wp_ajax_nopriv_pexalvo_refresh', array( $this, 'ajax_refresh' ) );
        add_action( 'wp_ajax_pexalvo_update_qty', array( $this, 'ajax_update_qty' ) );
        add_action( 'wp_ajax_nopriv_pexalvo_update_qty', array( $this, 'ajax_update_qty' ) );
        add_action( 'wp_ajax_pexalvo_remove_item', array( $this, 'ajax_remove_item' ) );
        add_action( 'wp_ajax_nopriv_pexalvo_remove_item', array( $this, 'ajax_remove_item' ) );
        add_action( 'wp_ajax_pexalvo_apply_coupon', array( $this, 'ajax_apply_coupon' ) );
        add_action( 'wp_ajax_nopriv_pexalvo_apply_coupon', array( $this, 'ajax_apply_coupon' ) );
        add_action( 'wp_ajax_pexalvo_remove_coupon', array( $this, 'ajax_remove_coupon' ) );
        add_action( 'wp_ajax_nopriv_pexalvo_remove_coupon', array( $this, 'ajax_remove_coupon' ) );
        add_action( 'wp_ajax_pexalvo_add_recommendation', array( $this, 'ajax_add_recommendation' ) );
        add_action( 'wp_ajax_nopriv_pexalvo_add_recommendation', array( $this, 'ajax_add_recommendation' ) );
        add_action( 'wp_ajax_pexalvo_select_shipping', array( $this, 'ajax_select_shipping' ) );
        add_action( 'wp_ajax_nopriv_pexalvo_select_shipping', array( $this, 'ajax_select_shipping' ) );

        // Frontend cart requests avoid loading the WordPress administration.
        // Keep the existing admin-ajax handlers for cached pages and integrations.
        foreach ( array( 'refresh', 'update_qty', 'remove_item', 'apply_coupon', 'remove_coupon', 'add_recommendation', 'select_shipping' ) as $cart_action ) {
            add_action( 'wc_ajax_pexalvo_' . $cart_action, array( $this, 'ajax_' . $cart_action ) );
        }

        add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'restore_extension_discounts' ), 19 );
        add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'sync_gift' ), 20 );
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'sync_gift' ), 5 );
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'price_gift' ), 10 );

        add_action( 'admin_menu', array( $this, 'admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
        add_action( 'admin_init', array( $this, 'add_privacy_policy_content' ) );
    }

    // Only seed style fields. Texts must keep following the current WordPress locale.
    private const INSTALL_STYLE = array(
        'position'                  => 'left',
        'width'                     => '480',
        'accent_color'              => '#6432bd',
        'launcher_background'       => 'rgba(255, 255, 255, 0)',
        'launcher_hover'            => 'rgba(255, 255, 255, 0)',
        'launcher_foreground'       => '#031f50',
        'launcher_icon'             => 'bag',
        'launcher_width'            => '96',
        'launcher_height'           => '95',
        'launcher_font_desktop'     => '16',
        'launcher_badge_bg'         => '#ffde83',
        'launcher_badge_text'       => '#000000',
        'floating_background'       => '#6432bd',
        'floating_hover'            => '#5112bc',
        'floating_foreground'       => '#ffffff',
        'floating_badge_bg'         => '#ffde83',
        'floating_badge_text'       => '#000000',
        'floating_icon_size'        => '42',
        'floating_size'             => '74',
        'cross_sell_animation'      => 'no',
        'cross_border_color'        => '#6432bd',
        'cross_dot_color'           => '#957abc',
        'cross_dot_active_color'    => '#6432bd',
        'coupon_notice_font'        => 'Default',
        'coupon_notice_font_size'   => '14',
    );

    private function maybe_upgrade(): void {
        $version = get_option( 'pexalvo_version' );
        if ( PEXALVO_VERSION === $version ) {
            return;
        }

        // An earlier installation can have a version but no saved settings.
        // add_option also protects imported or partially configured sites.
        if ( false === $version
            && ! add_option( $this->option_key, self::INSTALL_STYLE )
            && false === get_option( $this->option_key ) ) {
            // Retry on the next request if the initial write failed.
            return;
        }
        update_option( 'pexalvo_version', PEXALVO_VERSION );
    }

    /**
     * Optional integrations differ across the supported WooCommerce and Divi releases.
     *
     * @param object|class-string $provider
     */
    private static function has_method( $provider, string $method ): bool {
        return is_callable( array( $provider, $method ) );
    }

    /** @param scalar $value */
    private function sanitize_color_setting( $value, bool $allow_variable = true ): string {
        $value = trim( (string) $value );
        if ( preg_match( '/^[0-9a-f]{3,8}$/i', $value ) ) $value = '#' . $value;
        if ( preg_match( '/^#[0-9a-f]{4}$|^#[0-9a-f]{8}$/i', $value ) ) return $value;
        $hex = sanitize_hex_color( $value );
        if ( $hex ) return $hex;
        if ( 'transparent' === strtolower( $value ) ) return 'transparent';

        if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*(0|1|0?\.\d+))?\s*\)$/i', $value, $matches ) ) {
            if ( (int) $matches[1] > 255 || (int) $matches[2] > 255 || (int) $matches[3] > 255 ) return '';
            if ( isset( $matches[4] ) && (float) $matches[4] > 1 ) return '';
            return $value;
        }

        // Divi's official resolver uses relative HSL for global-color filters
        // and opacity. Accept only its numeric grammar and a validated base.
        $number = '\d+(?:\.\d+)?(?:e[+-]?\d+)?';
        $saturation = '(?:calc\(s [+-] ' . $number . '\)|max\(0, calc\(s [+-] ' . $number . '\)\))';
        if ( strlen( $value ) <= 4096 && preg_match( '/^hsl\(from (.+) calc\(h [+-] ' . $number . '\) ' . $saturation . ' calc\(l [+-] ' . $number . '\)(?: \/ (?:0|1|0?\.\d+))?\)$/i', $value, $matches )
            && $this->sanitize_color_setting( $matches[1], false ) ) {
            return $value;
        }

        // Preserve Divi references in settings, but never emit an opaque reference as CSS.
        if ( $allow_variable && strlen( $value ) <= 4096
            && 0 === strpos( $value, '$variable(' )
            && ')$' === substr( $value, -2 )
            && ! preg_match( '/[\x00-\x1F\x7F]/', $value ) ) {
            return $value;
        }

        return '';
    }

    /**
     * @param scalar $value
     * @param scalar $fallback
     */
    public function resolve_css_color( $value, $fallback ): string {
        $value = (string) $value;
        $global_data_class = '\\ET\\Builder\\Packages\\GlobalData\\GlobalData';
        if ( self::has_method( $global_data_class, 'resolve_global_color_variable' ) ) {
            $value = (string) $global_data_class::resolve_global_color_variable( $value );
        }
        // Divi may be absent or return the original, unresolved token. Only a
        // concrete color is safe at this output boundary, including the fallback.
        return $this->sanitize_color_setting( $value, false ) ?: $this->sanitize_color_setting( $fallback, false );
    }

    /** @return array<string, string> */
    public function canonical_text_defaults(): array {
        return array(
            'title'                  => 'Your Cart',
            'checkout_text'          => 'Proceed to checkout',
            'view_cart_text'         => 'View cart',
            'empty_text'             => 'Your cart is currently empty.',
            'details_text'           => 'Details',
            'coupon_title'           => 'Got a discount code?',
            'coupon_placeholder'     => 'Enter discount code',
            'coupon_button'          => 'Apply',
            'recommendations_title'  => 'You may also like',
            'recommendation_add'     => 'Add',
            'recommendation_options' => 'Select options',
            'shipping_label'         => 'Shipping',
            'total_label'            => 'Total',
            'discount_label'         => 'Discount',
            'gift_label'             => 'Free gift',
            'free_label'             => 'Free',
            'continue_text'          => 'Continue shopping',
            'shipping_remaining'     => 'You are {amount} away from free shipping.',
            'shipping_unlocked'      => 'You unlocked free shipping!',
        );
    }

    /** @return array<string, string> */
    public function localized_text_defaults(): array {
        return array(
            'title'                  => __( 'Your Cart', 'pexalvo-side-cart' ),
            'checkout_text'          => __( 'Proceed to checkout', 'pexalvo-side-cart' ),
            'view_cart_text'         => __( 'View cart', 'pexalvo-side-cart' ),
            'empty_text'             => __( 'Your cart is currently empty.', 'pexalvo-side-cart' ),
            'details_text'           => __( 'Details', 'pexalvo-side-cart' ),
            'coupon_title'           => __( 'Got a discount code?', 'pexalvo-side-cart' ),
            'coupon_placeholder'     => __( 'Enter discount code', 'pexalvo-side-cart' ),
            'coupon_button'          => __( 'Apply', 'pexalvo-side-cart' ),
            'recommendations_title'  => __( 'You may also like', 'pexalvo-side-cart' ),
            'recommendation_add'     => __( 'Add', 'pexalvo-side-cart' ),
            'recommendation_options' => __( 'Select options', 'pexalvo-side-cart' ),
            'shipping_label'         => __( 'Shipping', 'pexalvo-side-cart' ),
            'total_label'            => __( 'Total', 'pexalvo-side-cart' ),
            'discount_label'         => __( 'Discount', 'pexalvo-side-cart' ),
            'gift_label'             => __( 'Free gift', 'pexalvo-side-cart' ),
            'free_label'             => __( 'Free', 'pexalvo-side-cart' ),
            'continue_text'          => __( 'Continue shopping', 'pexalvo-side-cart' ),
            'shipping_remaining'     => __( 'You are {amount} away from free shipping.', 'pexalvo-side-cart' ),
            'shipping_unlocked'      => __( 'You unlocked free shipping!', 'pexalvo-side-cart' ),
        );
    }

    /** @return array<string, string> */
    private function legacy_french_text_defaults(): array {
        return array(
            'title'                  => 'Votre panier',
            'checkout_text'          => 'Passer à la caisse',
            'view_cart_text'         => 'Voir le panier',
            'empty_text'             => 'Votre panier est actuellement vide.',
            'details_text'           => 'Voir les détails',
            'coupon_title'           => 'Vous avez un code promo ?',
            'coupon_placeholder'     => 'Saisir le code promo',
            'coupon_button'          => 'Appliquer',
            'recommendations_title'  => 'Vous aimerez peut-être aussi ces articles',
            'recommendation_add'     => 'Ajouter',
            'recommendation_options' => 'Choisir les options',
            'shipping_label'         => 'Livraison',
            'total_label'            => 'Total',
            'discount_label'         => 'Réduction',
            'gift_label'             => 'Cadeau gratuit',
            'free_label'             => 'Gratuit',
            'continue_text'          => 'Continuer mes achats',
            'shipping_remaining'     => 'Plus que {amount} avant la livraison gratuite.',
            'shipping_unlocked'      => 'Vous avez débloqué la livraison gratuite !',
        );
    }

    /** @param scalar $value */
    private function is_default_text_value( string $key, $value, bool $include_localized = false ): bool {
        $canonical = $this->canonical_text_defaults();
        $legacy_french = $this->legacy_french_text_defaults();
        $known = array_filter(
            array(
                isset( $canonical[ $key ] ) ? $canonical[ $key ] : null,
                isset( $legacy_french[ $key ] ) ? $legacy_french[ $key ] : null,
            ),
            static function( $candidate ) { return null !== $candidate; }
        );
        if ( $include_localized ) {
            $localized = $this->localized_text_defaults();
            if ( isset( $localized[ $key ] ) ) {
                $known[] = $localized[ $key ];
            }
        }
        return in_array( (string) $value, $known, true );
    }

    /**
     * Fallbacks for missing option keys, including sites that never saved a style.
     * Keep these stable on upgrades. New sites receive INSTALL_STYLE at startup.
     *
     * @return array<string, string>
     */
    public function defaults(): array {
        return array_merge( array(
            'enabled'                => 'yes',
            'auto_open'              => 'yes',
            'show_floating_button'   => 'yes',
            'show_coupon'            => 'yes',
            'show_shipping_progress' => 'yes',
            'shipping_threshold'     => '100',
            'show_cross_sells'       => 'yes',
            'cross_sell_limit'       => '3',
            'ajax_recommendations'   => 'yes',
            'cross_sell_animation'   => 'no',
            'cross_sell_autoplay'    => 'no',
            'gift_enabled'           => 'no',
            'gift_product_id'        => '0',
            'gift_threshold'         => '100',
            'debug_enabled'          => 'no',
            'position'               => 'right',
            'position_tablet'        => '',
            'position_mobile'        => '',
            'width'                  => '620',
            'accent_color'           => '#111111',
            'empty_icon_bg'          => '#f5f5f5',
            'empty_icon_color'       => '#111111',
            'empty_icon_bg_tablet'   => '',
            'empty_icon_bg_mobile'   => '',
            'empty_icon_color_tablet' => '',
            'empty_icon_color_mobile' => '',
            'launcher_background'    => '#e50914',
            'launcher_hover'         => '#c90812',
            'launcher_foreground'    => '#ffffff',
            'launcher_badge_bg'      => '#ffffff',
            'launcher_badge_text'    => '#e50914',
            'launcher_icon'          => 'cart',
            'launcher_icon_tablet'   => '',
            'launcher_icon_mobile'   => '',
            'launcher_width'         => '158',
            'launcher_height'        => '95',
            'launcher_width_tablet'  => '',
            'launcher_height_tablet' => '',
            'launcher_width_mobile'  => '',
            'launcher_height_mobile' => '',
            'launcher_font_desktop'  => '16',
            'launcher_font_tablet'   => '',
            'launcher_font_mobile'   => '',
            'floating_background'    => '#000000',
            'floating_hover'         => '#1a1a1a',
            'floating_foreground'    => '#ffffff',
            'floating_badge_bg'      => '#e51b2a',
            'floating_badge_text'    => '#ffffff',
            'floating_icon_size'     => '25',
            'floating_icon_size_tablet' => '',
            'floating_icon_size_mobile' => '',
            'floating_size'          => '74',
            'cross_border_color'     => '#7652ff',
            'cross_dot_color'        => '#a995ff',
            'cross_dot_active_color' => '#7652ff',
            'coupon_notice_success_bg'   => '#effaf2',
            'coupon_notice_success_text' => '#166534',
            'coupon_notice_error_bg'     => '#fff0f0',
            'coupon_notice_error_text'   => '#991b1b',
            'coupon_notice_font'         => 'Default',
            'coupon_notice_font_size'    => '16',
            'width_tablet'                     => '',
            'width_mobile'                     => '',
            'accent_color_tablet'              => '',
            'accent_color_mobile'              => '',
            'launcher_background_tablet'       => '',
            'launcher_background_mobile'       => '',
            'launcher_hover_tablet'            => '',
            'launcher_hover_mobile'            => '',
            'launcher_foreground_tablet'       => '',
            'launcher_foreground_mobile'       => '',
            'launcher_badge_bg_tablet'         => '',
            'launcher_badge_bg_mobile'         => '',
            'launcher_badge_text_tablet'       => '',
            'launcher_badge_text_mobile'       => '',
            'floating_background_tablet'       => '',
            'floating_background_mobile'       => '',
            'floating_hover_tablet'            => '',
            'floating_hover_mobile'            => '',
            'floating_foreground_tablet'       => '',
            'floating_foreground_mobile'       => '',
            'floating_badge_bg_tablet'         => '',
            'floating_badge_bg_mobile'         => '',
            'floating_badge_text_tablet'       => '',
            'floating_badge_text_mobile'       => '',
            'floating_size_tablet'             => '',
            'floating_size_mobile'             => '',
            'cross_border_color_tablet'        => '',
            'cross_border_color_mobile'        => '',
            'cross_dot_color_tablet'           => '',
            'cross_dot_color_mobile'           => '',
            'cross_dot_active_color_tablet'    => '',
            'cross_dot_active_color_mobile'    => '',
            'coupon_notice_success_bg_tablet'   => '',
            'coupon_notice_success_bg_mobile'   => '',
            'coupon_notice_success_text_tablet' => '',
            'coupon_notice_success_text_mobile' => '',
            'coupon_notice_error_bg_tablet'     => '',
            'coupon_notice_error_bg_mobile'     => '',
            'coupon_notice_error_text_tablet'   => '',
            'coupon_notice_error_text_mobile'   => '',
            'coupon_notice_font_size_tablet'    => '',
            'coupon_notice_font_size_mobile'    => '',
        ), $this->canonical_text_defaults() );
    }

    /** @return array<string, scalar> */
    public function settings(): array {
        $saved = (array) get_option( $this->option_key, array() );
        $defaults = array_merge( $this->defaults(), $this->localized_text_defaults() );
        return wp_parse_args( $saved, $defaults );
    }

    /** @return array<string, string> */
    private function responsive_media_queries(): array {
        $divi_breakpoint = '\ET\Builder\Framework\Breakpoint\Breakpoint';
        if ( ! self::has_method( 'PEXALVO_Divi5', 'is_divi5_active' ) || ! PEXALVO_Divi5::is_divi5_active() || ! self::has_method( $divi_breakpoint, 'get_enabled_breakpoints' ) ) {
            return array( 'tablet' => '(max-width:980px)', 'phone' => '(max-width:767px)' );
        }

        $active = array_column( $divi_breakpoint::get_enabled_breakpoints(), null, 'name' );
        $queries = array();
        foreach ( array_keys( self::RESPONSIVE_DEVICES ) as $device ) {
            $is_wider = 'widescreen' === $device || 'ultraWide' === $device;
            $dimension = $is_wider ? 'minWidth' : 'maxWidth';
            $width = $active[ $device ][ $dimension ]['value'] ?? '';
            if ( is_string( $width ) && preg_match( '/\A[0-9]+px\z/', $width ) ) {
                $queries[ $device ] = '(' . ( $is_wider ? 'min-width:' : 'max-width:' ) . $width . ')';
            }
        }
        return $queries;
    }

    private static function responsive_setting_key( string $key, string $device ): string {
        if ( 'desktop' === $device ) {
            return $key;
        }
        $base = 'launcher_font_desktop' === $key ? 'launcher_font' : $key;
        return $base . '_' . str_replace( '-', '_', self::RESPONSIVE_DEVICES[ $device ] );
    }

    /** @return list<string> */
    private static function responsive_override_keys( string $key ): array {
        return array_map(
            static function ( $device ) use ( $key ) {
                return self::responsive_setting_key( $key, $device );
            },
            array_slice( array_keys( self::RESPONSIVE_DEVICES ), 1 )
        );
    }

    /**
     * @param array<string, scalar> $settings
     * @param array<string, string> $queries
     */
    private function responsive_value( array $settings, string $key, string $device, array $queries ): string|int|float|bool {
        $cascade = in_array( $device, array( 'widescreen', 'ultraWide' ), true )
            ? array( 'ultraWide', 'widescreen' )
            : array( 'phone', 'phoneWide', 'tablet', 'tabletWide' );
        $start = array_search( $device, $cascade, true );
        if ( false !== $start ) {
            foreach ( array_slice( $cascade, $start ) as $candidate ) {
                $responsive_key = self::responsive_setting_key( $key, $candidate );
                if ( isset( $queries[ $candidate ], $settings[ $responsive_key ] ) && '' !== (string) $settings[ $responsive_key ] ) {
                    return $settings[ $responsive_key ];
                }
            }
        }
        return $settings[ $key ] ?? '';
    }

    /** @param scalar $position */
    private function position_variables( $position, string $device ): string {
        $left = 'left' === $position;
        $inset = 'phone' === $device ? '14px' : '22px';
        return '--pexalvo-drawer-left:' . ( $left ? '0' : 'auto' ) . ';'
            . '--pexalvo-drawer-right:' . ( $left ? 'auto' : '0' ) . ';'
            . '--pexalvo-drawer-closed-shift:' . ( $left ? '-105%' : '105%' ) . ';'
            . '--pexalvo-floating-left:' . ( $left ? $inset : 'auto' ) . ';'
            . '--pexalvo-floating-right:' . ( $left ? 'auto' : $inset ) . ';';
    }

    public function enqueue_assets(): void {
        $settings = $this->settings();
        if ( 'yes' !== $settings['enabled'] ) {
            return;
        }

        wp_enqueue_style( 'pexalvo-frontend', PEXALVO_URL . 'assets/css/frontend.css', array(), PEXALVO_VERSION );
        wp_enqueue_script( 'pexalvo-cart-sync', PEXALVO_URL . 'assets/js/cart-sync.js', array(), PEXALVO_VERSION, true );
        wp_enqueue_script( 'pexalvo-blocks-adapter', PEXALVO_URL . 'assets/js/blocks-cart-adapter.js', array(), PEXALVO_VERSION, true );
        $frontend_dependencies = array( 'jquery', 'pexalvo-blocks-adapter', 'pexalvo-cart-sync' );
        if ( 'yes' === $settings['show_cross_sells'] && absint( $settings['cross_sell_limit'] ) > 0 ) {
            wp_register_script( 'pexalvo-cross-sells', PEXALVO_URL . 'assets/js/cross-sells.js', array(), PEXALVO_VERSION, true );
            $frontend_dependencies[] = 'pexalvo-cross-sells';
        }
        wp_enqueue_script( 'pexalvo-frontend', PEXALVO_URL . 'assets/js/frontend.js', $frontend_dependencies, PEXALVO_VERSION, true );

        $cart_ajax_urls = array();
        foreach ( array( 'refresh', 'update_qty', 'remove_item', 'apply_coupon', 'remove_coupon', 'add_recommendation', 'select_shipping' ) as $cart_action ) {
            $cart_ajax_urls[ 'pexalvo_' . $cart_action ] = WC_AJAX::get_endpoint( 'pexalvo_' . $cart_action );
        }

        wp_localize_script( 'pexalvo-frontend', 'PEXALVO', array(
            'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
            'cartAjaxUrls' => apply_filters( 'pexalvo_cart_endpoints', $cart_ajax_urls ),
            'fragmentsUrl' => WC_AJAX::get_endpoint( 'get_refreshed_fragments' ),
            'crossSellsUrl' => esc_url_raw( add_query_arg( 'ver', PEXALVO_VERSION, PEXALVO_URL . 'assets/js/cross-sells.js' ) ),
            'nonce'        => wp_create_nonce( 'pexalvo_cart_action' ),
            'autoOpen'     => 'yes' === $settings['auto_open'],
            'currency'     => get_woocommerce_currency(),
            'i18n'         => array(
                'error'           => __( 'Something went wrong. Please try again.', 'pexalvo-side-cart' ),
                'working'         => __( 'Updating…', 'pexalvo-side-cart' ),
                'networkError'    => __( 'Network error. Check your connection and try again.', 'pexalvo-side-cart' ),
                'sessionExpired'  => __( 'Your cart session has expired. Reload the page and try again.', 'pexalvo-side-cart' ),
                'cartUnavailable' => __( 'The cart session is unavailable. Reload the page and try again.', 'pexalvo-side-cart' ),
                'cartUpdated'     => __( 'Cart updated.', 'pexalvo-side-cart' ),
            ),
        ) );

        $width = max( 300, min( 700, absint( $settings['width'] ) ) );
        $accent = $this->resolve_css_color( $settings['accent_color'], '#111111' );
        $empty_icon_bg = $this->resolve_css_color( $settings['empty_icon_bg'], '#f5f5f5' );
        $empty_icon_color = $this->resolve_css_color( $settings['empty_icon_color'], '#111111' );
        $responsive_queries = $this->responsive_media_queries();
        $responsive_value = function ( $key, $device ) use ( $settings, $responsive_queries ) {
            return $this->responsive_value( $settings, $key, $device, $responsive_queries );
        };
        $responsive_color = function ( $key, $device, $fallback ) use ( $responsive_value ) {
            return $this->resolve_css_color( $responsive_value( $key, $device ), $fallback );
        };
        $responsive_number = static function ( $key, $device, $minimum, $maximum ) use ( $responsive_value ) {
            return max( $minimum, min( $maximum, absint( $responsive_value( $key, $device ) ) ) );
        };
        $launcher_bg = $this->resolve_css_color( $settings['launcher_background'], '#e50914' );
        $launcher_hover = $this->resolve_css_color( $settings['launcher_hover'], '#c90812' );
        $launcher_fg = $this->resolve_css_color( $settings['launcher_foreground'], '#ffffff' );
        $badge_bg = $this->resolve_css_color( $settings['launcher_badge_bg'], '#ffffff' );
        $badge_text = $this->resolve_css_color( $settings['launcher_badge_text'], '#e50914' );
        $launcher_width = max( 44, min( 320, absint( $settings['launcher_width'] ) ) );
        $launcher_height = max( 36, min( 180, absint( $settings['launcher_height'] ) ) );
        $launcher_font_desktop = max( 8, min( 72, absint( $settings['launcher_font_desktop'] ) ) );
        $floating_bg = $this->resolve_css_color( $settings['floating_background'], '#000000' );
        $floating_hover = $this->resolve_css_color( $settings['floating_hover'], '#1a1a1a' );
        $floating_fg = $this->resolve_css_color( $settings['floating_foreground'], '#ffffff' );
        $floating_badge_bg = $this->resolve_css_color( $settings['floating_badge_bg'], '#e51b2a' );
        $floating_badge_text = $this->resolve_css_color( $settings['floating_badge_text'], '#ffffff' );
        $floating_icon_size = max( 12, min( 100, absint( $settings['floating_icon_size'] ) ) );
        $floating_size = max( 48, min( 140, absint( $settings['floating_size'] ) ) );
        $cross_border = $this->resolve_css_color( $settings['cross_border_color'], '#7652ff' );
        $cross_dot = $this->resolve_css_color( $settings['cross_dot_color'], '#a995ff' );
        $cross_dot_active = $this->resolve_css_color( $settings['cross_dot_active_color'], '#7652ff' );
        $coupon_notice_success_bg = $this->resolve_css_color( $settings['coupon_notice_success_bg'], '#effaf2' );
        $coupon_notice_success_text = $this->resolve_css_color( $settings['coupon_notice_success_text'], '#166534' );
        $coupon_notice_error_bg = $this->resolve_css_color( $settings['coupon_notice_error_bg'], '#fff0f0' );
        $coupon_notice_error_text = $this->resolve_css_color( $settings['coupon_notice_error_text'], '#991b1b' );
        $coupon_notice_font = sanitize_text_field( (string) $settings['coupon_notice_font'] );
        $coupon_notice_font_name = strtok( $coupon_notice_font, '|' );
        $coupon_notice_font_name = false === $coupon_notice_font_name ? '' : trim( $coupon_notice_font_name );
        if ( '' !== $coupon_notice_font_name && 'Default' !== $coupon_notice_font_name && function_exists( 'et_builder_enqueue_font' ) ) {
            et_builder_enqueue_font( $coupon_notice_font_name );
        }
        $coupon_notice_font_css = '' === $coupon_notice_font_name || 'Default' === $coupon_notice_font_name
            ? 'inherit'
            : '"' . str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), $coupon_notice_font_name ) . '"';
        $coupon_notice_font_size = max( 8, min( 72, absint( $settings['coupon_notice_font_size'] ) ) );
        $inline = ':root{--pexalvo-width:' . $width . 'px;--pexalvo-accent:' . $accent . ';--pexalvo-launcher-bg:' . $launcher_bg . ';--pexalvo-launcher-hover:' . $launcher_hover . ';--pexalvo-launcher-fg:' . $launcher_fg . ';--pexalvo-badge-bg:' . $badge_bg . ';--pexalvo-badge-text:' . $badge_text . ';--pexalvo-launcher-width:' . $launcher_width . 'px;--pexalvo-launcher-height:' . $launcher_height . 'px;--pexalvo-launcher-font:' . $launcher_font_desktop . 'px;--pexalvo-floating-bg:' . $floating_bg . ';--pexalvo-floating-hover:' . $floating_hover . ';--pexalvo-floating-fg:' . $floating_fg . ';--pexalvo-floating-badge-bg:' . $floating_badge_bg . ';--pexalvo-floating-badge-text:' . $floating_badge_text . ';--pexalvo-floating-icon-size:' . $floating_icon_size . 'px;--pexalvo-floating-size:' . $floating_size . 'px;--pexalvo-cross-border:' . $cross_border . ';--pexalvo-cross-dot:' . $cross_dot . ';--pexalvo-cross-dot-active:' . $cross_dot_active . ';--pexalvo-coupon-success-bg:' . $coupon_notice_success_bg . ';--pexalvo-coupon-success-text:' . $coupon_notice_success_text . ';--pexalvo-coupon-error-bg:' . $coupon_notice_error_bg . ';--pexalvo-coupon-error-text:' . $coupon_notice_error_text . ';'
            . '--pexalvo-empty-icon-bg:' . $empty_icon_bg . ';--pexalvo-empty-icon-color:' . $empty_icon_color . ';'
            . $this->position_variables( $settings['position'], 'desktop' ) . '}'
            . 'li.pexalvo-menu-launcher-item{align-items:center!important;}';
        $inline .= ':root{--pexalvo-coupon-font-family:' . $coupon_notice_font_css . ';--pexalvo-coupon-font-size:' . $coupon_notice_font_size . 'px;}';
        foreach ( $responsive_queries as $device => $query ) {
            $device_launcher_bg = $responsive_color( 'launcher_background', $device, $launcher_bg );
            $device_launcher_hover = $responsive_color( 'launcher_hover', $device, $launcher_hover );
            $inline .= '@media' . $query . '{:root{'
                . '--pexalvo-width:' . $responsive_number( 'width', $device, 300, 700 ) . 'px;'
                . '--pexalvo-accent:' . $responsive_color( 'accent_color', $device, $accent ) . ';'
                . '--pexalvo-empty-icon-bg:' . $responsive_color( 'empty_icon_bg', $device, $empty_icon_bg ) . ';'
                . '--pexalvo-empty-icon-color:' . $responsive_color( 'empty_icon_color', $device, $empty_icon_color ) . ';'
                . '--pexalvo-launcher-bg:' . $device_launcher_bg . ';'
                . '--pexalvo-launcher-hover:' . $device_launcher_hover . ';'
                . '--pexalvo-launcher-fg:' . $responsive_color( 'launcher_foreground', $device, $launcher_fg ) . ';'
                . '--pexalvo-badge-bg:' . $responsive_color( 'launcher_badge_bg', $device, $badge_bg ) . ';'
                . '--pexalvo-badge-text:' . $responsive_color( 'launcher_badge_text', $device, $badge_text ) . ';'
                . '--pexalvo-launcher-width:' . $responsive_number( 'launcher_width', $device, 44, 320 ) . 'px;'
                . '--pexalvo-launcher-height:' . $responsive_number( 'launcher_height', $device, 36, 180 ) . 'px;'
                . '--pexalvo-launcher-font:' . $responsive_number( 'launcher_font_desktop', $device, 8, 72 ) . 'px;'
                . '--pexalvo-floating-bg:' . $responsive_color( 'floating_background', $device, $floating_bg ) . ';'
                . '--pexalvo-floating-hover:' . $responsive_color( 'floating_hover', $device, $floating_hover ) . ';'
                . '--pexalvo-floating-fg:' . $responsive_color( 'floating_foreground', $device, $floating_fg ) . ';'
                . '--pexalvo-floating-badge-bg:' . $responsive_color( 'floating_badge_bg', $device, $floating_badge_bg ) . ';'
                . '--pexalvo-floating-badge-text:' . $responsive_color( 'floating_badge_text', $device, $floating_badge_text ) . ';'
                . '--pexalvo-floating-icon-size:' . $responsive_number( 'floating_icon_size', $device, 12, 100 ) . 'px;'
                . '--pexalvo-floating-size:' . $responsive_number( 'floating_size', $device, 48, 140 ) . 'px;'
                . '--pexalvo-cross-border:' . $responsive_color( 'cross_border_color', $device, $cross_border ) . ';'
                . '--pexalvo-cross-dot:' . $responsive_color( 'cross_dot_color', $device, $cross_dot ) . ';'
                . '--pexalvo-cross-dot-active:' . $responsive_color( 'cross_dot_active_color', $device, $cross_dot_active ) . ';'
                . '--pexalvo-coupon-success-bg:' . $responsive_color( 'coupon_notice_success_bg', $device, $coupon_notice_success_bg ) . ';'
                . '--pexalvo-coupon-success-text:' . $responsive_color( 'coupon_notice_success_text', $device, $coupon_notice_success_text ) . ';'
                . '--pexalvo-coupon-error-bg:' . $responsive_color( 'coupon_notice_error_bg', $device, $coupon_notice_error_bg ) . ';'
                . '--pexalvo-coupon-error-text:' . $responsive_color( 'coupon_notice_error_text', $device, $coupon_notice_error_text ) . ';'
                . '--pexalvo-coupon-font-size:' . $responsive_number( 'coupon_notice_font_size', $device, 8, 72 ) . 'px;'
                . $this->position_variables( $responsive_value( 'position', $device ), $device )
                . '}.pexalvo-device-icon{display:none}.pexalvo-device-icon-' . self::RESPONSIVE_DEVICES[ $device ] . '{display:inline-flex}}';
        }
        wp_add_inline_style( 'pexalvo-frontend', $inline );
    }

    /**
     * WooCommerce creates these services separately. Early requests can see
     * null properties before the cart, session or customer has been initialized.
     *
     * @param 'cart'|'session'|'customer' $name
     * @return ($name is 'cart' ? WC_Cart|null : ($name is 'session' ? WC_Session|null : WC_Customer|null))
     */
    private function woo_service( string $name ): ?object {
        return WC()->{$name} ?? null;
    }

    private function cart_count(): string {
        $cart = $this->woo_service( 'cart' );
        return $cart ? (string) $cart->get_cart_contents_count() : '0';
    }

    public function render_cart(): void {
        $settings = $this->settings();
        if ( 'yes' !== $settings['enabled'] || is_admin() ) {
            return;
        }

        $cart = $this->woo_service( 'cart' );
        $revision = $cart ? $this->drawer_revision( $cart->get_cart_hash(), $settings ) : '';
        $launcher = array(
            'count'    => $this->cart_count(),
            'subtotal' => $this->launcher_subtotal_html(),
            'icon'     => $this->responsive_icon( 'launcher_icon' ),
            'markup'   => self::ICON_MARKUP,
        );
        $render = require PEXALVO_PATH . 'templates/side-cart.php';
        $render( $settings, $revision, $launcher, Closure::fromCallable( array( $this, 'render_cart_content' ) ) );
    }

    private function launcher_subtotal_html(): string {
        $cart = $this->woo_service( 'cart' );
        return ! $cart || $cart->is_empty()
            ? wc_price( 0 )
            : $cart->get_cart_subtotal();
    }

    /**
     * @param array<string, string> $fragments
     * @return array<string, string>
     */
    public function cart_fragments( $fragments ): array {
        ob_start();
        echo '<span class="pexalvo-count">' . esc_html( $this->cart_count() ) . '</span>';
        $fragments['span.pexalvo-count'] = (string) ob_get_clean();
        $fragments['span.pexalvo-launcher-total'] = '<span class="pexalvo-launcher-total">' . wp_kses_post( $this->launcher_subtotal_html() ) . '</span>';
        // Read through WooCommerce's uncached session endpoint when a page nonce has expired.
        $fragments['span.pexalvo-cart-nonce'] = '<span class="pexalvo-cart-nonce" data-nonce="' . esc_attr( wp_create_nonce( 'pexalvo_cart_action' ) ) . '" hidden></span>';
        return $fragments;
    }

    /** @param scalar $icon */
    public function launcher_icon( $icon = '' ): string {
        $icon = (string) ( $icon ?: $this->settings()['launcher_icon'] );
        $icons = array(
            'cart'   => '<svg viewBox="0 0 32 32" aria-hidden="true"><path d="M2.5 4.5h4l2.6 15.2h15.2l3.2-10.4H8.1M12 26a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm14 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z"/></svg>',
            'bag'    => '<svg viewBox="0 0 32 32" aria-hidden="true"><path d="M7 11h18l-1.4 17H8.4L7 11Zm5 1V8a4 4 0 0 1 8 0v4"/></svg>',
            'basket' => '<svg viewBox="0 0 32 32" aria-hidden="true"><path d="M4 13h24l-3 15H7L4 13Zm7-8-4 9m14-9 4 9M10 18v5m6-5v5m6-5v5"/></svg>',
        );
        return isset( $icons[ $icon ] ) ? $icons[ $icon ] : $icons['cart'];
    }

    /** @param string $setting_key */
    public function responsive_icon( $setting_key ): string {
        $settings = $this->settings();
        $queries = $this->responsive_media_queries();
        $html = '';
        foreach ( array( 'desktop' => '' ) + $queries as $device => $query ) {
            $icon = $this->responsive_value( $settings, $setting_key, $device, $queries );
            $html .= '<span class="pexalvo-device-icon pexalvo-device-icon-' . esc_attr( self::RESPONSIVE_DEVICES[ $device ] ) . '">' . $this->launcher_icon( $icon ) . '</span>';
        }
        return $html;
    }

    /**
     * @param array<string, string>|string $atts
     * @param string|null $content
     * @param string $shortcode
     */
    public function launcher_shortcode( $atts = array(), $content = null, $shortcode = 'pexalvosidecart' ): string {
        $settings = $this->settings();
        if ( 'yes' !== $settings['enabled'] ) return '';
        $atts = shortcode_atts( array(
            'label' => '',
            'class' => '',
        ), is_array( $atts ) ? $atts : array(), 'pexalvosidecart' );
        $custom_classes = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $atts['class'] ) ?: array() ) );
        $class = implode( ' ', array_merge( array( 'pexalvo-shortcode-launcher' ), $custom_classes ) );
        $count = $this->cart_count();
        ob_start();
        ?>
        <button type="button" class="<?php echo esc_attr( $class ); ?>" data-pexalvo-open aria-haspopup="dialog" aria-controls="pexalvo-dialog" aria-label="<?php esc_attr_e( 'Open cart', 'pexalvo-side-cart' ); ?>">
            <span class="pexalvo-launcher-icon"><?php echo wp_kses( $this->responsive_icon( 'launcher_icon' ), self::ICON_MARKUP ); ?><span class="pexalvo-count"><?php echo esc_html( $count ); ?></span></span>
            <?php if ( '' !== $atts['label'] ) : ?><span class="pexalvo-launcher-label"><?php echo esc_html( $atts['label'] ); ?></span><?php endif; ?>
            <span class="pexalvo-launcher-total"><?php echo wp_kses_post( $this->launcher_subtotal_html() ); ?></span>
        </button>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * Adds the Pexalvo Side Cart launcher to the native WordPress menu editor.
     */
    public function register_nav_menu_meta_box(): void {
        if ( ! current_user_can( 'edit_theme_options' ) ) {
            return;
        }

        add_meta_box(
            'add-pexalvo-menu-launcher',
            __( 'Pexalvo Side Cart', 'pexalvo-side-cart' ),
            array( $this, 'nav_menu_meta_box' ),
            'nav-menus',
            'side',
            'default'
        );
    }

    /**
     * Renders a standard add-to-menu panel for the launcher.
     */
    public function nav_menu_meta_box(): void {
        $item_id = '-1';
        ?>
        <div id="posttype-pexalvo-menu-launcher" class="posttypediv">
            <div id="tabs-panel-pexalvo-menu-launcher" class="tabs-panel tabs-panel-active">
                <ul id="pexalvo-menu-launcher-checklist" class="categorychecklist form-no-clear">
                    <li>
                        <label class="menu-item-title">
                            <input type="checkbox" class="menu-item-checkbox" name="menu-item[<?php echo esc_attr( $item_id ); ?>][menu-item-object-id]" value="<?php echo esc_attr( $item_id ); ?>">
                            <?php esc_html_e( 'Pexalvo Side Cart launcher', 'pexalvo-side-cart' ); ?>
                        </label>
                        <input type="hidden" class="menu-item-type" name="menu-item[<?php echo esc_attr( $item_id ); ?>][menu-item-type]" value="custom">
                        <input type="hidden" class="menu-item-title" name="menu-item[<?php echo esc_attr( $item_id ); ?>][menu-item-title]" value="<?php echo esc_attr__( 'Pexalvo Side Cart', 'pexalvo-side-cart' ); ?>">
                        <input type="hidden" class="menu-item-url" name="menu-item[<?php echo esc_attr( $item_id ); ?>][menu-item-url]" value="#pexalvo-cart">
                        <input type="hidden" class="menu-item-classes" name="menu-item[<?php echo esc_attr( $item_id ); ?>][menu-item-classes]" value="pexalvo-menu-launcher-item">
                    </li>
                </ul>
            </div>
            <p class="button-controls wp-clearfix">
                <span class="add-to-menu">
                    <input type="submit" class="button-secondary submit-add-to-menu right" value="<?php echo esc_attr__( 'Add to menu', 'pexalvo-side-cart' ); ?>" name="add-post-type-menu-item" id="submit-posttype-pexalvo-menu-launcher">
                    <span class="spinner"></span>
                </span>
            </p>
        </div>
        <?php
    }

    /**
     * Replaces only the dedicated menu item with the existing launcher markup.
     *
     * @param string   $item_output Menu item HTML.
     * @param WP_Post  $item        Menu item object.
     * @param int      $depth       Menu depth.
     * @param stdClass $args        Menu arguments.
     * @return string
     */
    public function render_nav_menu_launcher( $item_output, $item, $depth, $args ) {
        $classes = isset( $item->classes ) ? (array) $item->classes : array();
        if ( ! in_array( 'pexalvo-menu-launcher-item', $classes, true ) ) {
            return $item_output;
        }

        $launcher = $this->launcher_shortcode();
        if ( '' === $launcher ) {
            return '';
        }

        $before = isset( $args->before ) ? $args->before : '';
        $after  = isset( $args->after ) ? $args->after : '';

        return $before . $launcher . $after;
    }

    private function prepare_cart_ajax(): void {
        if ( ! $this->woo_service( 'cart' ) ) {
            wc_load_cart();
        }
        if ( ! $this->woo_service( 'cart' ) ) {
            wp_send_json_error( array( 'message' => __( 'Cart session is unavailable.', 'pexalvo-side-cart' ) ), 409 );
        }
    }

    /** @param array<string, scalar> $context */
    private function debug_log( string $event, array $context = array() ): void {
        if ( 'yes' !== $this->settings()['debug_enabled'] || ! function_exists( 'wc_get_logger' ) ) return;
        $allowed = array_flip( array( 'product_id', 'variation_id', 'result', 'reason' ) );
        $safe = array_intersect_key( (array) $context, $allowed );
        wc_get_logger()->debug( sanitize_key( $event ) . ' ' . wp_json_encode( $safe ), array( 'source' => 'pexalvo-side-cart' ) );
    }

    /**
     * Carry successful non-AJAX additions across WooCommerce's page reload.
     *
     * @param string $cart_item_key
     * @param int $product_id
     * @param int|float $quantity
     * @param int $variation_id
     * @param array<string, string> $variation
     * @param array<string, mixed> $cart_item_data
     */
    public function remember_classic_add( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ): void {
        if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST )
            || $this->syncing_gift || ! empty( $cart_item_data['pexalvo_gift'] ) || ! $this->woo_service( 'session' ) ) return;
        $settings = $this->settings();
        if ( 'yes' === $settings['enabled'] && 'yes' === $settings['auto_open'] ) {
            WC()->session->set( 'pexalvo_open_after_add', time() );
        }
    }

    /** @param array<string, scalar> $settings */
    private function drawer_revision( string $cart_hash, array $settings ): string {
        $session = $this->woo_service( 'session' );
        $customer = $this->woo_service( 'customer' );
        $shipping_packages = array();
        if ( $session && is_callable( array( $session, 'get_session_data' ) ) ) {
            foreach ( $session->get_session_data() as $key => $value ) {
                if ( str_starts_with( $key, 'shipping_for_package_' ) ) $shipping_packages[ $key ] = $value;
            }
            ksort( $shipping_packages );
        }

        // Equal prices can still represent different shipping methods. Keep the
        // session owner and destination inside the server-side signature.
        $state = wp_json_encode( array(
            PEXALVO_VERSION,
            $cart_hash,
            '' !== $cart_hash && $session ? $session->get_customer_id() : '',
            WC()->cart->get_totals(),
            $session ? $session->get( 'chosen_shipping_methods', array() ) : array(),
            $shipping_packages,
            $customer ? $customer->get_shipping( 'edit' ) : array(),
            $customer ? $customer->has_calculated_shipping() : false,
            get_woocommerce_currency(),
            determine_locale(),
            $settings,
            apply_filters( 'pexalvo_drawer_revision_data', array() ),
        ) );
        return false === $state ? '' : wp_hash( $state );
    }

    private function send_cart_response( string $message = '', bool $calculate_totals = true, bool $include_content = true, string $known_revision = '' ): void {
        // Protect the request option read here as well as the calling mutation.
        check_ajax_referer( 'pexalvo_cart_action', 'nonce' );
        $settings = $this->settings();
        $session = $this->woo_service( 'session' );
        $added_at = $session ? (int) $session->get( 'pexalvo_open_after_add', 0 ) : 0;
        if ( $added_at ) $session->__unset( 'pexalvo_open_after_add' );
        $auto_open = 'yes' === $settings['enabled'] && 'yes' === $settings['auto_open'];
        $recent_add = $added_at > 0 && $added_at >= time() - 120;
        // A classic add gets the complete drawer in the first response so it can open immediately.
        $include_content = $include_content || ( $auto_open && $recent_add && WC()->cart->get_cart_contents_count() > 0 );
        if ( ! $include_content ) {
            $cart_hash = WC()->cart->get_cart_hash();
            $revision = $this->drawer_revision( $cart_hash, $settings );
            $include_content = '' !== $known_revision && ! hash_equals( $revision, $known_revision );
        }
        if ( $include_content ) {
            if ( $calculate_totals ) WC()->cart->calculate_totals();
            $content = $this->get_cart_content_html();
            $cart_hash = WC()->cart->get_cart_hash();
            $revision = $this->drawer_revision( $cart_hash, $settings );
        }
        $response = array(
            'count'   => WC()->cart->get_cart_contents_count(),
            'total'   => wp_kses_post( $this->launcher_subtotal_html() ),
            'message' => wp_kses_post( $message ),
            'nonce'   => wp_create_nonce( 'pexalvo_cart_action' ),
            'cart_hash' => $cart_hash,
            'drawer_revision' => $revision,
            'auto_open' => $auto_open,
            'open_after_add' => $recent_add && WC()->cart->get_cart_contents_count() > 0,
        );
        if ( $include_content ) $response['html'] = $content;
        // Use WooCommerce's fragment response contract in this same request.
        // The client asks only when the classic fragments script is active.
        if ( $include_content && isset( $_POST['include_fragments'] ) && is_scalar( $_POST['include_fragments'] )
            && '1' === sanitize_text_field( (string) wp_unslash( $_POST['include_fragments'] ) ) ) {
            ob_start();
            woocommerce_mini_cart();
            $mini_cart = ob_get_clean();
            $response['fragments'] = wc_get_container()->get( ActionsProxy::class )->apply_filters( 'woocommerce_add_to_cart_fragments', array(
                'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini_cart . '</div>',
            ) );
        }
        // A drawer-only response also needs the hash cookie synchronized before headers flush.
        WC()->cart->maybe_set_cart_cookies();
        wp_send_json_success( $response );
    }

    /**
     * Finish a validated extension action with the standard drawer and fragments.
     *
     * @param string $message
     */
    public function extension_response( $message ): void {
        $this->send_cart_response( $message );
    }

    /** @return void */
    public function ajax_refresh() {
        check_ajax_referer( 'pexalvo_cart_action', 'nonce' );
        $this->prepare_cart_ajax();
        $state_only = isset( $_POST['state_only'] ) && is_string( $_POST['state_only'] )
            && '1' === sanitize_text_field( wp_unslash( $_POST['state_only'] ) );
        $known_revision = isset( $_POST['drawer_revision'] ) && is_string( $_POST['drawer_revision'] )
            ? sanitize_text_field( wp_unslash( $_POST['drawer_revision'] ) ) : '';
        $this->send_cart_response( '', true, ! $state_only, $known_revision );
    }

    /** @return void */
    public function ajax_select_shipping() {
        check_ajax_referer( 'pexalvo_cart_action', 'nonce' );
        $this->prepare_cart_ajax();
        $package_id = isset( $_POST['package_id'] ) && is_scalar( $_POST['package_id'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['package_id'] ) ) : '';
        $rate_id = isset( $_POST['rate_id'] ) && is_string( $_POST['rate_id'] ) ? sanitize_text_field( wp_unslash( $_POST['rate_id'] ) ) : '';
        // Recalculate current rates before accepting a choice from a possibly stale drawer.
        WC()->cart->calculate_totals();
        $packages = WC()->shipping()->get_packages();
        if ( ! ctype_digit( $package_id ) || '' === $rate_id || ! WC()->cart->needs_shipping() || ! WC()->cart->show_shipping()
            || ! isset( $packages[ (int) $package_id ]['rates'][ $rate_id ] ) ) {
            wp_send_json_error( array( 'message' => __( 'This shipping method is no longer available. Please refresh your cart.', 'pexalvo-side-cart' ) ), 400 );
        }
        $chosen = WC()->session->get( 'chosen_shipping_methods', array() );
        $chosen[ (int) $package_id ] = $rate_id;
        WC()->session->set( 'chosen_shipping_methods', $chosen );
        $this->send_cart_response( __( 'Cart updated.', 'pexalvo-side-cart' ) );
    }

    /** @return void */
    public function ajax_update_qty() {
        check_ajax_referer( 'pexalvo_cart_action', 'nonce' );
        $this->prepare_cart_ajax();
        $cart_key = isset( $_POST['cart_key'] ) && is_string( $_POST['cart_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_key'] ) ) : '';
        $raw_qty = isset( $_POST['qty'] ) && is_scalar( $_POST['qty'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['qty'] ) ) : '';
        $result = $this->update_cart_quantity( $cart_key, $raw_qty );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
        }
        // Keep the final recalculation for the classic removal path.
        $this->send_cart_response( __( 'Cart updated.', 'pexalvo-side-cart' ), $result <= 0 );
    }

    /** Let WooCommerce own the Blocks response and synchronize its cart store. */
    public static function register_quantity_update(): void {
        if ( function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
            woocommerce_store_api_register_update_callback( array(
                'namespace' => 'pexalvo-side-cart',
                'callback'  => array( __CLASS__, 'store_api_update_quantity' ),
            ) );
        }
    }

    /** @param array{cart_key?:mixed, qty?:mixed} $data */
    public static function store_api_update_quantity( $data ): void {
        $result = self::instance()->update_cart_quantity( $data['cart_key'] ?? '', $data['qty'] ?? '', true );
        if ( is_wp_error( $result ) ) {
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( esc_html( (string) $result->get_error_code() ), esc_html( (string) $result->get_error_message() ), 400 );
        }
    }

    /**
     * Use the same purchasable multiples in the drawer, AJAX and the Store API.
     *
     * @param WC_Product $product
     * @param int|float $quantity
     * @return array{float, float, float}
     */
    public static function quantity_limits( $product, $quantity ): array {
        if ( function_exists( 'wc_get_quantity_input_args' ) ) {
            $args = wc_get_quantity_input_args( array( 'input_value' => $quantity ), $product );
        } else {
            // Older WooCommerce versions expose the step through the input filter.
            $filters = wc_get_container()->get( ActionsProxy::class );
            $step = self::has_method( $product, 'get_purchase_quantity_step' )
                ? $product->get_purchase_quantity_step()
                : $filters->apply_filters( 'woocommerce_quantity_input_step', 1, $product );
            $args = $filters->apply_filters( 'woocommerce_quantity_input_args', array(
                'input_value' => $quantity,
                'min_value'   => $product->get_min_purchase_quantity(),
                'max_value'   => $product->get_max_purchase_quantity(),
                'step'        => $step,
            ), $product );
        }
        $step = is_numeric( $args['step'] ) && $args['step'] > 0 ? (float) $args['step'] : 1.0;
        $minimum = max( 0, (float) $args['min_value'] );
        $maximum = (float) $args['max_value'];
        // WooCommerce Blocks uses multiples of the step, even if the minimum is 1.
        $minimum = round( ceil( $minimum / $step - 1e-9 ) * $step, 10 );
        $maximum = $maximum > 0 ? min( $maximum, 9999 ) : 9999;
        $maximum = round( floor( $maximum / $step + 1e-9 ) * $step, 10 );
        return array( $minimum, $maximum, $step );
    }

    /**
     * @param mixed $cart_key
     * @param mixed $raw_qty
     * @return int|float|WP_Error
     */
    private function update_cart_quantity( $cart_key, $raw_qty, bool $store_api = false ) {
        $cart_key = is_string( $cart_key ) ? sanitize_text_field( $cart_key ) : '';
        $raw_qty = is_scalar( $raw_qty ) && ! is_bool( $raw_qty ) ? sanitize_text_field( (string) $raw_qty ) : '';
        if ( ! is_numeric( $raw_qty ) || ! is_finite( (float) $raw_qty ) || (float) $raw_qty < 0 || (float) $raw_qty > 9999 ) {
            return new WP_Error( 'pexalvo_invalid_quantity', __( 'Invalid quantity.', 'pexalvo-side-cart' ) );
        }
        $qty = wc_stock_amount( (float) $raw_qty );

        $item = $cart_key ? WC()->cart->get_cart_item( $cart_key ) : array();
        if ( ! $cart_key || ! $item ) {
            return new WP_Error( 'pexalvo_invalid_cart_item', __( 'Invalid cart item.', 'pexalvo-side-cart' ) );
        }
        if ( ! empty( $item['pexalvo_gift'] ) ) {
            return new WP_Error( 'pexalvo_gift_quantity', __( 'Gift quantity cannot be changed.', 'pexalvo-side-cart' ) );
        }
        // Only an explicit numeric zero may remove an item; conversion must not do so.
        if ( (float) $qty !== (float) $raw_qty || ( 0.0 === (float) $qty && ! preg_match( '/^[+-]?0*(?:\.0*)?(?:e[+-]?\d+)?$/i', $raw_qty ) ) ) {
            return new WP_Error( 'pexalvo_invalid_quantity', __( 'Invalid quantity.', 'pexalvo-side-cart' ) );
        }

        $product = isset( $item['data'] ) && is_a( $item['data'], 'WC_Product' ) ? $item['data'] : null;
        if ( ! $product || ! $product->exists() ) {
            return new WP_Error( 'pexalvo_invalid_product', __( 'Product is unavailable.', 'pexalvo-side-cart' ) );
        }

        list( $minimum, $maximum, $step ) = self::quantity_limits( $product, $qty );

        if ( $qty > 0 && ( $qty < $minimum || $qty > $maximum ) ) {
            return new WP_Error( 'pexalvo_quantity_limits', __( 'The requested quantity is outside the allowed limits.', 'pexalvo-side-cart' ) );
        }
        if ( $qty > 0 && abs( ( ( $qty - $minimum ) / $step ) - round( ( $qty - $minimum ) / $step ) ) > 0.00001 ) {
            return new WP_Error( 'pexalvo_quantity_increment', __( 'The requested quantity does not use the allowed increment.', 'pexalvo-side-cart' ) );
        }
        if ( $product->is_sold_individually() && $qty > 1 ) {
            return new WP_Error( 'pexalvo_sold_individually', __( 'This product can only be purchased individually.', 'pexalvo-side-cart' ) );
        }
        $stock_quantities = WC()->cart->get_cart_item_quantities();
        $stock_id = $product->get_stock_managed_by_id();
        $required_stock = max( 0, (float) ( $stock_quantities[ $stock_id ] ?? 0 ) - (float) $item['quantity'] ) + $qty;
        if ( $qty > 0 && ! $product->backorders_allowed() && ! $product->has_enough_stock( $required_stock ) ) {
            return new WP_Error( 'pexalvo_quantity_stock', __( 'The requested quantity is not available.', 'pexalvo-side-cart' ) );
        }
        $quantity_limits = \Automattic\WooCommerce\StoreApi\Utilities\QuantityLimits::class;
        if ( $store_api && $qty > 0 && class_exists( $quantity_limits ) ) {
            $limits = new $quantity_limits();
            if ( self::has_method( $limits, 'validate_cart_item_quantity' ) ) {
                $validation = $limits->validate_cart_item_quantity( $qty, $item );
                if ( is_wp_error( $validation ) ) {
                    return $validation;
                }
            }
        }
        if ( ! wc_get_container()->get( ActionsProxy::class )->apply_filters( 'woocommerce_update_cart_validation', true, $cart_key, $item, $qty ) ) {
            return new WP_Error( 'pexalvo_quantity_rejected', __( 'WooCommerce rejected this quantity.', 'pexalvo-side-cart' ) );
        }

        // CartController accepts fractional stock. Never truncate a measured product to whole units.
        if ( is_float( $qty ) && $qty > 0 ) {
            try {
                $controller = new \Automattic\WooCommerce\StoreApi\Utilities\CartController();
                $controller->set_cart_item_quantity( $cart_key, $qty );
            } catch ( \Automattic\WooCommerce\StoreApi\Exceptions\RouteException $error ) {
                return new WP_Error( 'pexalvo_quantity_update_failed', $error->getMessage() );
            }
        } elseif ( false === WC()->cart->set_quantity( $cart_key, (int) $qty, ! $store_api ) ) {
            return new WP_Error( 'pexalvo_quantity_update_failed', __( 'Unable to update quantity.', 'pexalvo-side-cart' ) );
        }
        return $qty;
    }

    /** @return void */
    public function ajax_remove_item() {
        check_ajax_referer( 'pexalvo_cart_action', 'nonce' );
        $this->prepare_cart_ajax();
        $cart_key = isset( $_POST['cart_key'] ) && is_string( $_POST['cart_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_key'] ) ) : '';
        $item = $cart_key ? WC()->cart->get_cart_item( $cart_key ) : array();
        if ( ! $cart_key || ! $item ) {
            wp_send_json_error( array( 'message' => __( 'Invalid cart item.', 'pexalvo-side-cart' ) ), 400 );
        }
        if ( ! empty( $item['pexalvo_gift'] ) ) {
            wp_send_json_error( array( 'message' => __( 'The automatic gift cannot be removed.', 'pexalvo-side-cart' ) ), 400 );
        }
        if ( ! WC()->cart->remove_cart_item( $cart_key ) ) {
            wp_send_json_error( array( 'message' => __( 'Unable to remove item.', 'pexalvo-side-cart' ) ), 400 );
        }
        $this->send_cart_response( __( 'Item removed.', 'pexalvo-side-cart' ) );
    }

    /** @return void */
    public function ajax_apply_coupon() {
        check_ajax_referer( 'pexalvo_cart_action', 'nonce' );
        $this->prepare_cart_ajax();
        $coupon = isset( $_POST['coupon'] ) ? wc_format_coupon_code( sanitize_text_field( wp_unslash( $_POST['coupon'] ) ) ) : '';
        if ( '' === $coupon || strlen( $coupon ) > 100 ) {
            wp_send_json_error( array( 'message' => __( 'Enter a valid coupon code.', 'pexalvo-side-cart' ) ), 400 );
        }
        $existing_notices = wc_get_notices();
        wc_clear_notices();
        $applied = WC()->cart->apply_coupon( $coupon );
        $message = $this->collect_wc_notices();
        wc_set_notices( $existing_notices );
        if ( ! $applied ) {
            wp_send_json_error( array( 'message' => wp_kses_post( $message ?: __( 'Coupon could not be applied.', 'pexalvo-side-cart' ) ) ), 400 );
        }
        $this->send_cart_response( $message );
    }

    /** @return void */
    public function ajax_remove_coupon() {
        check_ajax_referer( 'pexalvo_cart_action', 'nonce' );
        $this->prepare_cart_ajax();
        $coupon = isset( $_POST['coupon'] ) ? wc_format_coupon_code( sanitize_text_field( wp_unslash( $_POST['coupon'] ) ) ) : '';
        if ( ! $coupon || ! in_array( $coupon, WC()->cart->get_applied_coupons(), true ) ) {
            wp_send_json_error( array( 'message' => __( 'Coupon is not applied.', 'pexalvo-side-cart' ) ), 400 );
        }
        WC()->cart->remove_coupon( $coupon );
        $this->send_cart_response( __( 'Coupon removed.', 'pexalvo-side-cart' ) );
    }

    /** @return void */
    public function ajax_add_recommendation() {
        check_ajax_referer( 'pexalvo_cart_action', 'nonce' );
        $this->prepare_cart_ajax();
        $product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
        $product = wc_get_product( $product_id );
        if ( ! $product || ! $product->is_type( 'simple' ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
            $this->debug_log( 'recommendation_rejected', array( 'product_id' => $product_id, 'reason' => 'not_purchasable' ) );
            wp_send_json_error( array( 'message' => __( 'This product cannot be added directly.', 'pexalvo-side-cart' ) ), 400 );
        }
        // Keep unrelated WooCommerce notices available to their original screen.
        $existing_notices = wc_get_notices();
        wc_clear_notices();
        try {
            $passed_validation = wc_get_container()->get( ActionsProxy::class )->apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, 1 );
            $added = $passed_validation && WC()->cart->add_to_cart( $product_id, 1 );
            $message = $this->collect_wc_notices();
        } finally {
            wc_set_notices( $existing_notices );
        }
        if ( ! $added ) {
            $this->debug_log( 'recommendation_rejected', array( 'product_id' => $product_id, 'reason' => 'add_failed' ) );
            wp_send_json_error( array( 'message' => wp_kses_post( $message ?: __( 'Unable to add this product.', 'pexalvo-side-cart' ) ) ), 400 );
        }
        $this->debug_log( 'recommendation_added', array( 'product_id' => $product_id, 'result' => 'ok' ) );
        $this->send_cart_response( __( 'Product added.', 'pexalvo-side-cart' ) );
    }

    /**
     * Display a shipping amount only when every package has a confirmed rate.
     *
     * @param array<string, mixed> $package
     */
    private function shipping_destination_is_known( array $package ): bool {
        $destination = $package['destination'] ?? array();
        if ( empty( $destination['country'] ) ) return false;

        $fields = WC()->countries->get_address_fields( $destination['country'], 'shipping_' );
        foreach ( array( 'state', 'postcode' ) as $key ) {
            $field = $fields[ 'shipping_' . $key ] ?? array();
            if ( ! empty( $field['required'] ) && empty( $field['hidden'] ) && '' === trim( (string) ( $destination[ $key ] ?? '' ) ) ) {
                return false;
            }
        }
        return true;
    }

    public function cart_shipping_total_html(): string {
        $cart = $this->woo_service( 'cart' );
        if ( ! $cart || ! $cart->needs_shipping() ) {
            return esc_html__( '—', 'pexalvo-side-cart' );
        }
        $pending = esc_html__( 'Calculated at checkout', 'pexalvo-side-cart' );
        if ( ! $cart->show_shipping() ) return $pending;
        $packages = WC()->shipping()->get_packages();
        if ( ! $packages ) return $pending;

        $session = $this->woo_service( 'session' );
        $chosen_methods = $session ? $session->get( 'chosen_shipping_methods', array() ) : array();
        $calculated = $cart->has_calculated_shipping();
        $total_would_display_free = (float) $cart->get_shipping_total() <= 0;
        $has_unconfirmed_rate = false;
        foreach ( $packages as $package_index => $package ) {
            $rates = $package['rates'] ?? array();
            if ( ! $rates ) {
                return $calculated && $this->shipping_destination_is_known( $package )
                    ? esc_html__( 'No shipping options available', 'pexalvo-side-cart' )
                    : $pending;
            }
            $chosen = $chosen_methods[ $package_index ] ?? '';
            $rate = $rates[ $chosen ] ?? null;
            if ( ! $rate || ( $total_would_display_free && ( ! $calculated || ! $this->shipping_destination_is_known( $package ) || 0.0 !== (float) $rate->get_cost() ) ) ) {
                $has_unconfirmed_rate = true;
            }
        }
        return $has_unconfirmed_rate ? $pending : $cart->get_cart_shipping_total();
    }

    /**
     * Uses calculated rates for confirmation and the matching zone for progress.
     * Returns null when a reliable monetary target cannot be determined.
     *
     * @return array{remaining:float, percent:float}|null
     */
    public function shipping_progress(): ?array {
        $cart = $this->woo_service( 'cart' );
        if ( ! $cart || ! $cart->needs_shipping() || ! $cart->show_shipping() ) return null;
        $packages = WC()->shipping()->get_packages();
        if ( ! $packages ) return null;
        $progress = array( 'remaining' => 0.0, 'percent' => 100.0 );
        foreach ( $packages as $package ) {
            $free = false;
            foreach ( $package['rates'] ?? array() as $rate ) {
                if ( 'free_shipping' === $rate->get_method_id() && 0.0 === (float) $rate->get_cost() ) {
                    $free = true;
                    break;
                }
            }
            if ( $free ) {
                if ( ! $cart->has_calculated_shipping() || ! $this->shipping_destination_is_known( $package ) ) return null;
                continue;
            }
            $candidate = null;
            $zone = WC_Shipping_Zones::get_zone_matching_package( $package );
            foreach ( $zone->get_shipping_methods( true ) as $method ) {
                if ( ! ( $method instanceof WC_Shipping_Free_Shipping ) || ! in_array( $method->requires, array( 'min_amount', 'either' ), true ) ) continue;
                $threshold = (float) $method->min_amount;
                if ( $threshold <= 0 ) continue;
                $subtotal = (float) $cart->get_displayed_subtotal();
                if ( 'no' === $method->ignore_discounts ) {
                    $subtotal -= (float) $cart->get_discount_total();
                    if ( $cart->display_prices_including_tax() ) $subtotal -= (float) $cart->get_discount_tax();
                }
                $subtotal = max( 0.0, round( $subtotal, wc_get_price_decimals() ) );
                $remaining = max( 0.0, $threshold - $subtotal );
                // A reached threshold without an actual rate must not promise free shipping.
                if ( $remaining <= 0 ) continue;
                if ( null === $candidate || $remaining < $candidate['remaining'] ) {
                    $candidate = array( 'remaining' => $remaining, 'percent' => min( 100.0, $subtotal / $threshold * 100 ) );
                }
            }
            // Every package must have either a free rate or a known monetary target.
            if ( null === $candidate ) return null;
            $progress['remaining'] = max( $progress['remaining'], $candidate['remaining'] );
            $progress['percent'] = min( $progress['percent'], $candidate['percent'] );
        }
        return $progress;
    }

    /**
     * Drop only virtual coupons registered by a provider that is no longer available.
     *
     * @param WC_Cart $cart
     */
    public function restore_extension_discounts( $cart ): void {
        $session = $this->woo_service( 'session' );
        if ( ! $session ) return;
        $providers = $session->get( 'pexalvo_virtual_coupons', array() );
        $codes = $cart->get_applied_coupons();
        foreach ( $providers as $id => $virtual ) {
            if ( apply_filters( 'pexalvo_cart_provider_active', false, $id ) ) continue;
            $codes = array_values( array_diff( $codes, $virtual ) );
            unset( $providers[ $id ] );
            $session->set( 'pexalvo_virtual_coupons', $providers );
        }
        if ( $cart->get_applied_coupons() !== $codes ) {
            $cart->set_applied_coupons( $codes );
            $cart->calculate_totals();
        }
    }

    /** @param WC_Cart|null $cart Optional cart from the session or totals action. */
    public function sync_gift( $cart = null ): void {
        if ( $this->syncing_gift ) return;
        $cart = is_a( $cart, 'WC_Cart' ) ? $cart : $this->woo_service( 'cart' );
        if ( ! $cart ) return;

        $settings = $this->settings();
        $gift_id = absint( $settings['gift_product_id'] );
        $threshold = max( 0, (float) $settings['gift_threshold'] );
        $eligible_total = 0.0;
        $has_non_gift_item = false;
        $gift_keys = array();
        $matching_gift_keys = array();

        $this->syncing_gift = true;
        foreach ( $cart->get_cart() as $key => $item ) {
            // Optional promotional lines must never turn into full-price items on deactivation.
            if ( ! empty( $item['pexalvo_provider'] ) ) {
                if ( ! apply_filters( 'pexalvo_cart_provider_active', false, $item['pexalvo_provider'] ) ) {
                    $cart->remove_cart_item( $key );
                    continue;
                }
                if ( ! empty( $item['pexalvo_gift'] ) ) continue;
            }
            if ( ! empty( $item['pexalvo_gift'] ) ) {
                $gift_keys[] = $key;
                if ( $gift_id > 0 && absint( $item['product_id'] ) === $gift_id ) $matching_gift_keys[] = $key;
            } elseif ( isset( $item['data'] ) && is_a( $item['data'], 'WC_Product' ) ) {
                if ( (float) $item['quantity'] > 0 ) $has_non_gift_item = true;
                $eligible_total += (float) $item['data']->get_price() * max( 0.0, (float) $item['quantity'] );
            }
        }

        if ( 'yes' !== $settings['gift_enabled'] || $gift_id < 1 ) {
            foreach ( $gift_keys as $key ) $cart->remove_cart_item( $key );
            $this->syncing_gift = false;
            return;
        }

        foreach ( array_diff( $gift_keys, $matching_gift_keys ) as $key ) $cart->remove_cart_item( $key );

        $eligible = $has_non_gift_item && $eligible_total >= $threshold;
        $gift = $eligible ? wc_get_product( $gift_id ) : false;
        if ( $eligible ) {
            $eligible = $gift && $gift->is_type( 'simple' ) && $gift->is_purchasable() && $gift->is_in_stock();
        }
        if ( $eligible ) {
            // Preserve paid quantities when checking room for the automatic gift.
            $quantities = $cart->get_cart_item_quantities();
            $required_stock = (float) ( $quantities[ $gift->get_stock_managed_by_id() ] ?? 0 );
            foreach ( $matching_gift_keys as $key ) {
                $required_stock -= (float) $cart->get_cart_item( $key )['quantity'];
            }
            $required_stock = max( 0, $required_stock ) + max( 1, count( $matching_gift_keys ) );
            $eligible = ( ! $gift->is_sold_individually() || $required_stock <= 1 )
                && ( $gift->backorders_allowed() || $gift->has_enough_stock( $required_stock ) );
        }
        if ( $eligible && empty( $matching_gift_keys ) ) {
            if ( $cart->add_to_cart( $gift_id, 1, 0, array(), array( 'pexalvo_gift' => true ) ) ) {
                $this->debug_log( 'gift_added', array( 'product_id' => $gift_id, 'result' => 'ok' ) );
            }
        } elseif ( ! $eligible ) {
            foreach ( $matching_gift_keys as $key ) $cart->remove_cart_item( $key );
        } else {
            foreach ( $matching_gift_keys as $key ) {
                $gift_item = $cart->get_cart_item( $key );
                if ( $gift_item && 1.0 !== (float) $gift_item['quantity'] ) $cart->set_quantity( $key, 1, false );
            }
        }
        $this->syncing_gift = false;
    }

    /** @param WC_Cart|null $cart Cart supplied by the WooCommerce totals action. */
    public function price_gift( $cart ): void {
        if ( ! is_a( $cart, 'WC_Cart' ) ) return;
        $settings = $this->settings();
        if ( 'yes' !== $settings['gift_enabled'] ) return;
        $gift_id = absint( $settings['gift_product_id'] );
        foreach ( $cart->get_cart() as $item ) {
            if ( ! empty( $item['pexalvo_gift'] ) && absint( $item['product_id'] ) === $gift_id && isset( $item['data'] ) && is_a( $item['data'], 'WC_Product' ) ) {
                $item['data']->set_price( '0' );
            }
        }
    }

    private function collect_wc_notices(): string {
        ob_start();
        wc_print_notices();
        return trim( (string) ob_get_clean() );
    }

    /** @param array<string, scalar> $settings */
    private function render_cart_content( array $settings ): void {
        $render = require PEXALVO_PATH . 'templates/cart-content.php';
        $render( $settings, $this->woo_service( 'cart' ) );
    }

    public function get_cart_content_html(): string {
        ob_start();
        $this->render_cart_content( $this->settings() );
        return (string) ob_get_clean();
    }

    public function admin_menu(): void {
        $identity = PEXALVO_Admin::identity();
        // Older Pro releases only enqueue their editor on the WooCommerce submenu.
        if ( '' === $identity['menu_title'] && class_exists( 'Pexalvo_SCP_Admin', false ) ) {
            $hook = add_submenu_page(
                'woocommerce',
                esc_html( $identity['name'] ),
                '<span class="pexalvo-side-cart-menu-icon" aria-hidden="true"></span>' . esc_html( $identity['name'] ),
                'manage_woocommerce',
                'pexalvo-side-cart',
                array( $this, 'settings_page' )
            );
            if ( $hook ) {
                add_action(
                    'admin_enqueue_scripts',
                    static function (): void {
                        wp_enqueue_style( 'pexalvo-side-cart-menu', PEXALVO_URL . 'assets/css/pexalvo-side-cart-menu.css', array(), PEXALVO_VERSION );
                    }
                );
            }
            return;
        }

        $path = PEXALVO_PATH . 'assets/images/pexalvo-side-cart-menu.svg';
        $svg  = is_readable( $path ) ? file_get_contents( $path ) : false;
        add_menu_page(
            esc_html( $identity['name'] ),
            '' === $identity['menu_title'] ? esc_html__( 'Side Cart', 'pexalvo-side-cart' ) : esc_html( $identity['menu_title'] ),
            'manage_woocommerce',
            'pexalvo-side-cart',
            array( $this, 'settings_page' ),
            $svg ? 'data:image/svg+xml;base64,' . base64_encode( $svg ) : 'dashicons-cart',
            57
        );
    }

    /** @param string $hook */
    public function admin_assets( $hook ): void {
        if ( ! in_array( $hook, array( 'toplevel_page_pexalvo-side-cart', 'woocommerce_page_pexalvo-side-cart' ), true ) ) {
            return;
        }

        wp_enqueue_style( 'pexalvo-admin', PEXALVO_URL . 'assets/css/admin.css', array(), PEXALVO_VERSION );
        PEXALVO_Admin::enqueue();
    }

    public function add_privacy_policy_content(): void {
        if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
            return;
        }

        $content = '<p>' . esc_html__( 'Pexalvo Side Cart does not send cart or customer data to Pexalvo and does not include analytics or telemetry. Cart contents and the customer session remain managed by WooCommerce on this website.', 'pexalvo-side-cart' ) . '</p>';
        $content .= '<p>' . esc_html__( 'When diagnostic logging is enabled, the plugin records only product or variation identifiers and technical operation results in the WooCommerce logs. It does not intentionally record names, email addresses, postal addresses or payment information.', 'pexalvo-side-cart' ) . '</p>';
        $content .= '<p>' . esc_html__( 'If a Google font is selected in the Divi settings, Divi may load that font from Google depending on the website’s Divi font configuration. The website owner is responsible for configuring local font hosting or documenting this external request when required.', 'pexalvo-side-cart' ) . '</p>';

        wp_add_privacy_policy_content( 'Pexalvo Side Cart', wp_kses_post( wpautop( $content ) ) );
    }

    /**
     * @param mixed $input
     * @return array<string, scalar>
     */
    public function sanitize_settings( $input ): array {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return $this->settings();
        }
        // Settings are scalar fields; malformed nested values must not replace saved values.
        $input = is_array( $input ) ? array_filter( $input, 'is_scalar' ) : array();
        $defaults = $this->defaults();
        $out = $this->settings();
        foreach ( array( 'enabled','auto_open','show_floating_button','show_coupon','show_shipping_progress','show_cross_sells','ajax_recommendations','cross_sell_animation','cross_sell_autoplay','gift_enabled','debug_enabled' ) as $key ) {
            if ( array_key_exists( $key, $input ) ) $out[ $key ] = 'yes' === $input[ $key ] ? 'yes' : 'no';
        }
        if ( isset( $input['shipping_threshold'] ) ) $out['shipping_threshold'] = (string) max( 0, (float) wc_format_decimal( (string) $input['shipping_threshold'] ) );
        if ( isset( $input['cross_sell_limit'] ) ) $out['cross_sell_limit'] = (string) max( 0, min( 12, absint( $input['cross_sell_limit'] ) ) );
        if ( isset( $input['gift_product_id'] ) ) $out['gift_product_id'] = (string) absint( $input['gift_product_id'] );
        if ( isset( $input['gift_threshold'] ) ) $out['gift_threshold'] = (string) max( 0, (float) wc_format_decimal( (string) $input['gift_threshold'] ) );
        if ( isset( $input['position'] ) ) $out['position'] = 'left' === $input['position'] ? 'left' : 'right';
        foreach ( self::responsive_override_keys( 'position' ) as $key ) {
            if ( array_key_exists( $key, $input ) ) $out[ $key ] = '' === (string) $input[ $key ] ? '' : ( 'left' === $input[ $key ] ? 'left' : 'right' );
        }
        if ( isset( $input['width'] ) ) $out['width'] = (string) max( 300, min( 700, absint( $input['width'] ) ) );
        if ( isset( $input['accent_color'] ) ) $out['accent_color'] = $this->sanitize_color_setting( $input['accent_color'] ) ?: $defaults['accent_color'];
        foreach ( array( 'empty_icon_bg','empty_icon_color','launcher_background','launcher_hover','launcher_foreground','launcher_badge_bg','launcher_badge_text' ) as $key ) {
            if ( isset( $input[ $key ] ) ) $out[ $key ] = $this->sanitize_color_setting( $input[ $key ] ) ?: $defaults[ $key ];
        }
        foreach ( array( 'accent_color','empty_icon_bg','empty_icon_color','launcher_background','launcher_hover','launcher_foreground','launcher_badge_bg','launcher_badge_text','floating_background','floating_hover','floating_foreground','floating_badge_bg','floating_badge_text','cross_border_color','cross_dot_color','cross_dot_active_color','coupon_notice_success_bg','coupon_notice_success_text','coupon_notice_error_bg','coupon_notice_error_text' ) as $base_key ) {
            foreach ( self::responsive_override_keys( $base_key ) as $key ) {
                if ( array_key_exists( $key, $input ) ) {
                    $out[ $key ] = '' === (string) $input[ $key ] ? '' : ( $this->sanitize_color_setting( $input[ $key ] ) ?: '' );
                }
            }
        }
        if ( isset( $input['launcher_icon'] ) ) {
            $out['launcher_icon'] = in_array( $input['launcher_icon'], array( 'cart', 'bag', 'basket' ), true ) ? $input['launcher_icon'] : 'cart';
        }
        foreach ( self::responsive_override_keys( 'launcher_icon' ) as $key ) {
            if ( array_key_exists( $key, $input ) ) {
                $out[ $key ] = in_array( $input[ $key ], array( 'cart', 'bag', 'basket' ), true ) ? $input[ $key ] : '';
            }
        }
        if ( isset( $input['launcher_width'] ) ) $out['launcher_width'] = (string) max( 44, min( 320, absint( $input['launcher_width'] ) ) );
        if ( isset( $input['launcher_height'] ) ) $out['launcher_height'] = (string) max( 36, min( 180, absint( $input['launcher_height'] ) ) );
        foreach ( self::responsive_override_keys( 'launcher_width' ) as $key ) {
            if ( array_key_exists( $key, $input ) ) $out[ $key ] = '' === (string) $input[ $key ] ? '' : (string) max( 44, min( 320, absint( $input[ $key ] ) ) );
        }
        foreach ( self::responsive_override_keys( 'launcher_height' ) as $key ) {
            if ( array_key_exists( $key, $input ) ) $out[ $key ] = '' === (string) $input[ $key ] ? '' : (string) max( 36, min( 180, absint( $input[ $key ] ) ) );
        }
        foreach ( array_merge( array( 'launcher_font_desktop' ), self::responsive_override_keys( 'launcher_font_desktop' ) ) as $key ) {
            if ( array_key_exists( $key, $input ) ) $out[ $key ] = 'launcher_font_desktop' !== $key && '' === (string) $input[ $key ] ? '' : (string) max( 8, min( 72, absint( $input[ $key ] ) ) );
        }
        if ( isset( $input['coupon_notice_font'] ) ) {
            $out['coupon_notice_font'] = sanitize_text_field( (string) $input['coupon_notice_font'] );
        }
        foreach ( array_merge( array( 'coupon_notice_font_size' ), self::responsive_override_keys( 'coupon_notice_font_size' ) ) as $key ) {
            if ( array_key_exists( $key, $input ) ) $out[ $key ] = 'coupon_notice_font_size' !== $key && '' === (string) $input[ $key ] ? '' : (string) max( 8, min( 72, absint( $input[ $key ] ) ) );
        }
        foreach ( array( 'floating_background','floating_hover','floating_foreground','floating_badge_bg','floating_badge_text' ) as $key ) {
            if ( isset( $input[ $key ] ) ) $out[ $key ] = $this->sanitize_color_setting( $input[ $key ] ) ?: $defaults[ $key ];
        }
        if ( isset( $input['floating_size'] ) ) $out['floating_size'] = (string) max( 48, min( 140, absint( $input['floating_size'] ) ) );
        if ( isset( $input['floating_icon_size'] ) ) $out['floating_icon_size'] = (string) max( 12, min( 100, absint( $input['floating_icon_size'] ) ) );
        foreach ( array( 'width' => array( 300, 700 ), 'floating_size' => array( 48, 140 ), 'floating_icon_size' => array( 12, 100 ) ) as $base_key => $range ) {
            foreach ( self::responsive_override_keys( $base_key ) as $key ) {
                if ( array_key_exists( $key, $input ) ) $out[ $key ] = '' === (string) $input[ $key ] ? '' : (string) max( $range[0], min( $range[1], absint( $input[ $key ] ) ) );
            }
        }
        foreach ( array( 'cross_border_color','cross_dot_color','cross_dot_active_color','coupon_notice_success_bg','coupon_notice_success_text','coupon_notice_error_bg','coupon_notice_error_text' ) as $key ) {
            if ( isset( $input[ $key ] ) ) $out[ $key ] = $this->sanitize_color_setting( $input[ $key ] ) ?: $defaults[ $key ];
        }
        foreach ( array( 'title','checkout_text','view_cart_text','empty_text','details_text','coupon_title','coupon_placeholder','coupon_button','recommendations_title','recommendation_add','recommendation_options','shipping_label','total_label','discount_label','gift_label','free_label','continue_text','shipping_remaining','shipping_unlocked' ) as $key ) {
            if ( isset( $input[ $key ] ) ) $out[ $key ] = sanitize_text_field( (string) $input[ $key ] );
        }
        return $out;
    }

    /**
     * @param mixed $input
     * @return array<string, scalar>|WP_Error
     */
    public function save_settings( $input ) {
        $settings = $this->sanitize_settings( $input );
        foreach ( array_keys( $this->canonical_text_defaults() ) as $key ) {
            if ( isset( $settings[ $key ] ) && $this->is_default_text_value( $key, $settings[ $key ], true ) ) {
                unset( $settings[ $key ] );
            }
        }
        update_option( $this->option_key, $settings );
        // update_option() also returns false for an unchanged value. Check the
        // stored value instead of reporting that normal case as a write error.
        if ( get_option( $this->option_key, array() ) !== $settings ) {
            return new WP_Error( 'pexalvo_settings_not_saved', __( 'Unable to save settings.', 'pexalvo-side-cart' ) );
        }
        return $this->settings();
    }

    public function settings_page(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'pexalvo-side-cart' ) );
        }
        PEXALVO_Admin::render();
    }
}
