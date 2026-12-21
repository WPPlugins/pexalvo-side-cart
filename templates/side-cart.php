<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * @param array<string, scalar> $settings
 * @param array{count:string, subtotal:string, icon:string, markup:array<string, array<string, bool>>} $launcher
 * @param callable(array<string, scalar>):void $render_content
 */
return static function ( array $settings, string $revision, array $launcher, callable $render_content ): void {
    $pexalvo_position = 'left' === $settings['position'] ? 'pexalvo-left' : 'pexalvo-right';
    $pexalvo_position_tablet = ! empty( $settings['position_tablet'] ) ? $settings['position_tablet'] : $settings['position'];
    $pexalvo_position_mobile = ! empty( $settings['position_mobile'] ) ? $settings['position_mobile'] : $pexalvo_position_tablet;
?>
<div id="pexalvo-root" class="<?php echo esc_attr( $pexalvo_position ); ?>" data-pexalvo-state="idle" data-pexalvo-drawer-revision="<?php echo esc_attr( $revision ); ?>" data-pexalvo-rendered-at="<?php echo esc_attr( (string) time() ); ?>" data-pexalvo-position-tablet="<?php echo esc_attr( $pexalvo_position_tablet ); ?>" data-pexalvo-position-mobile="<?php echo esc_attr( $pexalvo_position_mobile ); ?>">
    <?php // Keep WooCommerce's formatted state available before any Divi launcher exists. Cart fragments update these spans too. ?>
    <div class="pexalvo-cart-state" hidden>
        <span class="pexalvo-count"><?php echo esc_html( $launcher['count'] ); ?></span>
        <span class="pexalvo-launcher-total"><?php echo wp_kses_post( $launcher['subtotal'] ); ?></span>
    </div>
    <div class="pexalvo-overlay" data-pexalvo-close hidden></div>
    <aside id="pexalvo-dialog" class="pexalvo-drawer" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="pexalvo-title" tabindex="-1" inert>
        <div class="pexalvo-header">
            <span class="pexalvo-bag" aria-hidden="true"><?php echo wp_kses( $launcher['icon'], $launcher['markup'] ); ?></span>
            <div class="pexalvo-heading">
                <h2 id="pexalvo-title"><?php echo esc_html( $settings['title'] ); ?></h2>
                <span class="pexalvo-article-count"></span>
            </div>
            <button class="pexalvo-close" type="button" data-pexalvo-close aria-label="<?php esc_attr_e( 'Close cart', 'pexalvo-side-cart' ); ?>">×</button>
        </div>
        <div class="pexalvo-notice" role="status" aria-live="polite" aria-atomic="true"></div>
        <div class="pexalvo-content"><?php $render_content( $settings ); ?></div>
        <div class="pexalvo-loading-overlay" aria-hidden="true">
            <img class="pexalvo-loading-icon" src="<?php echo esc_url( plugins_url( 'assets/images/icons/loader.svg', WC_PLUGIN_FILE ) ); ?>" alt="">
            <span class="screen-reader-text"><?php esc_html_e( 'Updating…', 'pexalvo-side-cart' ); ?></span>
        </div>
    </aside>
    <?php if ( 'yes' === $settings['show_floating_button'] ) : ?>
        <button class="pexalvo-floating" type="button" data-pexalvo-open aria-haspopup="dialog" aria-controls="pexalvo-dialog" aria-label="<?php esc_attr_e( 'Open cart', 'pexalvo-side-cart' ); ?>"><span class="pexalvo-floating-icon"><?php echo wp_kses( $launcher['icon'], $launcher['markup'] ); ?></span><span class="pexalvo-count"><?php echo esc_html( $launcher['count'] ); ?></span></button>
    <?php endif; ?>
</div>
<?php
};
