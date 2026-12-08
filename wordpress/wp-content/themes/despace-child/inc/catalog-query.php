<?php
/**
 * DeSpace Child Theme — Catalog 3D/AR/Seasonal Query Helpers, SSR Filter Hooks, AJAX Filter, Editorial Facets, Quick View & Verified Image Helpers.
 *
 * @package DeSpace_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single source of truth for DeSpace free shipping threshold (VND).
 *
 * @return float
 */
function despace_get_free_shipping_threshold(): float {
	return (float) apply_filters( 'despace_free_shipping_threshold', 5000000.0 );
}

/**
 * Return active Seasonal (Noel) configuration for the current frontend visitor,
 * or null when Seasonal Mode is OFF / outside schedule / hidden from guests in preview.
 * Guarantees 100% Zero-Footprint when inactive.
 *
 * @return array<string, mixed>|null
 */
function despace_get_active_seasonal_config(): ?array {
	if ( ! class_exists( '\DeSpace\Seasonal\SeasonalSettings' ) ) {
		return null;
	}
	$state = \DeSpace\Seasonal\SeasonalSettings::get_effective_state();
	if ( empty( $state['active'] ) ) {
		return null;
	}
	return $state['settings'];
}

/**
 * Resolve a VERIFIED published WooCommerce coupon from the live database.
 * Never fabricates or displays a coupon code that does not actually exist as a
 * published `shop_coupon` post in WooCommerce.
 *
 * @param string|null $preferred_code Optional preferred coupon code to verify first.
 * @return array{code:string,amount:float,discount_type:string,label_vi:string,label_en:string}|null
 */
function despace_get_verified_coupon( ?string $preferred_code = null ): ?array {
	if ( ! function_exists( 'wc_get_coupon_id_by_code' ) || ! class_exists( 'WC_Coupon' ) ) {
		return null;
	}

	$candidates = array();
	if ( null !== $preferred_code && '' !== trim( $preferred_code ) ) {
		$candidates[] = trim( $preferred_code );
	}
	$candidates[] = 'DESPACE10';

	$coupon_id = 0;
	foreach ( array_unique( $candidates ) as $code ) {
		$cid = (int) wc_get_coupon_id_by_code( $code );
		if ( $cid > 0 && 'publish' === get_post_status( $cid ) ) {
			$coupon_id = $cid;
			break;
		}
	}

	if ( $coupon_id <= 0 ) {
		$published = get_posts( array(
			'post_type'      => 'shop_coupon',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'fields'         => 'ids',
		) );
		if ( ! empty( $published[0] ) ) {
			$coupon_id = (int) $published[0];
		}
	}

	if ( $coupon_id <= 0 ) {
		return null;
	}

	$coupon = new WC_Coupon( $coupon_id );
	$expires = $coupon->get_date_expires();
	if ( $expires && $expires->getTimestamp() < time() ) {
		return null;
	}

	$code   = strtoupper( (string) $coupon->get_code() );
	$amount = (float) $coupon->get_amount();
	$type   = (string) $coupon->get_discount_type();

	if ( 'percent' === $type ) {
		$amt_txt  = rtrim( rtrim( number_format( $amount, 2, '.', '' ), '0' ), '.' ) . '%';
		$label_vi = sprintf( 'giảm %s', $amt_txt );
		$label_en = sprintf( '%s off', $amt_txt );
	} else {
		$amt_vi   = number_format( $amount, 0, ',', '.' ) . ' ₫';
		$amt_en   = number_format( $amount, 0, '.', ',' ) . ' ₫';
		$label_vi = sprintf( 'giảm %s', $amt_vi );
		$label_en = sprintf( '%s off', $amt_en );
	}

	return array(
		'code'          => $code,
		'amount'        => $amount,
		'discount_type' => $type,
		'label_vi'      => $label_vi,
		'label_en'      => $label_en,
	);
}

/**
 * Return all published product IDs that have a valid 3D model (custom table + postmeta).
 *
 * @return int[]
 */
function despace_get_3d_product_ids(): array {
	static $cached = null;
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	$ids = array();

	$table_despace = $wpdb->prefix . 'despace_product_3d_models';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_despace ) ) ) === $table_despace ) {
		$tbl_ids = $wpdb->get_col(
			"SELECT DISTINCT m.product_id
			 FROM {$table_despace} m
			 INNER JOIN {$wpdb->posts} p ON p.ID = m.product_id
			 WHERE p.post_type = 'product' AND p.post_status = 'publish'
			   AND m.glb_url IS NOT NULL AND m.glb_url != ''
			   AND (m.model_status = 'published' OR m.model_status = '' OR m.model_status IS NULL)"
		);
		$ids = array_merge( $ids, array_map( 'absint', (array) $tbl_ids ) );
	}

	$meta_ids = $wpdb->get_col(
		"SELECT DISTINCT p.ID
		 FROM {$wpdb->posts} p
		 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
		 WHERE p.post_type = 'product' AND p.post_status = 'publish'
		   AND (
		     (pm.meta_key = '_despace_glb_attachment_id' AND CAST(pm.meta_value AS UNSIGNED) > 0)
		     OR (pm.meta_key IN ('_despace_model_glb', '_despace_glb_url') AND pm.meta_value != '')
		   )"
	);
	$ids    = array_values( array_unique( array_filter( array_merge( $ids, array_map( 'absint', (array) $meta_ids ) ) ) ) );
	$cached = $ids;
	return $cached;
}

/**
 * Return all published product IDs that explicitly support AR room placement
 * (verified 3D model + ar_enabled=1 or valid iOS .usdz asset).
 *
 * @return int[]
 */
