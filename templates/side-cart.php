<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// Template variables are local to PEXALVO_Plugin::render_cart().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$pexalvo_position = 'left' === $pexalvo_settings['position'] ? 'pexalvo-left' : 'pexalvo-right';
$pexalvo_position_tablet = ! empty( $pexalvo_settings['position_tablet'] ) ? $pexalvo_settings['position_tablet'] : $pexalvo_settings['position'];
$pexalvo_position_mobile = ! empty( $pexalvo_settings['position_mobile'] ) ? $pexalvo_settings['position_mobile'] : $pexalvo_position_tablet;
?>
<div id="pexalvo-root" class="<?php echo esc_attr( $pexalvo_position ); ?>" data-pexalvo-state="idle" data-pexalvo-position-tablet="<?php echo esc_attr( $pexalvo_position_tablet ); ?>" data-pexalvo-position-mobile="<?php echo esc_attr( $pexalvo_position_mobile ); ?>">
    <?php // Keep WooCommerce's formatted state available before any Divi launcher exists. Cart fragments update these spans too. ?>
    <div class="pexalvo-cart-state" hidden>
        <span class="pexalvo-count"><?php echo esc_html( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ); ?></span>
        <span class="pexalvo-launcher-total"><?php echo wp_kses_post( $this->launcher_subtotal_html() ); ?></span>
    </div>
    <div class="pexalvo-overlay" data-pexalvo-close hidden></div>
    <aside id="pexalvo-dialog" class="pexalvo-drawer" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="pexalvo-title" tabindex="-1" inert>
        <div class="pexalvo-header"><h2 id="pexalvo-title"><?php echo esc_html( $pexalvo_settings['title'] ); ?></h2><button class="pexalvo-close" type="button" data-pexalvo-close aria-label="<?php esc_attr_e( 'Close cart', 'pexalvo-side-cart' ); ?>">×</button></div>
        <div class="pexalvo-notice" role="status" aria-live="polite" aria-atomic="true"></div>
        <div class="pexalvo-content"><?php echo $this->get_cart_content_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
        <div class="pexalvo-loading-overlay" aria-hidden="true">
            <img class="pexalvo-loading-icon" src="<?php echo esc_url( plugins_url( 'assets/images/icons/loader.svg', WC_PLUGIN_FILE ) ); ?>" alt="">
            <span class="screen-reader-text"><?php esc_html_e( 'Updating…', 'pexalvo-side-cart' ); ?></span>
        </div>
    </aside>
    <?php if ( 'yes' === $pexalvo_settings['show_floating_button'] ) : ?>
        <button class="pexalvo-floating" type="button" data-pexalvo-open aria-haspopup="dialog" aria-controls="pexalvo-dialog" aria-label="<?php esc_attr_e( 'Open cart', 'pexalvo-side-cart' ); ?>"><span class="pexalvo-floating-icon"><?php echo $this->responsive_icon( 'floating_icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><span class="pexalvo-count"><?php echo esc_html( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ); ?></span></button>
    <?php endif; ?>
</div>
<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
