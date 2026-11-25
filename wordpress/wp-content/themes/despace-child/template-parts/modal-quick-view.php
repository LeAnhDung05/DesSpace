<?php
/**
 * DeSpace Editorial Quick View Modal
 * Populated dynamically with live WooCommerce product data via `despace_quick_view` AJAX endpoint.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="ds-qv-modal" id="dsQuickViewModal" role="dialog" aria-modal="true" aria-labelledby="dsQvTitle" aria-hidden="true" hidden>
	<div class="ds-qv-backdrop" data-ds-qv-close></div>
	<div class="ds-qv-dialog" role="document">
		<button type="button" class="ds-qv-close" data-ds-qv-close aria-label="<?php echo esc_attr( furniva_t( 'Close quick view', 'Đóng xem nhanh' ) ); ?>">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
				<line x1="18" y1="6" x2="6" y2="18"></line>
				<line x1="6" y1="6" x2="18" y2="18"></line>
			</svg>
		</button>

		<div class="ds-qv-loading" id="dsQvLoading" aria-live="polite">
			<div class="ds-qv-spinner" aria-hidden="true"></div>
			<span><?php echo esc_html( furniva_t( 'Loading product details…', 'Đang tải thông tin sản phẩm…' ) ); ?></span>
		</div>

		<div class="ds-qv-body" id="dsQvBody" hidden>
			<div class="ds-qv-gallery">
				<div class="ds-qv-stage">
					<span class="ds-qv-badge" id="dsQvBadge" hidden></span>
					<img id="dsQvMainImg" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='1' height='1'/%3E" alt="" loading="eager" />
				</div>
				<div class="ds-qv-thumbs" id="dsQvThumbs" role="tablist" aria-label="<?php echo esc_attr( furniva_t( 'Product thumbnails', 'Ảnh thu nhỏ sản phẩm' ) ); ?>"></div>
			</div>

			<div class="ds-qv-details">
				<div class="ds-qv-meta-top">
					<span class="ds-qv-cat" id="dsQvCat"></span>
					<span class="ds-qv-sku" id="dsQvSku"></span>
				</div>

				<h2 class="ds-qv-title" id="dsQvTitle"></h2>

				<div class="ds-qv-rating" id="dsQvRating" hidden>
					<span class="ds-qv-stars" id="dsQvStars"></span>
					<span class="ds-qv-review-count" id="dsQvReviewCount"></span>
				</div>

				<div class="ds-qv-price-wrap" id="dsQvPriceWrap"></div>

				<p class="ds-qv-excerpt" id="dsQvExcerpt" hidden></p>

				<div class="ds-qv-specs" id="dsQvSpecs"></div>

				<div class="ds-qv-purchase-row">
					<div class="ds-qv-qty" aria-label="<?php echo esc_attr( furniva_t( 'Quantity', 'Số lượng' ) ); ?>">
						<button type="button" class="ds-qv-qty-btn" data-ds-qv-qty="-1" aria-label="<?php echo esc_attr( furniva_t( 'Decrease quantity', 'Giảm số lượng' ) ); ?>">−</button>
						<input type="number" id="dsQvQtyInput" class="ds-qv-qty-input" value="1" min="1" max="99" inputmode="numeric" />
						<button type="button" class="ds-qv-qty-btn" data-ds-qv-qty="1" aria-label="<?php echo esc_attr( furniva_t( 'Increase quantity', 'Tăng số lượng' ) ); ?>">+</button>
					</div>
					<button type="button" class="ds-qv-add-btn" id="dsQvAddBtn">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1.6"/><circle cx="19" cy="21" r="1.6"/><path d="M2.5 3h2l2.4 12.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6l1.4-8H6"/></svg>
						<span id="dsQvAddLabel"><?php echo esc_html( furniva_t( 'Add to Cart', 'Thêm vào giỏ hàng' ) ); ?></span>
					</button>
				</div>

				<div class="ds-qv-secondary-actions">
					<button type="button" class="ds-qv-3d-btn" id="dsQv3dBtn" hidden>
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
						<span><?php echo esc_html( furniva_t( 'View 3D / AR', 'Xem 3D / AR' ) ); ?></span>
					</button>
					<a class="ds-qv-full-link" id="dsQvFullLink" href="#">
						<span><?php echo esc_html( furniva_t( 'View full details', 'Xem chi tiết sản phẩm' ) ); ?></span>
						<span aria-hidden="true">→</span>
					</a>
				</div>
			</div>
		</div>
	</div>
</div>