function despace_get_ar_product_ids(): array {
	static $cached = null;
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	$ids = array();

	$table_despace = $wpdb->prefix . 'despace_product_3d_models';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_despace ) ) ) === $table_despace ) {
		$tbl_ids = $wpdb->get_col(
			"SELECT DISTINCT m.product_id
			 FROM {$table_despace} m
			 INNER JOIN {$wpdb->posts} p ON p.ID = m.product_id
			 WHERE p.post_type = 'product' AND p.post_status = 'publish'
			   AND m.glb_url IS NOT NULL AND m.glb_url != ''
			   AND (m.ar_enabled = 1 OR (m.usdz_url IS NOT NULL AND m.usdz_url != ''))
			   AND (m.model_status = 'published' OR m.model_status = '' OR m.model_status IS NULL)"
		);
		$ids = array_merge( $ids, array_map( 'absint', (array) $tbl_ids ) );
	}

	$meta_ids = $wpdb->get_col(
		"SELECT DISTINCT p.ID
		 FROM {$wpdb->posts} p
		 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
		 WHERE p.post_type = 'product' AND p.post_status = 'publish'
		   AND (
		     (pm.meta_key IN ('_despace_usdz_url', '_despace_model_usdz') AND pm.meta_value != '')
		     OR (pm.meta_key IN ('_despace_ar_enabled', '_despace_enable_ar', '_ar_enabled') AND pm.meta_value IN ('yes', '1', 'true'))
		   )"
	);
	// Intersect with verified 3D IDs so AR never claims a product lacking a 3D asset.
	$ids_3d = despace_get_3d_product_ids();
	$merged = array_values( array_unique( array_filter( array_merge( $ids, array_map( 'absint', (array) $meta_ids ) ) ) ) );
	$cached = ! empty( $ids_3d ) ? array_values( array_intersect( $merged, $ids_3d ) ) : $merged;
	return $cached;
}

/**
 * Return curated Winter Atelier 2026 collection product IDs (strictly 12 signature
 * published DeSpace pieces so Winter Atelier filtering & Noel badges remain
 * genuinely curated and restrained rather than tagging every single catalog item).
 *
 * @return int[]
 */
function despace_get_winter_atelier_product_ids(): array {
	static $cached = null;
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	$ids = array();

	// 1. Prioritize Featured & Best Seller editorial pieces first
	$badge_ids = $wpdb->get_col(
		"SELECT DISTINCT p.ID
		 FROM {$wpdb->posts} p
		 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
		 WHERE p.post_type = 'product' AND p.post_status = 'publish'
		   AND pm.meta_key = '_despace_badge'
		   AND pm.meta_value IN ('Featured', 'Best Seller')
		 ORDER BY p.ID ASC
		 LIMIT 12"
	);
	$ids = array_merge( $ids, array_map( 'absint', (array) $badge_ids ) );

	// 2. Top-up with highest-demand published pieces up to a tight 12-item edit
	if ( count( array_unique( array_filter( $ids ) ) ) < 12 ) {
		$top_ids = $wpdb->get_col(
			"SELECT p.ID FROM {$wpdb->posts} p
			 LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = 'total_sales'
			 WHERE p.post_type = 'product' AND p.post_status = 'publish'
			 ORDER BY CAST(COALESCE(pm.meta_value, '0') AS UNSIGNED) DESC, p.ID ASC
			 LIMIT 20"
		);
		$ids = array_merge( $ids, array_map( 'absint', (array) $top_ids ) );
	}

	$cached = array_slice( array_values( array_unique( array_filter( $ids ) ) ), 0, 12 );
	return $cached;
}

/**
 * Apply URL query filters (?has_3d=yes, ?has_ar=yes, ?collection=winter-atelier, ?on_sale=1, ?availability=instock|onsale, ?price_min, ?price_max)
 * directly on initial SSR shop/archive queries so deep-linked URLs match AJAX filter state.
 */
