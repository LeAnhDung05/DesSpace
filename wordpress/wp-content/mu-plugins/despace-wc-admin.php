<?php
/**
 * DeSpace — Modern Architectural WordPress Admin UI for WooCommerce & Products.
 *
 * Scoped exclusively to WooCommerce & Products WP-Admin screens:
 *  - Products list, Add/Edit Product, Categories, Tags, Attributes, Reviews
 *  - WooCommerce Orders (HPOS & legacy), Coupons, Settings, Status, Reports, React Admin
 *
 * Preserves 100% of native WordPress/WooCommerce JS, HPOS, metaboxes, Screen Options & RBAC.
 *
 * @package DeSpace
 */

defined( 'ABSPATH' ) || exit;

/**
 * Determine if the current WP-Admin screen belongs to WooCommerce or Products.
 */
function despace_is_wc_or_product_admin_screen(): bool {
	if ( ! is_admin() || wp_doing_ajax() ) {
		return false;
	}

	if ( function_exists( 'despace_is_cockpit_admin_page' ) && despace_is_cockpit_admin_page() ) {
		return false;
	}

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen instanceof WP_Screen ) {
		$id        = (string) $screen->id;
		$post_type = (string) $screen->post_type;
		$taxonomy  = (string) $screen->taxonomy;

		if ( in_array( $post_type, array( 'product', 'shop_order', 'shop_coupon' ), true ) ) {
			return true;
		}
		if ( in_array( $taxonomy, array( 'product_cat', 'product_tag', 'product_brand' ), true ) || 0 === strpos( $taxonomy, 'pa_' ) ) {
			return true;
		}
		if ( 0 === strpos( $id, 'woocommerce_page_' ) || 0 === strpos( $id, 'product_page_' ) || 'toplevel_page_woocommerce' === $id || 'toplevel_page_wc-admin-path--analytics-overview' === $id || 'toplevel_page_woocommerce-marketing' === $id ) {
			return true;
		}
	}

	$page      = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
	$taxonomy  = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : '';

	if ( in_array( $post_type, array( 'product', 'shop_order', 'shop_coupon' ), true ) ) {
		return true;
	}
	if ( in_array( $taxonomy, array( 'product_cat', 'product_tag', 'product_brand' ), true ) || 0 === strpos( $taxonomy, 'pa_' ) ) {
		return true;
	}
	if ( in_array( $page, array( 'wc-orders', 'wc-settings', 'wc-status', 'wc-reports', 'wc-admin', 'wc-addons', 'product_attributes', 'product-reviews' ), true ) ) {
		return true;
	}

	return false;
}

/**
 * Check if current screen is the React-driven WooCommerce Admin shell (`wc-admin`),
 * which renders its own fixed top bar so we should NOT inject a duplicate PHP top bar above it.
 */
function despace_is_wc_react_admin_screen(): bool {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	return 'wc-admin' === $page;
}

/**
 * Add scoped body class `ds-wc-admin-modern` on WooCommerce & Products admin screens.
 */
add_filter( 'admin_body_class', function ( string $classes ): string {
	if ( despace_is_wc_or_product_admin_screen() ) {
		$classes .= ' ds-wc-admin-modern';
	}
	return $classes;
} );

/**
 * Enqueue modern architectural CSS strictly on WooCommerce & Products screens.
 */
add_action( 'admin_enqueue_scripts', function (): void {
	if ( ! despace_is_wc_or_product_admin_screen() ) {
		return;
	}

	$css_path = __DIR__ . '/despace-wc-admin.css';
	$css_url  = content_url( 'mu-plugins/despace-wc-admin.css' );
	if ( file_exists( $css_path ) ) {
		wp_enqueue_style(
			'despace-wc-admin-modern',
			$css_url,
			array(),
			(string) filemtime( $css_path ) . '-' . (string) filesize( $css_path )
		);
	}
}, 30 );

/**
 * Render DeSpace Commerce Top Workspace Bar on classic WooCommerce & Products screens.
 */
