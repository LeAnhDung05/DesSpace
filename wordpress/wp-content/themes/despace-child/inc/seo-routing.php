<?php
/**
 * DeSpace Child Theme — Bilingual SEO Meta Tags, Canonical Redirects, Rewrite Rules & Product JSON-LD Schema.
 *
 * @package DeSpace_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------- SEO & Meta tags (Bilingual VI/EN + Canonical + Hreflang)
add_action('wp_head', function () {
	if (defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION')) {
		return;
	}
	$is_vi = function_exists('despace_is_vi') ? despace_is_vi() : true;
	$seasonal = function_exists('despace_get_active_seasonal_config') ? despace_get_active_seasonal_config() : null;
	$desc = '';

	if (is_front_page()) {
		if ($seasonal) {
			$desc = $is_vi
				? 'DeSpace — Winter Atelier 2026: Nội thất cao cấp phong cách Nordic Hygge × Modern Luxury mùa lễ hội, trải nghiệm mô hình 3D 360° và đặt phòng AR tỷ lệ 1:1.'
				: 'DeSpace — Winter Atelier 2026: Nordic Hygge & Modern Luxury furniture for the holiday season, with interactive 360° 3D models and true-to-scale AR room preview.';
		} else {
			$desc = $is_vi
				? 'DeSpace — Thương hiệu nội thất cao cấp phong cách Scandinavian & Quiet Luxury. Trải nghiệm trực quan 3D/AR đặt sản phẩm trong phòng với tỷ lệ thực tế.'
				: 'DeSpace — Scandinavian & Modern Luxury furniture atelier. Explore handcrafted pieces with interactive 360° 3D viewer and true-to-scale AR room preview.';
		}
	} elseif (function_exists('is_shop') && is_shop()) {
		$has_3d = ! empty($_GET['has_3d']);
		$has_ar = ! empty($_GET['has_ar']);
		$is_winter = isset($_GET['collection']) && 'winter-atelier' === sanitize_title(wp_unslash($_GET['collection']));
		if ($is_winter) {
			$desc = $is_vi
				? 'Bộ sưu tập Winter Atelier 2026 tại DeSpace — Tuyển chọn nội thất gỗ cao cấp cho không gian lễ hội ấm áp, hỗ trợ xem 3D & AR 1:1.'
				: 'DeSpace Winter Atelier 2026 Collection — Curated luxury timber furniture for calm holiday living with 3D & AR preview.';
		} elseif ($has_ar) {
			$desc = $is_vi
				? 'Cửa hàng nội thất DeSpace hỗ trợ AR đặt thử vào phòng thực tế 1:1 trên iOS Quick Look & Android ARCore.'
				: 'Shop DeSpace AR-ready furniture — preview true-to-scale 1:1 designs directly in your room via iOS Quick Look & Android ARCore.';
		} elseif ($has_3d) {
			$desc = $is_vi
				? 'Khám phá danh mục nội thất DeSpace có mô hình 3D 360° tương tác trực quan, lọc theo danh mục, kích thước, màu gỗ và hỗ trợ AR.'
				: 'Explore DeSpace 3D furniture catalogue — inspect 360° interactive models, filter by category, finish, dimensions, and preview in AR.';
		} else {
			$desc = $is_vi
				? 'Cửa hàng nội thất cao cấp DeSpace — Tủ giày, tủ quần áo, kệ sách, tủ bếp và tủ ngăn kéo phong cách Bắc Âu kèm trải nghiệm 3D/AR 1:1.'
				: 'Shop DeSpace luxury Scandinavian furniture — shoe cabinets, wardrobes, bookshelves, kitchen storage, and sideboards with 3D & AR room preview.';
		}
	} elseif (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
		$term = get_queried_object();
		$tname = ($term && ! empty($term->name)) ? despace_term_label($term->name, $term->taxonomy ?? 'product_cat') : '';
		$desc = $is_vi
			? sprintf('%s cao cấp tại DeSpace — Thiết kế Bắc Âu tinh tế, chuẩn hoàn thiện vân gỗ và hỗ trợ xem thử 3D/AR trong phòng.', $tname ?: 'Nội thất')
			: sprintf('Explore DeSpace %s — Scandinavian luxury craftsmanship with interactive 360° 3D viewer and 1:1 AR room placement.', $tname ?: 'furniture');
	} elseif (is_page()) {
		$slug = get_post_field('post_name', get_the_ID());
		$descriptions = array(
			've-despace'                  => array(
				'About DeSpace — Scandinavian & Modern Luxury furniture atelier combining timber craftsmanship with true-to-scale 3D/AR room preview.',
				'Về DeSpace — Không gian nội thất phong cách Scandinavian & Quiet Luxury kết hợp trải nghiệm 3D/AR (Mô phỏng đồ án).',
			),
			'lien-he'                     => array(
				'Contact DeSpace — Request private interior consultation, custom dimensions, and 3D/AR showroom support.',
				'Liên hệ DeSpace — Gửi yêu cầu tư vấn sản phẩm nội thất và trải nghiệm không gian 3D/AR (Thông tin showroom mô phỏng phục vụ đồ án).',
			),
			'cau-hoi-thuong-gap'          => array(
				'DeSpace FAQs — Answers on timber materials, 3D/AR room preview, delivery, installation, and store policies.',
				'Giải đáp các câu hỏi thường gặp về sản phẩm gỗ tự nhiên, công nghệ xem phòng 3D/AR, đặt hàng và chính sách khách hàng tại DeSpace.',
			),
			'chinh-sach-giao-hang'        => array(
				'DeSpace Shipping & White-Glove Installation Policy — Nationwide insured delivery and careful in-room assembly.',
				'Chính sách giao hàng toàn quốc & lắp đặt hoàn thiện tận nhà từ DeSpace.',
			),
			'chinh-sach-doi-tra-bao-hanh' => array(
				'DeSpace Returns & Structural Warranty Policy — Technical exchange conditions and frame/hardware support (project simulation).',
				'Chính sách bảo hành kết cấu khung gỗ, phụ kiện và đổi mới lỗi kỹ thuật tại DeSpace (mô phỏng đồ án).',
			),
			'chinh-sach-bao-mat'          => array(
				'DeSpace Privacy Policy — Protecting customer personal information and secure checkout transactions.',
				'Chính sách bảo mật quyền riêng tư của DeSpace — Bảo vệ dữ liệu cá nhân khách hàng và giao dịch trực tuyến.',
			),
			'dieu-khoan-mua-ban'          => array(
				'DeSpace Terms of Sale & Service — Transparent purchasing terms and customer protections.',
				'Điều khoản mua bán và sử dụng dịch vụ tại DeSpace — Minh bạch quyền lợi và trách nhiệm khách hàng.',
			),
		);
		if (isset($descriptions[$slug])) {
			$desc = $is_vi ? $descriptions[$slug][1] : $descriptions[$slug][0];
		}
	} elseif (is_singular('product') && function_exists('wc_get_product')) {
		$product = wc_get_product(get_the_ID());
		if ($product) {
			$short = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($product->get_short_description())));
			if ($short) {
				$desc = function_exists('mb_substr') ? mb_substr($short, 0, 160, 'UTF-8') : substr($short, 0, 160);
			} else {
				$desc = $is_vi
					? ($product->get_name() . ' — Nội thất cao cấp DeSpace hỗ trợ xem mô hình 3D 360° & đặt phòng AR 1:1.')
					: ($product->get_name() . ' — Handcrafted DeSpace luxury furniture with 360° 3D inspection & 1:1 AR room preview.');
			}
		}
	}

	if ($desc) {
		echo '<meta name="description" content="' . esc_attr($desc) . '" />' . "\n";
	}

	// Emit clean Canonical on Shop & Product Archives (WordPress rel_canonical() only covers singular posts/pages)
	$raw_origin = rtrim((string) get_option('home'), '/');
	$raw_origin = preg_replace('#(/en)+$#i', '', $raw_origin);
	$req_uri    = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '/';
	$parts      = function_exists('despace_strip_junk_query_params')
		? despace_strip_junk_query_params($raw_origin . '/' . ltrim($req_uri, '/'))
		: array('path' => wp_parse_url($req_uri, PHP_URL_PATH) ?: '/', 'query' => '');
	$clean_path = preg_replace('#/+#', '/', '/' . ltrim((string) $parts['path'], '/'));
	$base_path  = preg_replace('#^(/en)+(/|$)#i', '/', $clean_path);
	$base_path  = preg_replace('#/+#', '/', '/' . ltrim((string) $base_path, '/'));

	$vi_canonical = $raw_origin . $base_path;
	$en_canonical = $raw_origin . ('/' === $base_path ? '/en/' : '/en' . $base_path);

	if ((function_exists('is_shop') && is_shop()) || (function_exists('is_product_taxonomy') && is_product_taxonomy()) || is_front_page()) {
		$curr_canonical = $is_vi ? $vi_canonical : $en_canonical;
		if (! is_singular()) {
			echo '<link rel="canonical" href="' . esc_url($curr_canonical) . '" />' . "\n";
		}
	}

	// Ensure x-default hreflang (and vi/en when TranslatePress is inactive)
	if (! class_exists('TRP_Translate_Press')) {
		echo '<link rel="alternate" hreflang="vi" href="' . esc_url($vi_canonical) . '" />' . "\n";
		echo '<link rel="alternate" hreflang="en" href="' . esc_url($en_canonical) . '" />' . "\n";
	}
	echo '<link rel="alternate" hreflang="x-default" href="' . esc_url($vi_canonical) . '" />' . "\n";

	// Open Graph & Twitter Card metadata (100% grounded in verified page/product/asset data)
	$og_url   = $is_vi ? $vi_canonical : $en_canonical;
	$og_title = wp_get_document_title();
	$og_type  = is_singular('product') ? 'product' : 'website';
	$og_loc   = $is_vi ? 'vi_VN' : 'en_US';
	$og_img   = get_stylesheet_directory_uri() . '/assets/images/' . ($seasonal ? 'hero-winter-atelier.jpg' : 'hero-scandinavian.jpg');
	if (is_singular('product') && function_exists('wc_get_product')) {
		$og_prod = wc_get_product(get_the_ID());
		if ($og_prod && $og_prod->get_image_id()) {
			$prod_img_url = wp_get_attachment_image_url($og_prod->get_image_id(), 'large');
			if ($prod_img_url) {
				$og_img = $prod_img_url;
			}
		}
	}
	echo '<meta property="og:site_name" content="DeSpace" />' . "\n";
	echo '<meta property="og:type" content="' . esc_attr($og_type) . '" />' . "\n";
	echo '<meta property="og:locale" content="' . esc_attr($og_loc) . '" />' . "\n";
	echo '<meta property="og:title" content="' . esc_attr($og_title) . '" />' . "\n";
	if ($desc) {
		echo '<meta property="og:description" content="' . esc_attr($desc) . '" />' . "\n";
	}
	echo '<meta property="og:url" content="' . esc_url($og_url) . '" />' . "\n";
	echo '<meta property="og:image" content="' . esc_url($og_img) . '" />' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
}, 1);

// ---------------------------------------------------------------- canonical alias redirects
add_action('template_redirect', function () {
	$uri = $_SERVER['REQUEST_URI'] ?? '';
	$path = trim((string) wp_parse_url($uri, PHP_URL_PATH), '/');

	// Check if path has /en/ prefix
	$is_en = false;
	if (0 === strpos($path, 'en/') || 'en' === $path) {
		$is_en = true;
		$path = substr($path, 3); // remove 'en/'
	}

	$aliases = array(
		'about'            => 've-despace',
		'contact'          => 'lien-he',
		'faq'              => 'cau-hoi-thuong-gap',
		'faqs'             => 'cau-hoi-thuong-gap',
		'shipping-returns' => 'chinh-sach-giao-hang',
		'giao-hang-doi-tra' => 'chinh-sach-giao-hang',
		'refund_returns'   => 'chinh-sach-doi-tra-bao-hanh',
		'doi-tra-bao-hanh' => 'chinh-sach-doi-tra-bao-hanh',
		'privacy-policy'   => 'chinh-sach-bao-mat',
		'terms'            => 'dieu-khoan-mua-ban',
	);

	if (isset($aliases[$path])) {
		$target_slug = $aliases[$path];
		$target_url = home_url(($is_en ? '/en/' : '/') . $target_slug . '/');
		wp_safe_redirect($target_url, 301);
		exit;
	}
});

// ---------------------------------------------------------------- rewrite rules & safe WC page URLs
/**
 * Return a published WooCommerce page permalink or a safe canonical fallback URL
 * so trashed/unlinked WooCommerce page IDs never resolve to `/?page_id=N` and trigger
 * WordPress 404 permalink guessing into a random single product page.
 */
