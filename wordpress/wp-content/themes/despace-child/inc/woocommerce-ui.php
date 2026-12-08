<?php
/**
 * DeSpace Child Theme — Storefront UI Helpers, WooCommerce Presentation Hooks, Commerce Stepper, Sticky Bar & My Account Navigation.
 *
 * @package DeSpace_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter('woocommerce_catalog_orderby', function ($options) {
	$labels = array(
		'menu_order' => despace_t('Default sorting', 'Sắp xếp mặc định'),
		'popularity' => despace_t('Sort by popularity', 'Sắp xếp theo độ phổ biến'),
		'rating'     => despace_t('Sort by average rating', 'Sắp xếp theo đánh giá'),
		'date'       => despace_t('Sort by latest', 'Sắp xếp theo mới nhất'),
		'price'      => despace_t('Sort by price: low to high', 'Giá: thấp đến cao'),
		'price-desc' => despace_t('Sort by price: high to low', 'Giá: cao đến thấp'),
	);
	foreach ($labels as $key => $label) {
		if (isset($options[$key])) {
			$options[$key] = $label;
		}
	}
	return $options;
});

add_filter('woocommerce_breadcrumb_defaults', function ($defaults) {
	$defaults['home'] = despace_t('Home', 'Trang chủ');
	return $defaults;
});

// Astra ships its own header/footer markup helpers that conflict with ours
function despace_remove_astra_markup()
{
	remove_action('astra_header', 'astra_header_markup');
	remove_action('astra_footer', 'astra_footer_markup');
}
add_action('wp', 'despace_remove_astra_markup');

// Keep content wrappers predictable on WooCommerce pages
add_filter('body_class', function ($classes) {
	$classes[] = 'despace';
	return $classes;
});

// ---------------------------------------------------------------- helpers
function despace_svg($name)
{
	$icons = array(
		'cart'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1.6"/><circle cx="19" cy="21" r="1.6"/><path d="M2.5 3h2l2.4 12.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6l1.4-8H6"/></svg>',
		'heart'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21.2l7.8-7.8 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>',
		'eye'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
		'user'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
		'bag'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>',
		'truck'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="5" width="14" height="12" rx="2"/><path d="M15 9h4l4 4v4h-8z"/><circle cx="6" cy="19" r="2"/><circle cx="18" cy="19" r="2"/></svg>',
		'refresh'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M23 4v6h-6M1 20v-6h6"/><path d="M3.5 9a9 9 0 0 1 14.9-3.4L23 10M1 14l4.6 4.4A9 9 0 0 0 20.5 15"/></svg>',
		'shield'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
		'plus'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
		'burger'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>',
		'facebook' => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>',
		'instagram' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><line x1="17.5" y1="6.5" x2="17.5" y2="6.5" stroke-linecap="round" stroke-width="3"/></svg>',
		'youtube'  => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M22.5 6.4a3 3 0 0 0-2.1-2.1C18.5 3.8 12 3.8 12 3.8s-6.5 0-8.4.5A3 3 0 0 0 1.5 6.4 31 31 0 0 0 1 12a31 31 0 0 0 .5 5.6 3 3 0 0 0 2.1 2.1c1.9.5 8.4.5 8.4.5s6.5 0 8.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 23 12a31 31 0 0 0-.5-5.6zM9.8 15.4V8.6L15.9 12z"/></svg>',
		'pin'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
		'phone'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3A19.5 19.5 0 0 1 5.2 13 19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.4 2.1L8.1 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.6 1.9z"/></svg>',
		'mail'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>',
		'trash'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>',
		'close'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
		'share'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>',
		'arrow-up' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/></svg>',
		'copy'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>',
		'check'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
		'home'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
		'search'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
		'grid'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>',
	);
	return isset($icons[$name]) ? $icons[$name] : '';
}

function despace_wc_active()
{
	return class_exists('WooCommerce');
}

// ---------------------------------------------------------------- single product: Buy Now
function despace_buy_now_button()
{
	echo '<button type="button" class="f-buy-now" id="despace-buy-now">' . esc_html(despace_t('Buy Now', 'Mua ngay')) . '</button>';
}
add_action('woocommerce_after_add_to_cart_button', 'despace_buy_now_button');

// quantity stepper buttons markup
function despace_qty_buttons()
{
	echo '<div class="f-stepper"><button type="button" class="f-qty-minus" aria-label="' . esc_attr(despace_t('Decrease quantity', 'Giảm số lượng')) . '">−</button>';
}
function despace_qty_buttons_after()
{
	echo '<button type="button" class="f-qty-plus" aria-label="' . esc_attr(despace_t('Increase quantity', 'Tăng số lượng')) . '">+</button></div>';
}
add_action('woocommerce_before_add_to_cart_quantity', 'despace_qty_buttons');
add_action('woocommerce_after_add_to_cart_quantity', 'despace_qty_buttons_after');

// hide default quantity input styling conflicts
add_filter('woocommerce_quantity_input_classes', function ($classes) {
	$classes[] = 'f-qty-input';
	return $classes;
});

// ---------------------------------------------------------------- misc
// Price display: keep VND cleanly formatted on right in both VI & EN modes (avoid ₫1.500.000)
add_filter('woocommerce_price_format', function ($format, $currency_pos) {
	return '%2$s&nbsp;%1$s';
}, 20, 2);
add_filter('pre_option_woocommerce_currency_pos', function () {
	return 'right_space';
});

// Translate WooCommerce "Shipment" package label cleanly for Vietnamese storefront
add_filter( 'woocommerce_shipping_package_name', function ( $name, $i, $package ) {
	if ( function_exists( 'despace_t' ) ) {
		return despace_t( 'Shipping', 'Vận chuyển' );
	}
	return $name;
}, 20, 3 );

/**
 * Render unified 3-Step Commerce Stepper (01 Cart -> 02 Checkout -> 03 Complete).
 *
 * @param int $active_step 1 = Cart, 2 = Checkout, 3 = Order Received.
 */
