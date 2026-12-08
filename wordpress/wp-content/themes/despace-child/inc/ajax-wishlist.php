<?php
/**
 * DeSpace Child Theme — AJAX Wishlist Endpoints & YITH WooCommerce Wishlist Integration Helpers.
 *
 * @package DeSpace_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function despace_ajax_wishlist_add_to_cart() {
	if ( ! despace_verify_cart_or_filter_nonce() ) {
		wp_send_json_error( array( 'message' => despace_t( 'Session expired. Please reload and try again.', 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.' ) ), 403 );
	}
	if ( ! is_user_logged_in() && 'yes' !== get_option( 'woocommerce_enable_guest_checkout', 'yes' ) ) {
		wp_send_json_error( array(
			'require_login' => true,
			'redirect'      => add_query_arg( 'action', 'login', despace_safe_wc_page_url( 'myaccount', '/tai-khoan/' ) ),
			'message'       => despace_t( 'Please sign in to add wishlist items to your cart.', 'Quý khách vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng.' ),
		), 401 );
	}

	$product_id = intval( $_POST['product_id'] ?? 0 );
	if ( ! $product_id ) {
		wp_send_json_error( array( 'message' => despace_t( 'Invalid product.', 'Sản phẩm không hợp lệ.' ) ) );
	}

	$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, 1 );
	if ( ! $passed ) {
		wp_send_json_error( array(
			'message' => despace_t( 'Please sign in or check product availability before adding to cart.', 'Vui lòng đăng nhập hoặc kiểm tra tình trạng sản phẩm trước khi thêm vào giỏ.' ),
		), 400 );
	}

	$cart_count = 0;
	$added      = false;
	if ( function_exists( 'WC' ) ) {
		if ( is_null( WC()->session ) ) {
			$session_class = apply_filters( 'woocommerce_session_handler', 'WC_Session_Handler' );
			WC()->session  = new $session_class();
			WC()->session->init();
		}
		if ( method_exists( WC()->session, 'has_session' ) && ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		if ( is_null( WC()->customer ) ) {
			WC()->customer = new WC_Customer( get_current_user_id(), true );
		}
		if ( is_null( WC()->cart ) ) {
			WC()->cart = new WC_Cart();
		}
		$added = WC()->cart->add_to_cart( $product_id, 1 );
		if ( $added ) {
			WC()->cart->calculate_totals();
			$cart_count = WC()->cart->get_cart_contents_count();
		}
	}

	if ( ! $added ) {
		wp_send_json_error( array(
			'message' => despace_t( 'Could not add this product to your cart.', 'Không thể thêm sản phẩm này vào giỏ hàng.' ),
		), 400 );
	}

	wp_send_json_success(array(
		'cart_count' => $cart_count,
		'cart_total' => ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_total() : wc_price( 0 ),
		'message'    => despace_t('Added to your cart successfully!', 'Đã thêm vào giỏ hàng thành công!'),
	));
}
add_action('wp_ajax_despace_wishlist_add_to_cart', 'despace_ajax_wishlist_add_to_cart');
add_action('wp_ajax_nopriv_despace_wishlist_add_to_cart', 'despace_ajax_wishlist_add_to_cart');

function despace_ajax_wishlist_remove()
{
	if ( ! despace_verify_cart_or_filter_nonce() ) {
		wp_send_json_error( array( 'message' => despace_t( 'Session expired. Please reload and try again.', 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.' ) ), 403 );
	}
	$product_id = intval($_POST['product_id'] ?? 0);
	if ($product_id) {
		if (function_exists('yith_wcwl_wishlists')) {
			try {
				yith_wcwl_wishlists()->remove_item(array('product_id' => $product_id));
			} catch (Exception $e) {
				if (function_exists('YITH_WCWL')) {
					YITH_WCWL()->remove(array('remove_from_wishlist' => $product_id));
				}
			}
		} elseif (function_exists('YITH_WCWL')) {
			YITH_WCWL()->remove(array('remove_from_wishlist' => $product_id));
		}
	}
	$count = 0;
	if (function_exists('yith_wcwl_count_all_products')) {
		$count = yith_wcwl_count_all_products();
	} elseif (function_exists('yith_wcwl_count_products')) {
		$count = yith_wcwl_count_products();
	} elseif (function_exists('YITH_WCWL')) {
		$count = count(YITH_WCWL()->get_products());
	}
	wp_send_json_success(array(
		'count'   => $count,
		'message' => despace_t('Item removed from wishlist.', 'Đã xóa sản phẩm khỏi danh sách yêu thích.'),
	));
}
add_action('wp_ajax_despace_wishlist_remove', 'despace_ajax_wishlist_remove');
add_action('wp_ajax_nopriv_despace_wishlist_remove', 'despace_ajax_wishlist_remove');

function despace_ajax_wishlist_clear()
{
	if ( ! despace_verify_cart_or_filter_nonce() ) {
		wp_send_json_error( array( 'message' => despace_t( 'Session expired. Please reload and try again.', 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.' ) ), 403 );
	}
	if (class_exists('YITH_WCWL_Wishlist_Factory')) {
		$wishlist = YITH_WCWL_Wishlist_Factory::get_current_wishlist();
		if ($wishlist && method_exists($wishlist, 'get_items')) {
			$items = $wishlist->get_items();
			foreach ($items as $item) {
				$pid = is_object($item) && method_exists($item, 'get_product_id') ? $item->get_product_id() : (is_array($item) ? ($item['prod_id'] ?? $item['product_id'] ?? 0) : 0);
				if ($pid && function_exists('yith_wcwl_wishlists')) {
					try {
						yith_wcwl_wishlists()->remove_item(array('product_id' => $pid));
					} catch (Exception $e) {
					}
				}
			}
		}
	} elseif (function_exists('YITH_WCWL')) {
		$wishlist = YITH_WCWL()->get_wishlists(array('is_default' => true));
		if (! empty($wishlist)) {
			$wishlist_id = $wishlist[0]['ID'];
			$items = YITH_WCWL()->get_products(array('wishlist_id' => $wishlist_id));
			foreach ($items as $item) {
				$prod_id = isset($item['prod_id']) ? $item['prod_id'] : (isset($item['product_id']) ? $item['product_id'] : 0);
				if ($prod_id) {
					YITH_WCWL()->remove(array('remove_from_wishlist' => $prod_id));
				}
			}
		}
	}
	wp_send_json_success(array(
		'count'   => 0,
		'message' => despace_t('Wishlist cleared.', 'Đã xóa tất cả sản phẩm yêu thích.'),
	));
}
add_action('wp_ajax_despace_wishlist_clear', 'despace_ajax_wishlist_clear');
add_action('wp_ajax_nopriv_despace_wishlist_clear', 'despace_ajax_wishlist_clear');

function despace_is_wishlist_backend_ready() {
	return function_exists( 'yith_wcwl_wishlists' ) || function_exists( 'YITH_WCWL' );
}

function despace_is_product_in_wishlist( $product_id ) {
	$product_id = intval( $product_id );
	if ( $product_id <= 0 || ! despace_is_wishlist_backend_ready() ) {
		return false;
	}
	if ( function_exists( 'yith_wcwl_wishlists' ) ) {
		try {
			return (bool) yith_wcwl_wishlists()->is_product_in_wishlist( $product_id );
		} catch ( Exception $e ) {
			if ( function_exists( 'YITH_WCWL' ) && method_exists( YITH_WCWL(), 'is_product_in_wishlist' ) ) {
				return (bool) YITH_WCWL()->is_product_in_wishlist( $product_id );
			}
		}
	} elseif ( function_exists( 'YITH_WCWL' ) && method_exists( YITH_WCWL(), 'is_product_in_wishlist' ) ) {
		return (bool) YITH_WCWL()->is_product_in_wishlist( $product_id );
	}
	return false;
}

function despace_ajax_wishlist_toggle() {
	if ( ! despace_is_wishlist_backend_ready() ) {
		wp_send_json_error( array(
			'code'    => 'wishlist_backend_unavailable',
			'message' => despace_t(
				'Wishlist is temporarily unavailable because the YITH WooCommerce Wishlist plugin is not installed.',
				'Tính năng yêu thích hiện chưa sẵn sàng do hệ thống chưa cài đặt plugin YITH WooCommerce Wishlist.'
			),
		), 503 );
	}

	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array(
			'require_login' => true,
			'redirect'      => add_query_arg( 'action', 'login', despace_safe_wc_page_url( 'myaccount', '/tai-khoan/' ) ),
			'message'       => despace_t( 'Please sign in to save items to your wishlist.', 'Quý khách vui lòng đăng nhập để lưu sản phẩm vào danh sách yêu thích.' ),
		), 401 );
	}

	if ( ! despace_verify_cart_or_filter_nonce() ) {
		wp_send_json_error( array(
			'code'    => 'invalid_nonce',
			'message' => despace_t( 'Session expired. Please reload the page and try again.', 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.' ),
		), 403 );
	}

	$product_id = intval($_POST['product_id'] ?? 0);
	if (! $product_id || (function_exists('wc_get_product') && ! wc_get_product($product_id))) {
		wp_send_json_error(array(
			'code'    => 'invalid_product',
			'message' => despace_t('Invalid product.', 'Sản phẩm không hợp lệ.'),
		), 400);
	}

	$is_in_wishlist = false;

	if (function_exists('yith_wcwl_wishlists')) {
		try {
			if (yith_wcwl_wishlists()->is_product_in_wishlist($product_id)) {
				yith_wcwl_wishlists()->remove_item(array('product_id' => $product_id));
				$is_in_wishlist = false;
			} else {
				yith_wcwl_wishlists()->add_item(array('product_id' => $product_id));
				$is_in_wishlist = true;
			}
		} catch (Exception $e) {
			if (function_exists('YITH_WCWL')) {
				if (YITH_WCWL()->is_product_in_wishlist($product_id)) {
					YITH_WCWL()->remove(array('remove_from_wishlist' => $product_id));
					$is_in_wishlist = false;
				} else {
					YITH_WCWL()->add(array('add_to_wishlist' => $product_id));
					$is_in_wishlist = true;
				}
			}
		}
	} elseif (function_exists('YITH_WCWL')) {
		if (YITH_WCWL()->is_product_in_wishlist($product_id)) {
			YITH_WCWL()->remove(array('remove_from_wishlist' => $product_id));
			$is_in_wishlist = false;
		} else {
			YITH_WCWL()->add(array('add_to_wishlist' => $product_id));
			$is_in_wishlist = true;
		}
	}

	$count = 0;
	if (function_exists('yith_wcwl_count_all_products')) {
		$count = yith_wcwl_count_all_products();
	} elseif (function_exists('yith_wcwl_count_products')) {
		$count = yith_wcwl_count_products();
	} elseif (function_exists('YITH_WCWL')) {
		$count = count(YITH_WCWL()->get_products());
	}

	wp_send_json_success(array(
		'added'       => $is_in_wishlist,
		'count'       => $count,
		'message'     => $is_in_wishlist ? despace_t('Added to your wishlist ♥', 'Đã thêm vào danh sách yêu thích ♥') : despace_t('Removed from wishlist', 'Đã xóa khỏi danh sách yêu thích'),
		'button_text' => $is_in_wishlist ? despace_t('Saved to wishlist ♥', 'Đã lưu yêu thích ♥') : despace_t('Add to wishlist', 'Thêm yêu thích'),
		'aria_label'  => $is_in_wishlist ? despace_t('Remove from wishlist', 'Bỏ khỏi danh sách yêu thích') : despace_t('Add to wishlist', 'Thêm vào danh sách yêu thích'),
	));
}
add_action('wp_ajax_despace_wishlist_toggle', 'despace_ajax_wishlist_toggle');
add_action('wp_ajax_nopriv_despace_wishlist_toggle', 'despace_ajax_wishlist_toggle');

function despace_ajax_get_wishlist_count()
{
	$count = 0;
	if (function_exists('yith_wcwl_count_all_products')) {
		$count = yith_wcwl_count_all_products();
	} elseif (function_exists('yith_wcwl_count_products')) {
		$count = yith_wcwl_count_products();
	} elseif (function_exists('YITH_WCWL')) {
		$count = count(YITH_WCWL()->get_products());
	}
	wp_send_json_success(array('count' => $count));
}
add_action('wp_ajax_despace_get_wishlist_count', 'despace_ajax_get_wishlist_count');
add_action('wp_ajax_nopriv_despace_get_wishlist_count', 'despace_ajax_get_wishlist_count');
