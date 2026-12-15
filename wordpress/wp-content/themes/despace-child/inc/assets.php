<?php
/**
 * DeSpace Child Theme — Frontend Stylesheet & Script Enqueueing, Script Tag Filters & Asset Dequeue Hygiene.
 *
 * @package DeSpace_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------- assets
function despace_assets() {
	$deps = array();
	if ( file_exists( get_template_directory() . '/style.css' ) ) {
		wp_enqueue_style( 'astra', get_template_directory_uri() . '/style.css', array(), null );
		$deps[] = 'astra';
	}
	$main_style_path = get_stylesheet_directory() . '/style.css';
	$main_style_ver  = file_exists( $main_style_path ) ? (string) filemtime( $main_style_path ) : DESPACE_VER;
	wp_enqueue_style( 'despace', get_stylesheet_uri(), $deps, $main_style_ver );

	// Trimmed Google Fonts: Newsreader (Editorial Display) + Inter (UI Sans); load Caveat only on Front Page signature.
	$fonts_url = is_front_page()
		? 'https://fonts.googleapis.com/css2?family=Caveat:wght@500;600&family=Inter:wght@400;500;600;700&family=Newsreader:ital,opsz,wght@0,6..72,400..600;1,6..72,400..500&display=swap'
		: 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:ital,opsz,wght@0,6..72,400..600;1,6..72,400..500&display=swap';
	wp_enqueue_style( 'despace-fonts', $fonts_url, array(), null );

	// Animations CSS
	$animations_css = get_stylesheet_directory() . '/assets/css/animations.css';
	if (file_exists($animations_css)) {
		wp_enqueue_style(
			'despace-animations',
			get_stylesheet_directory_uri() . '/assets/css/animations.css',
			array('despace'),
			filemtime($animations_css)
		);
	}

	// Performance CSS
	$perf_css = get_stylesheet_directory() . '/assets/css/performance.css';
	if (file_exists($perf_css)) {
		wp_enqueue_style(
			'despace-performance',
			get_stylesheet_directory_uri() . '/assets/css/performance.css',
			array('despace'),
			filemtime($perf_css)
		);
	}

	// Unified Luxury Skeleton Screen CSS
	$skeleton_css = get_stylesheet_directory() . '/assets/css/skeleton.css';
	if ( file_exists( $skeleton_css ) ) {
		wp_enqueue_style(
			'despace-skeleton',
			get_stylesheet_directory_uri() . '/assets/css/skeleton.css',
			array( 'despace' ),
			filemtime( $skeleton_css )
		);
	}

	// Accessibility CSS
	$a11y_css = get_stylesheet_directory() . '/assets/css/accessibility.css';
	if (file_exists($a11y_css)) {
		wp_enqueue_style(
			'despace-a11y',
			get_stylesheet_directory_uri() . '/assets/css/accessibility.css',
			array('despace'),
			filemtime($a11y_css)
		);
	}

	if (is_front_page()) {
		$homepage_css = get_stylesheet_directory() . '/assets/css/homepage-clone.css';
		if (file_exists($homepage_css)) {
			wp_enqueue_style(
				'despace-homepage-clone',
				get_stylesheet_directory_uri() . '/assets/css/homepage-clone.css',
				array('despace'),
				(string) filemtime($homepage_css) . '-' . (string) filesize($homepage_css)
			);
		}

		$bento_css = get_stylesheet_directory() . '/assets/css/bento-edit.css';
		if (file_exists($bento_css)) {
			wp_enqueue_style(
				'despace-bento-edit',
				get_stylesheet_directory_uri() . '/assets/css/bento-edit.css',
				array('despace'),
				(string) filemtime($bento_css) . '-' . (string) filesize($bento_css)
			);
		}

		$bento_js = get_stylesheet_directory() . '/assets/js/bento-edit.js';
		if (file_exists($bento_js)) {
			wp_enqueue_script(
				'despace-bento-edit-js',
				get_stylesheet_directory_uri() . '/assets/js/bento-edit.js',
				array(),
				(string) filemtime($bento_js),
				true
			);
		}
	}

	// Single Product CSS
	if (is_singular('product')) {
		$single_css = get_stylesheet_directory() . '/assets/css/single-product.css';
		if (file_exists($single_css)) {
			wp_enqueue_style(
				'despace-single-product',
				get_stylesheet_directory_uri() . '/assets/css/single-product.css',
				array('despace'),
				filemtime($single_css)
			);
		}
	}

	// Wishlist & Cart Luxury Edition CSS - load on wishlist/cart/checkout pages
	if (is_page('wishlist') || is_page('cart') || is_page_template('page-wishlist.php') || is_page_template('page-cart.php') || (function_exists('is_cart') && (is_cart() || is_checkout())) || (function_exists('yith_wcwl_is_wishlist_page') && yith_wcwl_is_wishlist_page())) {
		$wishlist_cart_css = get_stylesheet_directory() . '/assets/css/wishlist-cart.css';
		if (file_exists($wishlist_cart_css)) {
			wp_enqueue_style(
				'despace-wishlist-cart',
				get_stylesheet_directory_uri() . '/assets/css/wishlist-cart.css',
				array('despace'),
				filemtime($wishlist_cart_css)
			);
		}
	}

	// My Account Luxury CSS
	if (function_exists('is_account_page') && is_account_page()) {
		$my_account_css = get_stylesheet_directory() . '/assets/css/my-account.css';
		if (file_exists($my_account_css)) {
			wp_enqueue_style(
				'despace-my-account',
				get_stylesheet_directory_uri() . '/assets/css/my-account.css',
				array('despace'),
				filemtime($my_account_css)
			);
		}
	}

	// Editorial, Journal, About, Contact & Policy Pages CSS (loaded only on non-commerce editorial/content pages)
	$is_editorial_page = is_home()
		|| is_singular( 'post' )
		|| is_category()
		|| is_tag()
		|| is_author()
		|| is_date()
		|| is_search()
		|| is_404()
		|| (
			is_page()
			&& ! is_front_page()
			&& ! is_page_template( 'page-wishlist.php' )
			&& ! is_page_template( 'page-cart.php' )
			&& ! is_page_template( 'page-ar-visualizer.php' )
			&& ( ! function_exists( 'is_cart' ) || ! is_cart() )
			&& ( ! function_exists( 'is_checkout' ) || ! is_checkout() )
			&& ( ! function_exists( 'is_account_page' ) || ! is_account_page() )
			&& ( ! function_exists( 'is_shop' ) || ! is_shop() )
		);
	if ( $is_editorial_page ) {
		$editorial_css = get_stylesheet_directory() . '/assets/css/editorial-pages.css';
		if ( file_exists( $editorial_css ) ) {
			wp_enqueue_style(
				'despace-editorial-pages',
				get_stylesheet_directory_uri() . '/assets/css/editorial-pages.css',
				array( 'despace' ),
				(string) filemtime( $editorial_css ) . '-' . (string) filesize( $editorial_css )
			);
		}
	}

	// Unified Modern Luxury WooCommerce & Product UI System (2026)
	$is_wc_modern_page = is_front_page()
		|| is_home()
		|| is_category()
		|| is_tag()
		|| is_singular('post')
		|| (function_exists('is_woocommerce') && is_woocommerce())
		|| (function_exists('is_cart') && is_cart())
		|| (function_exists('is_checkout') && is_checkout())
		|| (function_exists('is_account_page') && is_account_page())
		|| is_page_template('page-wishlist.php')
		|| is_page_template('page-cart.php');
	if ($is_wc_modern_page) {
		$wc_modern_css  = get_stylesheet_directory() . '/assets/css/woocommerce-modern.css';
		$wc_modern_deps = array('despace', 'despace-a11y');
		if (wp_style_is('despace-single-product', 'enqueued')) {
			$wc_modern_deps[] = 'despace-single-product';
		}
		if (wp_style_is('despace-wishlist-cart', 'enqueued')) {
			$wc_modern_deps[] = 'despace-wishlist-cart';
		}
		if (wp_style_is('despace-my-account', 'enqueued')) {
			$wc_modern_deps[] = 'despace-my-account';
		}
		if (wp_style_is('despace-editorial-pages', 'enqueued')) {
			$wc_modern_deps[] = 'despace-editorial-pages';
		}
		if (file_exists($wc_modern_css)) {
			wp_enqueue_style(
				'despace-woocommerce-modern',
				get_stylesheet_directory_uri() . '/assets/css/woocommerce-modern.css',
				$wc_modern_deps,
				(string) filemtime($wc_modern_css) . '-' . (string) filesize($wc_modern_css)
			);
		}
		// Scandinavian Editorial Luxury Shop & Quick View UI System
		$shop_editorial_css = get_stylesheet_directory() . '/assets/css/shop-editorial.css';
		if (file_exists($shop_editorial_css)) {
			$shop_deps = array('despace-woocommerce-modern');
			if (wp_style_is('despace-noel-theme', 'enqueued') || wp_style_is('despace-noel-theme', 'registered')) {
				$shop_deps[] = 'despace-noel-theme';
			}
			wp_enqueue_style(
				'despace-shop-editorial',
				get_stylesheet_directory_uri() . '/assets/css/shop-editorial.css',
				$shop_deps,
				(string) filemtime($shop_editorial_css) . '-' . (string) filesize($shop_editorial_css)
			);
		}
	}

	// Global Modern Mascot Chatbot UI
	$chatbot_css = get_stylesheet_directory() . '/assets/css/chatbot-modern.css';
	if (file_exists($chatbot_css)) {
		$chat_deps = array('despace');
		if (wp_style_is('despace-noel-theme', 'enqueued') || wp_style_is('despace-noel-theme', 'registered')) {
			$chat_deps[] = 'despace-noel-theme';
		}
		wp_enqueue_style(
			'despace-chatbot-modern',
			get_stylesheet_directory_uri() . '/assets/css/chatbot-modern.css',
			$chat_deps,
			(string) filemtime($chatbot_css) . '-' . (string) filesize($chatbot_css)
		);
	}

	// AR Room Visualizer CSS
	if (is_page_template('page-ar-visualizer.php')) {
		$ar_css = get_stylesheet_directory() . '/assets/css/ar-visualizer.css';
		if (file_exists($ar_css)) {
			wp_enqueue_style(
				'despace-ar-visualizer',
				get_stylesheet_directory_uri() . '/assets/css/ar-visualizer.css',
				array('despace'),
				filemtime($ar_css)
			);
		}
	}

	// AR Integration CSS - only load on single product, visualizer, or wishlist/cart pages
	if (is_singular('product') || is_page_template('page-wishlist.php') || is_page_template('page-cart.php') || is_page_template('page-ar-visualizer.php')) {
		$ar_integration_css = get_stylesheet_directory() . '/assets/css/ar-integration.css';
		if (file_exists($ar_integration_css)) {
			wp_enqueue_style(
				'despace-ar-integration',
				get_stylesheet_directory_uri() . '/assets/css/ar-integration.css',
				array('despace'),
				filemtime($ar_integration_css)
			);
		}
	}

	// DeSpace Architectural 3D & AR Studio CSS & JS (Self-hosted <model-viewer> 3.5.0)
	// Lazy-loaded on hover/click by ax-room-visualizer.js to avoid render-blocking initial page loads (eager on dedicated AR Visualizer page).
	if ( is_page_template( 'templates/page-ar-visualizer.php' ) || is_page_template( 'page-ar-visualizer.php' ) ) {
		wp_enqueue_script(
			'google-model-viewer',
			get_stylesheet_directory_uri() . '/assets/vendor/model-viewer/model-viewer.min.js',
			array(),
			'3.5.0',
			true
		);
	}

	// Load 3D/AR Studio Modal CSS & JS on storefront pages (skip Checkout & My Account to cut unnecessary CSS/JS payload)
	$load_3d_studio = ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) && ( ! function_exists( 'is_account_page' ) || ! is_account_page() );
	$ax_room_css    = get_stylesheet_directory() . '/assets/css/ax-room-visualizer.css';
	if ( $load_3d_studio && file_exists( $ax_room_css ) ) {
		wp_enqueue_style(
			'despace-ax-room-visualizer',
			get_stylesheet_directory_uri() . '/assets/css/ax-room-visualizer.css',
			array( 'despace' ),
			filemtime( $ax_room_css )
		);
	}

	// Do NOT globally enqueue dead despace-3d-visualizer.js (which eagerly injects 350KB model-viewer on every page).
	$ax_room_js = get_stylesheet_directory() . '/assets/js/ax-room-visualizer.js';
	if ( $load_3d_studio && file_exists( $ax_room_js ) ) {
		wp_enqueue_script(
			'despace-ax-room-visualizer',
			get_stylesheet_directory_uri() . '/assets/js/ax-room-visualizer.js',
			array( 'jquery' ),
			filemtime( $ax_room_js ),
			true
		);
	}

	// Dequeue redundant / legacy styles & heavy product-only scripts on non-product pages
	wp_dequeue_style( 'woocommerce_prettyPhoto_css' );
	wp_dequeue_style( 'jquery-selectBox' );
	if ( ! is_singular( 'product' ) ) {
		wp_dequeue_style( 'photoswipe' );
		wp_dequeue_style( 'photoswipe-default-skin' );
		wp_dequeue_script( 'photoswipe' );
		wp_dequeue_script( 'photoswipe-ui-default' );
		wp_dequeue_script( 'zoom' );
		wp_dequeue_script( 'wc-single-product' );
	}
	$has_product_cards = is_singular( 'product' )
		|| ( function_exists( 'is_shop' ) && is_shop() )
		|| ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() )
		|| is_front_page()
		|| is_home()
		|| is_category()
		|| is_tag();
	if ( ! $has_product_cards ) {
		wp_dequeue_script( 'wc-add-to-cart-variation' );
		wp_dequeue_script( 'yith-wcqv-frontend' );
		wp_dequeue_style( 'yith-quick-view' );
		// Prevent YITH Quick View from emitting an unstyled modal (and oversized close SVG) in wp_footer on pages without product cards.
		if ( class_exists( 'YITH_WCQV_Frontend' ) && method_exists( 'YITH_WCQV_Frontend', 'get_instance' ) ) {
			remove_action( 'wp_footer', array( YITH_WCQV_Frontend::get_instance(), 'yith_quick_view' ) );
		}
	}

	// Unified Luxury Skeleton Screen JS (loaded before main.js & store-assistant.js)
	$skeleton_js_path = get_stylesheet_directory() . '/assets/js/skeleton.js';
	$main_deps        = array( 'jquery' );
	if ( wp_script_is( 'wc-add-to-cart', 'registered' ) ) {
		$main_deps[] = 'wc-add-to-cart';
	}
	if ( file_exists( $skeleton_js_path ) ) {
		wp_enqueue_script(
			'despace-skeleton',
			get_stylesheet_directory_uri() . '/assets/js/skeleton.js',
			array(),
			filemtime( $skeleton_js_path ),
			true
		);
		$main_deps[] = 'despace-skeleton';
	}

	$main_js_path = get_stylesheet_directory() . '/assets/js/main.js';
	wp_enqueue_script( 'despace', get_stylesheet_directory_uri() . '/assets/js/main.js', $main_deps, file_exists( $main_js_path ) ? (string) filemtime( $main_js_path ) : DESPACE_VER, true );

	// Animations JS (runs after DOM ready)
	$animations_js = get_stylesheet_directory() . '/assets/js/animations.js';
	if (file_exists($animations_js)) {
		wp_enqueue_script(
			'despace-animations',
			get_stylesheet_directory_uri() . '/assets/js/animations.js',
			array(),
			filemtime($animations_js),
			true
		);
	}

	// Performance JS
	$perf_js = get_stylesheet_directory() . '/assets/js/performance.js';
	if (file_exists($perf_js)) {
		wp_enqueue_script(
			'despace-performance',
			get_stylesheet_directory_uri() . '/assets/js/performance.js',
			array(),
			filemtime($perf_js),
			true
		);
	}

	// Accessibility JS
	$a11y_js = get_stylesheet_directory() . '/assets/js/accessibility.js';
	if (file_exists($a11y_js)) {
		wp_enqueue_script(
			'despace-a11y',
			get_stylesheet_directory_uri() . '/assets/js/accessibility.js',
			array(),
			filemtime($a11y_js),
			true
		);
	}

	$assistant_js_path = get_stylesheet_directory() . '/assets/js/store-assistant.js';
	$assistant_js_ver  = file_exists( $assistant_js_path ) ? (string) filemtime( $assistant_js_path ) : DESPACE_VER;
	wp_enqueue_script( 'despace-shopping-assistant', get_stylesheet_directory_uri() . '/assets/js/store-assistant.js', array( 'despace' ), $assistant_js_ver, true );

	// 2-Tier Vietnam Cascading Address Selector (Province -> Ward/Commune/Special Zone)
	if ( ( function_exists( 'is_checkout' ) && is_checkout() ) || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
		$vn_regions_js = get_stylesheet_directory() . '/assets/js/vn-checkout-regions.js';
		if ( file_exists( $vn_regions_js ) ) {
			wp_enqueue_script(
				'despace-vn-checkout-regions',
				get_stylesheet_directory_uri() . '/assets/js/vn-checkout-regions.js',
				array( 'jquery', 'despace' ),
				filemtime( $vn_regions_js ),
				true
			);
		}
	}
	$base_cat = '';
	if (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
		$queried = get_queried_object();
		if ($queried && 'product_cat' === ($queried->taxonomy ?? '')) {
			$base_cat = $queried->slug;
		}
	}
	$wc_account_url  = despace_safe_wc_page_url( 'myaccount', '/tai-khoan/' );
	$despace_js_data = array(
		'ajaxUrl'              => admin_url( 'admin-ajax.php' ),
		'restUrl'              => esc_url_raw( rest_url( 'despace/v1' ) ),
		'vendorUrl'            => get_stylesheet_directory_uri() . '/assets/vendor/',
		'checkoutUrl'          => despace_safe_wc_page_url( 'checkout', '/thanh-toan/' ),
		'cartUrl'              => despace_safe_wc_page_url( 'cart', '/gio-hang/' ),
		'shopUrl'              => despace_safe_wc_page_url( 'shop', '/cua-hang/' ),
		'language'             => despace_current_language(),
		'nonce'                => wp_create_nonce( 'despace_filter' ),
		'contactNonce'         => wp_create_nonce( 'despace_contact_nonce' ),
		'baseCat'              => $base_cat,
		'isLoggedIn'           => is_user_logged_in(),
		'guestCheckoutEnabled' => 'yes' === get_option( 'woocommerce_enable_guest_checkout', 'yes' ),
		'loginUrl'             => $wc_account_url,
		'registerUrl'          => add_query_arg( 'action', 'register', $wc_account_url ),
		'strings'     => array(
			'newsletterSuccess' => despace_t('Email newsletter delivery is not connected in this project demo. Please reach us via the Contact page.', 'Bản tin email chưa kết nối máy chủ gửi thư trong bản mô phỏng. Vui lòng liên hệ trực tiếp tại trang Liên hệ.'),
			'contactPreview'    => despace_t('Preview form', 'Biểu mẫu xem trước'),
			'contactThanks'     => despace_t('Thanks for reaching out.', 'Cảm ơn bạn đã liên hệ.'),
			'contactNotSent'    => despace_t('This preview does not send email yet. You can reach us at contact@despace.test (Course Simulation).', 'Biểu mẫu xem trước này chưa gửi email. Bạn có thể liên hệ với chúng tôi qua contact@despace.test (Mô phỏng đồ án).'),
			'adding'            => despace_t('Adding…', 'Đang thêm…'),
			'buyNow'            => despace_t('Buy Now', 'Mua ngay'),
			'couldNotAdd'       => despace_t('Could not add the product.', 'Không thể thêm sản phẩm vào giỏ.'),
			'connectionError'   => despace_t('Connection error, please retry.', 'Lỗi kết nối, vui lòng thử lại.'),
			'loadMore'          => despace_t('Load more products', 'Xem thêm sản phẩm'),
			'noResultsTitle'    => despace_t('No matching objects found', 'Không tìm thấy sản phẩm phù hợp'),
			'noResultsDesc'     => despace_t('We couldn’t find any items matching your selected criteria. Try adjusting or clearing your filters.', 'Không có sản phẩm nào khớp với tiêu chí bạn chọn. Hãy điều chỉnh hoặc xóa bộ lọc.'),
			'resetFilters'      => despace_t('Reset All Filters', 'Đặt lại bộ lọc'),
			'priceLabel'        => despace_t('Price', 'Giá'),
			'priceFrom'         => despace_t('From', 'Từ'),
			'priceTo'           => despace_t('to', 'đến'),
			'inStock'           => despace_t('In stock', 'Còn hàng'),
			'outOfStock'        => despace_t('Out of stock', 'Hết hàng'),
			'selected'          => despace_t('Selected', 'Đã chọn'),
			'save'              => despace_t('Save', 'Tiết kiệm'),
			'filterGroups'      => array(
				'category'       => despace_t('Category', 'Danh mục'),
				'brand'          => despace_t('Brand', 'Thương hiệu'),
				'color'          => despace_t('Color', 'Màu sắc'),
				'size'           => despace_t('Size', 'Kích thước'),
				'size_bucket'    => despace_t('Size', 'Kích thước'),
				'material'       => despace_t('Material', 'Chất liệu'),
				'material_group' => despace_t('Material', 'Chất liệu'),
				'room'           => despace_t('Room', 'Không gian'),
				'badge'          => despace_t('Promotion', 'Ưu đãi'),
				'availability'   => despace_t('Availability', 'Tình trạng'),
				'has_3d'         => despace_t('3D View', 'Mô hình 3D'),
				'has_ar'         => despace_t('AR Room', 'Đặt phòng AR'),
				'collection'     => despace_t('Collection', 'Bộ sưu tập'),
				'price'          => despace_t('Price', 'Giá'),
				'search'         => despace_t('Search', 'Tìm kiếm'),
			),
			'qvStrings'         => array(
				'addToCart'  => despace_t('Add to Cart', 'Thêm vào giỏ hàng'),
				'adding'     => despace_t('Adding…', 'Đang thêm…'),
				'added'      => despace_t('Added to cart ✓', 'Đã thêm vào giỏ ✓'),
				'outOfStock' => despace_t('Out of stock', 'Hết hàng'),
				'color'      => despace_t('Color & Finish', 'Màu sắc & Vân gỗ'),
				'material'   => despace_t('Material', 'Chất liệu'),
				'dimensions' => despace_t('Dimensions', 'Kích thước'),
				'room'       => despace_t('Space', 'Không gian'),
				'reviews'    => despace_t('reviews', 'đánh giá'),
				'loadError'  => despace_t('Could not load product details.', 'Không thể tải thông tin sản phẩm.'),
			),
			'searchLabel'       => despace_t('Search', 'Tìm kiếm'),
			'has3dLabel'        => despace_t('3D/AR Available', 'Xem được 3D/AR'),
			'onSaleLabel'       => despace_t('Special Offers', 'Đang khuyến mãi'),
			'priceRange'        => despace_t('%1$s – %2$s', '%1$s – %2$s'),
			'itemRemoved'       => despace_t('Item removed from cart.', 'Đã xóa sản phẩm khỏi giỏ hàng.'),
			'addedToCart'       => despace_t('Added {product} to your cart! 🛍️', 'Đã thêm {product} vào giỏ hàng! 🛍️'),
			'genericItem'       => despace_t('item', 'sản phẩm'),
			'copiedCode'        => despace_t('Copied {code} to clipboard! ✂️', 'Đã sao chép mã {code}! ✂️'),
			'useCode'           => despace_t('Use code {code} at checkout!', 'Dùng mã {code} khi thanh toán!'),
			'productLinkCopied' => despace_t('Product link copied to clipboard! 🔗', 'Đã sao chép liên kết sản phẩm! 🔗'),
			'linkLabel'         => despace_t('Link: ', 'Liên kết: '),
			'searchPlaceholder' => despace_t('Search products…', 'Tìm kiếm sản phẩm…'),
			'searchButton'      => despace_t('Search', 'Tìm kiếm'),
			'loadingMore'       => despace_t('Loading…', 'Đang tải…'),
			'filterErrorTitle'  => despace_t('Unable to load products', 'Không thể tải danh sách sản phẩm'),
			'filterErrorDesc'   => despace_t('A network error occurred while updating the catalog. Please try again.', 'Đã xảy ra lỗi kết nối khi lọc sản phẩm. Vui lòng thử lại.'),
			'filterRetry'       => despace_t('Try again', 'Thử lại'),
			'contactNameErr'    => despace_t('Please enter your full name (at least 2 characters).', 'Vui lòng nhập họ và tên (tối thiểu 2 ký tự).'),
			'contactPhoneErr'   => despace_t('Please enter a valid phone number (9–11 digits).', 'Vui lòng nhập số điện thoại hợp lệ (9 – 11 chữ số).'),
			'contactEmailErr'   => despace_t('Please enter a valid email address.', 'Địa chỉ email không đúng định dạng.'),
			'contactMsgErr'     => despace_t('Please enter your inquiry or consultation note.', 'Vui lòng nhập lời nhắn hoặc ghi chú yêu cầu tư vấn.'),
			'contactSending'    => despace_t('Sending inquiry…', 'Đang gửi thông tin…'),
			'contactSendingMsg' => despace_t('Submitting your consultation request…', 'Đang gửi thông tin yêu cầu tư vấn…'),
			'contactSuccess'    => despace_t('Request submitted successfully!', 'Đăng ký thành công!'),
			'contactFail'       => despace_t('Something went wrong. Please try again later.', 'Đã có lỗi xảy ra. Vui lòng thử lại sau.'),
			'contactNetErr'     => despace_t('Could not reach the server. Please check your connection or contact our hotline.', 'Không thể kết nối đến máy chủ. Vui lòng kiểm tra lại kết nối mạng hoặc liên hệ qua hotline.'),
		),
		'freeShippingThreshold' => despace_get_free_shipping_threshold(),
		'isEnglish'      => function_exists('despace_is_english_mode') && despace_is_english_mode(),
		'exchangeRate'   => 25000,
		'currencySymbol' => (function_exists('despace_is_english_mode') && despace_is_english_mode())
			? '$'
			: (function_exists('get_woocommerce_currency_symbol') ? html_entity_decode(get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8') : '₫'),
		'policyUrls' => array(
			'shipping' => despace_url('/chinh-sach-giao-hang/'),
			'returns'  => despace_url('/chinh-sach-doi-tra-bao-hanh/'),
			'privacy'  => despace_url('/chinh-sach-bao-mat/'),
			'terms'    => despace_url('/dieu-khoan-mua-ban/'),
		),
		'policyStrings' => array(
			'heading'    => despace_t('Additional Customer Rights & Policies:', 'Chính sách bổ trợ & Quyền lợi khách hàng DeSpace:'),
			'shipping'   => despace_t('Shipping & Installation Policy', 'Chính sách giao hàng & lắp đặt'),
			'returns'    => despace_t('Returns & Warranty Policy', 'Chính sách đổi trả & bảo hành'),
			'privacy'    => despace_t('Privacy Policy', 'Chính sách bảo mật'),
			'terms'      => despace_t('Terms of Sale', 'Điều khoản mua bán'),
			'disclaimer' => despace_t('Educational project simulation for DeSpace luxury furniture.', 'Nội dung quy chuẩn phục vụ đồ án học tập/thực nghiệm DeSpace.'),
		),
		'wishlistReady' => despace_is_wishlist_backend_ready(),
		'wishlistNonce' => wp_create_nonce('despace_wishlist'),
		'priceBounds'   => function_exists('despace_get_price_range_data') ? despace_get_price_range_data() : array('min' => 0, 'max' => 5000000),
	);
	wp_localize_script('despace', 'despaceData', $despace_js_data);
}
add_action('wp_enqueue_scripts', 'despace_assets');

// Load Google <model-viewer> as ESM module & defer non-critical frontend theme scripts
add_filter( 'script_loader_tag', function( $tag, $handle, $src ) {
	if ( 'google-model-viewer' === $handle ) {
		return '<script type="module" src="' . esc_url( $src ) . '"></script>' . "\n";
	}
	$defer_handles = array(
		'despace-animations',
		'despace-performance',
		'despace-a11y',
		'despace-bento-edit-js',
		'despace-shopping-assistant',
		'despace-skeleton',
	);
	if ( ! is_admin() && in_array( $handle, $defer_handles, true ) && false === strpos( $tag, ' defer' ) ) {
		return str_replace( ' src=', ' defer src=', $tag );
	}
	return $tag;
}, 10, 3 );

add_filter('script_loader_tag', function ($tag, $handle, $src) {
	if ('despace-ax-3d-visualizer' === $handle) {
		return '<script type="module" src="' . esc_url($src) . '"></script>' . "\n";
	}
	return $tag;
}, 10, 3);

// Disable WordPress emoji script & styles on storefront to trim critical rendering path
add_action( 'init', function() {
	if ( is_admin() ) return;
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
} );

function despace_dequeue_unneeded_styles() {
	// Dequeue (do not deregister) legacy styles so plugin dependency graphs (e.g. yith-wcwl-main) remain valid in WP 6.9+.
	wp_dequeue_style( 'woocommerce_prettyPhoto_css' );
	wp_dequeue_style( 'jquery-selectBox' );
	if ( ! is_singular( 'product' ) ) {
		wp_dequeue_style( 'photoswipe' );
		wp_dequeue_style( 'photoswipe-default-skin' );
		wp_dequeue_script( 'photoswipe' );
		wp_dequeue_script( 'photoswipe-ui-default' );
		wp_dequeue_script( 'zoom' );
		wp_dequeue_script( 'wc-single-product' );
	}
	$has_product_cards = is_singular( 'product' )
		|| ( function_exists( 'is_shop' ) && is_shop() )
		|| ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() )
		|| is_front_page()
		|| is_home()
		|| is_category()
		|| is_tag();
	if ( ! $has_product_cards ) {
		wp_dequeue_script( 'wc-add-to-cart-variation' );
		wp_dequeue_script( 'yith-wcqv-frontend' );
		wp_dequeue_style( 'yith-quick-view' );
		// Prevent YITH Quick View from emitting an unstyled modal (and oversized close SVG) in wp_footer on pages without product cards.
		if ( class_exists( 'YITH_WCQV_Frontend' ) && method_exists( 'YITH_WCQV_Frontend', 'get_instance' ) ) {
			remove_action( 'wp_footer', array( YITH_WCQV_Frontend::get_instance(), 'yith_quick_view' ) );
		}
	}

	// Prevent WooCommerce PayPal Payments SDK v6 from firing guaranteed-500 AJAX client-token
	// requests (/?wc-ajax=ppc-sdk-v6-client-token) when PayPal is not active/configured.
	$ppcp_available = false;
	if ( function_exists( 'WC' ) && WC() && WC()->payment_gateways() ) {
		$available_gws  = WC()->payment_gateways()->get_available_payment_gateways();
		$ppcp_available = isset( $available_gws['ppcp-gateway'] ) || isset( $available_gws['ppcp-credit-card-gateway'] );
	}
	if ( ! $ppcp_available ) {
		wp_dequeue_script( 'wc-ppcp-sdk-v6-boot' );
		wp_dequeue_script( 'wc-ppcp-sdk-v6-add-payment-method' );
		wp_dequeue_script( 'wc-ppcp-sdk-v6-blocks' );
		wp_dequeue_style( 'wc-ppcp-sdk-v6-gateway' );
		wp_dequeue_style( 'wc-ppcp-sdk-v6-blocks-style' );
		wp_dequeue_script( 'ppcp-smart-button' );
	}
}
add_action('wp_enqueue_scripts', 'despace_dequeue_unneeded_styles', 999);

/**
 * Prevent YITH WooCommerce Wishlist 4.19.0 React bundle from firing guaranteed-401
 * REST requests (/wp-json/yith/wishlist/v1/lists/) on every page load for logged-out guests.
 * Theme product cards use .f-card-wishlist-btn + despace_wishlist_toggle (which requires login).
 */
add_action('wp_enqueue_scripts', function () {
	if (! is_user_logged_in()) {
		wp_dequeue_script('yith-wcwl-add-to-wishlist');
	}
}, 100);