add_action( 'in_admin_header', function (): void {
	if ( ! despace_is_wc_or_product_admin_screen() || despace_is_wc_react_admin_screen() ) {
		return;
	}

	$screen    = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$page      = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$post_type = $screen instanceof WP_Screen ? (string) $screen->post_type : ( isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '' );
	$taxonomy  = $screen instanceof WP_Screen ? (string) $screen->taxonomy : ( isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : '' );
	$base      = $screen instanceof WP_Screen ? (string) $screen->base : '';

	// Context title, kicker & primary CTA
	$active_tab  = 'products';
	$kicker      = 'Sản phẩm & Danh mục';
	$title       = 'Quản lý Sản phẩm DeSpace';
	$cta_label   = '+ Thêm sản phẩm mới';
	$cta_url     = admin_url( 'post-new.php?post_type=product' );

	if ( 'wc-orders' === $page || 'shop_order' === $post_type ) {
		$active_tab = 'orders';
		$kicker     = 'WooCommerce HPOS';
		$title      = isset( $_GET['id'] ) ? sprintf( 'Chi tiết Đơn hàng #%d', absint( $_GET['id'] ) ) : 'Quản lý Đơn hàng (HPOS)';
		$cta_label  = '+ Tạo đơn hàng';
		$cta_url    = admin_url( 'admin.php?page=wc-orders&action=new' );
	} elseif ( 'shop_coupon' === $post_type ) {
		$active_tab = 'coupons';
		$kicker     = 'Ưu đãi WooCommerce';
		$title      = 'Mã giảm giá & Khuyến mãi';
		$cta_label  = '+ Tạo mã ưu đãi';
		$cta_url    = admin_url( 'post-new.php?post_type=shop_coupon' );
	} elseif ( 'wc-settings' === $page ) {
		$active_tab = 'settings';
		$kicker     = 'Cấu hình Cửa hàng';
		$title      = 'Cài đặt WooCommerce';
		$cta_label  = 'Trạng thái hệ thống';
		$cta_url    = admin_url( 'admin.php?page=wc-status' );
	} elseif ( 'wc-status' === $page || 'wc-reports' === $page ) {
		$active_tab = 'settings';
		$kicker     = 'Vận hành WooCommerce';
		$title      = 'wc-status' === $page ? 'Trạng thái Hệ thống WooCommerce' : 'Báo cáo WooCommerce';
	} elseif ( 'product_cat' === $taxonomy || 'product_tag' === $taxonomy || 'product_brand' === $taxonomy || 0 === strpos( $taxonomy, 'pa_' ) || 'product_attributes' === $page ) {
		$active_tab = 'categories';
		$kicker     = 'Phân loại Nội thất';
		$title      = 'product_cat' === $taxonomy ? 'Danh mục Sản phẩm' : ( 'product_attributes' === $page ? 'Thuộc tính Sản phẩm' : 'Phân loại & Thẻ Sản phẩm' );
	} elseif ( 'product' === $post_type && 'post' === $base ) {
		$active_tab = 'products';
		$kicker     = 'Biên tập Sản phẩm';
		$title      = isset( $_GET['post'] ) ? 'Chỉnh sửa Sản phẩm #' . absint( $_GET['post'] ) : 'Thêm Sản phẩm mới';
	}

	// Real verified database counts (zero fabrication)
	$prod_counts  = wp_count_posts( 'product' );
	$prod_total   = isset( $prod_counts->publish ) ? (int) $prod_counts->publish : 0;
	$coupon_cnt   = wp_count_posts( 'shop_coupon' );
	$coupon_total = isset( $coupon_cnt->publish ) ? (int) $coupon_cnt->publish : 0;
	$cat_total    = (int) wp_count_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) );
	$orders_total = 0;
	if ( function_exists( 'wc_orders_count' ) ) {
		$orders_total = (int) wc_orders_count( 'processing' ) + (int) wc_orders_count( 'on-hold' ) + (int) wc_orders_count( 'pending' ) + (int) wc_orders_count( 'completed' );
	}
	$count_3d = function_exists( 'despace_get_3d_product_ids' ) ? count( despace_get_3d_product_ids() ) : 0;
	$orders_url = function_exists( 'despace_store_admin_orders_url' ) ? despace_store_admin_orders_url() : admin_url( 'admin.php?page=wc-orders' );
	$logo_path  = WP_CONTENT_DIR . '/themes/despace-child/assets/images/despace-logo-light.png';
	$logo_url   = content_url( '/themes/despace-child/assets/images/despace-logo-light.png' );
	if ( file_exists( $logo_path ) ) {
		$logo_url = add_query_arg( 'v', (string) filemtime( $logo_path ), $logo_url );
	}

	$tabs = array(
		array(
			'key'   => 'products',
			'label' => 'Sản phẩm',
			'url'   => admin_url( 'edit.php?post_type=product' ),
			'count' => $prod_total,
		),
		array(
			'key'   => 'categories',
			'label' => 'Danh mục',
			'url'   => admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ),
			'count' => $cat_total,
		),
		array(
			'key'   => 'orders',
			'label' => 'Đơn hàng (HPOS)',
			'url'   => $orders_url,
			'count' => $orders_total,
		),
		array(
			'key'   => 'coupons',
			'label' => 'Mã ưu đãi',
			'url'   => admin_url( 'edit.php?post_type=shop_coupon' ),
			'count' => $coupon_total,
		),
		array(
			'key'   => 'settings',
			'label' => 'Cài đặt WC',
			'url'   => admin_url( 'admin.php?page=wc-settings' ),
			'count' => null,
		),
	);
	?>
	<div class="ds-wc-topbar" role="region" aria-label="Thanh điều hướng nhanh DeSpace Commerce">
		<div class="ds-wc-topbar__hero">
			<div class="ds-wc-topbar__left">
				<div class="ds-wc-topbar__brand">
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="DeSpace" class="ds-wc-topbar__logo" />
					<span class="ds-wc-topbar__sep" aria-hidden="true"></span>
					<span class="ds-wc-topbar__kicker"><?php echo esc_html( $kicker ); ?></span>
				</div>
				<h2 class="ds-wc-topbar__title"><?php echo esc_html( $title ); ?></h2>
				<div class="ds-wc-topbar__stats">
					<span><strong><?php echo esc_html( (string) $prod_total ); ?></strong> sản phẩm xuất bản</span>
					<?php if ( $count_3d > 0 ) : ?>
						<span>· <strong><?php echo esc_html( (string) $count_3d ); ?></strong> hỗ trợ 3D/AR</span>
					<?php endif; ?>
					<span>· <strong><?php echo esc_html( (string) $orders_total ); ?></strong> đơn hàng HPOS</span>
					<span>· <strong><?php echo esc_html( (string) $coupon_total ); ?></strong> mã giảm giá hoạt động</span>
				</div>
			</div>
			<div class="ds-wc-topbar__actions">
				<a href="<?php echo esc_url( $cta_url ); ?>" class="ds-wc-btn ds-wc-btn--primary"<?php echo home_url( '/' ) === $cta_url ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
					<?php echo esc_html( $cta_label ); ?>
				</a>
				<?php if ( function_exists( 'despace_store_admin_can_manage_3d' ) && despace_store_admin_can_manage_3d() ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=despace-3d-manager' ) ); ?>" class="ds-wc-btn ds-wc-btn--ghost">
						Xưởng 3D &amp; AR
					</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( home_url( '/cua-hang/' ) ); ?>" target="_blank" rel="noopener noreferrer" class="ds-wc-btn ds-wc-btn--ghost">
					Xem Cửa hàng ↗
				</a>
			</div>
		</div>
		<nav class="ds-wc-topbar__nav" aria-label="Chuyển nhanh màn hình WooCommerce & Sản phẩm">
			<?php foreach ( $tabs as $tab ) : ?>
				<a href="<?php echo esc_url( $tab['url'] ); ?>" class="ds-wc-topbar__tab <?php echo $active_tab === $tab['key'] ? 'is-active' : ''; ?>">
					<span><?php echo esc_html( $tab['label'] ); ?></span>
					<?php if ( null !== $tab['count'] ) : ?>
						<span class="ds-wc-topbar__tab-count"><?php echo esc_html( (string) $tab['count'] ); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
			<?php if ( function_exists( 'despace_store_admin_can_access_hub' ) && despace_store_admin_can_access_hub() ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=despace-hub' ) ); ?>" class="ds-wc-topbar__tab ds-wc-topbar__tab--cockpit">
					← DeSpace Cockpit
				</a>
			<?php endif; ?>
		</nav>
	</div>
	<?php
}, 20 );