add_action( 'pre_get_posts', function ( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( ! ( $query->is_post_type_archive( 'product' ) || $query->is_tax( array( 'product_cat', 'product_tag' ) ) ) ) {
		return;
	}

	$meta_query = (array) $query->get( 'meta_query' );
	$post_in    = (array) $query->get( 'post__in' );

	// Filter: 3D Model Available
	if ( ! empty( $_GET['has_3d'] ) && 'no' !== sanitize_text_field( wp_unslash( $_GET['has_3d'] ) ) ) {
		$ids_3d  = despace_get_3d_product_ids();
		$ids_3d  = ! empty( $ids_3d ) ? $ids_3d : array( 0 );
		$post_in = ! empty( $post_in ) ? array_values( array_intersect( $post_in, $ids_3d ) ) : $ids_3d;
		if ( empty( $post_in ) ) {
			$post_in = array( 0 );
		}
	}

	// Filter: AR Room Placement Ready
	if ( ! empty( $_GET['has_ar'] ) && 'no' !== sanitize_text_field( wp_unslash( $_GET['has_ar'] ) ) ) {
		$ids_ar  = despace_get_ar_product_ids();
		$ids_ar  = ! empty( $ids_ar ) ? $ids_ar : array( 0 );
		$post_in = ! empty( $post_in ) ? array_values( array_intersect( $post_in, $ids_ar ) ) : $ids_ar;
		if ( empty( $post_in ) ) {
			$post_in = array( 0 );
		}
	}

	// Filter: Winter Atelier 2026 Collection
	if ( ! empty( $_GET['collection'] ) && 'winter-atelier' === sanitize_title( wp_unslash( $_GET['collection'] ) ) ) {
		$winter_ids = despace_get_winter_atelier_product_ids();
		$winter_ids = ! empty( $winter_ids ) ? $winter_ids : array( 0 );
		$post_in    = ! empty( $post_in ) ? array_values( array_intersect( $post_in, $winter_ids ) ) : $winter_ids;
		if ( empty( $post_in ) ) {
			$post_in = array( 0 );
		}
	}

	// Filter: On Sale (?on_sale=1 or availability=onsale)
	$avail_raw  = isset( $_GET['availability'] ) ? sanitize_text_field( wp_unslash( $_GET['availability'] ) ) : '';
	$avail_list = array_filter( array_map( 'trim', explode( ',', $avail_raw ) ) );
	$is_on_sale = ( isset( $_GET['on_sale'] ) && '1' === (string) wp_unslash( $_GET['on_sale'] ) ) || in_array( 'onsale', $avail_list, true );
	if ( $is_on_sale && function_exists( 'wc_get_product_ids_on_sale' ) ) {
		$sale_ids = wc_get_product_ids_on_sale();
		$sale_ids = ! empty( $sale_ids ) ? $sale_ids : array( 0 );
		$post_in  = ! empty( $post_in ) ? array_values( array_intersect( $post_in, $sale_ids ) ) : $sale_ids;
		if ( empty( $post_in ) ) {
			$post_in = array( 0 );
		}
	}

	// Filter: In stock
	if ( in_array( 'instock', $avail_list, true ) ) {
		$meta_query[] = array( 'key' => '_stock_status', 'value' => 'instock' );
	}

	// Filter: Price bounds
	$raw_min = isset( $_GET['price_min'] ) ? trim( (string) wp_unslash( $_GET['price_min'] ) ) : ( isset( $_GET['min_price'] ) ? trim( (string) wp_unslash( $_GET['min_price'] ) ) : '' );
	$raw_max = isset( $_GET['price_max'] ) ? trim( (string) wp_unslash( $_GET['price_max'] ) ) : ( isset( $_GET['max_price'] ) ? trim( (string) wp_unslash( $_GET['max_price'] ) ) : '' );
	if ( '' !== $raw_min && is_numeric( $raw_min ) ) {
		$meta_query[] = array( 'key' => '_price', 'value' => max( 0.0, (float) $raw_min ), 'compare' => '>=', 'type' => 'NUMERIC' );
	}
	if ( '' !== $raw_max && is_numeric( $raw_max ) ) {
		$meta_query[] = array( 'key' => '_price', 'value' => max( 0.0, (float) $raw_max ), 'compare' => '<=', 'type' => 'NUMERIC' );
	}

	// Filter: Room space (?room=living-room,bedroom)
	$room_raw  = isset( $_GET['room'] ) ? sanitize_text_field( wp_unslash( $_GET['room'] ) ) : '';
	$room_list = array_filter( array_map( 'trim', explode( ',', $room_raw ) ) );
	if ( ! empty( $room_list ) && function_exists( 'despace_resolve_room_values' ) ) {
		$room_vals = despace_resolve_room_values( $room_list );
		if ( ! empty( $room_vals ) ) {
			$meta_query[] = array( 'key' => '_despace_room_space', 'value' => $room_vals, 'compare' => 'IN' );
		}
	}

	// Filter: Size bucket (?size_bucket=compact,medium,large) based on real _length (cm)
	$sb_raw  = isset( $_GET['size_bucket'] ) ? sanitize_text_field( wp_unslash( $_GET['size_bucket'] ) ) : '';
	$sb_list = array_filter( array_map( 'trim', explode( ',', $sb_raw ) ) );
	if ( ! empty( $sb_list ) && function_exists( 'despace_build_size_bucket_meta_query' ) ) {
		$sb_mq = despace_build_size_bucket_meta_query( $sb_list );
		if ( ! empty( $sb_mq ) ) {
			$meta_query[] = $sb_mq;
		}
	}

	// Filter: Material group (?material_group=melamine,laminate,moisture-resistant,oak-walnut,glass)
	$mg_raw  = isset( $_GET['material_group'] ) ? sanitize_text_field( wp_unslash( $_GET['material_group'] ) ) : '';
	$mg_list = array_filter( array_map( 'sanitize_title', explode( ',', $mg_raw ) ) );
	if ( ! empty( $mg_list ) && function_exists( 'despace_resolve_material_group_term_ids' ) ) {
		$mg_term_ids = despace_resolve_material_group_term_ids( $mg_list );
		if ( ! empty( $mg_term_ids ) ) {
			$tax_query = (array) $query->get( 'tax_query' );
			$tax_query[] = array( 'taxonomy' => 'pa_material', 'field' => 'term_id', 'terms' => $mg_term_ids );
			$query->set( 'tax_query', $tax_query );
		}
	}

	// Filter: Badge / Promotion (?badge=new,bestseller,featured)
	$badge_raw  = isset( $_GET['badge'] ) ? sanitize_text_field( wp_unslash( $_GET['badge'] ) ) : '';
	$badge_list = array_filter( array_map( 'sanitize_title', explode( ',', $badge_raw ) ) );
	if ( ! empty( $badge_list ) && function_exists( 'despace_get_product_ids_by_badges' ) ) {
		$badge_ids = despace_get_product_ids_by_badges( $badge_list );
		$badge_ids = ! empty( $badge_ids ) ? $badge_ids : array( 0 );
		$post_in   = ! empty( $post_in ) ? array_values( array_intersect( $post_in, $badge_ids ) ) : $badge_ids;
		if ( empty( $post_in ) ) {
			$post_in = array( 0 );
		}
	}

	// Filter: Category multi-select via URL (?category=shoe-racks-storage,wardrobes)
	$cat_raw  = isset( $_GET['category'] ) ? sanitize_text_field( wp_unslash( $_GET['category'] ) ) : '';
	$cat_list = array_filter( array_map( 'sanitize_title', explode( ',', $cat_raw ) ) );
	if ( ! empty( $cat_list ) ) {
		$tax_query = (array) $query->get( 'tax_query' );
		$tax_query[] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $cat_list );
		$query->set( 'tax_query', $tax_query );
	}

	// Filter: Color via URL (?color=go-soi-sonoma,nau-wenge)
	$color_raw  = isset( $_GET['color'] ) ? sanitize_text_field( wp_unslash( $_GET['color'] ) ) : '';
	$color_list = array_filter( array_map( 'sanitize_title', explode( ',', $color_raw ) ) );
	if ( ! empty( $color_list ) && taxonomy_exists( 'pa_color' ) ) {
		$tax_query = (array) $query->get( 'tax_query' );
		$tax_query[] = array( 'taxonomy' => 'pa_color', 'field' => 'slug', 'terms' => $color_list );
		$query->set( 'tax_query', $tax_query );
	}

	if ( ! empty( $post_in ) ) {
		$query->set( 'post__in', $post_in );
	}
	if ( ! empty( $meta_query ) ) {
		$query->set( 'meta_query', $meta_query );
	}
} );