function despace_render_commerce_stepper( int $active_step = 1 ): void {
	$steps = array(
		1 => despace_t( 'Shopping Cart', 'Giỏ hàng' ),
		2 => despace_t( 'Checkout', 'Thanh toán' ),
		3 => despace_t( 'Order Complete', 'Hoàn tất' ),
	);
	echo '<nav class="ds-commerce-stepper" aria-label="' . esc_attr( despace_t( 'Checkout progress', 'Tiến trình đặt hàng' ) ) . '">';
	foreach ( $steps as $num => $label ) {
		$cls = ( $num < $active_step ) ? 'is-done' : ( $num === $active_step ? 'is-active' : '' );
		echo '<div class="ds-commerce-step ' . esc_attr( $cls ) . '"' . ( $num === $active_step ? ' aria-current="step"' : '' ) . '>';
		echo '<span class="ds-commerce-step__num">' . ( $num < $active_step ? '✓' : '0' . (int) $num ) . '</span>';
		echo '<span>' . esc_html( $label ) . '</span>';
		echo '</div>';
		if ( $num < 3 ) {
			echo '<span class="ds-commerce-step__line ' . ( $num < $active_step ? 'is-done' : '' ) . '" aria-hidden="true"></span>';
		}
	}
	echo '</nav>';
}

// 1. Stepper on Classic Cart
add_action( 'woocommerce_before_cart', function () {
	despace_render_commerce_stepper( 1 );
}, 5 );

// 2. Verified Active Store Coupons Quick-Apply Ribbon on Cart (ONLY real published WooCommerce coupons)
add_action( 'woocommerce_before_cart', function () {
	if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return;
	}
	$verified_coupons = array();
	foreach ( array( 'DESPACE10', 'DESPACE500K' ) as $cand ) {
		$c = despace_get_verified_coupon( $cand );
		if ( $c && ! isset( $verified_coupons[ $c['code'] ] ) ) {
			$verified_coupons[ $c['code'] ] = $c;
		}
	}
	if ( empty( $verified_coupons ) ) {
		return;
	}
	?>
	<div class="ds-cart-voucher-ribbon" role="region" aria-label="<?php echo esc_attr( despace_t( 'Active store vouchers', 'Mã ưu đãi đang hoạt động' ) ); ?>">
		<div class="ds-cart-voucher-ribbon__lead">
			<span class="ds-cart-voucher-ribbon__icon" aria-hidden="true">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
			</span>
			<span><?php echo esc_html( despace_t( 'Active store vouchers — click to apply:', 'Mã ưu đãi đang áp dụng — chạm để nhập nhanh:' ) ); ?></span>
		</div>
		<div class="ds-cart-voucher-chips">
			<?php foreach ( $verified_coupons as $vc ) : ?>
				<button type="button" class="ds-cart-voucher-chip" data-quick-coupon="<?php echo esc_attr( $vc['code'] ); ?>">
					<code><?php echo esc_html( $vc['code'] ); ?></code>
					<small><?php echo esc_html( despace_is_vi() ? $vc['label_vi'] : $vc['label_en'] ); ?></small>
				</button>
			<?php endforeach; ?>
		</div>
	</div>
	<script>
	(function () {
		if (window.__dsQuickCouponBound) return;
		window.__dsQuickCouponBound = true;
		document.addEventListener('click', function (e) {
			var btn = e.target.closest('.ds-cart-voucher-chip[data-quick-coupon]');
			if (!btn) return;
			var code = btn.getAttribute('data-quick-coupon');
			var inp = document.querySelector('#coupon_code, input[name="coupon_code"]');
			var applyBtn = document.querySelector('button[name="apply_coupon"], input[name="apply_coupon"]');
			if (inp && code) {
				inp.value = code;
				inp.dispatchEvent(new Event('input', { bubbles: true }));
				if (applyBtn) {
					applyBtn.click();
				}
			}
		});
	})();
	</script>
	<?php
} );