/**
 * Add verified "3D / AR" readiness column to the WP-Admin Products list table.
 */
add_filter( 'manage_edit-product_columns', function ( array $columns ): array {
	$new_cols = array();
	foreach ( $columns as $key => $label ) {
		$new_cols[ $key ] = $label;
		if ( 'price' === $key ) {
			$new_cols['ds_3d_status'] = '3D / AR';
		}
	}
	if ( ! isset( $new_cols['ds_3d_status'] ) ) {
		$new_cols['ds_3d_status'] = '3D / AR';
	}
	return $new_cols;
}, 25 );

add_action( 'manage_product_posts_custom_column', function ( string $column, int $post_id ): void {
	if ( 'ds_3d_status' !== $column ) {
		return;
	}
	$info = function_exists( 'ax_get_product_3d_info' ) ? ax_get_product_3d_info( $post_id ) : array();
	$has_glb = ! empty( $info['glb_url'] );
	$has_ar  = $has_glb && ! empty( $info['ar_enabled'] );
	if ( $has_ar ) {
		echo '<span class="ds-admin-3d-badge ds-admin-3d-badge--ready">✓ 3D · AR</span>';
	} elseif ( $has_glb ) {
		echo '<span class="ds-admin-3d-badge ds-admin-3d-badge--3d">3D 360°</span>';
	} else {
		echo '<span class="ds-admin-3d-badge ds-admin-3d-badge--none">Chưa có</span>';
	}
}, 10, 2 );