function despace_safe_wc_page_url( string $page_key, string $fallback_path = '/cua-hang/' ): string {
	$page_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( $page_key ) : 0;
	if ( $page_id > 0 && 'publish' === get_post_status( $page_id ) ) {
		$link = get_permalink( $page_id );
		if ( is_string( $link ) && '' !== $link && false === strpos( $link, '?page_id=' ) ) {
			return $link;
		}
	}
	return home_url( $fallback_path );
}

add_filter( 'woocommerce_get_shop_page_permalink', function( $url ) {
	if ( ! is_string( $url ) || '' === $url || false !== strpos( $url, '?page_id=' ) ) {
		return home_url( '/cua-hang/' );
	}
	return $url;
} );

// Intercept legacy trashed shop page query `/?page_id=5` cleanly before redirect_guess_404_permalink()
add_action( 'template_redirect', function() {
	if ( is_404() && isset( $_GET['page_id'] ) ) {
		$req_id  = absint( wp_unslash( $_GET['page_id'] ) );
		$shop_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		if ( $req_id > 0 && ( $req_id === $shop_id || 5 === $req_id ) ) {
			wp_safe_redirect( home_url( '/cua-hang/' ), 301 );
			exit;
		}
	}
}, 1 );

add_action( 'init', function() {
	add_rewrite_rule( '^shop/?$', 'index.php?post_type=product', 'top' );
	add_rewrite_rule( '^shop/page/([0-9]{1,})/?$', 'index.php?post_type=product&paged=$matches[1]', 'top' );
	add_rewrite_rule( '^cua-hang/?$', 'index.php?post_type=product', 'top' );
	add_rewrite_rule( '^cua-hang/page/([0-9]{1,})/?$', 'index.php?post_type=product&paged=$matches[1]', 'top' );
	add_rewrite_rule( '^cart/?$', 'index.php?pagename=gio-hang', 'top' );
	add_rewrite_rule( '^checkout/?$', 'index.php?pagename=thanh-toan', 'top' );
	add_rewrite_rule( '^my-account/?$', 'index.php?pagename=tai-khoan', 'top' );
	add_rewrite_rule( '^en/?$', 'index.php', 'top' );
	add_rewrite_rule( '^en/(.+)/?$', 'index.php?pagename=$matches[1]', 'top' );
	add_rewrite_rule( '^about/?$', 'index.php?pagename=ve-despace', 'top' );
	add_rewrite_rule( '^contact/?$', 'index.php?pagename=lien-he', 'top' );
	add_rewrite_rule( '^faqs?/?$', 'index.php?pagename=cau-hoi-thuong-gap', 'top' );
	add_rewrite_rule( '^shipping-returns/?$', 'index.php?pagename=chinh-sach-giao-hang', 'top' );
	add_rewrite_rule( '^giao-hang-doi-tra/?$', 'index.php?pagename=chinh-sach-giao-hang', 'top' );
	add_rewrite_rule( '^refund_returns/?$', 'index.php?pagename=chinh-sach-doi-tra-bao-hanh', 'top' );
	add_rewrite_rule( '^doi-tra-bao-hanh/?$', 'index.php?pagename=chinh-sach-doi-tra-bao-hanh', 'top' );
	add_rewrite_rule( '^privacy-policy/?$', 'index.php?pagename=chinh-sach-bao-mat', 'top' );
	add_rewrite_rule( '^terms/?$', 'index.php?pagename=dieu-khoan-mua-ban', 'top' );
} );

