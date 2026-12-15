<?php
/**
 * Unit & regression tests for DeSpace Cart & Attachment Image Resilience.
 *
 * Prevents regressions where pruned/missing intermediate image files (-150x150, -450x450,
 * -768x*, -1536x*, -2048x*) are emitted into <img> src or srcset attributes and cause 404
 * broken thumbnails in the Mini-Cart Drawer, Cart Page, Wishlist, or WP-Admin.
 *
 * @package DeSpace\Tests
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/wordpress/' );
}

$registered_filters = array();
$registered_actions = array();
$mock_uploads       = array();
$mock_attached      = array();
$mock_att_urls      = array();
$mock_att_meta      = array();

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( string $hook, $callback, int $priority = 10, int $args = 1 ): bool {
		global $registered_filters;
		$registered_filters[ $hook ][] = array(
			'callback' => $callback,
			'priority' => $priority,
			'args'     => $args,
		);
		return true;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( string $hook, $callback, int $priority = 10, int $args = 1 ): bool {
		global $registered_actions;
		$registered_actions[ $hook ][] = array(
			'callback' => $callback,
			'priority' => $priority,
			'args'     => $args,
		);
		return true;
	}
}

if ( ! function_exists( 'wp_get_upload_dir' ) ) {
	function wp_get_upload_dir(): array {
		global $mock_uploads;
		return $mock_uploads;
	}
}

if ( ! function_exists( 'get_attached_file' ) ) {
	function get_attached_file( int $att_id ) {
		global $mock_attached;
		return $mock_attached[ $att_id ] ?? false;
	}
}

if ( ! function_exists( 'wp_get_attachment_url' ) ) {
	function wp_get_attachment_url( int $att_id ) {
		global $mock_att_urls;
		return $mock_att_urls[ $att_id ] ?? false;
	}
}

if ( ! function_exists( 'wp_get_attachment_metadata' ) ) {
	function wp_get_attachment_metadata( int $att_id ) {
		global $mock_att_meta;
		return $mock_att_meta[ $att_id ] ?? array();
	}
}

require_once dirname( __DIR__ ) . '/wordpress/wp-content/mu-plugins/despace-wc-admin.php';

$passed = 0;
$failed = 0;

function assert_case( string $id, string $label, bool $condition, string $detail = '' ): void {
	global $passed, $failed;
	if ( $condition ) {
		$passed++;
		printf( "[%s] %-64s : PASS\n", $id, $label );
	} else {
		$failed++;
		printf( "[%s] %-64s : FAIL%s\n", $id, $label, '' !== $detail ? " ($detail)" : '' );
	}
}

// Create temporary fixture uploads directory mimicking pruned WordPress subsizes.
$tmp_base = sys_get_temp_dir() . '/despace_img_test_' . uniqid( '', true );
$img_dir  = $tmp_base . '/despace-catalog/images';
mkdir( $img_dir, 0777, true );

// Create existing files: full, 100x100, 300x300, 600x610, and a filename with space.
// Deliberately OMIT 150x150, 450x450, 768x781, and 1511x1536 (the pruned files!).
file_put_contents( $img_dir . '/despace_AXG-STR-028_0.jpg', 'full' );
file_put_contents( $img_dir . '/despace_AXG-STR-028_0-100x100.jpg', '100' );
file_put_contents( $img_dir . '/despace_AXG-STR-028_0-300x300.jpg', '300' );
file_put_contents( $img_dir . '/despace_AXG-STR-028_0-600x610.jpg', '600' );
file_put_contents( $img_dir . '/product photo.jpg', 'space' );

file_put_contents( $img_dir . '/only-full.jpg', 'full-only' );

$mock_uploads = array(
	'baseurl' => 'http://localhost:8090/wp-content/uploads',
	'basedir' => $tmp_base,
);

$mock_attached[341] = $img_dir . '/despace_AXG-STR-028_0.jpg';
$mock_att_urls[341] = 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0.jpg';
$mock_att_meta[341] = array(
	'width'  => 1574,
	'height' => 1600,
	'file'   => 'despace-catalog/images/despace_AXG-STR-028_0.jpg',
	'sizes'  => array(
		'woocommerce_gallery_thumbnail' => array(
			'file'   => 'despace_AXG-STR-028_0-100x100.jpg',
			'width'  => 100,
			'height' => 100,
		),
		'thumbnail'                     => array(
			'file'   => 'despace_AXG-STR-028_0-150x150.jpg',
			'width'  => 150,
			'height' => 150,
		),
		'woocommerce_thumbnail'         => array(
			'file'   => 'despace_AXG-STR-028_0-300x300.jpg',
			'width'  => 300,
			'height' => 300,
		),
		'woocommerce_single'            => array(
			'file'   => 'despace_AXG-STR-028_0-600x610.jpg',
			'width'  => 600,
			'height' => 610,
		),
		'medium_large'                  => array(
			'file'   => 'despace_AXG-STR-028_0-768x781.jpg',
			'width'  => 768,
			'height' => 781,
		),
	),
);

$mock_attached[999] = $img_dir . '/only-full.jpg';
$mock_att_urls[999] = 'http://localhost:8090/wp-content/uploads/despace-catalog/images/only-full.jpg';
$mock_att_meta[999] = array(
	'width'  => 1200,
	'height' => 1200,
	'file'   => 'despace-catalog/images/only-full.jpg',
	'sizes'  => array(
		'thumbnail' => array(
			'file'   => 'only-full-150x150.jpg',
			'width'  => 150,
			'height' => 150,
		),
	),
);

echo "========================================================================\n";
echo "     DeSpace — IMAGE & CART THUMBNAIL RESILIENCE UNIT TEST SUITE        \n";
echo "========================================================================\n\n";

// TC-IMG-01: Resolve standard upload URLs, query strings, and percent-encoded filenames
$p1 = despace_resolve_upload_url_to_path(
	'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-300x300.jpg?v=123',
	$mock_uploads
);
$p2 = despace_resolve_upload_url_to_path(
	'http://localhost:8090/wp-content/uploads/despace-catalog/images/product%20photo.jpg',
	$mock_uploads
);
assert_case(
	'TC-IMG-01',
	'Resolve local upload URLs with query strings & percent encoding',
	$p1 === $img_dir . '/despace_AXG-STR-028_0-300x300.jpg' && $p2 === $img_dir . '/product photo.jpg'
);

// TC-IMG-02: Tunnel/HTTPS host support + external URL & path traversal rejection
$_SERVER['HTTP_HOST'] = 'demo.trycloudflare.com';
$p_tunnel             = despace_resolve_upload_url_to_path(
	'https://demo.trycloudflare.com/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-300x300.jpg',
	$mock_uploads
);
$p_ext                = despace_resolve_upload_url_to_path(
	'https://cdn.example.com/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-300x300.jpg',
	$mock_uploads
);
$p_trav               = despace_resolve_upload_url_to_path(
	'http://localhost:8090/wp-content/uploads/../../wp-config.php',
	$mock_uploads
);
unset( $_SERVER['HTTP_HOST'] );
assert_case(
	'TC-IMG-02',
	'Allow local tunnel host while rejecting external URL & traversal',
	$p_tunnel === $img_dir . '/despace_AXG-STR-028_0-300x300.jpg' && null === $p_ext && null === $p_trav
);

// TC-IMG-03: Existing image src passes through untouched
$img_ok = array(
	'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-300x300.jpg',
	300,
	300,
	true,
);
$res_ok = despace_filter_verified_attachment_image_src( $img_ok, 341, 'woocommerce_thumbnail' );
assert_case(
	'TC-IMG-03',
	'Existing subsize src returned unchanged without fallback',
	$res_ok === $img_ok
);

// TC-IMG-04: Missing -450x450.jpg falls back to closest existing intermediate (>= 450px -> 600x610)
$img_missing_450 = array(
	'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-450x450.jpg',
	450,
	450,
	true,
);
$res_450 = despace_filter_verified_attachment_image_src( $img_missing_450, 341, 'woocommerce_thumbnail' );
assert_case(
	'TC-IMG-04',
	'Missing -450x450 falls back to existing 600x610 with true dims',
	is_array( $res_450 )
	&& $res_450[0] === 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-600x610.jpg'
	&& 600 === $res_450[1]
	&& 610 === $res_450[2]
	&& true === $res_450[3]
);

// TC-IMG-05: Missing -150x150 when all subsizes are missing falls back to original full image
$img_missing_only = array(
	'http://localhost:8090/wp-content/uploads/despace-catalog/images/only-full-150x150.jpg',
	150,
	150,
	true,
);
$res_only = despace_filter_verified_attachment_image_src( $img_missing_only, 999, 'thumbnail' );
assert_case(
	'TC-IMG-05',
	'Missing subsize falls back to full original when no subsizes exist',
	is_array( $res_only )
	&& $res_only[0] === 'http://localhost:8090/wp-content/uploads/despace-catalog/images/only-full.jpg'
	&& 1200 === $res_only[1]
	&& 1200 === $res_only[2]
	&& false === $res_only[3]
);

// TC-IMG-06: Srcset strips pruned -150x150, -450x450, -768x781 and retains existing files
$sources = array(
	100  => array( 'url' => 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-100x100.jpg', 'descriptor' => 'w', 'value' => 100 ),
	150  => array( 'url' => 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-150x150.jpg', 'descriptor' => 'w', 'value' => 150 ),
	300  => array( 'url' => 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-300x300.jpg', 'descriptor' => 'w', 'value' => 300 ),
	450  => array( 'url' => 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-450x450.jpg', 'descriptor' => 'w', 'value' => 450 ),
	600  => array( 'url' => 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-600x610.jpg', 'descriptor' => 'w', 'value' => 600 ),
	768  => array( 'url' => 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-768x781.jpg', 'descriptor' => 'w', 'value' => 768 ),
	1574 => array( 'url' => 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0.jpg', 'descriptor' => 'w', 'value' => 1574 ),
);
$filtered = despace_filter_verified_image_srcset(
	$sources,
	array( 300, 300 ),
	'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-300x300.jpg',
	$mock_att_meta[341],
	341
);
assert_case(
	'TC-IMG-06',
	'Srcset removes missing 150w/450w/768w & keeps 100w/300w/600w/1574w',
	is_array( $filtered )
	&& array_keys( $filtered ) === array( 100, 300, 600, 1574 )
);

// TC-IMG-07: Srcset omitted (returns false) when <2 valid candidates remain (prevents 100w downgrade)
$sources_sparse = array(
	100 => array( 'url' => 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-100x100.jpg', 'descriptor' => 'w', 'value' => 100 ),
	150 => array( 'url' => 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-150x150.jpg', 'descriptor' => 'w', 'value' => 150 ),
	450 => array( 'url' => 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-450x450.jpg', 'descriptor' => 'w', 'value' => 450 ),
);
$filtered_sparse = despace_filter_verified_image_srcset(
	$sources_sparse,
	array( 450, 450 ),
	'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0.jpg',
	$mock_att_meta[341],
	341
);
assert_case(
	'TC-IMG-07',
	'Srcset returns false when <2 valid candidates remain',
	false === $filtered_sparse
);

// TC-IMG-08: Srcset omitted when primary src is missing from srcset & max candidate < requested width
$sources_small = array(
	100 => array( 'url' => 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-100x100.jpg', 'descriptor' => 'w', 'value' => 100 ),
	300 => array( 'url' => 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-300x300.jpg', 'descriptor' => 'w', 'value' => 300 ),
	768 => array( 'url' => 'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-768x781.jpg', 'descriptor' => 'w', 'value' => 768 ),
);
$filtered_small = despace_filter_verified_image_srcset(
	$sources_small,
	array( 600, 610 ),
	'http://localhost:8090/wp-content/uploads/despace-catalog/images/despace_AXG-STR-028_0-600x610.jpg',
	$mock_att_meta[341],
	341
);
assert_case(
	'TC-IMG-08',
	'Srcset returns false if primary src absent and max candidate < req',
	false === $filtered_small
);

// TC-IMG-09: Both WordPress image hooks registered in mu-plugins/despace-wc-admin.php
$src_hooked    = false;
$srcset_hooked = false;
foreach ( $registered_filters['wp_get_attachment_image_src'] ?? array() as $entry ) {
	if ( 'despace_filter_verified_attachment_image_src' === $entry['callback'] ) {
		$src_hooked = true;
	}
}
foreach ( $registered_filters['wp_calculate_image_srcset'] ?? array() as $entry ) {
	if ( 'despace_filter_verified_image_srcset' === $entry['callback'] ) {
		$srcset_hooked = true;
	}
}
assert_case(
	'TC-IMG-09',
	'Both wp_get_attachment_image_src and wp_calculate_image_srcset hooked',
	$src_hooked && $srcset_hooked
);

// TC-IMG-10: Mini-cart drawer uses woocommerce_thumbnail + eager loading + sizes=74px
$ajax_cart_src = (string) file_get_contents( dirname( __DIR__ ) . '/wordpress/wp-content/themes/despace-child/inc/ajax-cart.php' );
assert_case(
	'TC-IMG-10',
	'Cart drawer uses woocommerce_thumbnail (eager, 74px) not array(72,72)',
	false !== strpos( $ajax_cart_src, "'woocommerce_thumbnail'" )
	&& false !== strpos( $ajax_cart_src, "'loading'  => 'eager'" )
	&& false !== strpos( $ajax_cart_src, "'sizes'    => '74px'" )
	&& false === strpos( $ajax_cart_src, 'get_image(array(72, 72))' )
);

// TC-IMG-11: functions.php does not force 450px/900px WC subsize regeneration
$functions_src = (string) file_get_contents( dirname( __DIR__ ) . '/wordpress/wp-content/themes/despace-child/functions.php' );
assert_case(
	'TC-IMG-11',
	'Theme setup preserves tracked 300px/600px WC sizes (no 450/900 override)',
	false === strpos( $functions_src, "'thumbnail_image_width' => 450" )
	&& false === strpos( $functions_src, "'single_image_width'    => 900" )
);

// TC-IMG-12: Real disk verification of all 40 catalog hero products (full + 300x300)
$catalog_dir = dirname( __DIR__ ) . '/wordpress/wp-content/uploads/despace-catalog/images';
$missing_40  = array();
for ( $i = 1; $i <= 40; $i++ ) {
	$sku  = sprintf( 'AXG-STR-%03d', $i );
	$full = glob( $catalog_dir . '/despace_' . $sku . '_0.{jpg,jpeg,webp,png}', GLOB_BRACE ) ?: array();
	$t300 = glob( $catalog_dir . '/despace_' . $sku . '_0-300x300.{jpg,jpeg,webp,png}', GLOB_BRACE ) ?: array();
	if ( empty( $full ) || empty( $t300 ) ) {
		$missing_40[] = $sku;
	}
}
assert_case(
	'TC-IMG-12',
	'All 40 catalog products (AXG-STR-001..040) have full + 300x300 files',
	empty( $missing_40 ),
	implode( ', ', $missing_40 )
);

// Cleanup temp fixtures
@unlink( $img_dir . '/despace_AXG-STR-028_0.jpg' );
@unlink( $img_dir . '/despace_AXG-STR-028_0-100x100.jpg' );
@unlink( $img_dir . '/despace_AXG-STR-028_0-300x300.jpg' );
@unlink( $img_dir . '/despace_AXG-STR-028_0-600x610.jpg' );
@unlink( $img_dir . '/product photo.jpg' );
@unlink( $img_dir . '/only-full.jpg' );
@rmdir( $img_dir );
@rmdir( $tmp_base . '/despace-catalog' );
@rmdir( $tmp_base );

echo "\n========================================================================\n";
printf( "SUMMARY: %d Total | %d Passed | %d Failed\n", $passed + $failed, $passed, $failed );
echo "========================================================================\n";

exit( $failed > 0 ? 1 : 0 );
