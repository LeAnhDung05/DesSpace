<?php
/**
 * DeSpace Luxury Edition — Child Theme Bootstrap
 *
 * Keeps presentation bootstrap lean and delegates focused responsibilities
 * to dedicated modules under inc/ (while business logic lives in despace-core).
 *
 * @package DeSpace_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'DESPACE_VER' ) ) {
	define( 'DESPACE_VER', '3.1.0' );
}

// 1. Core Theme Presentation & Helper Modules
$despace_theme_inc = get_stylesheet_directory() . '/inc';

require_once $despace_theme_inc . '/template-tags.php';
require_once $despace_theme_inc . '/i18n.php';
require_once $despace_theme_inc . '/seo-routing.php';
require_once $despace_theme_inc . '/assets.php';
require_once $despace_theme_inc . '/catalog-query.php';
require_once $despace_theme_inc . '/woocommerce-ui.php';
require_once $despace_theme_inc . '/ajax-cart.php';
require_once $despace_theme_inc . '/ajax-wishlist.php';
require_once $despace_theme_inc . '/ar-visualizer-ajax.php';
require_once $despace_theme_inc . '/ar-visualizer-integration.php';
require_once $despace_theme_inc . '/despace-bilingual-products.php';
require_once $despace_theme_inc . '/despace-customer-auth.php';
require_once $despace_theme_inc . '/auto-seeder.php';

// Use despace-child's unified 3D/AR Studio modal & lazy-loaded <model-viewer> (avoid duplicate modal & eager 350KB script).
add_filter( 'despace_core_render_legacy_3d_modal', '__return_false' );
add_filter( 'despace_core_enqueue_legacy_3d_assets', '__return_false' );

// 2. Theme Setup
function despace_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array(
		'height'      => 56,
		'width'       => 168,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce', array(
		'product_grid' => array(
			'default_columns' => 4,
			'min_columns'     => 2,
			'max_columns'     => 4,
		),
	) );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
	register_nav_menus( array(
		'primary'     => __( 'Primary Menu', 'despace-child' ),
		'footer_shop' => __( 'Footer – Shop', 'despace-child' ),
		'footer_help' => __( 'Footer – Customer Care', 'despace-child' ),
	) );
}
add_action( 'after_setup_theme', 'despace_setup' );
