<?php
/**
 * DeSpace template helpers: mega menu, quick view integration, filter sidebar.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------- Mega menu walker
 * Any depth-0 item carrying the class `furniva-mega` gets a category mega panel.
 */
class DeSpace_Mega_Walker extends Walker_Nav_Menu {

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		// Mega panel is injected in start_el; nothing to open here.
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
	}

	public static function mega_panel() {
		$panel          = '<div class="f-mega">';
		$default_cat_id = (int) get_option( 'default_product_cat', 0 );
		$cats           = get_terms( array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'parent'     => 0,
			'exclude'    => $default_cat_id ? array( $default_cat_id ) : array(),
		) );
		if ( ! is_wp_error( $cats ) && $cats ) {
			$panel .= '<h4>' . esc_html( furniva_t( 'Product Categories', 'Danh mục sản phẩm' ) ) . '</h4><ul>';
			foreach ( $cats as $c ) {
				$panel .= sprintf(
				'<li><a href="%s">%s <span class="f-count">%d %s</span></a></li>',
				esc_url( get_term_link( $c ) ),
					esc_html( furniva_term_label( $c->name, 'product_cat' ) ),
				(int) $c->count,
				esc_html( furniva_t( 'products', 'sản phẩm' ) )
				);
			}
			$panel .= '</ul>';
		}
		$featured_cat = get_term_by( 'slug', 'shoe-racks-storage', 'product_cat' );
		if ( ! $featured_cat && ! empty( $cats ) && ! is_wp_error( $cats ) ) {
			$featured_cat = $cats[0];
		}
		$thumb_id  = $featured_cat ? get_term_meta( $featured_cat->term_id, 'thumbnail_id', true ) : 0;
		$panel    .= '<a class="f-mega-card" href="' . esc_url( furniva_url( get_permalink( wc_get_page_id( 'shop' ) ) ) ) . '">';
		if ( $thumb_id ) {
			$panel .= wp_get_attachment_image( $thumb_id, 'medium' );
		}
		$panel .= '<span>' . esc_html( furniva_t( 'Shop all', 'Xem tất cả' ) ) . ' →</span></a></div>';
		return $panel;
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes   = empty( $item->classes ) ? array() : (array) $item->classes;
		$classes[] = 'menu-item-' . $item->ID;
		$is_mega   = 0 === $depth && in_array( 'furniva-mega', $classes, true );
		if ( $is_mega ) {
			$classes[] = 'menu-item-has-children';
		}
		$class_names = implode( ' ', apply_filters( 'nav_menu_css_class', array_filter( $classes ), $item, $args, $depth ) );
		$output .= '<li class="' . esc_attr( $class_names ) . '">';
		$output .= '<a href="' . esc_url( $item->url ) . '"' . ( $item->current ? ' aria-current="page"' : '' ) . '>' . esc_html( $item->title ) . '</a>';
		if ( $is_mega ) {
			$output .= self::mega_panel();
		}
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= "</li>\n";
	}
}

/* ---------------------------------------------------------------- Quick view button (YITH QV) */
add_action( 'furniva_card_quick_view', function ( $id ) {
	if ( ! class_exists( 'YITH_WCQV_Frontend' ) ) {
		return;
	}
	$label = apply_filters( 'yith_wcqv_button_label', get_option( 'yith-wcqv-button-label', 'Quick View' ) );
	printf(
		'<button type="button" class="f-card-action yith-wcqv-button" data-product_id="%d" title="%s">%s</button>',
		esc_attr( $id ),
		esc_attr( $label ),
		furniva_svg( 'eye' )
	);
}, 10, 1 );

/* ---------------------------------------------------------------- Homepage section head */
function despace_section_head( $kicker, $title, $link_url = '', $link_text = '' ) {
	echo '<div class="f-section-head"><div><span class="f-kicker">' . esc_html( $kicker ) . '</span><h2>' . esc_html( $title ) . '</h2></div>';
	if ( $link_url ) {
		echo '<a class="f-link" href="' . esc_url( $link_url ) . '">' . esc_html( $link_text ?: furniva_t( 'View all', 'Xem tất cả' ) ) . '</a>';
	}
	echo '</div>';
}
function furniva_section_head( $kicker, $title, $link_url = '', $link_text = '' ) {
	return despace_section_head( $kicker, $title, $link_url, $link_text );
}

/* ---------------------------------------------------------------- Page hero (blog/about/contact) */
function despace_page_head( $title, $crumb_extra = '' ) {
	?>
	<div class="f-page-head">
		<div class="f-wrap">
			<h1 class="f-page-title"><?php echo esc_html( $title ); ?></h1>
			<div class="f-breadcrumbs">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( despace_t( 'Home', 'Trang chủ' ) ); ?></a><span class="sep">/</span><?php echo wp_kses_post( $crumb_extra ?: $title ); ?>
			</div>
		</div>
	</div>
	<?php
}
function furniva_page_head( $title, $crumb_extra = '' ) {
	return despace_page_head( $title, $crumb_extra );
}