// ---------------------------------------------------------------- AJAX shop filter
function despace_ajax_filter()
{
	check_ajax_referer('despace_filter', 'nonce');

	$paged = max(1, absint($_POST['paged'] ?? 1));
	$per_page = 12;

	$tax_query  = array('relation' => 'AND');
	$meta_query = array();

	// Category
	$cats = array_filter(array_map('sanitize_title', (array) ($_POST['category'] ?? array())));
	if ($cats) {
		$tax_query[] = array('taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $cats);
	}

	// Attributes & brand taxonomy (brand / color / size / material)
	foreach (array('brand' => 'product_brand', 'color' => 'pa_color', 'size' => 'pa_size', 'material' => 'pa_material') as $key => $tax) {
		if (! taxonomy_exists($tax)) {
			continue;
		}
		$terms = array_filter(array_map('sanitize_title', (array) ($_POST[$key] ?? array())));
		if ($terms) {
			$tax_query[] = array('taxonomy' => $tax, 'field' => 'slug', 'terms' => $terms);
		}
	}

	// Material groups (mapped dynamically to real pa_material terms)
	$material_groups = array_filter(array_map('sanitize_title', (array) ($_POST['material_group'] ?? array())));
	if (! empty($material_groups) && function_exists('despace_resolve_material_group_term_ids')) {
		$mg_ids = despace_resolve_material_group_term_ids($material_groups);
		if (! empty($mg_ids)) {
			$tax_query[] = array('taxonomy' => 'pa_material', 'field' => 'term_id', 'terms' => $mg_ids);
		}
	}

	// Room space (_despace_room_space real postmeta)
	$rooms = array_filter(array_map('sanitize_text_field', (array) ($_POST['room'] ?? array())));
	if (! empty($rooms) && function_exists('despace_resolve_room_values')) {
		$room_vals = despace_resolve_room_values($rooms);
		if (! empty($room_vals)) {
			$meta_query[] = array('key' => '_despace_room_space', 'value' => $room_vals, 'compare' => 'IN');
		}
	}

	// Dimension width buckets (_length real postmeta in cm)
	$size_buckets = array_filter(array_map('sanitize_title', (array) ($_POST['size_bucket'] ?? array())));
	if (! empty($size_buckets) && function_exists('despace_build_size_bucket_meta_query')) {
		$sb_mq = despace_build_size_bucket_meta_query($size_buckets);
		if (! empty($sb_mq)) {
			$meta_query[] = $sb_mq;
		}
	}

	// Availability: in stock / on sale
	$availability = array_map('sanitize_text_field', (array) ($_POST['availability'] ?? array()));
	if (in_array('instock', $availability, true)) {
		$meta_query[] = array('key' => '_stock_status', 'value' => 'instock');
	}

	// Promotion badges (new / bestseller / featured)
	$badges = array_filter(array_map('sanitize_title', (array) ($_POST['badge'] ?? array())));

	// 3D Model, AR Room Preview & Winter Atelier Collection filters (distinct authoritative sets)
	$has_3d_only   = ! empty($_POST['has_3d']) && 'no' !== sanitize_text_field(wp_unslash($_POST['has_3d']));
	$has_ar_only   = ! empty($_POST['has_ar']) && 'no' !== sanitize_text_field(wp_unslash($_POST['has_ar']));
	$collection    = isset($_POST['collection']) ? sanitize_title(wp_unslash($_POST['collection'])) : '';
	$orderby       = sanitize_text_field($_POST['orderby'] ?? 'menu_order');

	$query_args = array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => $paged,
		'tax_query'      => $tax_query,
	);

	$intersect_post_in = static function (array &$args, array $ids): void {
		$ids = ! empty($ids) ? $ids : array(0);
		if (isset($args['post__in'])) {
			$merged = array_values(array_intersect($args['post__in'], $ids));
			$args['post__in'] = ! empty($merged) ? $merged : array(0);
		} else {
			$args['post__in'] = $ids;
		}
	};

	if ($has_3d_only) {
		$intersect_post_in($query_args, despace_get_3d_product_ids());
	}
	if ($has_ar_only) {
		$intersect_post_in($query_args, despace_get_ar_product_ids());
	}
	if ('winter-atelier' === $collection) {
		$intersect_post_in($query_args, despace_get_winter_atelier_product_ids());
	}
	if (! empty($badges) && function_exists('despace_get_product_ids_by_badges')) {
		$intersect_post_in($query_args, despace_get_product_ids_by_badges($badges));
	}

	// Search keyword filter (by product name or SKU)
	$search_term = sanitize_text_field($_POST['s'] ?? $_POST['q'] ?? '');
	if (! empty($search_term)) {
		global $wpdb;
		$sku_product_ids = $wpdb->get_col($wpdb->prepare(
			"SELECT DISTINCT CASE WHEN p.post_type = 'product_variation' THEN p.post_parent ELSE p.ID END AS product_id
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
			WHERE pm.meta_key = '_sku' AND pm.meta_value LIKE %s",
			'%' . $wpdb->esc_like($search_term) . '%'
		));

		$title_query = new WP_Query(array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			's'              => $search_term,
		));

		$matched_ids = array_map('intval', array_unique(array_merge((array) $sku_product_ids, (array) $title_query->posts)));
		$matched_ids = array_filter($matched_ids, function ($id) {
			return $id > 0;
		});
		if (! empty($matched_ids)) {
			if (isset($query_args['post__in'])) {
				$intersected = array_values(array_intersect($query_args['post__in'], $matched_ids));
				$query_args['post__in'] = ! empty($intersected) ? $intersected : array(0);
			} else {
				$query_args['post__in'] = $matched_ids;
			}
		} else {
			$query_args['post__in'] = array(0); // force empty result
		}
	}

	switch ($orderby) {
		case 'price-desc':
			$query_args['orderby']  = array('meta_value_num' => 'DESC', 'ID' => 'DESC');
			$query_args['meta_key'] = '_price';
			break;
		case 'price':
			$query_args['orderby']  = array('meta_value_num' => 'ASC', 'ID' => 'ASC');
			$query_args['meta_key'] = '_price';
			break;
		case 'date':
			$query_args['orderby'] = array('date' => 'DESC', 'ID' => 'DESC');
			break;
		case 'popularity':
			$query_args['orderby']  = array('meta_value_num' => 'DESC', 'ID' => 'DESC');
			$query_args['meta_key'] = 'total_sales';
			break;
		case 'rating':
			$query_args['orderby']  = array('meta_value_num' => 'DESC', 'ID' => 'DESC');
			$query_args['meta_key'] = '_wc_average_rating';
			break;
		default:
			$query_args['orderby'] = array('menu_order' => 'ASC', 'title' => 'ASC', 'ID' => 'ASC');
			break;
	}

	if ($meta_query) {
		$query_args['meta_query'] = $meta_query;
	}

	// On sale filter uses WooCommerce's cached sale ids
	$on_sale_only = in_array('onsale', $availability, true);
	if ($on_sale_only) {
		$sale_ids = wc_get_product_ids_on_sale();
		if (empty($sale_ids)) {
			$sale_ids = array(0);
		}
		if (isset($query_args['post__in'])) {
			$intersected = array_values(array_intersect($query_args['post__in'], $sale_ids));
			$query_args['post__in'] = ! empty($intersected) ? $intersected : array(0);
		} else {
			$query_args['post__in'] = $sale_ids;
		}
	}

	// Price range (validated & sanitized; ignores empty strings and auto-swaps inverted bounds)
	$raw_min = isset( $_POST['price_min'] ) ? trim( (string) wp_unslash( $_POST['price_min'] ) ) : ( isset( $_POST['min_price'] ) ? trim( (string) wp_unslash( $_POST['min_price'] ) ) : '' );
	$raw_max = isset( $_POST['price_max'] ) ? trim( (string) wp_unslash( $_POST['price_max'] ) ) : ( isset( $_POST['max_price'] ) ? trim( (string) wp_unslash( $_POST['max_price'] ) ) : '' );
	$min     = ( '' !== $raw_min && is_numeric( $raw_min ) ) ? max( 0.0, floatval( $raw_min ) ) : null;
	$max     = ( '' !== $raw_max && is_numeric( $raw_max ) ) ? max( 0.0, floatval( $raw_max ) ) : null;
	if ( null !== $min && null !== $max && $min > $max ) {
		$tmp = $min;
		$min = $max;
		$max = $tmp;
	}
	if ( null !== $min || null !== $max ) {
		$price_query = array( 'relation' => 'AND' );
		if ( null !== $min ) {
			$price_query[] = array( 'key' => '_price', 'value' => $min, 'compare' => '>=', 'type' => 'NUMERIC' );
		}
		if ( null !== $max ) {
			$price_query[] = array( 'key' => '_price', 'value' => $max, 'compare' => '<=', 'type' => 'NUMERIC' );
		}
		$meta_query[] = $price_query;
		$query_args['meta_query'] = $meta_query;
	}

	// Respect a base category (current archive) or one passed from JS
	$base = sanitize_title( wp_unslash( $_POST['base'] ?? '' ) );
	if ( empty( $cats ) && $base ) {
		$query_args['tax_query'][] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $base );
	}

	$wp_query = new WP_Query($query_args);
	$total    = (int) $wp_query->found_posts;
	$from     = $total ? (($paged - 1) * $per_page + 1) : 0;
	$to       = min($paged * $per_page, $total);

	ob_start();
	if ($wp_query->have_posts()) {
		echo '<ul class="f-products columns-3">';
		while ($wp_query->have_posts()) {
			$wp_query->the_post();
			wc_get_template_part('content', 'product');
		}
		echo '</ul>';
		wp_reset_postdata();
	} else {
		echo '<div class="f-no-results">' .
			'<div class="f-no-results-icon"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg></div>' .
			'<h3 class="f-no-results-title">' . esc_html(despace_t('No matching objects found', 'Không tìm thấy sản phẩm phù hợp')) . '</h3>' .
			'<p class="f-no-results-desc">' . esc_html(despace_t('We couldn’t find any items matching your selected criteria. Try adjusting or clearing your filters.', 'Không có sản phẩm nào khớp với tiêu chí bạn chọn. Hãy điều chỉnh hoặc xóa bộ lọc.')) . '</p>' .
			'<button type="button" class="f-btn f-btn--primary f-no-results-reset" id="despace-no-results-reset">' . esc_html(despace_t('Reset All Filters', 'Đặt lại bộ lọc')) . '</button>' .
			'</div>';
	}
	$grid = ob_get_clean();

	wp_send_json_success(array(
		'grid'  => $grid,
		'found' => $total,
		'text'  => sprintf(despace_t('%d products', '%d sản phẩm'), $total),
		'range' => $total ? ('en' === substr(despace_current_language(), 0, 2) ? sprintf('Showing %d–%d of %d', $from, $to, $total) : sprintf('Hiển thị %d–%d / %d', $from, $to, $total)) : '',
		'more'  => $to < $total,
		'next'  => $to < $total ? $paged + 1 : null,
	));
}
add_action('wp_ajax_despace_filter', 'despace_ajax_filter');
add_action('wp_ajax_nopriv_despace_filter', 'despace_ajax_filter');
add_filter('loop_shop_per_page', function () {
	return 12;
}, 20);