/**
 * Resolve a local uploads URL to its absolute filesystem path inside wp-content/uploads.
 *
 * Handles scheme/host mismatches (e.g. HTTP/HTTPS reverse proxies or local tunnels),
 * percent-encoded filenames, and query strings while rejecting external URLs or path traversal.
 *
 * @param string $url     Candidate image URL.
 * @param array  $uploads Result of wp_get_upload_dir().
 * @return string|null Absolute file path on disk, or null if URL is outside local uploads.
 */
function despace_resolve_upload_url_to_path( string $url, array $uploads ): ?string {
	$url = trim( $url );
	if ( '' === $url || empty( $uploads['baseurl'] ) || empty( $uploads['basedir'] ) ) {
		return null;
	}

	$baseurl = rtrim( (string) $uploads['baseurl'], '/' );
	$basedir = rtrim( (string) $uploads['basedir'], '/\\' );

	// Strip query string / fragment before checking path.
	$clean_url = (string) preg_replace( '/[?#].*$/', '', $url );
	$rel       = null;

	if ( 0 === strpos( $clean_url, $baseurl . '/' ) ) {
		$rel = substr( $clean_url, strlen( $baseurl ) );
	} else {
		$url_parts  = function_exists( 'wp_parse_url' ) ? wp_parse_url( $clean_url ) : parse_url( $clean_url );
		$base_parts = function_exists( 'wp_parse_url' ) ? wp_parse_url( $baseurl ) : parse_url( $baseurl );

		$url_path  = is_array( $url_parts ) ? (string) ( $url_parts['path'] ?? '' ) : '';
		$base_path = is_array( $base_parts ) ? rtrim( (string) ( $base_parts['path'] ?? '' ), '/' ) : '';
		$url_host  = is_array( $url_parts ) ? strtolower( (string) ( $url_parts['host'] ?? '' ) ) : '';
		$base_host = is_array( $base_parts ) ? strtolower( (string) ( $base_parts['host'] ?? '' ) ) : '';

		// Allow root-relative URLs, same-host URLs (different scheme/port), or local tunnel hosts.
		$same_origin = ( '' === $url_host || $url_host === $base_host );
		if ( ! $same_origin && ! empty( $_SERVER['HTTP_HOST'] ) ) {
			$req_host    = strtolower( (string) preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) );
			$same_origin = ( '' !== $req_host && $url_host === $req_host );
		}

		if ( $same_origin && '' !== $base_path && 0 === strpos( $url_path, $base_path . '/' ) ) {
			$rel = substr( $url_path, strlen( $base_path ) );
		}
	}

	if ( null === $rel || '' === $rel ) {
		return null;
	}

	$decoded_rel = rawurldecode( $rel );
	if ( false !== strpos( $decoded_rel, "\0" ) || false !== strpos( $decoded_rel, '..' ) || false !== strpos( $decoded_rel, '\\' ) ) {
		return null;
	}

	return $basedir . '/' . ltrim( $decoded_rel, '/' );
}

