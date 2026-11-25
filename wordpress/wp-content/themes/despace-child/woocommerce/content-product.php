<?php
/**
 * DeSpace Editorial Product Card — used on Shop, Category Archives, Home, Journal & Related Products.
 * Strictly renders real WooCommerce product data (no fabricated ratings, badges, or dimensions).
 *
 * @global WC_Product $product
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $product;
if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}

$id          = $product->get_id();
$link        = despace_url( get_permalink( $id ) );
$sku         = $product->get_sku();
$is_on_sale  = $product->is_on_sale();
$is_in_stock = $product->is_in_stock();
$regular     = (float) $product->get_regular_price();
$sale        = (float) $product->get_sale_price();
$percent     = 0;

if ( $is_on_sale ) {
	if ( $product->is_type( 'variable' ) ) {
		$var_prices = $product->get_variation_prices( true );
		if ( ! empty( $var_prices['regular_price'] ) && ! empty( $var_prices['sale_price'] ) ) {
			foreach ( $var_prices['regular_price'] as $vid => $reg_p ) {
				$reg_f = (float) $reg_p;
				$sal_f = isset( $var_prices['sale_price'][ $vid ] ) ? (float) $var_prices['sale_price'][ $vid ] : 0;
				if ( $reg_f > 0 && $sal_f > 0 && $sal_f < $reg_f ) {
					$percent = max( $percent, (int) round( ( ( $reg_f - $sal_f ) / $reg_f ) * 100 ) );
				}
			}
		}
	} elseif ( $regular > 0 && $sale > 0 && $sale < $regular ) {
		$percent = (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
	}
}

$gallery      = $product->get_gallery_image_ids();
$hover_img    = $gallery ? array_shift( $gallery ) : 0;
$product_cats = get_the_terms( $id, 'product_cat' );
$cat_name     = ( ! empty( $product_cats ) && ! is_wp_error( $product_cats ) ) ? despace_term_label( $product_cats[0]->name, 'product_cat' ) : '';
$rating_val   = (float) $product->get_average_rating();
$review_cnt   = (int) $product->get_review_count();
$colors       = wc_get_product_terms( $id, 'pa_color', array( 'fields' => 'names' ) );
$thumb_large  = $product->get_image_id() ? wp_get_attachment_image_url( $product->get_image_id(), 'large' ) : wc_placeholder_img_src( 'woocommerce_single' );
$card_3d      = function_exists( 'ax_get_product_3d_info' ) ? ax_get_product_3d_info( $id ) : array();
$raw_dims     = $product->get_dimensions( false );
$card_dim_str = '';
$width_chip   = '';
if ( ! empty( $raw_dims['length'] ) && ! empty( $raw_dims['width'] ) && ! empty( $raw_dims['height'] ) ) {
	$card_dim_str = despace_t(
		sprintf( 'W %s × D %s × H %s cm', $raw_dims['length'], $raw_dims['width'], $raw_dims['height'] ),
		sprintf( 'R %s × S %s × C %s cm', $raw_dims['length'], $raw_dims['width'], $raw_dims['height'] )
	);
	$width_chip = sprintf( '%s cm', $raw_dims['length'] );
} elseif ( ! empty( $card_3d['dimensions'] ) ) {
	$card_dim_str = $card_3d['dimensions'];
}

$custom_badge   = get_post_meta( $id, '_despace_badge', true ) ?: get_post_meta( $id, '_despace_badge', true );
$card_seasonal  = function_exists( 'despace_get_active_seasonal_config' ) ? despace_get_active_seasonal_config() : null;
$is_winter_pick = $card_seasonal && function_exists( 'despace_get_winter_atelier_product_ids' ) && in_array( (int) $id, despace_get_winter_atelier_product_ids(), true );

$wl_ready       = function_exists( 'despace_is_wishlist_backend_ready' ) && despace_is_wishlist_backend_ready();
$wl_in_wishlist = $wl_ready && function_exists( 'despace_is_product_in_wishlist' ) && despace_is_product_in_wishlist( $id );
$wl_label_add   = despace_t( 'Add to wishlist', 'Thêm vào danh sách yêu thích' );
$wl_label_rem   = despace_t( 'Remove from wishlist', 'Bỏ khỏi danh sách yêu thích' );
$wl_label_unav  = despace_t( 'Wishlist temporarily unavailable', 'Tính năng yêu thích hiện chưa sẵn sàng' );
$wl_aria_label  = $wl_ready ? ( $wl_in_wishlist ? $wl_label_rem : $wl_label_add ) : $wl_label_unav;
$wl_classes     = 'f-card-wishlist-btn' . ( $wl_in_wishlist ? ' is-active' : '' ) . ( ! $wl_ready ? ' is-unavailable' : '' );

$main_img_id     = (int) $product->get_image_id();
$card_thumb_url  = ( $main_img_id && function_exists( 'despace_get_verified_image_url' ) )
	? despace_get_verified_image_url( $main_img_id, array( 'large', 'woocommerce_single', 'full' ) )
	: ( $main_img_id ? wp_get_attachment_image_url( $main_img_id, 'large' ) : '' );
$card_srcset     = ( $main_img_id && function_exists( 'despace_get_verified_image_srcset' ) )
	? despace_get_verified_image_srcset( $main_img_id )
	: '';
$card_sizes      = '(max-width: 767px) 46vw, (max-width: 1023px) 45vw, 360px';
$fallback_thumb  = wc_placeholder_img_src( 'woocommerce_single' );
if ( ! $card_thumb_url ) {
	$card_thumb_url = $fallback_thumb;
}
$hover_thumb_url = ( $hover_img && function_exists( 'despace_get_verified_image_url' ) )
	? despace_get_verified_image_url( (int) $hover_img, array( 'large', 'woocommerce_single', 'full' ) )
	: ( $hover_img ? wp_get_attachment_image_url( $hover_img, 'large' ) : '' );
$hover_srcset    = ( $hover_img && function_exists( 'despace_get_verified_image_srcset' ) )
	? despace_get_verified_image_srcset( (int) $hover_img )
	: '';
$has_3d          = ! empty( $card_3d['glb_url'] );
$has_ar          = $has_3d && ! empty( $card_3d['ar_enabled'] );
$primary_color   = ( ! is_wp_error( $colors ) && ! empty( $colors[0] ) ) ? despace_term_label( (string) $colors[0], 'pa_color' ) : '';
?>
<li <?php wc_product_class( 'f-card-wrap', $product ); ?>>
	<article class="f-card">
		<div class="f-card-media">
			<!-- Single Restrained Top-Left Badge (Real DB Data Only) -->
			<div class="f-card-badges">
				<?php if ( ! $is_in_stock ) : ?>
					<span class="f-badge-custom f-badge-outofstock"><?php echo esc_html( despace_t( 'Out of stock', 'Hết hàng' ) ); ?></span>
				<?php elseif ( $card_seasonal && $is_winter_pick ) : ?>
					<span class="f-badge-holiday"><?php echo esc_html( 'ATELIER' . ( $percent > 0 ? ' -' . $percent . '%' : '' ) ); ?></span>
				<?php elseif ( $percent > 0 ) : ?>
					<span class="<?php echo $card_seasonal ? 'f-badge-holiday f-badge-holiday--berry' : 'f-badge-sale'; ?>"><?php echo $card_seasonal ? esc_html( despace_t( 'HOLIDAY', 'NOEL' ) . ' ' ) : esc_html( 'SALE ' ); ?>-<?php echo esc_html( $percent ); ?>%</span>
				<?php elseif ( ! empty( $custom_badge ) ) :
					$badge_slug  = sanitize_title( $custom_badge );
					$badge_label = despace_t( strtoupper( $custom_badge ), ( 'Best Seller' === $custom_badge ? 'BESTSELLER' : ( 'Featured' === $custom_badge ? 'NỔI BẬT' : ( 'New' === $custom_badge ? 'NEW' : strtoupper( $custom_badge ) ) ) ) );
				?>
					<span class="f-badge-custom f-badge-<?php echo esc_attr( $badge_slug ); ?>"><?php echo esc_html( $badge_label ); ?></span>
				<?php endif; ?>
			</div>

			<!-- Top-Right Wishlist Heart -->
			<div class="f-card-actions">
				<button type="button" class="<?php echo esc_attr( $wl_classes ); ?>"
					data-product-id="<?php echo esc_attr( $id ); ?>"
					data-product-name="<?php echo esc_attr( $product->get_name() ); ?>"
					data-label-add="<?php echo esc_attr( $wl_label_add ); ?>"
					data-label-remove="<?php echo esc_attr( $wl_label_rem ); ?>" <?php if ( ! $wl_ready ) : ?>data-wishlist-unavailable="1" aria-disabled="true"<?php endif; ?>
					aria-pressed="<?php echo $wl_in_wishlist ? 'true' : 'false'; ?>"
					aria-label="<?php echo esc_attr( $wl_aria_label ); ?>"
					title="<?php echo esc_attr( $wl_aria_label ); ?>">
					<?php echo despace_svg( 'heart' ); ?>
				</button>
			</div>

			<!-- Bottom Image Action Bar: 3D / AR (Left) + Quick View Pill (Right) -->
			<div class="f-card-media-bar">
				<?php if ( $has_3d ) : ?>
					<div class="f-card-spatial-dock" role="group" aria-label="<?php echo esc_attr( despace_t( '3D & AR preview controls', 'Xem thử 3D và AR' ) ); ?>">
						<button type="button" class="f-card-3d-btn ax-open-3d-btn"
							data-product-id="<?php echo esc_attr( $id ); ?>"
							data-product-name="<?php echo esc_attr( $product->get_name() ); ?>"
							data-product-price="<?php echo esc_attr( wp_strip_all_tags( wc_price( $product->get_price() ) ) ); ?>"
							data-product-regular-price="<?php echo esc_attr( $is_on_sale ? wp_strip_all_tags( wc_price( $regular ) ) : '' ); ?>"
							data-product-raw-price="<?php echo esc_attr( $product->get_price() ); ?>"
							data-product-image="<?php echo esc_url( $thumb_large ); ?>"
							data-product-dimensions="<?php echo esc_attr( $card_dim_str ); ?>" data-has-3d="yes"
							data-ar-enabled="<?php echo $has_ar ? 'yes' : 'no'; ?>"
							data-glb-url="<?php echo esc_url( $card_3d['glb_url'] ); ?>"
							data-usdz-url="<?php echo esc_url( $card_3d['usdz_url'] ?? '' ); ?>" data-initial-tab="3d"
							aria-label="<?php echo esc_attr( despace_t( 'Inspect 360° 3D Model', 'Xem mô hình 3D 360°' ) ); ?>"
							title="<?php echo esc_attr( despace_t( 'Inspect 360° 3D Model', 'Xem mô hình 3D 360°' ) ); ?>">
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
								<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
								<polyline points="3.27 6.96 12 12.01 20.73 6.96" />
								<line x1="12" y1="22.08" x2="12" y2="12" />
							</svg>
							<span>3D</span>
						</button>
						<?php if ( $has_ar ) : ?>
							<button type="button" class="f-card-ar-btn ax-open-ar-btn"
								data-product-id="<?php echo esc_attr( $id ); ?>"
								data-product-name="<?php echo esc_attr( $product->get_name() ); ?>"
								data-product-price="<?php echo esc_attr( wp_strip_all_tags( wc_price( $product->get_price() ) ) ); ?>"
								data-product-regular-price="<?php echo esc_attr( $is_on_sale ? wp_strip_all_tags( wc_price( $regular ) ) : '' ); ?>"
								data-product-raw-price="<?php echo esc_attr( $product->get_price() ); ?>"
								data-product-image="<?php echo esc_url( $thumb_large ); ?>"
								data-product-dimensions="<?php echo esc_attr( $card_dim_str ); ?>" data-has-3d="yes"
								data-ar-enabled="yes" data-glb-url="<?php echo esc_url( $card_3d['glb_url'] ); ?>"
								data-usdz-url="<?php echo esc_url( $card_3d['usdz_url'] ?? '' ); ?>" data-initial-tab="ar"
								aria-label="<?php echo esc_attr( despace_t( 'Preview AR in Your Room', 'Đặt thử AR trong phòng' ) ); ?>"
								title="<?php echo esc_attr( despace_t( 'Preview AR in Your Room', 'Đặt thử AR trong phòng' ) ); ?>">
								<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
									<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/>
								</svg>
								<span>AR</span>
							</button>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<button type="button" class="f-card-qv-pill ds-open-quickview"
					data-product-id="<?php echo esc_attr( $id ); ?>"
					aria-label="<?php echo esc_attr( despace_t( 'Quick view', 'Xem nhanh' ) . ': ' . $product->get_name() ); ?>"
					title="<?php echo esc_attr( despace_t( 'Quick view', 'Xem nhanh' ) ); ?>">
					<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
						<circle cx="12" cy="12" r="3" />
					</svg>
					<span><?php echo esc_html( despace_t( 'Quick View', 'Xem nhanh' ) ); ?></span>
				</button>
			</div>

			<a href="<?php echo esc_url( $link ); ?>" aria-label="<?php echo esc_attr( $product->get_name() ); ?>" class="f-card-img-link">
				<img src="<?php echo esc_url( $card_thumb_url ); ?>"
					<?php if ( $card_srcset ) : ?>srcset="<?php echo esc_attr( $card_srcset ); ?>" sizes="<?php echo esc_attr( $card_sizes ); ?>"<?php endif; ?>
					alt="<?php echo esc_attr( $product->get_name() ); ?>"
					class="f-card-img"
					loading="lazy"
					decoding="async"
					onerror="if(!this.dataset.fb){this.dataset.fb='1';this.srcset='';this.src='<?php echo esc_js( $fallback_thumb ); ?>';}" />
				<?php if ( $hover_thumb_url ) : ?>
					<img src="<?php echo esc_url( $hover_thumb_url ); ?>"
						<?php if ( $hover_srcset ) : ?>srcset="<?php echo esc_attr( $hover_srcset ); ?>" sizes="<?php echo esc_attr( $card_sizes ); ?>"<?php endif; ?>
						alt="" class="f-card-img--hover" loading="lazy" decoding="async" />
				<?php endif; ?>
			</a>
		</div>

		<div class="f-card-body">
			<!-- 1. Category & SKU -->
			<?php if ( $cat_name || $sku ) : ?>
				<div class="f-card-cat">
					<?php if ( $cat_name ) : ?><span class="f-card-cat-name"><?php echo esc_html( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $cat_name, 'UTF-8' ) : strtoupper( $cat_name ) ); ?></span><?php endif; ?>
					<?php if ( $sku ) : ?><span class="f-card-sku"><?php echo esc_html( $sku ); ?></span><?php endif; ?>
				</div>
			<?php endif; ?>

			<!-- 2. Product Name -->
			<h3 class="f-card-title">
				<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
			</h3>

			<!-- 3. Real Rating (strictly hidden when 0 reviews) -->
			<?php if ( $review_cnt > 0 ) :
				$stars_count = (int) round( $rating_val );
			?>
				<div class="f-card-rating">
					<span class="f-stars" aria-label="<?php echo esc_attr( sprintf( despace_t( 'Rated %s out of 5', 'Đánh giá %s trên 5' ), number_format( $rating_val, 1 ) ) ); ?>"><?php echo esc_html( str_repeat( '★', $stars_count ) . str_repeat( '☆', 5 - $stars_count ) ); ?></span>
					<span class="f-rating-count">(<?php echo esc_html( $review_cnt ); ?>)</span>
				</div>
			<?php endif; ?>

			<!-- 4. Concise Real Attributes (max 2 subtle tags) -->
			<?php if ( $primary_color || $width_chip ) : ?>
				<div class="f-card-attrs">
					<?php if ( $primary_color ) : ?><span class="f-card-attr-chip"><?php echo esc_html( $primary_color ); ?></span><?php endif; ?>
					<?php if ( $width_chip ) : ?><span class="f-card-attr-chip"><?php echo esc_html( $width_chip ); ?></span><?php endif; ?>
				</div>
			<?php endif; ?>

			<!-- 5. Editorial Footer: Price Stack (Left) + Add to Cart CTA (Right) -->
			<div class="f-card-footer">
				<div class="f-card-price">
					<?php
					if ( $product->is_type( 'variable' ) ) {
						echo wp_kses_post( $product->get_price_html() );
					} elseif ( $is_on_sale && $regular > 0 && $sale > 0 && $sale < $regular ) {
						echo '<del>' . wp_kses_post( wc_price( $regular ) ) . '</del><ins>' . wp_kses_post( wc_price( $sale ) ) . '</ins>';
					} else {
						echo '<ins>' . wp_kses_post( wc_price( $product->get_price() ) ) . '</ins>';
					}
					?>
				</div>

				<?php if ( ! $is_in_stock ) : ?>
					<span class="f-card-add is-disabled" aria-disabled="true"><?php echo esc_html( despace_t( 'Out of stock', 'Hết hàng' ) ); ?></span>
				<?php elseif ( $product->is_type( 'simple' ) && $product->is_purchasable() ) : ?>
					<a href="<?php echo esc_url( '?add-to-cart=' . $id ); ?>" data-quantity="1"
						data-product_id="<?php echo esc_attr( $id ); ?>"
						class="f-card-add add_to_cart_button ajax_add_to_cart product_type_simple">
						<?php echo despace_svg( 'cart' ); ?>
						<span><?php echo esc_html( despace_t( 'Add to Cart', 'Thêm vào giỏ hàng' ) ); ?></span>
					</a>
				<?php elseif ( $product->is_type( 'variable' ) ) : ?>
					<a href="<?php echo esc_url( $link ); ?>" class="f-card-add product_type_variable">
						<?php echo despace_svg( 'cart' ); ?>
						<span><?php echo esc_html( despace_t( 'Select Options', 'Chọn tùy chọn' ) ); ?></span>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</article>
</li>