// ---------------------------------------------------------------- Editorial Shop Filter Helpers & Quick View AJAX
/**
 * Map WooCommerce catalog sorting dropdown to DeSpace editorial labels (6 verified sort modes).
 */
add_filter( 'woocommerce_catalog_orderby', function () {
	return array(
		'menu_order' => despace_t( 'Sort: Featured', 'Sắp xếp: Nổi bật' ),
		'date'       => despace_t( 'Newest', 'Mới nhất' ),
		'popularity' => despace_t( 'Best Selling', 'Bán chạy' ),
		'price'      => despace_t( 'Price: Low to High', 'Giá thấp đến cao' ),
		'price-desc' => despace_t( 'Price: High to Low', 'Giá cao đến thấp' ),
		'rating'     => despace_t( 'Top Rated', 'Đánh giá cao nhất' ),
	);
}, 30 );

/**
 * Group live DB pa_material terms into clean, non-redundant material buckets.
 * Every bucket's count & term IDs come directly from real WooCommerce terms.
 *
 * @return array<string, array{slug:string,label:string,term_ids:int[],count:int}>
 */
function despace_get_material_groups(): array {
	static $cached = null;
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$terms = get_terms( array( 'taxonomy' => 'pa_material', 'hide_empty' => true ) );
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		$cached = array();
		return $cached;
	}

	$defs = array(
		'moisture-resistant' => array(
			'label'    => despace_t( 'Moisture-Resistant Wood', 'Gỗ công nghiệp chống ẩm' ),
			'patterns' => array( 'chong-am', 'khang-am', 'loi-xanh', 'cao-cap', 'ty-trong-cao', 'chiu-luc' ),
		),
		'melamine'           => array(
			'label'    => despace_t( 'Melamine Coated MFC', 'Phủ Melamine chống trầy' ),
			'patterns' => array( 'melamine' ),
		),
		'laminate'           => array(
			'label'    => despace_t( 'Matte Laminate', 'Phủ Laminate mờ' ),
			'patterns' => array( 'laminate' ),
		),
		'wood-grain'         => array(
			'label'    => despace_t( 'Oak / Walnut Wood Grain', 'Vân gỗ Sồi / Óc chó / Wenge' ),
			'patterns' => array( 'van-soi', 'van-go', 'van-oc-cho', 'oc-cho', 'wenge', 'anh-dao', 'sonoma' ),
		),
		'glass-metal'        => array(
			'label'    => despace_t( 'Tempered Glass & Steel', 'Kính cường lực & Kim loại' ),
			'patterns' => array( 'kinh', 'guong', 'thep', 'inox', 'sat', 'hop-kim' ),
		),
	);

	global $wpdb;
	$out = array();
	foreach ( $defs as $slug => $def ) {
		$matched_ids = array();
		foreach ( $terms as $term ) {
			foreach ( $def['patterns'] as $pat ) {
				if ( false !== strpos( $term->slug, $pat ) ) {
					$matched_ids[] = (int) $term->term_id;
					break;
				}
			}
		}
		$matched_ids = array_values( array_unique( $matched_ids ) );
		if ( empty( $matched_ids ) ) {
			continue;
		}
		$placeholders = implode( ',', array_fill( 0, count( $matched_ids ), '%d' ) );
		$sql          = $wpdb->prepare(
			"SELECT COUNT(DISTINCT p.ID)
			 FROM {$wpdb->posts} p
			 INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
			 INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
			 WHERE p.post_type = 'product' AND p.post_status = 'publish'
			   AND tt.taxonomy = 'pa_material' AND tt.term_id IN ({$placeholders})",
			...$matched_ids
		);
		$cnt = (int) $wpdb->get_var( $sql );
		if ( $cnt > 0 ) {
			$out[ $slug ] = array(
				'slug'     => $slug,
				'label'    => $def['label'],
				'term_ids' => $matched_ids,
				'count'    => $cnt,
			);
		}
	}
	$cached = $out;
	return $cached;
}