/**
 * Find the best existing image file on disk for an attachment when a requested subsize is missing.
 *
 * Prefers an existing intermediate subsize closest to $target_width (at least $target_width when
 * available) before falling back to the full original image file.
 *
 * @param int $attachment_id Attachment post ID.
 * @param int $target_width  Desired pixel width (0 if unknown).
 * @return array{0:string,1:int,2:int,3:bool}|null WordPress image src tuple or null if none exist.
 */
function despace_find_existing_attachment_image_fallback( int $attachment_id, int $target_width = 0 ): ?array {
	if ( $attachment_id <= 0 ) {
		return null;
	}

	$orig_file = function_exists( 'get_attached_file' ) ? get_attached_file( $attachment_id ) : '';
	$orig_url  = function_exists( 'wp_get_attachment_url' ) ? wp_get_attachment_url( $attachment_id ) : '';
	if ( ! $orig_file || ! $orig_url ) {
		return null;
	}

	$dir     = dirname( (string) $orig_file );
	$url_dir = dirname( (string) $orig_url );
	$meta    = function_exists( 'wp_get_attachment_metadata' ) ? wp_get_attachment_metadata( $attachment_id ) : array();

	$candidates = array();
	if ( is_array( $meta ) && ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
		foreach ( $meta['sizes'] as $info ) {
			if ( empty( $info['file'] ) ) {
				continue;
			}
			$fname = (string) $info['file'];
			$fpath = $dir . '/' . $fname;
			if ( file_exists( $fpath ) ) {
				$w            = (int) ( $info['width'] ?? 0 );
				$h            = (int) ( $info['height'] ?? 0 );
				$candidates[] = array(
					$url_dir . '/' . rawurlencode( $fname ),
					$w,
					$h,
					true,
				);
			}
		}
	}

	if ( ! empty( $candidates ) ) {
		usort(
			$candidates,
			static function ( array $a, array $b ): int {
				return $a[1] <=> $b[1];
			}
		);

		// Pick the smallest existing intermediate >= target width (avoids blurry upscaling and huge downloads).
		if ( $target_width > 0 ) {
			foreach ( $candidates as $cand ) {
				if ( $cand[1] >= $target_width ) {
					return $cand;
				}
			}
		}

		// If original exists and is larger than any intermediate when target exceeds intermediates, use original.
		if ( file_exists( (string) $orig_file ) ) {
			$full_w = is_array( $meta ) ? (int) ( $meta['width'] ?? 0 ) : 0;
			$full_h = is_array( $meta ) ? (int) ( $meta['height'] ?? 0 ) : 0;
			$largest = end( $candidates );
			if ( $target_width > 0 && $largest[1] < $target_width && ( $full_w <= 0 || $full_w > $largest[1] ) ) {
				return array( (string) $orig_url, $full_w, $full_h, false );
			}
		}

		return end( $candidates );
	}

	if ( file_exists( (string) $orig_file ) ) {
		$full_w = is_array( $meta ) ? (int) ( $meta['width'] ?? 0 ) : 0;
		$full_h = is_array( $meta ) ? (int) ( $meta['height'] ?? 0 ) : 0;
		return array( (string) $orig_url, $full_w, $full_h, false );
	}

	return null;
}

/**
 * Resilient thumbnail src fallback: if an attachment subsize (e.g. -150x150.jpg or -450x450.jpg)
 * is missing on disk, automatically fall back to an existing subsize or the original image URL so
 * Cart Drawer, Cart Page, Shop, Wishlist, and WP-Admin never emit broken 404 image URLs.
 *
 * @param array|false  $image         Array of image data, or false.
 * @param int          $attachment_id Attachment ID.
 * @param string|int[] $size          Requested image size.
 * @return array|false
 */
