<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// Template variables are local to PEXALVO_Plugin::get_cart_content_html().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$settings = $pexalvo_settings;
$cart = WC()->cart;
?>
<div class="pexalvo-inner">
<?php if ( ! $cart || $cart->is_empty() ) : ?>
    <div class="pexalvo-empty">
        <div class="pexalvo-empty-icon" aria-hidden="true">
            <svg viewBox="0 0 32 32" focusable="false"><path d="M2.5 4.5h4l2.6 15.2h15.2l3.2-10.4H8.1M12 26a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm14 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z"/></svg>
        </div>
        <p><?php echo esc_html( $settings['empty_text'] ); ?></p>
        <a class="pexalvo-shop-link" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
            <span><?php echo esc_html( $settings['continue_text'] ); ?></span>
            <svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M4 10h11m-4-4 4 4-4 4"/></svg>
        </a>
    </div>
<?php else : ?>
    <div class="pexalvo-items">
    <?php foreach ( $cart->get_cart() as $cart_key => $item ) :
        $product = $item['data'];
        if ( ! $product || ! $product->exists() || $item['quantity'] <= 0 ) continue;
        $product_id = $item['product_id'];
        $permalink = $product->is_visible() ? $product->get_permalink( $item ) : '';
        $thumb = $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) );
        $name = $product->get_name();
        $is_variation = $product->is_type( 'variation' );
        if ( $is_variation ) {
            $parent_product = wc_get_product( $product->get_parent_id() );
            if ( $parent_product ) $name = $parent_product->get_name();
        }
        $is_gift = ! empty( $item['pexalvo_gift'] );
        $details_item = $item;
        if ( $is_variation ) {
            // Newer WooCommerce accepts an explicit display name.
            if ( ( new ReflectionFunction( 'wc_get_formatted_cart_item_data' ) )->getNumberOfParameters() < 3 ) {
                // Older WooCommerce suppresses attributes found in the product name.
                // Change only a rendering copy; never mutate the cart product.
                $details_item['data'] = clone $product;
                $details_item['data']->set_name( '' );
            }
        }
        $formatted_details = wc_get_formatted_cart_item_data( $details_item, false, $is_variation ? '' : $name );
        $line = $cart->get_product_subtotal( $product, $item['quantity'] );
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WooCommerce filter.
        $quantity_args = apply_filters( 'woocommerce_quantity_input_args', array(
            'input_value' => $item['quantity'],
            'min_value'   => $product->get_min_purchase_quantity(),
            'max_value'   => $product->get_max_purchase_quantity(),
            'step'        => 1,
        ), $product );
        $min = max( 0, (float) $quantity_args['min_value'] );
        $max = (float) $quantity_args['max_value'];
        $step = max( 0.0001, (float) $quantity_args['step'] );
        if ( $max < 0 ) $max = 9999;
        /* translators: %s: product name. */
        $remove_label = sprintf( __( 'Remove %s', 'pexalvo-side-cart' ), $name );
        /* translators: %s: product name. */
        $quantity_label = sprintf( __( 'Quantity for %s', 'pexalvo-side-cart' ), $name );
    ?>
        <?php $details_id = 'pexalvo-details-' . sanitize_html_class( $cart_key ); ?>
        <div class="pexalvo-item" data-cart-key="<?php echo esc_attr( $cart_key ); ?>">
            <div class="pexalvo-thumb"><?php if ( $permalink ) : ?><a href="<?php echo esc_url( $permalink ); ?>"><?php echo wp_kses_post( $thumb ); ?></a><?php else : echo wp_kses_post( $thumb ); endif; ?></div>
            <div class="pexalvo-item-main">
                <div class="pexalvo-item-head">
                    <div class="pexalvo-product-info"><?php if ( $permalink ) : ?><a class="pexalvo-name" href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $name ); ?></a><?php else : ?><span class="pexalvo-name"><?php echo esc_html( $name ); ?></span><?php endif; ?><?php if ( '' !== trim( $formatted_details ) ) : ?><button type="button" class="pexalvo-details-toggle" data-pexalvo-details aria-expanded="false" aria-controls="<?php echo esc_attr( $details_id ); ?>"><?php echo esc_html( $settings['details_text'] ); ?> <span aria-hidden="true">⌄</span></button><div class="pexalvo-product-details" id="<?php echo esc_attr( $details_id ); ?>" hidden><?php echo wp_kses_post( $formatted_details ); ?></div><?php endif; ?></div>
                    <?php if ( ! $is_gift ) : ?><button type="button" class="pexalvo-remove" data-pexalvo-remove="<?php echo esc_attr( $cart_key ); ?>" aria-label="<?php echo esc_attr( $remove_label ); ?>">×</button><?php endif; ?>
                </div>
                <div class="pexalvo-item-foot"><?php if ( $is_gift ) : ?><span class="pexalvo-gift-label"><?php echo esc_html( $settings['gift_label'] ); ?></span><?php else : ?><div class="pexalvo-qty" role="group" aria-label="<?php echo esc_attr( $quantity_label ); ?>"><button type="button" data-pexalvo-dec aria-label="<?php esc_attr_e( 'Decrease quantity', 'pexalvo-side-cart' ); ?>">−</button><input type="number" inputmode="decimal" aria-label="<?php echo esc_attr( $quantity_label ); ?>" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="<?php echo esc_attr( $step ); ?>" value="<?php echo esc_attr( $item['quantity'] ); ?>" data-pexalvo-qty><button type="button" data-pexalvo-inc aria-label="<?php esc_attr_e( 'Increase quantity', 'pexalvo-side-cart' ); ?>">+</button></div><?php endif; ?><div class="pexalvo-line-total"><?php echo $is_gift ? esc_html( $settings['free_label'] ) : wp_kses_post( $line ); ?></div></div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>

    <?php
    $shipping_progress = 'yes' === $settings['show_shipping_progress'] ? PEXALVO_Plugin::instance()->shipping_progress() : null;
    if ( null !== $shipping_progress ) :
        $remaining = $shipping_progress['remaining'];
        $pct = $shipping_progress['percent'];
    ?>
        <div class="pexalvo-shipping-progress">
            <p><?php if ( $remaining > 0 ) { echo wp_kses_post( str_replace( '{amount}', wc_price( $remaining ), $settings['shipping_remaining'] ) ); } else { echo esc_html( $settings['shipping_unlocked'] ); } ?></p>
            <div class="pexalvo-progress-track" role="progressbar" aria-label="<?php esc_attr_e( 'Free shipping progress', 'pexalvo-side-cart' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( round( $pct ) ); ?>"><span style="width:<?php echo esc_attr( round( $pct, 2 ) ); ?>%"></span></div>
        </div>
    <?php endif; ?>

    <?php if ( 'yes' === $settings['show_cross_sells'] && absint( $settings['cross_sell_limit'] ) > 0 ) :
        $ids = array_slice( array_unique( array_map( 'absint', $cart->get_cross_sells() ) ), 0, absint( $settings['cross_sell_limit'] ) );
        $cross = array_filter( array_map( 'wc_get_product', $ids ) );
        if ( $cross ) : ?>
        <section class="pexalvo-cross-sells" data-slide-animation="<?php echo esc_attr( $settings['cross_sell_animation'] ?? 'no' ); ?>" data-auto-slide="<?php echo esc_attr( $settings['cross_sell_autoplay'] ?? 'no' ); ?>" aria-label="<?php echo esc_attr( $settings['recommendations_title'] ); ?>"><h3><?php echo esc_html( $settings['recommendations_title'] ); ?></h3><div class="pexalvo-cross-track">
            <?php $slide = 0; foreach ( $cross as $p ) : if ( ! $p->is_visible() ) continue; ?>
                <article class="pexalvo-cross" data-pexalvo-slide="<?php echo esc_attr( $slide ); ?>" <?php echo 0 !== $slide ? 'hidden' : ''; ?>><a class="pexalvo-cross-image" href="<?php echo esc_url( $p->get_permalink() ); ?>"><?php echo wp_kses_post( $p->get_image( 'woocommerce_thumbnail' ) ); ?></a><div class="pexalvo-cross-info"><a href="<?php echo esc_url( $p->get_permalink() ); ?>"><span><?php echo esc_html( $p->get_name() ); ?></span></a><strong><?php echo wp_kses_post( $p->get_price_html() ); ?></strong></div><?php if ( 'yes' === $settings['ajax_recommendations'] && $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock() ) : ?><button type="button" data-pexalvo-add="<?php echo esc_attr( $p->get_id() ); ?>"><?php echo esc_html( $settings['recommendation_add'] ); ?></button><?php else : ?><a class="pexalvo-options" href="<?php echo esc_url( $p->get_permalink() ); ?>"><?php echo esc_html( $settings['recommendation_options'] ); ?></a><?php endif; ?></article>
            <?php $slide++; endforeach; ?>
        </div><?php if ( $slide > 1 ) : ?><div class="pexalvo-cross-dots" role="group" aria-label="<?php esc_attr_e( 'Choose a recommendation', 'pexalvo-side-cart' ); ?>"><?php for ( $dot = 0; $dot < $slide; $dot++ ) : ?><?php
            /* translators: %d: recommendation position in the carousel. */
            $recommendation_label = sprintf( __( 'Recommendation %d', 'pexalvo-side-cart' ), $dot + 1 );
            ?><button type="button" data-pexalvo-dot="<?php echo esc_attr( $dot ); ?>" aria-label="<?php echo esc_attr( $recommendation_label ); ?>" aria-pressed="<?php echo 0 === $dot ? 'true' : 'false'; ?>"></button><?php endfor; ?></div><?php endif; ?></section>
        <?php endif; endif; ?>

    <?php
    $discount_total = (float) $cart->get_discount_total();
    if ( $cart->display_prices_including_tax() ) {
        $discount_total += (float) $cart->get_discount_tax();
    }
    ?>
    <div class="pexalvo-checkout-area">
    <?php if ( $cart->needs_shipping() && $cart->show_shipping() ) :
        $shipping_packages = WC()->shipping()->get_packages();
        foreach ( $shipping_packages as $package_index => $shipping_package ) :
            $shipping_rates = $shipping_package['rates'] ?? array();
            if ( count( $shipping_rates ) < 2 ) continue;
            $chosen_rate = wc_get_chosen_shipping_method_for_package( $package_index, $shipping_package );
            /* translators: %d: shipping package number. */
            $package_label = count( $shipping_packages ) > 1 ? sprintf( __( 'Shipping package %d', 'pexalvo-side-cart' ), $package_index + 1 ) : $settings['shipping_label'];
            $rate_input_id = 'pexalvo-shipping-' . $package_index;
        ?>
        <div class="pexalvo-shipping-methods" data-pexalvo-package="<?php echo esc_attr( $package_index ); ?>" data-chosen-rate="<?php echo esc_attr( $chosen_rate ); ?>">
            <?php if ( count( $shipping_packages ) > 1 ) : ?><label for="<?php echo esc_attr( $rate_input_id ); ?>"><?php echo esc_html( $package_label ); ?></label><?php endif; ?>
            <div class="pexalvo-shipping-select">
            <select id="<?php echo esc_attr( $rate_input_id ); ?>" name="pexalvo_shipping_method[<?php echo esc_attr( $package_index ); ?>]" aria-label="<?php echo esc_attr( $package_label ); ?>" data-pexalvo-shipping>
                <?php foreach ( $shipping_rates as $shipping_rate ) : ?>
                    <option value="<?php echo esc_attr( $shipping_rate->get_id() ); ?>" <?php selected( $chosen_rate, $shipping_rate->get_id() ); ?>><?php echo esc_html( wp_strip_all_tags( wc_cart_totals_shipping_method_label( $shipping_rate ) ) ); ?></option>
                <?php endforeach; ?>
            </select>
            </div>
        </div>
    <?php endforeach; endif; ?>
    <?php if ( 'yes' === $settings['show_coupon'] && wc_coupons_enabled() ) : ?>
        <form id="pexalvo-coupon-form" class="pexalvo-coupon-form" aria-label="<?php echo esc_attr( $settings['coupon_title'] ); ?>"><label class="screen-reader-text" for="pexalvo-coupon-code"><?php echo esc_html( $settings['coupon_placeholder'] ); ?></label><input id="pexalvo-coupon-code" type="text" maxlength="100" autocomplete="off" name="coupon" placeholder="<?php echo esc_attr( $settings['coupon_placeholder'] ); ?>"><button type="submit"><?php echo esc_html( $settings['coupon_button'] ); ?></button></form>
        <?php if ( $cart->get_applied_coupons() ) : ?><div class="pexalvo-coupons"><?php foreach ( $cart->get_applied_coupons() as $coupon ) : ?><span><?php echo esc_html( $coupon ); ?><button type="button" data-pexalvo-remove-coupon="<?php echo esc_attr( $coupon ); ?>" aria-label="<?php esc_attr_e( 'Remove coupon', 'pexalvo-side-cart' ); ?>">×</button></span><?php endforeach; ?></div><?php endif; ?>
    <?php endif; ?>
    <div class="pexalvo-summary">
        <div><span><?php echo esc_html( $settings['shipping_label'] ); ?></span><strong><?php echo wp_kses_post( PEXALVO_Plugin::instance()->cart_shipping_total_html() ); ?></strong></div>
        <?php if ( $discount_total > 0 ) : ?><div><span><?php echo esc_html( $settings['discount_label'] ); ?></span><strong>-<?php echo wp_kses_post( wc_price( $discount_total ) ); ?></strong></div><?php endif; ?>
        <div class="pexalvo-total-row"><span><?php echo esc_html( $settings['total_label'] ); ?></span><strong><?php echo wp_kses_post( $cart->get_total() ); ?></strong></div>
    </div>
    <div class="pexalvo-actions"><a class="pexalvo-checkout" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php echo esc_html( $settings['checkout_text'] ); ?></a><a class="pexalvo-view-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php echo esc_html( $settings['view_cart_text'] ); ?></a></div></div>
<?php endif; ?>
</div>
<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