function despace_resolve_material_group_term_ids( array $group_slugs ): array {
	$groups = despace_get_material_groups();
	$ids    = array();
	foreach ( $group_slugs as $slug ) {
		if ( isset( $groups[ $slug ]['term_ids'] ) ) {
			$ids = array_merge( $ids, $groups[ $slug ]['term_ids'] );
		}
	}
	return array_values( array_unique( array_map( 'absint', $ids ) ) );
}

/**
 * Real room spaces from _despace_room_space postmeta.
 *
 * @return array<int, array{slug:string,raw:string,label:string,count:int}>
 */
function despace_get_room_space_counts(): array {
	static $cached = null;
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	$rows = $wpdb->get_results(
		"SELECT pm.meta_value AS room_name, COUNT(DISTINCT p.ID) AS cnt
		 FROM {$wpdb->posts} p
		 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
		 WHERE p.post_type = 'product' AND p.post_status = 'publish'
		   AND pm.meta_key = '_despace_room_space' AND pm.meta_value != ''
		 GROUP BY pm.meta_value
		 ORDER BY cnt DESC"
	);
	$labels_vi = array(
		'living-room' => 'Phòng khách',
		'bedroom'     => 'Phòng ngủ',
		'study-room'  => 'Phòng làm việc',
		'kitchen'     => 'Phòng bếp',
		'hallway'     => 'Hành lang & Sảnh',
	);
	$out = array();
	foreach ( (array) $rows as $row ) {
		$raw  = trim( (string) $row->room_name );
		$slug = sanitize_title( $raw );
		$cnt  = (int) $row->cnt;
		if ( '' === $raw || $cnt <= 0 ) {
			continue;
		}
		$out[] = array(
			'slug'  => $slug,
			'raw'   => $raw,
			'label' => despace_t( $raw, $labels_vi[ $slug ] ?? $raw ),
			'count' => $cnt,
		);
	}
	$cached = $out;
	return $cached;
}

function despace_resolve_room_values( array $slugs ): array {
	$all  = despace_get_room_space_counts();
	$vals = array();
	foreach ( $all as $item ) {
		if ( in_array( $item['slug'], $slugs, true ) || in_array( $item['raw'], $slugs, true ) ) {
			$vals[] = $item['raw'];
		}
	}
	return array_values( array_unique( $vals ) );
}

/**
 * Real dimension width buckets derived from WooCommerce _length (cm).
 *
 * @return array<int, array{slug:string,label:string,count:int}>
 */
function despace_get_size_bucket_counts(): array {
	static $cached = null;
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	$rows = $wpdb->get_col(
		"SELECT CAST(pm.meta_value AS DECIMAL(10,2))
		 FROM {$wpdb->posts} p
		 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
		 WHERE p.post_type = 'product' AND p.post_status = 'publish'
		   AND pm.meta_key = '_length' AND pm.meta_value != ''"
	);
	$c_small = 0;
	$c_med   = 0;
	$c_large = 0;
	foreach ( (array) $rows as $len ) {
		$v = (float) $len;
		if ( $v <= 0 ) {
			continue;
		}
		if ( $v < 80 ) {
			$c_small++;
		} elseif ( $v <= 100 ) {
			$c_med++;
		} else {
			$c_large++;
		}
	}
	$out = array();
	if ( $c_small > 0 ) {
		$out[] = array( 'slug' => 'compact', 'label' => despace_t( 'Compact (< 80 cm)', 'Tiêu chuẩn (< 80 cm)' ), 'count' => $c_small );
	}
	if ( $c_med > 0 ) {
		$out[] = array( 'slug' => 'medium', 'label' => despace_t( 'Medium (80 – 100 cm)', 'Vừa (80 – 100 cm)' ), 'count' => $c_med );
	}
	if ( $c_large > 0 ) {
		$out[] = array( 'slug' => 'large', 'label' => despace_t( 'Large (> 100 cm)', 'Lớn (> 100 cm)' ), 'count' => $c_large );
	}
	$cached = $out;
	return $cached;
}

function despace_build_size_bucket_meta_query( array $buckets ): array {
	$clauses = array( 'relation' => 'OR' );
	foreach ( $buckets as $b ) {
		if ( 'compact' === $b ) {
			$clauses[] = array( 'key' => '_length', 'value' => array( 1, 79.99 ), 'compare' => 'BETWEEN', 'type' => 'DECIMAL(10,2)' );
		} elseif ( 'medium' === $b ) {
			$clauses[] = array( 'key' => '_length', 'value' => array( 80, 100 ), 'compare' => 'BETWEEN', 'type' => 'DECIMAL(10,2)' );
		} elseif ( 'large' === $b ) {
			$clauses[] = array( 'key' => '_length', 'value' => 100.01, 'compare' => '>=', 'type' => 'DECIMAL(10,2)' );
		}
	}
	return count( $clauses ) > 1 ? $clauses : array();
}