/* ---------------------------------------------------------------- Shop filter sidebar (Scandinavian Editorial Luxury) */
function despace_filter_sidebar() {
	if ( ! function_exists( 'despace_wc_active' ) || ! despace_wc_active() ) {
		if ( function_exists( 'furniva_wc_active' ) && ! furniva_wc_active() ) {
			return;
		}
	}

	$default_cat_id = (int) get_option( 'default_product_cat', 0 );
	$cat_terms      = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'exclude' => $default_cat_id ? array( $default_cat_id ) : array() ) );
	if ( is_wp_error( $cat_terms ) || ! is_array( $cat_terms ) ) {
		$cat_terms = array();
	}
	$cat_priority = array( 'shoe-racks-storage', 'wardrobes', 'bookshelves', 'kitchen-cabinets', 'chest-of-drawers-sideboards' );
	usort( $cat_terms, static function ( $a, $b ) use ( $cat_priority ) {
		$pa = array_search( $a->slug, $cat_priority, true );
		$pb = array_search( $b->slug, $cat_priority, true );
		$pa = false === $pa ? 99 : $pa;
		$pb = false === $pb ? 99 : $pb;
		return $pa === $pb ? ( (int) $b->count <=> (int) $a->count ) : ( $pa <=> $pb );
	} );

	$colors = get_terms( array( 'taxonomy' => 'pa_color', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
	if ( is_wp_error( $colors ) || ! is_array( $colors ) ) {
		$colors = array();
	}

	$material_groups = function_exists( 'despace_get_material_groups' ) ? despace_get_material_groups() : array();
	$size_buckets    = function_exists( 'despace_get_size_bucket_counts' ) ? despace_get_size_bucket_counts() : array();
	$room_spaces     = function_exists( 'despace_get_room_space_counts' ) ? despace_get_room_space_counts() : array();
	$badge_counts    = function_exists( 'despace_get_badge_counts' ) ? despace_get_badge_counts() : array();

	$price_range     = despace_get_price_range_data();
	$price_min_bound = (int) floor( ( (float) ( $price_range['min'] ?? 1000000 ) ) / 100000 ) * 100000;
	$price_max_bound = (int) ceil( ( (float) ( $price_range['max'] ?? 4000000 ) ) / 100000 ) * 100000;
	if ( $price_max_bound <= $price_min_bound ) {
		$price_max_bound = $price_min_bound + 1000000;
	}
	$is_en           = function_exists( 'despace_is_english_mode' ) && despace_is_english_mode();
	$exchange_rate   = 25000;
	$currency_symbol = $is_en ? '$' : ( function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '₫' );
	$form_action     = function_exists( 'wc_get_page_permalink' ) ? furniva_url( wc_get_page_permalink( 'shop' ) ) : furniva_url( '/cua-hang/' );

	$has_3d_count = function_exists( 'despace_get_3d_product_ids' ) ? count( despace_get_3d_product_ids() ) : 0;
	$has_ar_count = function_exists( 'despace_get_ar_product_ids' ) ? count( despace_get_ar_product_ids() ) : 0;
	$seasonal_cfg = function_exists( 'despace_get_active_seasonal_config' ) ? despace_get_active_seasonal_config() : null;
	$winter_count = ( $seasonal_cfg && function_exists( 'despace_get_winter_atelier_product_ids' ) )
		? count( despace_get_winter_atelier_product_ids() )
		: 0;
	$onsale_count = function_exists( 'wc_get_product_ids_on_sale' ) ? count( wc_get_product_ids_on_sale() ) : 0;

	$req_min = isset( $_GET['price_min'] ) && is_numeric( $_GET['price_min'] ) ? absint( $_GET['price_min'] ) : '';
	$req_max = isset( $_GET['price_max'] ) && is_numeric( $_GET['price_max'] ) ? absint( $_GET['price_max'] ) : '';
	$slider_min_val = '' !== $req_min ? max( $price_min_bound, min( $price_max_bound, (int) $req_min ) ) : $price_min_bound;
	$slider_max_val = '' !== $req_max ? max( $price_min_bound, min( $price_max_bound, (int) $req_max ) ) : $price_max_bound;
	$disp_min_bound = $is_en ? (int) round( $price_min_bound / $exchange_rate ) : $price_min_bound;
	$disp_max_bound = $is_en ? (int) round( $price_max_bound / $exchange_rate ) : $price_max_bound;
	$disp_min_lbl   = $is_en ? '$' . number_format( (int) round( $slider_min_val / $exchange_rate ), 0 ) : ( number_format( $slider_min_val, 0, ',', '.' ) . ' ' . $currency_symbol );
	$disp_max_lbl   = $is_en ? '$' . number_format( (int) round( $slider_max_val / $exchange_rate ), 0 ) : ( number_format( $slider_max_val, 0, ',', '.' ) . ' ' . $currency_symbol );
	$input_min_val  = '' !== $req_min ? ( $is_en ? (int) round( $req_min / $exchange_rate ) : $req_min ) : '';
	$input_max_val  = '' !== $req_max ? ( $is_en ? (int) round( $req_max / $exchange_rate ) : $req_max ) : '';
	?>
	<aside class="f-filters ds-filter-sidebar" id="furniva-filters" aria-label="<?php echo esc_attr( furniva_t( 'Product filters', 'Bộ lọc sản phẩm' ) ); ?>">
		<div class="f-filters-header ds-filters-header">
			<div class="f-filters-head-left ds-filters-head-title">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
				<h3 class="f-filters-title"><?php echo esc_html( furniva_t( 'Product Filters', 'Bộ lọc sản phẩm' ) ); ?></h3>
			</div>
			<div class="ds-filters-head-actions">
				<button type="button" class="f-filter-reset-link" id="furniva-filter-clear-top"><?php echo esc_html( furniva_t( 'Reset', 'Đặt lại' ) ); ?></button>
				<button type="button" class="f-filter-close-drawer" id="furniva-filter-close" aria-label="<?php echo esc_attr( furniva_t( 'Close filters', 'Đóng bộ lọc' ) ); ?>">✕</button>
			</div>
		</div>

		<form id="furniva-filter-form" method="get" action="<?php echo esc_url( $form_action ); ?>">
			<!-- Filter A: Danh mục -->
			<details open class="f-filter-group ds-filter-group" data-filter-name="category">
				<summary>
					<span><?php echo esc_html( furniva_t( 'Category', 'Danh mục' ) ); ?></span>
					<svg class="ds-acc-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
				</summary>
				<div class="f-filter-body">
					<?php foreach ( $cat_terms as $t ) :
						$lbl = str_replace( 'Tủ ngăn kéo & Tủ Sideboard', 'Tủ ngăn kéo & Sideboard', furniva_term_label( $t->name, 'product_cat' ) );
					?>
						<label class="f-filter-check">
							<input type="checkbox" name="category" value="<?php echo esc_attr( $t->slug ); ?>" data-name="<?php echo esc_attr( $lbl ); ?>" />
							<span class="ds-check-label"><?php echo esc_html( $lbl ); ?></span>
							<span class="f-count">(<?php echo (int) $t->count; ?>)</span>
						</label>
					<?php endforeach; ?>
				</div>
			</details>

			<!-- Filter B: Khoảng giá (Dynamic Real DB Range Slider + VND Inputs) -->
			<details open class="f-filter-group ds-filter-group" data-filter-name="price">
				<summary>
					<span><?php echo esc_html( furniva_t( 'Price Range', 'Khoảng giá' ) ); ?></span>
					<svg class="ds-acc-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
				</summary>
				<div class="f-filter-body">
					<div class="ds-price-box" data-min-bound="<?php echo esc_attr( $price_min_bound ); ?>" data-max-bound="<?php echo esc_attr( $price_max_bound ); ?>" data-is-en="<?php echo $is_en ? '1' : '0'; ?>" data-rate="<?php echo esc_attr( $exchange_rate ); ?>">
						<div class="ds-price-readout" id="ds-price-readout">
							<span id="f-price-min-val"><?php echo esc_html( $disp_min_lbl ); ?></span>
							<span class="ds-price-dash">–</span>
							<span id="f-price-max-val"><?php echo esc_html( $disp_max_lbl ); ?></span>
						</div>
						<div class="ds-dual-range" id="ds-price-dual-range">
							<div class="ds-dual-range__track"></div>
							<div class="ds-dual-range__fill" id="ds-price-range-fill"></div>
							<input type="range" id="f-price-range-min" class="ds-range-input ds-range-input--min" min="<?php echo esc_attr( $price_min_bound ); ?>" max="<?php echo esc_attr( $price_max_bound ); ?>" step="100000" value="<?php echo esc_attr( $slider_min_val ); ?>" aria-label="<?php echo esc_attr( furniva_t( 'Minimum price slider', 'Thanh trượt giá tối thiểu' ) ); ?>" />
							<input type="range" id="f-price-range-max" class="ds-range-input ds-range-input--max" min="<?php echo esc_attr( $price_min_bound ); ?>" max="<?php echo esc_attr( $price_max_bound ); ?>" step="100000" value="<?php echo esc_attr( $slider_max_val ); ?>" aria-label="<?php echo esc_attr( furniva_t( 'Maximum price slider', 'Thanh trượt giá tối đa' ) ); ?>" />
						</div>
						<div class="ds-price-inputs">
							<div class="ds-price-field">
								<input type="number" name="price_min" id="f-price-min" min="<?php echo esc_attr( $disp_min_bound ); ?>" max="<?php echo esc_attr( $disp_max_bound ); ?>" step="<?php echo $is_en ? '1' : '100000'; ?>" value="<?php echo esc_attr( $input_min_val ); ?>" placeholder="<?php echo esc_attr( $is_en ? $disp_min_bound : number_format( $price_min_bound, 0, ',', '.' ) ); ?>" aria-label="<?php echo esc_attr( furniva_t( 'Minimum price', 'Giá tối thiểu' ) ); ?>" />
								<span class="ds-price-unit"><?php echo esc_html( $currency_symbol ); ?></span>
							</div>
							<span class="ds-price-sep">–</span>
							<div class="ds-price-field">
								<input type="number" name="price_max" id="f-price-max" min="<?php echo esc_attr( $disp_min_bound ); ?>" max="<?php echo esc_attr( $disp_max_bound ); ?>" step="<?php echo $is_en ? '1' : '100000'; ?>" value="<?php echo esc_attr( $input_max_val ); ?>" placeholder="<?php echo esc_attr( $is_en ? $disp_max_bound : number_format( $price_max_bound, 0, ',', '.' ) ); ?>" aria-label="<?php echo esc_attr( furniva_t( 'Maximum price', 'Giá tối đa' ) ); ?>" />
								<span class="ds-price-unit"><?php echo esc_html( $currency_symbol ); ?></span>
							</div>
						</div>
					</div>
				</div>
			</details>

			<!-- Filter C: Màu sắc & Vân gỗ (Circular Visual Swatches + Expandable Real Finishes) -->
			<?php if ( ! empty( $colors ) ) : ?>
			<details open class="f-filter-group ds-filter-group" data-filter-name="color">
				<summary>
					<span><?php echo esc_html( furniva_t( 'Color & Wood Grain', 'Màu sắc & Vân gỗ' ) ); ?></span>
					<svg class="ds-acc-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
				</summary>
				<div class="f-filter-body">
					<div class="ds-swatch-grid" id="ds-color-swatch-grid">
						<?php
						$swatch_limit = 7;
						foreach ( $colors as $idx => $t ) :
							$hex = furniva_color_hex( $t->slug );
							if ( '#a37b58' === $hex && ! empty( $t->name ) ) {
								$hex = furniva_color_hex( $t->name );
							}
							$is_light = in_array( strtolower( $hex ), array( '#ffffff', '#fff', '#f8f6f0', '#f5f5f5' ), true ) || false !== stripos( $hex, '#ffffff' );
							$color_lbl = furniva_term_label( $t->name, 'pa_color' );
							$is_extra  = $idx >= $swatch_limit;
						?>
							<label class="ds-swatch-item <?php echo $is_extra ? 'is-extra-swatch' : ''; ?>" title="<?php echo esc_attr( $color_lbl . ' (' . (int) $t->count . ')' ); ?>" <?php echo $is_extra ? 'hidden' : ''; ?>>
								<input type="checkbox" name="color" value="<?php echo esc_attr( $t->slug ?: $t->name ); ?>" data-name="<?php echo esc_attr( $color_lbl ); ?>" />
								<span class="ds-swatch-dot <?php echo $is_light ? 'is-light' : ''; ?>" style="background:<?php echo esc_attr( $hex ); ?>;"></span>
								<span class="screen-reader-text"><?php echo esc_html( $color_lbl ); ?></span>
							</label>
						<?php endforeach; ?>
						<?php if ( count( $colors ) > $swatch_limit ) : ?>
							<button type="button" class="ds-swatch-more-btn" id="ds-swatch-toggle-more" aria-expanded="false" title="<?php echo esc_attr( furniva_t( 'Show all finishes', 'Xem thêm màu vân gỗ' ) ); ?>">+</button>
						<?php endif; ?>
					</div>
					<div class="ds-swatch-selected-note" id="ds-swatch-selected-note" hidden></div>
				</div>
			</details>
			<?php endif; ?>

			<!-- Filter D: Chất liệu (Real DB Material Groups) -->
			<?php if ( ! empty( $material_groups ) ) : ?>
			<details open class="f-filter-group ds-filter-group" data-filter-name="material_group">
				<summary>
					<span><?php echo esc_html( furniva_t( 'Material', 'Chất liệu' ) ); ?></span>
					<svg class="ds-acc-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
				</summary>
				<div class="f-filter-body">
					<?php foreach ( $material_groups as $mg ) : ?>
						<label class="f-filter-check">
							<input type="checkbox" name="material_group" value="<?php echo esc_attr( $mg['slug'] ); ?>" data-name="<?php echo esc_attr( $mg['label'] ); ?>" />
							<span class="ds-check-label"><?php echo esc_html( $mg['label'] ); ?></span>
							<span class="f-count">(<?php echo (int) $mg['count']; ?>)</span>
						</label>
					<?php endforeach; ?>
				</div>
			</details>
			<?php endif; ?>

			<!-- Filter E: Kích thước (Real DB Width Buckets) -->
			<?php if ( ! empty( $size_buckets ) ) : ?>
			<details class="f-filter-group ds-filter-group" data-filter-name="size_bucket">
				<summary>
					<span><?php echo esc_html( furniva_t( 'Dimensions', 'Kích thước' ) ); ?></span>
					<svg class="ds-acc-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
				</summary>
				<div class="f-filter-body">
					<?php foreach ( $size_buckets as $sb ) : ?>
						<label class="f-filter-check">
							<input type="checkbox" name="size_bucket" value="<?php echo esc_attr( $sb['slug'] ); ?>" data-name="<?php echo esc_attr( $sb['label'] ); ?>" />
							<span class="ds-check-label"><?php echo esc_html( $sb['label'] ); ?></span>
							<span class="f-count">(<?php echo (int) $sb['count']; ?>)</span>
						</label>
					<?php endforeach; ?>
				</div>
			</details>
			<?php endif; ?>

			<!-- Filter F: Không gian phù hợp (Real DB Room Spaces) -->
			<?php if ( ! empty( $room_spaces ) ) : ?>
			<details class="f-filter-group ds-filter-group" data-filter-name="room">
				<summary>
					<span><?php echo esc_html( furniva_t( 'Room Space', 'Không gian phù hợp' ) ); ?></span>
					<svg class="ds-acc-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
				</summary>
				<div class="f-filter-body">
					<?php foreach ( $room_spaces as $rm ) : ?>
						<label class="f-filter-check">
							<input type="checkbox" name="room" value="<?php echo esc_attr( $rm['slug'] ); ?>" data-name="<?php echo esc_attr( $rm['label'] ); ?>" />
							<span class="ds-check-label"><?php echo esc_html( $rm['label'] ); ?></span>
							<span class="f-count">(<?php echo (int) $rm['count']; ?>)</span>
						</label>
					<?php endforeach; ?>
				</div>
			</details>
			<?php endif; ?>

			<!-- Filter G: Khuyến mãi & Trải nghiệm 3D / AR -->
			<details class="f-filter-group ds-filter-group" data-filter-name="promotion">
				<summary>
					<span><?php echo esc_html( furniva_t( 'Offers & 3D / AR', 'Khuyến mãi & 3D / AR' ) ); ?></span>
					<svg class="ds-acc-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
				</summary>
				<div class="f-filter-body">
					<?php if ( $onsale_count > 0 ) : ?>
					<label class="f-filter-check">
						<input type="checkbox" name="availability" value="onsale" data-name="<?php echo esc_attr( furniva_t( 'On Sale', 'Đang giảm giá' ) ); ?>" />
						<span class="ds-check-label"><?php echo esc_html( furniva_t( 'On Sale', 'Đang giảm giá' ) ); ?></span>
						<span class="f-count">(<?php echo (int) $onsale_count; ?>)</span>
					</label>
					<?php endif; ?>
					<?php if ( ! empty( $badge_counts['new'] ) ) : ?>
					<label class="f-filter-check">
						<input type="checkbox" name="badge" value="new" data-name="<?php echo esc_attr( furniva_t( 'New Arrivals', 'Sản phẩm mới' ) ); ?>" />
						<span class="ds-check-label"><?php echo esc_html( furniva_t( 'New Arrivals', 'Sản phẩm mới' ) ); ?></span>
						<span class="f-count">(<?php echo (int) $badge_counts['new']; ?>)</span>
					</label>
					<?php endif; ?>
					<?php if ( ! empty( $badge_counts['bestseller'] ) ) : ?>
					<label class="f-filter-check">
						<input type="checkbox" name="badge" value="bestseller" data-name="<?php echo esc_attr( furniva_t( 'Best Sellers', 'Bán chạy' ) ); ?>" />
						<span class="ds-check-label"><?php echo esc_html( furniva_t( 'Best Sellers', 'Bán chạy' ) ); ?></span>
						<span class="f-count">(<?php echo (int) $badge_counts['bestseller']; ?>)</span>
					</label>
					<?php endif; ?>
					<?php if ( ! empty( $badge_counts['featured'] ) ) : ?>
					<label class="f-filter-check">
						<input type="checkbox" name="badge" value="featured" data-name="<?php echo esc_attr( furniva_t( 'Featured', 'Sản phẩm nổi bật' ) ); ?>" />
						<span class="ds-check-label"><?php echo esc_html( furniva_t( 'Featured', 'Sản phẩm nổi bật' ) ); ?></span>
						<span class="f-count">(<?php echo (int) $badge_counts['featured']; ?>)</span>
					</label>
					<?php endif; ?>
					<?php if ( $has_3d_count > 0 ) : ?>
					<label class="f-filter-check">
						<input type="checkbox" name="has_3d" value="yes" data-name="<?php echo esc_attr( furniva_t( '3D 360° View', 'Mô hình 3D 360°' ) ); ?>" />
						<span class="ds-check-label"><?php echo esc_html( furniva_t( '3D Model 360°', 'Có mô hình 3D 360°' ) ); ?></span>
						<span class="f-count">(<?php echo (int) $has_3d_count; ?>)</span>
					</label>
					<?php endif; ?>
					<?php if ( $has_ar_count > 0 ) : ?>
					<label class="f-filter-check">
						<input type="checkbox" name="has_ar" value="yes" data-name="<?php echo esc_attr( furniva_t( 'AR Room 1:1', 'Đặt thử AR 1:1' ) ); ?>" />
						<span class="ds-check-label"><?php echo esc_html( furniva_t( 'AR Room Preview 1:1', 'Hỗ trợ AR đặt phòng' ) ); ?></span>
						<span class="f-count">(<?php echo (int) $has_ar_count; ?>)</span>
					</label>
					<?php endif; ?>
					<?php if ( $seasonal_cfg && $winter_count > 0 ) : ?>
					<label class="f-filter-check">
						<input type="checkbox" name="collection" value="winter-atelier" data-name="<?php echo esc_attr( furniva_t( 'Winter Atelier', 'Winter Atelier' ) ); ?>" />
						<span class="ds-check-label">❄ <?php echo esc_html( furniva_t( 'Winter Atelier Edit', 'Tuyển chọn Winter Atelier' ) ); ?></span>
						<span class="f-count">(<?php echo (int) $winter_count; ?>)</span>
					</label>
					<?php endif; ?>
				</div>
			</details>

			<div class="f-filter-foot ds-filter-foot">
				<button type="submit" class="f-filter-apply" id="furniva-filter-apply"><?php echo esc_html( furniva_t( 'Apply Filters', 'Áp dụng bộ lọc' ) ); ?></button>
				<button type="button" class="f-filter-clear" id="furniva-filter-clear"><?php echo esc_html( furniva_t( 'Clear All', 'Xóa tất cả' ) ); ?></button>
			</div>
		</form>
	</aside>
	<div class="f-filters-backdrop" id="furniva-filters-backdrop"></div>
	<?php
}

function furniva_filter_sidebar() {
	return despace_filter_sidebar();
}

function despace_color_hex( $name_or_slug ) {
	static $map = null;
	if ( null === $map ) {
		$map = array(
			// 1. Nâu Wenge (Wenge Brown)
			'nau-wenge'                      => '#362b24',
			'wenge'                          => '#362b24',
			'nâu wenge'                      => '#362b24',

			// 2. Nâu Wenge phối trắng (Wenge & White - Two-tone)
			'nau-wenge-phoi-trang'           => 'linear-gradient(135deg, #362b24 50%, #ffffff 50%)',
			'wenge-white'                    => 'linear-gradient(135deg, #362b24 50%, #ffffff 50%)',
			'nâu wenge phối trắng'           => 'linear-gradient(135deg, #362b24 50%, #ffffff 50%)',

			// 3. Nâu Milky Wenge (Milky Wenge)
			'nau-milky-wenge'                => '#4a3b32',
			'milky-wenge'                    => '#4a3b32',
			'nâu milky wenge'                => '#4a3b32',

			// 4. Gỗ sồi Sonoma (Sonoma Oak)
			'go-soi-sonoma'                  => '#d2b591',
			'sonoma-oak'                     => '#d2b591',
			'gỗ sồi sonoma'                  => '#d2b591',
			'sonoma oak'                     => '#d2b591',

			// 5. Gỗ sồi Sonoma phối Trắng (Sonoma Oak & White - Two-tone)
			'go-soi-sonoma-phoi-trang'       => 'linear-gradient(135deg, #d2b591 50%, #ffffff 50%)',
			'go-soi-sonoma-trang'            => 'linear-gradient(135deg, #d2b591 50%, #ffffff 50%)',
			'sonoma-oak-white'               => 'linear-gradient(135deg, #d2b591 50%, #ffffff 50%)',
			'gỗ sồi sonoma phối trắng'       => 'linear-gradient(135deg, #d2b591 50%, #ffffff 50%)',
			'gỗ sồi sonoma & trắng'          => 'linear-gradient(135deg, #d2b591 50%, #ffffff 50%)',

			// 6. Gỗ óc chó Columbia (Columbia Walnut)
			'go-oc-cho-columbia'             => '#6f4e37',
			'columbia-walnut'                => '#6f4e37',
			'gỗ óc chó columbia'             => '#6f4e37',
			'columbia walnut'                => '#6f4e37',

			// 7. Gỗ anh đào Lome Cherry (Lome Cherry)
			'go-anh-dao-lome-cherry'         => '#8d4a3b',
			'lome-cherry'                    => '#8d4a3b',
			'gỗ anh đào lome cherry'         => '#8d4a3b',
			'lome cherry'                    => '#8d4a3b',

			// 8. Gỗ óc chó Mocha (Mocha Walnut)
			'go-oc-cho-mocha'                => '#4d3324',
			'mocha-walnut'                   => '#4d3324',
			'gỗ óc chó mocha'                => '#4d3324',
			'mocha walnut'                   => '#4d3324',

			// 9. Gỗ óc chó Lyon (Lyon Walnut)
			'go-oc-cho-lyon'                 => '#5c4033',
			'lyon-walnut'                    => '#5c4033',
			'gỗ óc chó lyon'                 => '#5c4033',
			'lyon walnut'                    => '#5c4033',

			// 10. Nâu óc chó đậm (Deep Rich Walnut)
			'nau-oc-cho-dam'                 => '#3e2719',
			'dark-walnut'                    => '#3e2719',
			'nâu óc chó đậm'                 => '#3e2719',

			// 11. Gỗ sồi hiện đại / Gỗ sồi Modern Oak
			'go-soi-hien-dai'                => '#c2a382',
			'go-soi-modern-oak'              => '#c2a382',
			'modern-oak'                     => '#c2a382',
			'gỗ sồi hiện đại'                => '#c2a382',
			'gỗ sồi modern oak'              => '#c2a382',
			'modern oak'                     => '#c2a382',

			// 12. Gỗ sồi Rustic (Rustic Oak)
			'go-soi-rustic'                  => '#b59a78',
			'rustic-oak'                     => '#b59a78',
			'gỗ sồi rustic'                  => '#b59a78',
			'rustic oak'                     => '#b59a78',

			// 13. Gỗ sồi Rustic phối Trắng mờ (Rustic Oak & Matte White - Two-tone)
			'go-soi-rustic-phoi-trang-mo'    => 'linear-gradient(135deg, #b59a78 50%, #f4f4f4 50%)',
			'go-soi-rustic-trang'            => 'linear-gradient(135deg, #b59a78 50%, #f4f4f4 50%)',
			'rustic-oak-white'               => 'linear-gradient(135deg, #b59a78 50%, #f4f4f4 50%)',
			'gỗ sồi rustic phối trắng mờ'    => 'linear-gradient(135deg, #b59a78 50%, #f4f4f4 50%)',
			'gỗ sồi rustic & trắng'          => 'linear-gradient(135deg, #b59a78 50%, #f4f4f4 50%)',

			// 14. Gỗ Giant Wood / Vân gỗ sồi Giant Wood / Nâu tự nhiên Giant Wood
			'van-go-soi-giant-wood'          => '#a67c52',
			'nau-tu-nhien-giant-wood'        => '#966f43',
			'go-giant-wood'                  => '#a67c52',
			'giant-wood'                     => '#a67c52',
			'vân gỗ sồi giant wood'          => '#a67c52',
			'nâu tự nhiên giant wood'        => '#966f43',
			'gỗ giant wood'                  => '#a67c52',

			// 15. Gỗ sồi mật ong Giant Wood
			'go-soi-mat-ong-giant-wood'      => '#c99342',
			'gỗ sồi mật ong giant wood'      => '#c99342',
			'gỗ sồi mật ong'                 => '#c99342',
			'honey-oak'                      => '#c99342',

			// 16. Vân gỗ Linear
			'van-go-linear'                  => '#bda17e',
			'linear'                         => '#bda17e',
			'vân gỗ linear'                  => '#bda17e',

			// 17. Trắng tuyết Ice White / Ice White
			'trang-tuyet-ice-white'          => '#ffffff',
			'trang-ice-white'                => '#ffffff',
			'ice-white'                      => '#ffffff',
			'trắng tuyết ice white'          => '#ffffff',
			'trắng ice white'                => '#ffffff',
			'ice white'                      => '#ffffff',

			// 18. Vàng Pastel phối Nâu vân gỗ / Yellow & Brown Two-Tone
			'vang-pastel-phoi-nau-van-go'    => 'linear-gradient(135deg, #f0d283 50%, #6f4e37 50%)',
			'vang-nau-two-tone'              => 'linear-gradient(135deg, #f0d283 50%, #6f4e37 50%)',
			'yellow-brown'                   => 'linear-gradient(135deg, #f0d283 50%, #6f4e37 50%)',
			'vàng pastel phối nâu vân gỗ'    => 'linear-gradient(135deg, #f0d283 50%, #6f4e37 50%)',
			'vàng & nâu two-tone'            => 'linear-gradient(135deg, #f0d283 50%, #6f4e37 50%)',

			// 19. Xám đá Slate / Slate Gray
			'xam-da-slate'                   => '#68717a',
			'slate'                          => '#68717a',
			'xám đá slate'                   => '#68717a',
			'gray'                           => '#8a8d8f',
			'xám'                            => '#8a8d8f',

			// 20. Standard basic colors
			'black'                          => '#222220',
			'đen'                            => '#222220',
			'white'                          => '#ffffff',
			'trắng'                          => '#ffffff',
			'brown'                          => '#7a4e31',
			'nâu'                            => '#7a4e31',
			'walnut'                         => '#583b28',
			'óc chó'                         => '#583b28',
			'beige'                          => '#e4d5be',
			'be'                             => '#e4d5be',
			'amber'                          => '#d9822b',
			'hổ phách'                       => '#d9822b',
			'charcoal'                       => '#343a40',
			'than chì'                       => '#343a40',
		);
	}

	$clean = mb_strtolower( trim( html_entity_decode( (string) $name_or_slug ) ) );
	if ( isset( $map[ $clean ] ) ) {
		return $map[ $clean ];
	}

	// Try without hyphens or spaces
	$flat = str_replace( array( '-', ' ' ), '', $clean );
	foreach ( $map as $k => $val ) {
		if ( str_replace( array( '-', ' ' ), '', $k ) === $flat ) {
			return $val;
		}
	}

	return '#a37b58';
}

function furniva_color_hex( $name_or_slug ) {
	return despace_color_hex( $name_or_slug );
}

/* Price range from all published products (cached). */
function despace_get_price_range_data() {
	$cache = get_transient( 'despace_price_range' ) ?: get_transient( 'furniva_price_range' );
	if ( $cache ) {
		return $cache;
	}
	global $wpdb;
	$min = (float) $wpdb->get_var( "SELECT MIN(meta_value+0) FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID=pm.post_id WHERE meta_key='_price' AND p.post_type='product' AND p.post_status='publish'" );
	$max = (float) $wpdb->get_var( "SELECT MAX(meta_value+0) FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID=pm.post_id WHERE meta_key='_price' AND p.post_type='product' AND p.post_status='publish'" );
	$data = array( 'min' => floor( $min ), 'max' => ceil( $max ) );
	set_transient( 'despace_price_range', $data, HOUR_IN_SECONDS );
	return $data;
}
function furniva_get_price_range_data() {
	return despace_get_price_range_data();
}
if ( ! function_exists( 'wc_get_price_range_data' ) ) {
	function wc_get_price_range_data() { return despace_get_price_range_data(); }
}
add_action( 'save_post_product', function () {
	delete_transient( 'despace_price_range' );
	delete_transient( 'furniva_price_range' );
} );

/**
 * Render category hover mega menu with hot recommended products (transient-cached 1h).
 */
function despace_category_mega_dropdown( $cat_slug ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return '';
	}
	$lang      = function_exists( 'despace_current_language' ) ? despace_current_language() : 'vi';
	$host_key  = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) : home_url();
	$cache_key = 'despace_mega_v2_' . md5( $cat_slug . '_' . $lang . '_' . $host_key );
	$cached    = get_transient( $cache_key );
	if ( false !== $cached && is_string( $cached ) ) {
		return $cached;
	}

	$term = get_term_by( 'slug', $cat_slug, 'product_cat' );
	if ( ! $term || is_wp_error( $term ) ) {
		return '';
	}

	$products = wc_get_products( array(
		'status'   => 'publish',
		'category' => array( $cat_slug ),
		'limit'    => 3,
		'orderby'  => 'popularity',
		'order'    => 'DESC',
	) );

	if ( empty( $products ) ) {
		set_transient( $cache_key, '', HOUR_IN_SECONDS );
		return '';
	}

	$cat_url  = furniva_url( get_term_link( $term ) );
	$cat_name = furniva_term_label( $term->name, 'product_cat' );

	ob_start();
	?>
	<div class="fv-subnav-mega" role="region" aria-label="<?php echo esc_attr( $cat_name ); ?>">
		<div class="fv-subnav-mega__head">
			<div>
				<span class="fv-subnav-mega__tag">✦ <?php echo esc_html( furniva_t( 'Curated Highlights', 'Sản phẩm đề xuất hot' ) ); ?></span>
				<h4 class="fv-subnav-mega__title"><?php echo esc_html( $cat_name ); ?></h4>
			</div>
			<a class="fv-subnav-mega__more" href="<?php echo esc_url( $cat_url ); ?>">
				<span><?php echo esc_html( furniva_t( 'View collection', 'Xem tất cả' ) ); ?></span>
				<span aria-hidden="true">→</span>
			</a>
		</div>
		<div class="fv-subnav-mega__grid">
			<?php 
			$idx = 0;
			foreach ( $products as $product ) :
				$product_id = $product->get_id();
				$image_url  = wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src();
				$title      = furniva_translate_product_title( $product->get_name(), $product );
				$price_html = $product->get_price_html();
				$is_badge   = ( 0 === $idx ) && ( $product->is_featured() || $product->get_total_sales() > 0 );
			?>
				<a class="fv-mega-product-card" href="<?php echo esc_url( furniva_url( get_permalink( $product_id ) ) ); ?>" data-skeleton-route="pdp">
					<div class="fv-mega-product-card__thumb">
						<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" width="96" height="96" loading="lazy" fetchpriority="low" decoding="async" />
						<?php if ( $is_badge ) : ?>
							<span class="fv-mega-product-card__badge"><?php echo esc_html( furniva_t( 'Top Pick', 'Bán chạy' ) ); ?></span>
						<?php endif; ?>
					</div>
					<div class="fv-mega-product-card__info">
						<strong class="fv-mega-product-card__name"><?php echo esc_html( $title ); ?></strong>
						<span class="fv-mega-product-card__price"><?php echo wp_kses_post( $price_html ); ?></span>
					</div>
				</a>
			<?php 
				$idx++;
			endforeach; ?>
		</div>
	</div>
	<?php
	$html = ob_get_clean();
	set_transient( $cache_key, $html, HOUR_IN_SECONDS );
	return $html;
}

function despace_flush_mega_dropdown_cache() {
	global $wpdb;
	if ( isset( $wpdb->options ) ) {
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_despace_mega_v2_%' OR option_name LIKE '_transient_timeout_despace_mega_v2_%'" );
	}
}
add_action( 'save_post_product', 'despace_flush_mega_dropdown_cache' );
add_action( 'edited_product_cat', 'despace_flush_mega_dropdown_cache' );
add_action( 'created_product_cat', 'despace_flush_mega_dropdown_cache' );
add_action( 'delete_product_cat', 'despace_flush_mega_dropdown_cache' );

function furniva_category_mega_dropdown( $cat_slug ) {
	return despace_category_mega_dropdown( $cat_slug );
}

