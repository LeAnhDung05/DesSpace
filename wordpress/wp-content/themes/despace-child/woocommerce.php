<?php
/**
 * DeSpace WooCommerce wrapper — custom shop layout with filter sidebar.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

get_header();

$uploads = wp_get_upload_dir();

if ( is_singular( 'product' ) ) {

	woocommerce_content();

} elseif ( is_shop() || is_product_taxonomy() ) {

	// Page head & categories for quick navigation
	$title              = woocommerce_page_title( false );
	$current_cat_id     = is_product_category() ? get_queried_object_id() : 0;
	$shop_url           = furniva_url( wc_get_page_permalink( 'shop' ) );
	$total_all_products = wp_count_posts( 'product' )->publish ?? 0;

	$default_cat_id = (int) get_option( 'default_product_cat', 0 );
	$top_cats       = get_terms( array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'parent'     => 0,
		'exclude'    => $default_cat_id ? array( $default_cat_id ) : array(),
	) );
	// Canonical editorial category ordering matching DeSpace catalogue architecture
	$cat_priority = array( 'shoe-racks-storage', 'wardrobes', 'bookshelves', 'kitchen-cabinets', 'chest-of-drawers-sideboards' );
	if ( ! is_wp_error( $top_cats ) && is_array( $top_cats ) ) {
		usort( $top_cats, static function ( $a, $b ) use ( $cat_priority ) {
			$pa = array_search( $a->slug, $cat_priority, true );
			$pb = array_search( $b->slug, $cat_priority, true );
			$pa = false === $pa ? 99 : $pa;
			$pb = false === $pb ? 99 : $pb;
			return $pa === $pb ? ( (int) $b->count <=> (int) $a->count ) : ( $pa <=> $pb );
		} );
	}

	$hero_webp = get_stylesheet_directory_uri() . '/assets/images/hero-shop-editorial.webp';
	$hero_jpg  = get_stylesheet_directory_uri() . '/assets/images/hero-shop-editorial.jpg';
	$hero_h1   = is_product_category() ? $title : furniva_t( 'Explore Furniture', 'Khám phá nội thất' );
	$hero_sub  = ( is_product_category() && term_description() )
		? wp_strip_all_tags( term_description() )
		: furniva_t( 'Minimal designs crafted for inspiring living spaces.', 'Những thiết kế tinh giản cho không gian sống đầy cảm hứng.' );

	// Subtle architectural category SVG icons (16x16)
	$cat_icons = array(
		'shoe-racks-storage'          => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="14" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="9" y1="10" x2="9" y2="18"/><line x1="15" y1="10" x2="15" y2="18"/><line x1="6" y1="18" x2="6" y2="21"/><line x1="18" y1="18" x2="18" y2="21"/></svg>',
		'wardrobes'                   => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="1.5"/><line x1="12" y1="3" x2="12" y2="21"/><line x1="9" y1="11" x2="9" y2="13"/><line x1="15" y1="11" x2="15" y2="13"/></svg>',
		'bookshelves'                 => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="1.5"/><line x1="4" y1="9" x2="20" y2="9"/><line x1="4" y1="15" x2="20" y2="15"/><line x1="10" y1="3" x2="10" y2="9"/><line x1="14" y1="9" x2="14" y2="15"/></svg>',
		'kitchen-cabinets'            => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="1.5"/><line x1="3" y1="11" x2="21" y2="11"/><line x1="12" y1="11" x2="12" y2="20"/><line x1="9" y1="7.5" x2="15" y2="7.5"/></svg>',
		'chest-of-drawers-sideboards' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="13" rx="1.5"/><line x1="3" y1="11.5" x2="21" y2="11.5"/><line x1="10" y1="8.2" x2="14" y2="8.2"/><line x1="10" y1="14.8" x2="14" y2="14.8"/><line x1="6" y1="18" x2="6" y2="21"/><line x1="18" y1="18" x2="18" y2="21"/></svg>',
	);
	$default_cat_icon = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>';
	$active_cat_param = isset( $_GET['category'] ) ? sanitize_text_field( wp_unslash( $_GET['category'] ) ) : '';
	$active_cat_slugs = array_filter( array_map( 'sanitize_title', explode( ',', $active_cat_param ) ) );
	$all_is_active    = is_shop() && empty( $active_cat_slugs );
	?>

	<!-- Compact Scandinavian Editorial Shop Hero -->
	<section class="ds-shop-hero" aria-label="<?php echo esc_attr( furniva_t( 'DeSpace Furniture Shop Header', 'Tiêu đề cửa hàng nội thất DeSpace' ) ); ?>">
		<picture class="ds-shop-hero__media" aria-hidden="true">
			<source srcset="<?php echo esc_url( $hero_webp ); ?>" type="image/webp" />
			<img src="<?php echo esc_url( $hero_jpg ); ?>" alt="" width="1376" height="768" loading="eager" fetchpriority="high" decoding="async" />
		</picture>
		<div class="ds-shop-hero__veil" aria-hidden="true"></div>
		<div class="ds-shop-hero__content f-wrap">
			<span class="ds-shop-hero__eyebrow"><?php echo esc_html( furniva_t( 'DESPACE FURNITURE SHOP', 'CỬA HÀNG NỘI THẤT DESPACE' ) ); ?></span>
			<h1 class="ds-shop-hero__title"><?php echo esc_html( $hero_h1 ); ?></h1>
			<p class="ds-shop-hero__sub"><?php echo esc_html( $hero_sub ); ?></p>
		</div>
	</section>

	<!-- Single Clean Horizontal Category Navigation Strip (Zero Duplicate Rows) -->
	<?php if ( ! empty( $top_cats ) && ! is_wp_error( $top_cats ) ) : ?>
	<nav class="ds-shop-catbar" aria-label="<?php echo esc_attr( furniva_t( 'Product categories', 'Danh mục sản phẩm' ) ); ?>">
		<div class="ds-shop-catbar__inner f-wrap">
			<a href="<?php echo esc_url( $shop_url ); ?>" class="ds-cat-pill <?php echo $all_is_active ? 'is-active' : ''; ?>" data-ds-cat-pill="" <?php echo $all_is_active ? 'aria-current="page"' : ''; ?>>
				<?php echo $default_cat_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo esc_html( furniva_t( 'All Products', 'Tất cả sản phẩm' ) ); ?></span>
				<span class="ds-cat-pill__count">(<?php echo (int) $total_all_products; ?>)</span>
			</a>
			<?php foreach ( $top_cats as $cat ) :
				$cat_link  = furniva_url( get_term_link( $cat ) );
				$is_active = ( $current_cat_id === $cat->term_id ) || ( 1 === count( $active_cat_slugs ) && $active_cat_slugs[0] === $cat->slug );
				$cat_icon  = $cat_icons[ $cat->slug ] ?? $default_cat_icon;
				$cat_label = furniva_term_label( $cat->name, 'product_cat' );
				$cat_short = str_replace( 'Tủ ngăn kéo & Tủ Sideboard', 'Tủ ngăn kéo & Sideboard', $cat_label );
			?>
			<a href="<?php echo esc_url( $cat_link ); ?>" class="ds-cat-pill <?php echo $is_active ? 'is-active' : ''; ?>" data-ds-cat-pill="<?php echo esc_attr( $cat->slug ); ?>" <?php echo $is_active ? 'aria-current="page"' : ''; ?>>
				<?php echo $cat_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo esc_html( $cat_short ); ?></span>
				<span class="ds-cat-pill__count">(<?php echo (int) $cat->count; ?>)</span>
			</a>
			<?php endforeach; ?>
		</div>
	</nav>
	<?php endif; ?>

	<div class="f-wrap ds-shop-container">
		<div class="f-shop-layout ds-shop-layout">
			<?php
			if ( function_exists( 'despace_filter_sidebar' ) ) {
				despace_filter_sidebar();
			} elseif ( function_exists( 'furniva_filter_sidebar' ) ) {
				furniva_filter_sidebar();
			}
			?>

			<div class="f-shop-main ds-shop-main">
				<div class="f-shop-head ds-shop-toolbar">
					<div class="f-shop-head-left ds-toolbar-left">
						<button type="button" class="f-filter-toggle ds-filter-drawer-btn" id="furniva-filter-toggle" aria-controls="furniva-filters" aria-expanded="false" aria-label="<?php echo esc_attr( furniva_t( 'Open filter sidebar', 'Mở bộ lọc sản phẩm' ) ); ?>">
							<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
							<span><?php echo esc_html( furniva_t( 'Filter', 'Bộ lọc' ) ); ?></span>
							<span class="f-filter-active-count" id="furniva-filter-badge" style="display:none">0</span>
						</button>
						<span class="f-result-count ds-result-count" id="furniva-result-count">
							<?php
							$total = (int) ( $GLOBALS['wp_query']->found_posts ?? 0 );
							printf( wp_kses_post( furniva_t( '<strong>%d</strong> products', '<strong>%d</strong> sản phẩm' ) ), $total );
							?>
						</span>
						<div class="f-active-filters-bar ds-toolbar-chips" id="furniva-active-filters" style="display:none">
							<div class="f-active-tags-list"></div>
							<button type="button" class="f-clear-all-tag" id="furniva-clear-all-tags"><?php echo esc_html( furniva_t( 'Clear all', 'Xóa tất cả' ) ); ?></button>
						</div>
					</div>

					<div class="f-shop-head-right ds-toolbar-right">
						<?php woocommerce_catalog_ordering(); ?>
						<div class="f-grid-switcher" role="group" aria-label="<?php echo esc_attr( furniva_t( 'Product grid layout', 'Bố cục lưới sản phẩm' ) ); ?>">
							<button type="button" class="f-grid-btn is-active" data-cols="3" title="<?php echo esc_attr( furniva_t( '3 Columns Grid', 'Lưới 3 cột' ) ); ?>" aria-label="3 columns">
								<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
							</button>
							<button type="button" class="f-grid-btn" data-cols="2" title="<?php echo esc_attr( furniva_t( '2 Columns Spacious', 'Lưới 2 cột rộng' ) ); ?>" aria-label="2 columns">
								<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="4" width="7" height="16" rx="1.2"/><rect x="14" y="4" width="7" height="16" rx="1.2"/></svg>
							</button>
						</div>
					</div>
				</div>

				<div id="furniva-shop-results">
					<?php
					if ( have_posts() ) {
						echo '<ul class="f-products columns-3">';
						while ( have_posts() ) {
							the_post();
							wc_get_template_part( 'content', 'product' );
						}
						echo '</ul>';
						woocommerce_pagination();
					} else {
						?>
						<div class="f-no-results">
							<div class="f-no-results-icon">
								<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
									<circle cx="11" cy="11" r="8"></circle>
									<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
									<line x1="8" y1="11" x2="14" y2="11"></line>
								</svg>
							</div>
							<h3 class="f-no-results-title"><?php echo esc_html( furniva_t( 'No matching objects found', 'Không tìm thấy sản phẩm phù hợp' ) ); ?></h3>
							<p class="f-no-results-desc"><?php echo esc_html( furniva_t( 'We couldn’t find any items matching your selected criteria. Try adjusting or clearing your filters.', 'Không có sản phẩm nào khớp với tiêu chí bạn chọn. Hãy điều chỉnh hoặc xóa bộ lọc.' ) ); ?></p>
							<?php
							$has_active_query_filters = false;
							foreach ( array( 'category', 'brand', 'color', 'size', 'material', 'availability', 'has_3d', 'on_sale', 'price_min', 'price_max', 'min_price', 'max_price', 's', 'q' ) as $f_key ) {
								if ( isset( $_GET[ $f_key ] ) && '' !== $_GET[ $f_key ] ) {
									$has_active_query_filters = true;
									break;
								}
							}
							if ( is_product_category() && ! $has_active_query_filters ) :
								?>
								<a href="<?php echo esc_url( $shop_url ); ?>" class="f-btn f-btn--primary f-no-results-reset" id="furniva-no-results-reset"><?php echo esc_html( furniva_t( 'Browse All Products', 'Xem tất cả sản phẩm' ) ); ?></a>
							<?php else : ?>
								<button type="button" class="f-btn f-btn--primary f-no-results-reset" id="furniva-no-results-reset"><?php echo esc_html( furniva_t( 'Reset All Filters', 'Đặt lại bộ lọc' ) ); ?></button>
							<?php endif; ?>
						</div>
						<?php
					}
					?>
				</div>
			</div>
		</div>
	</div>

	<section class="f-shop-guide" aria-labelledby="f-shop-guide-title">
		<div class="f-wrap f-shop-guide-inner">
			<div class="f-shop-guide-intro">
				<span class="f-shop-guide-kicker"><?php echo esc_html( furniva_t( 'BEFORE YOU CHOOSE', 'TRƯỚC KHI BẠN CHỌN' ) ); ?></span>
				<h2 id="f-shop-guide-title"><?php echo esc_html( furniva_t( 'A thoughtful choice starts with a few details.', 'Một lựa chọn phù hợp bắt đầu từ vài chi tiết nhỏ.' ) ); ?></h2>
				<p><?php echo esc_html( furniva_t( 'A little planning helps each piece feel as if it was made for your home.', 'Một chút chuẩn bị giúp món đồ mới hòa hợp tự nhiên với ngôi nhà của bạn.' ) ); ?></p>
				<div class="f-shop-guide-links">
					<a href="<?php echo esc_url( furniva_url( '/chinh-sach-giao-hang/' ) ); ?>"><?php echo esc_html( furniva_t( 'Shipping & Delivery', 'Chính sách giao hàng' ) ); ?><span aria-hidden="true">↗</span></a>
					<a href="<?php echo esc_url( furniva_url( '/cau-hoi-thuong-gap/' ) ); ?>"><?php echo esc_html( furniva_t( 'Visit FAQs', 'Xem câu hỏi thường gặp' ) ); ?><span aria-hidden="true">↗</span></a>
				</div>
			</div>
			<div class="f-shop-guide-questions">
				<details class="f-shop-guide-item" open>
					<summary><span class="f-guide-number">01</span><span><?php echo esc_html( furniva_t( 'How do I check that a piece will fit?', 'Làm sao để biết món đồ có vừa với không gian?' ) ); ?></span></summary>
					<p><?php echo esc_html( furniva_t( 'Measure the space and the access route, then compare both with the dimensions on the product page. Leave room to move around the furniture comfortably.', 'Hãy đo vị trí đặt và lối vận chuyển, sau đó đối chiếu với kích thước trên trang sản phẩm. Chừa đủ khoảng trống để đi lại và sử dụng thoải mái.' ) ); ?></p>
				</details>
				<details class="f-shop-guide-item">
					<summary><span class="f-guide-number">02</span><span><?php echo esc_html( furniva_t( 'How should I choose a color or finish?', 'Nên chọn màu sắc và bề mặt hoàn thiện thế nào?' ) ); ?></span></summary>
					<p><?php echo esc_html( furniva_t( 'Compare the finish swatches with the colors and materials already in your room. Product photos show the character of each piece; the color filter helps narrow the collection.', 'Hãy so màu hoàn thiện với màu sắc và chất liệu sẵn có trong phòng. Ảnh sản phẩm giúp bạn hình dung phong cách; bộ lọc màu sẽ thu hẹp lựa chọn nhanh hơn.' ) ); ?></p>
				</details>
				<details class="f-shop-guide-item">
					<summary><span class="f-guide-number">03</span><span><?php echo esc_html( furniva_t( 'Where can I find delivery and care details?', 'Xem thông tin giao hàng và bảo quản ở đâu?' ) ); ?></span></summary>
					<p><?php echo esc_html( furniva_t( 'Check the product page for item-specific details, then review Shipping & Returns for store policies. Our FAQs cover common questions before and after your order.', 'Trang sản phẩm có thông tin riêng của từng món. Bạn cũng có thể xem chính sách Giao hàng & Đổi trả và mục Câu hỏi thường gặp trước hoặc sau khi đặt hàng.' ) ); ?></p>
				</details>
			</div>
			<div class="f-shop-guide-ornament" aria-hidden="true">
				<svg viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="60" cy="60" r="46"></circle><path d="M39 79c17-18 27-34 39-48M51 65c-10-1-16-8-17-17 10 0 17 6 17 17ZM63 51c-1-11 4-19 14-23 2 10-3 19-14 23ZM47 72c-10 0-17-5-21-14 10-2 18 3 21 14ZM72 39c2-8 8-13 17-14-1 9-7 14-17 14ZM58 58c9 0 15 5 18 13-9 1-16-4-18-13Z"></path><path d="M30 91h60"></path></svg>
			</div>
		</div>
	</section>

	<?php
} elseif ( is_account_page() ) {

	// My Account luxury layout
	?>
	<div class="ax-account-page-wrap">
		<?php woocommerce_content(); ?>
	</div>
	<?php

} else {

	// Cart, checkout, static WC endpoints — with a consistent page banner
	$title = get_the_title();
	$crumb = $title ?: furniva_t( 'Store', 'Cửa hàng' );
	if ( is_cart() )     { $title = furniva_t( 'Shopping Cart', 'Giỏ hàng' ); $crumb = furniva_t( 'Cart', 'Giỏ hàng' ); }
	if ( is_checkout() ) { $title = furniva_t( 'Checkout', 'Thanh toán' ); $crumb = furniva_t( 'Checkout', 'Thanh toán' ); }
	furniva_page_head( $title ?: 'DeSpace', $crumb );
	?>
	<div class="f-wrap">
		<?php woocommerce_content(); ?>
	</div>
	<?php
}

get_footer();