/**
 * Real badge counts (_despace_badge).
 *
 * @return array<string, int>
 */
function despace_get_badge_counts(): array {
	static $cached = null;
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	$rows = $wpdb->get_results(
		"SELECT pm.meta_value AS val, COUNT(DISTINCT p.ID) AS cnt
		 FROM {$wpdb->posts} p
		 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
		 WHERE p.post_type = 'product' AND p.post_status = 'publish'
		   AND pm.meta_key = '_despace_badge' AND pm.meta_value != ''
		 GROUP BY pm.meta_value"
	);
	$counts = array( 'new' => 0, 'bestseller' => 0, 'featured' => 0 );
	foreach ( (array) $rows as $r ) {
		$s = sanitize_title( (string) $r->val );
		if ( 'new' === $s ) {
			$counts['new'] = (int) $r->cnt;
		} elseif ( 'best-seller' === $s || 'bestseller' === $s ) {
			$counts['bestseller'] = (int) $r->cnt;
		} elseif ( 'featured' === $s ) {
			$counts['featured'] = (int) $r->cnt;
		}
	}
	$cached = $counts;
	return $cached;
}

function despace_get_product_ids_by_badges( array $badges ): array {
	$map  = array(
		'new'        => array( 'New' ),
		'bestseller' => array( 'Best Seller' ),
		'featured'   => array( 'Featured' ),
	);
	$vals = array();
	foreach ( $badges as $b ) {
		if ( isset( $map[ $b ] ) ) {
			$vals = array_merge( $vals, $map[ $b ] );
		}
	}
	$vals = array_values( array_unique( $vals ) );
	if ( empty( $vals ) ) {
		return array();
	}
	global $wpdb;
	$ph  = implode( ',', array_fill( 0, count( $vals ), '%s' ) );
	$sql = $wpdb->prepare(
		"SELECT DISTINCT p.ID
		 FROM {$wpdb->posts} p
		 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
		 WHERE p.post_type = 'product' AND p.post_status = 'publish'
		   AND pm.meta_key = '_despace_badge'
		   AND pm.meta_value IN ({$ph})",
		...$vals
	);
	return array_map( 'absint', (array) $wpdb->get_col( $sql ) );
}

/**
 * Native DeSpace Editorial Quick View AJAX endpoint (100% live WooCommerce product data).
 */