// 3. Verified Trust Strip inside Cart Totals Summary Card
add_action( 'woocommerce_after_cart_totals', function () {
	?>
	<div class="ds-cart-trust-strip">
		<div class="ds-cart-trust-pill">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
			<span><?php echo esc_html( despace_t( 'Secure Checkout', 'Thanh toán bảo mật' ) ); ?></span>
		</div>
		<div class="ds-cart-trust-pill">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
			<span><?php echo esc_html( despace_t( 'White-Glove Inspection', 'Đồng kiểm khi nhận hàng' ) ); ?></span>
		</div>
	</div>
	<?php
} );

// 4. Stepper on Checkout & Order Received
add_action( 'woocommerce_before_checkout_form', function () {
	if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
		return;
	}
	despace_render_commerce_stepper( 2 );
}, 5 );

add_action( 'woocommerce_before_thankyou', function () {
	despace_render_commerce_stepper( 3 );
}, 5 );

// Add "New" badge to genuinely new products (limit to top 3 newest)
function despace_is_new_product($product_id)
{
	static $new_ids = null;
	if (null === $new_ids) {
		$recent = get_posts(array(
			'post_type'      => 'product',
			'posts_per_page' => 3,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
			'post_status'    => 'publish',
		));
		$new_ids = is_array($recent) ? $recent : array();
	}
	return in_array((int) $product_id, $new_ids, true);
}

// ---------------------------------------------------------------- Sticky Add to Cart Bar
function despace_sticky_single_bar()
{
	if (! is_singular('product')) {
		return;
	}
	$product = wc_get_product(get_the_ID());
	if (! $product) {
		return;
	}
	$img_url = wp_get_attachment_image_url($product->get_image_id(), 'woocommerce_thumbnail')
		?: wp_get_attachment_image_url($product->get_image_id(), 'full');
?>
	<div class="f-sticky-bar" id="despace-sticky-bar" aria-label="<?php echo esc_attr(despace_t('Quick add to cart', 'Mua nhanh')); ?>">
		<div class="f-sticky-bar-inner">
			<div class="f-sticky-bar-left">
				<?php if ($img_url) : ?>
					<div class="f-sticky-img-box">
						<img src="<?php echo esc_url($img_url); ?>" alt="" class="f-sticky-img" width="44" height="44" loading="lazy" />
					</div>
				<?php endif; ?>
				<div class="f-sticky-meta">
					<strong title="<?php echo esc_attr($product->get_name()); ?>"><?php echo esc_html($product->get_name()); ?></strong>
					<span class="f-sticky-price"><?php echo wp_kses_post(wc_price($product->get_price())); ?></span>
				</div>
			</div>
			<div class="f-sticky-bar-right">
				<?php if ($product->is_in_stock()) : ?>
					<button type="button" class="f-btn f-btn--primary f-sticky-add-btn" data-product_id="<?php echo esc_attr($product->get_id()); ?>">
						<?php echo despace_svg('cart'); ?> <span><?php echo esc_html(despace_t('Add to Cart', 'Thêm vào giỏ')); ?></span>
					</button>
				<?php else : ?>
					<button type="button" class="f-btn f-btn--disabled" disabled>
						<?php echo esc_html(despace_t('Out of stock', 'Hết hàng')); ?>
					</button>
				<?php endif; ?>
			</div>
		</div>
	</div>
<?php
}
add_action('wp_footer', 'despace_sticky_single_bar');

// ---------------------------------------------------------------- My Account Customizations
function despace_luxury_account_menu_items($items)
{
	// Remove downloads (DeSpace sells luxury physical furniture)
	unset($items['downloads']);

	$custom_items = array();
	foreach ($items as $endpoint => $label) {
		if ('dashboard' === $endpoint) {
			$custom_items[$endpoint] = despace_t('Overview', 'Tổng quan');
		} elseif ('orders' === $endpoint) {
			$custom_items[$endpoint] = despace_t('Order History', 'Lịch sử đơn hàng');
		} elseif ('edit-address' === $endpoint) {
			$custom_items[$endpoint] = despace_t('Addresses', 'Sổ địa chỉ nhận hàng');
		} elseif ('edit-account' === $endpoint) {
			$custom_items[$endpoint] = despace_t('Account & Security', 'Thông tin & Mật khẩu');
		} elseif ('customer-logout' === $endpoint) {
			// Add Wishlist item before logout
			$custom_items['wishlist'] = despace_t('My Wishlist', 'Sản phẩm yêu thích');
			$custom_items[$endpoint]  = despace_t('Sign Out', 'Đăng xuất');
		} else {
			$custom_items[$endpoint]  = $label;
		}
	}
	return $custom_items;
}
add_filter('woocommerce_account_menu_items', 'despace_luxury_account_menu_items', 99);

function despace_account_endpoint_url($url, $endpoint, $value, $permalink)
{
	if ('wishlist' === $endpoint) {
		return home_url('/wishlist/');
	}
	return $url;
}
add_filter('woocommerce_get_endpoint_url', 'despace_account_endpoint_url', 10, 4);