// ---------------------------------------------------------------- SEO: Schema.org JSON-LD
function despace_product_schema_jsonld()
{
	if (! is_singular('product')) {
		return;
	}
	$product = wc_get_product(get_the_ID());
	if (! $product) {
		return;
	}

	$schema = array(
		'@context'    => 'https://schema.org/',
		'@type'       => 'Product',
		'name'        => wp_strip_all_tags( $product->get_name() ),
		'image'       => wp_get_attachment_url( $product->get_image_id() ),
		'description' => wp_strip_all_tags( $product->get_short_description() ?: $product->get_description() ),
		'sku'         => wp_strip_all_tags( $product->get_sku() ?: 'FUR-' . $product->get_id() ),
		'brand'       => array(
			'@type' => 'Brand',
			'name'  => wp_strip_all_tags( $product->get_attribute( 'Brand' ) ?: 'DeSpace' ),
		),
		'offers'      => array(
			'@type'         => 'Offer',
			'url'           => get_permalink($product->get_id()),
			'priceCurrency' => get_woocommerce_currency(),
			'price'         => $product->get_price(),
			'itemCondition' => 'https://schema.org/NewCondition',
			'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
		),
	);

	if ($product->get_rating_count() > 0) {
		$schema['aggregateRating'] = array(
			'@type'       => 'AggregateRating',
			'ratingValue' => $product->get_average_rating(),
			'reviewCount' => $product->get_review_count(),
		);
	}

	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . '</script>' . "\n";
}
add_action('wp_head', 'despace_product_schema_jsonld');