function despace_ajax_quick_view() {
	check_ajax_referer( 'despace_filter', 'nonce' );
	$product_id = absint( $_POST['product_id'] ?? $_GET['product_id'] ?? 0 );
	if ( $product_id <= 0 || ! function_exists( 'wc_get_product' ) ) {
		wp_send_json_error( array( 'message' => despace_t( 'Product not found.', 'Không tìm thấy sản phẩm.' ) ), 404 );
	}
	$product = wc_get_product( $product_id );
	if ( ! $product || 'publish' !== $product->get_status() ) {
		wp_send_json_error( array( 'message' => despace_t( 'Product unavailable.', 'Sản phẩm không khả dụng.' ) ), 404 );
	}

	// Gallery images (real attachments only)
	$images   = array();
	$main_id  = $product->get_image_id();
	$seen_ids = array();
	if ( $main_id ) {
		$seen_ids[] = $main_id;
		$images[]   = array(
			'full'  => despace_get_verified_image_url( $main_id, array( 'large', 'woocommerce_single', 'full' ) ) ?: wc_placeholder_img_src( 'woocommerce_single' ),
			'thumb' => wp_get_attachment_image_url( $main_id, 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src( 'woocommerce_thumbnail' ),
			'alt'   => get_post_meta( $main_id, '_wp_attachment_image_alt', true ) ?: $product->get_name(),
		);
	}
	foreach ( (array) $product->get_gallery_image_ids() as $gid ) {
		$gid = absint( $gid );
		if ( ! $gid || in_array( $gid, $seen_ids, true ) ) {
			continue;
		}
		$full = despace_get_verified_image_url( $gid, array( 'large', 'woocommerce_single', 'full' ) );
		if ( ! $full ) {
			continue;
		}
		$seen_ids[] = $gid;
		$images[]   = array(
			'full'  => $full,
			'thumb' => wp_get_attachment_image_url( $gid, 'woocommerce_thumbnail' ) ?: $full,
			'alt'   => get_post_meta( $gid, '_wp_attachment_image_alt', true ) ?: $product->get_name(),
		);
	}
	if ( empty( $images ) ) {
		$ph       = wc_placeholder_img_src( 'woocommerce_single' );
		$images[] = array( 'full' => $ph, 'thumb' => $ph, 'alt' => $product->get_name() );
	}

	$cats     = get_the_terms( $product_id, 'product_cat' );
	$cat_name = ( ! empty( $cats ) && ! is_wp_error( $cats ) ) ? despace_term_label( $cats[0]->name, 'product_cat' ) : '';

	$regular = (float) $product->get_regular_price();
	$sale    = (float) $product->get_sale_price();
	$is_sale = $product->is_on_sale() && $regular > 0 && $sale > 0 && $sale < $regular;
	$percent = $is_sale ? (int) round( ( ( $regular - $sale ) / $regular ) * 100 ) : 0;

	$colors    = wc_get_product_terms( $product_id, 'pa_color', array( 'fields' => 'names' ) );
	$materials = wc_get_product_terms( $product_id, 'pa_material', array( 'fields' => 'names' ) );
	$raw_dims  = $product->get_dimensions( false );
	$dim_str   = '';
	if ( ! empty( $raw_dims['length'] ) && ! empty( $raw_dims['width'] ) && ! empty( $raw_dims['height'] ) ) {
		$dim_str = despace_t(
			sprintf( 'W %s × D %s × H %s cm', $raw_dims['length'], $raw_dims['width'], $raw_dims['height'] ),
			sprintf( 'R %s × S %s × C %s cm', $raw_dims['length'], $raw_dims['width'], $raw_dims['height'] )
		);
	}
	$room_raw  = (string) get_post_meta( $product_id, '_despace_room_space', true );
	$room_vi   = array( 'Living Room' => 'Phòng khách', 'Bedroom' => 'Phòng ngủ', 'Study Room' => 'Phòng làm việc' );
	$room_lbl  = '' !== $room_raw ? despace_t( $room_raw, $room_vi[ $room_raw ] ?? $room_raw ) : '';

	$info_3d   = function_exists( 'ax_get_product_3d_info' ) ? ax_get_product_3d_info( $product_id ) : array();
	$short_raw = wp_strip_all_tags( $product->get_short_description() ?: $product->get_description() );
	$excerpt   = '' !== trim( $short_raw ) ? wp_trim_words( $short_raw, 28, '…' ) : '';

	$badge_txt = '';
	if ( ! $product->is_in_stock() ) {
		$badge_txt = despace_t( 'OUT OF STOCK', 'HẾT HÀNG' );
	} elseif ( $percent > 0 ) {
		$badge_txt = 'SALE -' . $percent . '%';
	} else {
		$cb = get_post_meta( $product_id, '_despace_badge', true );
		if ( ! empty( $cb ) ) {
			$badge_txt = strtoupper( (string) $cb );
		}
	}

	wp_send_json_success( array(
		'id'              => $product_id,
		'name'            => $product->get_name(),
		'sku'             => $product->get_sku(),
		'category'        => $cat_name,
		'permalink'       => despace_url( get_permalink( $product_id ) ),
		'images'          => $images,
		'badge'           => $badge_txt,
		'rating'          => (float) $product->get_average_rating(),
		'review_count'    => (int) $product->get_review_count(),
		'is_on_sale'      => $is_sale,
		'price_html'      => $is_sale
			? '<ins>' . wp_kses_post( wc_price( $sale ) ) . '</ins><del>' . wp_kses_post( wc_price( $regular ) ) . '</del>'
			: '<ins>' . wp_kses_post( wc_price( $product->get_price() ) ) . '</ins>',
		'price_text'      => wp_strip_all_tags( wc_price( $product->get_price() ) ),
		'regular_text'    => $is_sale ? wp_strip_all_tags( wc_price( $regular ) ) : '',
		'raw_price'       => (string) $product->get_price(),
		'in_stock'        => $product->is_in_stock(),
		'is_simple'       => $product->is_type( 'simple' ) && $product->is_purchasable(),
		'max_qty'         => $product->get_max_purchase_quantity() > 0 ? (int) $product->get_max_purchase_quantity() : 99,
		'excerpt'         => $excerpt,
		'colors'          => ! is_wp_error( $colors ) ? array_slice( (array) $colors, 0, 4 ) : array(),
		'material'        => ( ! is_wp_error( $materials ) && ! empty( $materials ) ) ? (string) $materials[0] : '',
		'dimensions'      => $dim_str,
		'room'            => $room_lbl,
		'has_3d'          => ! empty( $info_3d['glb_url'] ),
		'ar_enabled'      => ! empty( $info_3d['ar_enabled'] ),
		'glb_url'         => (string) ( $info_3d['glb_url'] ?? '' ),
		'usdz_url'        => (string) ( $info_3d['usdz_url'] ?? '' ),
	) );
}
add_action( 'wp_ajax_despace_quick_view', 'despace_ajax_quick_view' );
add_action( 'wp_ajax_nopriv_despace_quick_view', 'despace_ajax_quick_view' );


/**
 * Return the sharpest product image URL whose file actually exists on disk.
 * Avoids 404 fallback to placeholder when legacy WP attachment metadata references pruned sizes.
 */
function despace_get_verified_image_url( int $att_id, array $sizes = array( 'large', 'woocommerce_single', 'full' ) ): string {
	if ( $att_id <= 0 ) {
		return '';
	}
	$attached = get_attached_file( $att_id );
	if ( ! $attached ) {
		return wp_get_attachment_image_url( $att_id, 'full' ) ?: '';
	}
	$dir      = dirname( $attached );
	$meta     = wp_get_attachment_metadata( $att_id );
	$base_url = wp_get_attachment_url( $att_id );
	$url_dir  = $base_url ? dirname( $base_url ) : '';

	foreach ( $sizes as $sz ) {
		if ( 'full' === $sz ) {
			if ( file_exists( $attached ) && $base_url ) {
				return $base_url;
			}
			continue;
		}
		if ( ! empty( $meta['sizes'][ $sz ]['file'] ) && $url_dir ) {
			$candidate_file = $dir . '/' . $meta['sizes'][ $sz ]['file'];
			if ( file_exists( $candidate_file ) ) {
				return $url_dir . '/' . rawurlencode( $meta['sizes'][ $sz ]['file'] );
			}
		}
	}
	return ( file_exists( $attached ) && $base_url ) ? $base_url : '';
}

/**
 * Build a verified responsive srcset containing ONLY thumbnail files present on disk.
 */
function despace_get_verified_image_srcset( int $att_id ): string {
	if ( $att_id <= 0 ) {
		return '';
	}
	$attached = get_attached_file( $att_id );
	$base_url = wp_get_attachment_url( $att_id );
	if ( ! $attached || ! $base_url ) {
		return '';
	}
	$dir     = dirname( $attached );
	$url_dir = dirname( $base_url );
	$meta    = wp_get_attachment_metadata( $att_id );
	$entries = array();
	$seen_w  = array();

	if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
		foreach ( $meta['sizes'] as $sz => $info ) {
			$w = (int) ( $info['width'] ?? 0 );
			$f = (string) ( $info['file'] ?? '' );
			if ( $w < 450 || '' === $f || isset( $seen_w[ $w ] ) ) {
				continue;
			}
			if ( file_exists( $dir . '/' . $f ) ) {
				$seen_w[ $w ] = true;
				$entries[]    = esc_url( $url_dir . '/' . rawurlencode( $f ) ) . ' ' . $w . 'w';
			}
		}
	}
	$full_w = (int) ( $meta['width'] ?? 0 );
	if ( $full_w >= 450 && file_exists( $attached ) && ! isset( $seen_w[ $full_w ] ) ) {
		$entries[] = esc_url( $base_url ) . ' ' . $full_w . 'w';
	}
	return implode( ', ', $entries );
}
