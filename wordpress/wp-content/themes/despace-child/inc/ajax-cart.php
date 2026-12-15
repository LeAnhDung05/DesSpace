<?php
/**
 * DeSpace Child Theme — Cart Totals Guard, Cart Fragments, Mini-Cart Drawer & AJAX Cart / Buy Now Endpoints.
 *
 * @package DeSpace_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------- Auto-clean ghost cart totals
function despace_prevent_ghost_cart_totals($cart)
{
	if (! $cart) {
		return;
	}
	if ($cart->is_empty()) {
		if ((float) $cart->get_total('edit') > 0 || (float) $cart->get_subtotal() > 0) {
			$cart->empty_cart(false);
		}
	} else {
		$has_invalid = false;
		foreach ($cart->get_cart() as $key => $item) {
			if (empty($item['data']) || ! $item['data']->exists() || 'trash' === $item['data']->get_status()) {
				$cart->remove_cart_item($key);
				$has_invalid = true;
			}
		}
		if ($has_invalid) {
			$cart->calculate_totals();
		}
	}
}
add_action('woocommerce_cart_loaded_from_session', 'despace_prevent_ghost_cart_totals', 20);

// ---------------------------------------------------------------- cart fragment (AJAX cart count)
function despace_cart_fragment($fragments)
{
	ob_start();
	despace_cart_icon_html();
	$fragments['.f-cart-js'] = ob_get_clean();
	$count = (despace_wc_active() && WC()->cart) ? WC()->cart->get_cart_contents_count() : 0;
	$display = ($count > 0) ? '' : 'style="display:none;"';
	$fragments['span.f-cart-bnav-count'] = '<span class="f-bnav-badge f-cart-bnav-count" ' . $display . '>' . esc_html($count) . '</span>';
	return $fragments;
}
add_filter('woocommerce_add_to_cart_fragments', 'despace_cart_fragment');

function despace_cart_icon_html()
{
	if (! despace_wc_active() || ! WC()->cart) {
		return;
	}
	$count = WC()->cart->get_cart_contents_count();
	if ($count === 0 && ((float) WC()->cart->get_total('edit') > 0 || (float) WC()->cart->get_subtotal() > 0)) {
		WC()->cart->empty_cart(false);
	}
	$total = WC()->cart->get_cart_total();
?>
	<a class="f-cart-btn f-cart-js" href="<?php echo esc_url(wc_get_cart_url()); ?>" aria-label="<?php echo esc_attr(despace_t('Cart', 'Giỏ hàng')); ?>">
		<span class="f-icon-btn"><?php echo despace_svg('cart'); ?><span class="f-badge"><?php echo esc_html($count); ?></span></span>
		<span class="f-cart-total"><?php echo wp_kses_post($total); ?></span>
	</a>
<?php
}

// ---------------------------------------------------------------- AJAX Buy Now
function despace_ajax_buy_now() {
	check_ajax_referer( 'despace_filter', 'nonce' );
	$data         = wp_unslash( $_POST );
	$product_id   = absint( $data['add-to-cart'] ?? 0 );
	$variation_id = absint( $data['variation_id'] ?? 0 );
	$qty          = wc_stock_amount( $data['quantity'] ?? 1 );

	if ( ! $product_id || ! wc_get_product( $variation_id ?: $product_id ) ) {
		wp_send_json_error( despace_t( 'Product not found.', 'Không tìm thấy sản phẩm.' ) );
	}

	if ( ! is_user_logged_in() && 'yes' !== get_option( 'woocommerce_enable_guest_checkout', 'yes' ) ) {
		$login_url = add_query_arg(
			array(
				'action'      => 'login',
				'redirect_to' => urlencode( wc_get_checkout_url() ),
			),
			despace_safe_wc_page_url( 'myaccount', '/tai-khoan/' )
		);
		wp_send_json_error( array(
			'require_login' => true,
			'redirect'      => $login_url,
			'message'       => despace_t( 'Please sign in to proceed with your order.', 'Quý khách vui lòng đăng nhập để tiến hành mua hàng.' ),
		) );
	}

	$attributes = array();
	foreach ( $data as $key => $value ) {
		if ( is_string( $key ) && 0 === strpos( $key, 'attribute_' ) ) {
			$attributes[ sanitize_text_field( $key ) ] = sanitize_text_field( $value );
		}
	}

	$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $qty, $variation_id, $attributes );
	if ( ! $passed ) {
		wp_send_json_error( despace_t( 'Please choose product options first.', 'Vui lòng chọn các tùy chọn sản phẩm trước.' ) );
	}

	if ( ! function_exists( 'WC' ) ) {
		wp_send_json_error( despace_t( 'Cart is currently unavailable.', 'Giỏ hàng hiện không khả dụng.' ) );
	}
	if ( is_null( WC()->cart ) && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}
	if ( is_null( WC()->cart ) ) {
		wp_send_json_error( despace_t( 'Cart is currently unavailable.', 'Giỏ hàng hiện không khả dụng.' ) );
	}

	$added = WC()->cart->add_to_cart( $product_id, max( 1, $qty ), $variation_id, $attributes );
	if ( ! $added ) {
		wp_send_json_error( despace_t( 'Could not add the product to the cart.', 'Không thể thêm sản phẩm vào giỏ hàng.' ) );
	}
	WC()->cart->calculate_totals();
	wp_send_json_success(array('redirect' => wc_get_checkout_url()));
}
add_action('wp_ajax_despace_buy_now', 'despace_ajax_buy_now');
add_action('wp_ajax_nopriv_despace_buy_now', 'despace_ajax_buy_now');

// ---------------------------------------------------------------- AJAX cart state (sync header with block cart)
function despace_ajax_cart_state()
{
	check_ajax_referer('despace_filter', 'nonce');
	ob_start();
	despace_cart_icon_html();
	wp_send_json_success(array('html' => ob_get_clean()));
}
add_action('wp_ajax_despace_cart_state', 'despace_ajax_cart_state');
add_action('wp_ajax_nopriv_despace_cart_state', 'despace_ajax_cart_state');

// ---------------------------------------------------------------- Mini-Cart Drawer
function despace_render_cart_drawer_html()
{
	if (! despace_wc_active() || ! WC()->cart) {
		return '<div class="f-drawer-empty"><span class="f-drawer-empty-icon">🛋️</span><h4>' . esc_html(despace_t('Your cart is empty', 'Giỏ hàng đang trống')) . '</h4></div>';
	}

	$cart       = WC()->cart;
	$items      = $cart->get_cart();
	$item_count = $cart->get_cart_contents_count();
	$subtotal   = (float) $cart->get_subtotal();
	$threshold  = despace_get_free_shipping_threshold();
	$diff       = max( 0.0, $threshold - $subtotal );
	$percent    = min( 100, round( ( $subtotal / max( 1.0, $threshold ) ) * 100 ) );

	ob_start();
?>
	<div class="f-drawer-header">
		<h3><?php echo esc_html(despace_t('Your Cart', 'Giỏ hàng của bạn')); ?> <span class="f-drawer-count">(<?php echo esc_html($item_count); ?>)</span></h3>
		<button type="button" class="f-drawer-close" id="despace-drawer-close" aria-label="<?php echo esc_attr(despace_t('Close cart', 'Đóng giỏ hàng')); ?>">
			<?php echo despace_svg('close'); ?>
		</button>
	</div>

	<?php if ($item_count > 0) : ?>
		<!-- Freeship progress bar -->
		<div class="f-drawer-freeship">
			<div class="f-freeship-msg">
				<?php if ( $diff > 0 ) : ?>
					<?php echo esc_html( despace_t( 'Add', 'Mua thêm' ) ); ?> <strong><?php echo wp_kses_post( wc_price( $diff ) ); ?></strong> <?php echo esc_html( despace_t( 'more for', 'để được' ) ); ?> <strong><?php echo esc_html( despace_t( 'FREE Shipping!', 'MIỄN PHÍ VẬN CHUYỂN!' ) ); ?></strong>
				<?php else : ?>
					<span style="color:var(--f-green)">🎉 <?php echo esc_html(despace_t('You qualify for', 'Bạn được hưởng')); ?> <strong><?php echo esc_html(despace_t('FREE Shipping!', 'MIỄN PHÍ VẬN CHUYỂN!')); ?></strong></span>
				<?php endif; ?>
			</div>
			<div class="f-freeship-bar">
				<div class="f-freeship-fill" style="width:<?php echo esc_attr($percent); ?>%"></div>
			</div>
		</div>

		<!-- Cart item list -->
		<div class="f-drawer-items">
			<?php
			foreach ($items as $cart_item_key => $cart_item) :
				$_product   = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);
				$product_id = apply_filters('woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key);

				if (! $_product || ! $_product->exists() || $cart_item['quantity'] <= 0) {
					continue;
				}

				$product_name      = apply_filters('woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key);
				$product_permalink = apply_filters('woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink($cart_item) : '', $cart_item, $cart_item_key);
				$thumbnail         = apply_filters(
					'woocommerce_cart_item_thumbnail',
					$_product->get_image(
						'woocommerce_thumbnail',
						array(
							'loading'  => 'eager',
							'decoding' => 'async',
							'sizes'    => '74px',
						)
					),
					$cart_item,
					$cart_item_key
				);
				$product_price     = apply_filters('woocommerce_cart_item_price', WC()->cart->get_product_price($_product), $cart_item, $cart_item_key);
				$quantity          = $cart_item['quantity'];
			?>
				<div class="f-drawer-item" data-cart-key="<?php echo esc_attr($cart_item_key); ?>">
					<div class="f-drawer-item-img">
						<?php echo $thumbnail; ?>
					</div>
					<div class="f-drawer-item-info">
						<a class="f-drawer-item-title" href="<?php echo esc_url($product_permalink); ?>">
							<?php echo wp_kses_post($product_name); ?>
						</a>
						<?php if (! empty($cart_item['variation'])) : ?>
							<div class="f-drawer-item-meta">
								<?php echo wc_get_formatted_cart_item_data($cart_item); ?>
							</div>
						<?php endif; ?>
						<div class="f-drawer-item-price">
							<?php echo wp_kses_post($product_price); ?>
						</div>
						<div class="f-drawer-item-actions">
							<div class="f-drawer-stepper">
								<button type="button" class="f-drawer-minus" data-key="<?php echo esc_attr($cart_item_key); ?>" aria-label="<?php echo esc_attr(despace_t('Decrease quantity', 'Giảm số lượng')); ?>">−</button>
								<span class="f-drawer-qty"><?php echo esc_html($quantity); ?></span>
								<button type="button" class="f-drawer-plus" data-key="<?php echo esc_attr($cart_item_key); ?>" aria-label="<?php echo esc_attr(despace_t('Increase quantity', 'Tăng số lượng')); ?>">+</button>
							</div>
							<button type="button" class="f-drawer-remove" data-key="<?php echo esc_attr($cart_item_key); ?>" aria-label="<?php echo esc_attr(despace_t('Remove item', 'Xóa sản phẩm')); ?>" title="<?php echo esc_attr(despace_t('Remove', 'Xóa')); ?>">
								<?php echo despace_svg('trash'); ?>
							</button>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<!-- Drawer Footer -->
		<div class="f-drawer-footer">
			<div class="f-drawer-subtotal">
				<span><?php echo esc_html(despace_t('Subtotal', 'Tạm tính')); ?></span>
				<strong class="f-drawer-subtotal-val"><?php echo wp_kses_post($cart->get_cart_subtotal()); ?></strong>
			</div>
			<div class="f-drawer-note"><?php echo esc_html(despace_t('Taxes and shipping calculated at checkout.', 'Thuế và phí vận chuyển được tính khi thanh toán.')); ?></div>
			<div class="f-drawer-btns">
				<a href="<?php echo esc_url(wc_get_cart_url()); ?>" class="f-btn f-btn--ghost"><?php echo esc_html(despace_t('View Cart', 'Xem giỏ hàng')); ?></a>
				<a href="<?php echo esc_url(wc_get_checkout_url()); ?>" class="f-btn f-btn--primary"><?php echo esc_html(despace_t('Checkout', 'Thanh toán')); ?> →</a>
			</div>
		</div>
	<?php else : ?>
		<div class="f-drawer-empty">
			<span class="f-drawer-empty-icon">🛋️</span>
			<h4><?php echo esc_html(despace_t('Your cart is empty', 'Giỏ hàng đang trống')); ?></h4>
			<p><?php echo esc_html(despace_t('Looks like you haven’t added anything to your cart yet.', 'Có vẻ như bạn chưa thêm sản phẩm nào vào giỏ hàng.')); ?></p>
			<a href="<?php echo esc_url(get_permalink(wc_get_page_id('shop'))); ?>" class="f-btn f-btn--accent" id="despace-drawer-shop-btn">
				<?php echo esc_html(despace_t('Explore products', 'Khám phá sản phẩm')); ?> →
			</a>
		</div>
	<?php endif; ?>
<?php
	return ob_get_clean();
}

function despace_ajax_get_cart_drawer()
{
	check_ajax_referer('despace_filter', 'nonce');
	$count = (despace_wc_active() && WC()->cart) ? WC()->cart->get_cart_contents_count() : 0;
	if ($count === 0 && WC()->cart && ((float) WC()->cart->get_total('edit') > 0 || (float) WC()->cart->get_subtotal() > 0)) {
		WC()->cart->empty_cart(false);
	}
	wp_send_json_success(array(
		'html'  => despace_render_cart_drawer_html(),
		'count' => $count,
		'total' => (despace_wc_active() && WC()->cart) ? WC()->cart->get_cart_total() : wc_price(0),
	));
}
add_action('wp_ajax_despace_get_cart_drawer', 'despace_ajax_get_cart_drawer');
add_action('wp_ajax_nopriv_despace_get_cart_drawer', 'despace_ajax_get_cart_drawer');

function despace_ajax_update_drawer_qty()
{
	check_ajax_referer('despace_filter', 'nonce');
	$key = sanitize_text_field($_POST['cart_key'] ?? '');
	$qty = isset($_POST['quantity']) ? max(0, (int) $_POST['quantity']) : 0;

	if ($key && WC()->cart) {
		if ($qty === 0) {
			WC()->cart->remove_cart_item($key);
		} else {
			WC()->cart->set_quantity($key, $qty, true);
		}
		WC()->cart->calculate_totals();
		if (WC()->cart->is_empty()) {
			WC()->cart->empty_cart(false);
		}
	}
	$count = (despace_wc_active() && WC()->cart) ? WC()->cart->get_cart_contents_count() : 0;
	wp_send_json_success(array(
		'html'  => despace_render_cart_drawer_html(),
		'count' => $count,
		'total' => (despace_wc_active() && WC()->cart) ? WC()->cart->get_cart_total() : wc_price(0),
	));
}
add_action('wp_ajax_despace_update_drawer_qty', 'despace_ajax_update_drawer_qty');
add_action('wp_ajax_nopriv_despace_update_drawer_qty', 'despace_ajax_update_drawer_qty');

function despace_ajax_remove_drawer_item()
{
	check_ajax_referer('despace_filter', 'nonce');
	$key = sanitize_text_field($_POST['cart_key'] ?? '');
	if ($key && WC()->cart) {
		WC()->cart->remove_cart_item($key);
		WC()->cart->calculate_totals();
		if (WC()->cart->is_empty()) {
			WC()->cart->empty_cart(false);
		}
	}
	$count = (despace_wc_active() && WC()->cart) ? WC()->cart->get_cart_contents_count() : 0;
	wp_send_json_success(array(
		'html'  => despace_render_cart_drawer_html(),
		'count' => $count,
		'total' => (despace_wc_active() && WC()->cart) ? WC()->cart->get_cart_total() : wc_price(0),
	));
}
add_action('wp_ajax_despace_remove_drawer_item', 'despace_ajax_remove_drawer_item');
add_action('wp_ajax_nopriv_despace_remove_drawer_item', 'despace_ajax_remove_drawer_item');

// ---------------------------------------------------------------- Wishlist & Cart AJAX Handlers
function despace_verify_cart_or_filter_nonce() {
	$sec = isset( $_POST['security'] ) ? sanitize_text_field( wp_unslash( $_POST['security'] ) ) : '';
	$non = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( $sec && ( wp_verify_nonce( $sec, 'despace_cart' ) || wp_verify_nonce( $sec, 'despace_wishlist' ) || wp_verify_nonce( $sec, 'despace_filter' ) ) ) {
		return true;
	}
	if ( $non && ( wp_verify_nonce( $non, 'despace_filter' ) || wp_verify_nonce( $non, 'despace_cart' ) || wp_verify_nonce( $non, 'despace_wishlist' ) ) ) {
		return true;
	}
	return false;
}

function despace_ajax_update_cart_qty() {
	if ( ! despace_verify_cart_or_filter_nonce() ) {
		wp_send_json_error( array( 'message' => despace_t( 'Session expired. Please reload and try again.', 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.' ) ), 403 );
	}
	$cart_key = sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ?? $_POST['cart_key'] ?? '' ) );
	$quantity = max( 0, intval( $_POST['quantity'] ?? $_POST['qty'] ?? 1 ) );

	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => despace_t( 'Cart is currently unavailable.', 'Giỏ hàng hiện không khả dụng.' ) ) );
	}

	if ( ! empty( $cart_key ) && isset( WC()->cart->get_cart()[ $cart_key ] ) ) {
		if ( $quantity === 0 ) {
			WC()->cart->remove_cart_item( $cart_key );
		} else {
			WC()->cart->set_quantity( $cart_key, $quantity );
		}
		WC()->cart->calculate_totals();
	}

	$subtotal   = (float) WC()->cart->get_subtotal();
	$item_count = (int) WC()->cart->get_cart_contents_count();
	$threshold  = despace_get_free_shipping_threshold();
	$remaining  = max( 0.00, $threshold - $subtotal );
	$percent    = min( 100.0, ( $subtotal / max( 1.0, $threshold ) ) * 100.0 );

	wp_send_json_success( array(
		'subtotal'       => $subtotal,
		'subtotal_html'  => wp_kses_post( wc_price( $subtotal ) ),
		'item_count'     => $item_count,
		'remaining'      => $remaining,
		'remaining_html' => wp_kses_post( wc_price( $remaining ) ),
		'percent'        => round( $percent, 1 ),
		'is_free'        => ( $remaining <= 0.00 ),
	) );
}
add_action('wp_ajax_despace_cart_update_qty', 'despace_ajax_update_cart_qty');
add_action('wp_ajax_nopriv_despace_cart_update_qty', 'despace_ajax_update_cart_qty');

function despace_ajax_remove_cart_item() {
	if ( ! despace_verify_cart_or_filter_nonce() ) {
		wp_send_json_error( array( 'message' => despace_t( 'Session expired. Please reload and try again.', 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.' ) ), 403 );
	}
	$cart_key = sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ?? $_POST['cart_key'] ?? '' ) );

	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => despace_t( 'Cart is currently unavailable.', 'Giỏ hàng hiện không khả dụng.' ) ) );
	}

	if ( ! empty( $cart_key ) && isset( WC()->cart->get_cart()[ $cart_key ] ) ) {
		WC()->cart->remove_cart_item( $cart_key );
		WC()->cart->calculate_totals();
	}

	$subtotal   = (float) WC()->cart->get_subtotal();
	$item_count = (int) WC()->cart->get_cart_contents_count();
	$threshold  = despace_get_free_shipping_threshold();
	$remaining  = max( 0.00, $threshold - $subtotal );
	$percent    = min( 100.0, ( $subtotal / max( 1.0, $threshold ) ) * 100.0 );

	wp_send_json_success( array(
		'subtotal'       => $subtotal,
		'subtotal_html'  => wp_kses_post( wc_price( $subtotal ) ),
		'item_count'     => $item_count,
		'remaining'      => $remaining,
		'remaining_html' => wp_kses_post( wc_price( $remaining ) ),
		'percent'        => round( $percent, 1 ),
		'is_free'        => ( $remaining <= 0.00 ),
	) );
}
add_action('wp_ajax_despace_cart_remove_item', 'despace_ajax_remove_cart_item');
add_action('wp_ajax_nopriv_despace_cart_remove_item', 'despace_ajax_remove_cart_item');

function despace_ajax_remove_cart_items() {
	if ( ! despace_verify_cart_or_filter_nonce() ) {
		wp_send_json_error( array( 'message' => despace_t( 'Session expired. Please reload and try again.', 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.' ) ), 403 );
	}
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => despace_t( 'Cart is currently unavailable.', 'Giỏ hàng hiện không khả dụng.' ) ) );
	}

	$raw_keys = isset( $_POST['cart_keys'] ) ? (array) wp_unslash( $_POST['cart_keys'] ) : array();
	$removed  = 0;
	foreach ( $raw_keys as $raw_k ) {
		$ck = sanitize_text_field( (string) $raw_k );
		if ( '' !== $ck && isset( WC()->cart->get_cart()[ $ck ] ) ) {
			WC()->cart->remove_cart_item( $ck );
			$removed++;
		}
	}
	if ( $removed > 0 ) {
		WC()->cart->calculate_totals();
	}

	$subtotal   = (float) WC()->cart->get_subtotal();
	$item_count = (int) WC()->cart->get_cart_contents_count();
	$threshold  = despace_get_free_shipping_threshold();
	$remaining  = max( 0.00, $threshold - $subtotal );
	$percent    = min( 100.0, ( $subtotal / max( 1.0, $threshold ) ) * 100.0 );

	wp_send_json_success( array(
		'removed'        => $removed,
		'subtotal'       => $subtotal,
		'subtotal_html'  => wp_kses_post( wc_price( $subtotal ) ),
		'item_count'     => $item_count,
		'remaining'      => $remaining,
		'remaining_html' => wp_kses_post( wc_price( $remaining ) ),
		'percent'        => round( $percent, 1 ),
		'is_free'        => ( $remaining <= 0.00 ),
	) );
}
add_action( 'wp_ajax_despace_cart_remove_items', 'despace_ajax_remove_cart_items' );
add_action( 'wp_ajax_nopriv_despace_cart_remove_items', 'despace_ajax_remove_cart_items' );