function despace_filter_verified_attachment_image_src( $image, $attachment_id, $size ) {
	if ( ! is_array( $image ) || empty( $image[0] ) ) {
		return $image;
	}

	$uploads = function_exists( 'wp_get_upload_dir' ) ? wp_get_upload_dir() : array();
	$path    = despace_resolve_upload_url_to_path( (string) $image[0], $uploads );
	if ( null === $path || file_exists( $path ) ) {
		return $image;
	}

	$target_width = isset( $image[1] ) ? (int) $image[1] : 0;
	if ( $target_width <= 0 && is_array( $size ) && ! empty( $size[0] ) ) {
		$target_width = (int) $size[0];
	}

	$fallback = despace_find_existing_attachment_image_fallback( (int) $attachment_id, $target_width );
	if ( null !== $fallback ) {
		$image[0] = $fallback[0];
		if ( $fallback[1] > 0 ) {
			$image[1] = $fallback[1];
		}
		if ( $fallback[2] > 0 ) {
			$image[2] = $fallback[2];
		}
		$image[3] = $fallback[3];
	}

	return $image;
}

/**
 * Resilient responsive srcset filter: strips any srcset candidate whose file does not exist on disk.
 *
 * Without this filter, WordPress emits pruned subsizes (e.g. -150x150, -450x450, -768x*) into
 * <img srcset="...">, causing HiDPI/Retina browsers to fetch 404 URLs and render broken image icons
 * in the Mini-Cart Drawer, Cart Page, Wishlist, and WooCommerce blocks.
 *
 * @param array  $sources       Srcset sources keyed by width.
 * @param array  $size_array    Width/height of the image.
 * @param string $image_src     Verified primary src URL.
 * @param array  $image_meta    Attachment metadata.
 * @param int    $attachment_id Attachment ID.
 * @return array|false Filtered sources, or false to omit srcset when fewer than 2 valid sources exist.
 */
function despace_filter_verified_image_srcset( $sources, $size_array, $image_src, $image_meta, $attachment_id ) {
	if ( ! is_array( $sources ) || empty( $sources ) ) {
		return $sources;
	}

	$uploads          = function_exists( 'wp_get_upload_dir' ) ? wp_get_upload_dir() : array();
	$verified_sources = array();
	$has_primary_src  = false;
	$primary_clean    = (string) preg_replace( '/[?#].*$/', '', (string) $image_src );

	foreach ( $sources as $width => $source ) {
		if ( ! is_array( $source ) || empty( $source['url'] ) ) {
			continue;
		}
		$candidate_url = (string) $source['url'];
		$path          = despace_resolve_upload_url_to_path( $candidate_url, $uploads );
		if ( null !== $path && ! file_exists( $path ) ) {
			continue;
		}
		$verified_sources[ $width ] = $source;
		if ( '' !== $primary_clean && (string) preg_replace( '/[?#].*$/', '', $candidate_url ) === $primary_clean ) {
			$has_primary_src = true;
		}
	}

	// If fewer than 2 verified candidates remain, or if filtering removed the primary src leaving only
	// smaller candidates (e.g. 100w when src is 300px/full), omit srcset so browsers use the crisp src.
	if ( count( $verified_sources ) < 2 ) {
		return false;
	}

	if ( ! $has_primary_src ) {
		$req_width = is_array( $size_array ) ? (int) ( $size_array[0] ?? 0 ) : 0;
		$max_w     = max( array_map( 'intval', array_keys( $verified_sources ) ) );
		if ( $req_width > 0 && $max_w < $req_width ) {
			return false;
		}
	}

	return $verified_sources;
}

if ( function_exists( 'add_filter' ) ) {
	add_filter( 'wp_get_attachment_image_src', 'despace_filter_verified_attachment_image_src', 20, 3 );
	add_filter( 'wp_calculate_image_srcset', 'despace_filter_verified_image_srcset', 20, 5 );
}
