<?php

/**
 * DeSpace homepage — editorial storefront using the current WordPress catalogue.
 */
if (! defined('ABSPATH')) exit;

get_header();

$shop_id       = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
$shop_url      = despace_url($shop_id > 0 ? get_permalink($shop_id) : home_url('/cua-hang/'));
$contact       = get_page_by_path('lien-he') ?: get_page_by_path('contact');
$contact_url   = despace_url($contact ? get_permalink($contact) : home_url('/lien-he/'));
$home_seasonal = function_exists('despace_get_active_seasonal_config') ? despace_get_active_seasonal_config() : null;
$img_base_uri  = get_stylesheet_directory_uri() . '/assets/images/';
$hero_url      = $img_base_uri . ($home_seasonal ? 'hero-winter-atelier.jpg' : 'hero-scandinavian.jpg');
$hero_webp_url = $img_base_uri . ($home_seasonal ? 'hero-winter-atelier.webp' : 'hero-scandinavian.webp');
$astro_webp    = $img_base_uri . 'astro-winter-atelier.webp';
$astro_jpg     = $img_base_uri . 'astro-winter-atelier.jpg';
$winter_url    = add_query_arg('collection', 'winter-atelier', $shop_url);
$shop_3d_url   = add_query_arg('has_3d', 'yes', $shop_url);
$shop_ar_url   = add_query_arg('has_ar', 'yes', $shop_url);

$home_categories = get_terms(array(
	'taxonomy'   => 'product_cat',
	'hide_empty' => true,
	'parent'     => 0,
	'orderby'    => 'name',
	'order'      => 'ASC',
));
if (is_wp_error($home_categories)) {
	$home_categories = array();
}
$home_categories = array_values(array_filter($home_categories, static function ($term) {
	return 'uncategorized' !== $term->slug && (int) $term->count > 0;
}));
$category_order = array('shoe-racks-storage', 'wardrobes', 'bookshelves', 'kitchen-cabinets', 'chest-of-drawers-sideboards');
usort($home_categories, static function ($a, $b) use ($category_order) {
	$a_pos = array_search($a->slug, $category_order, true);
	$b_pos = array_search($b->slug, $category_order, true);
	$a_pos = false === $a_pos ? 99 : $a_pos;
	$b_pos = false === $b_pos ? 99 : $b_pos;
	return $a_pos === $b_pos ? strcasecmp($a->name, $b->name) : $a_pos - $b_pos;
});

$fallback_category_images = array(
	'shoe-racks-storage'          => 'prod-sofa.jpg',
	'wardrobes'                   => 'prod-armchair.jpg',
	'bookshelves'                 => 'prod-table.jpg',
	'kitchen-cabinets'            => 'prod-bed.jpg',
	'chest-of-drawers-sideboards' => 'prod-table.jpg',
);
$category_image_url = static function ($term) use ($fallback_category_images) {
	$thumbnail_id = absint(get_term_meta($term->term_id, 'thumbnail_id', true));
	if ($thumbnail_id) {
		$image = wp_get_attachment_image_url($thumbnail_id, 'large');
		if ($image) return $image;
	}
	$file = $fallback_category_images[$term->slug] ?? 'hero-scandinavian.jpg';
	return get_stylesheet_directory_uri() . '/assets/images/' . $file;
};

$home_category_by_slug = array();
foreach ($home_categories as $category) {
	$home_category_by_slug[$category->slug] = $category;
}

$promo_categories = array();
foreach (array('shoe-racks-storage', 'wardrobes', 'bookshelves') as $slug) {
	if (isset($home_category_by_slug[$slug])) $promo_categories[] = $home_category_by_slug[$slug];
}

$room_sets = array(
	array(
		'key'          => 'entryway',
		'label'        => array('Entryway & Living', 'Sảnh & Phòng khách'),
		'cover'        => 'shoe-racks-storage',
		'skus'         => array('AXG-STR-010', 'AXG-STR-001', 'AXG-STR-016', 'AXG-STR-040'),
		'categories'   => array('shoe-racks-storage', 'chest-of-drawers-sideboards'),
	),
	array(
		'key'          => 'bedroom',
		'label'        => array('Bedroom', 'Phòng ngủ'),
		'cover'        => 'wardrobes',
		'skus'         => array('AXG-STR-020', 'AXG-STR-024', 'AXG-STR-037', 'AXG-STR-040'),
		'categories'   => array('wardrobes', 'chest-of-drawers-sideboards'),
	),
	array(
		'key'          => 'study',
		'label'        => array('Study & Kitchen', 'Phòng làm việc & Bếp'),
		'cover'        => 'bookshelves',
		'skus'         => array('AXG-STR-030', 'AXG-STR-029', 'AXG-STR-034', 'AXG-STR-036'),
		'categories'   => array('bookshelves', 'kitchen-cabinets'),
	),
);
foreach ($room_sets as &$room_set) {
	$room_set['image'] = ! empty($room_set['custom_image'])
		? $room_set['custom_image']
		: (isset($home_category_by_slug[$room_set['cover']]) ? $category_image_url($home_category_by_slug[$room_set['cover']]) : $hero_url);
	$room_set['products'] = array();
	$room_set['product_ids'] = array();

	// 1. First add curated SKUs matching the room visual elements
	if (! empty($room_set['skus'])) {
		foreach ($room_set['skus'] as $sku) {
			$product_id = wc_get_product_id_by_sku($sku);
			if ($product_id) {
				$p = wc_get_product($product_id);
				if ($p && 'publish' === $p->get_status()) {
					$room_set['products'][] = $p;
					$room_set['product_ids'][$p->get_id()] = true;
				}
			}
		}
	}

	// 2. Fallback to category query if needed
	if (count($room_set['products']) < 4) {
		foreach ($room_set['categories'] as $category_slug) {
			$room_products = wc_get_products(array(
				'status'   => 'publish',
				'limit'    => 4,
				'orderby'  => 'popularity',
				'order'    => 'DESC',
				'category' => array($category_slug),
			));
			foreach ($room_products as $room_product) {
				if (isset($room_set['product_ids'][$room_product->get_id()])) continue;
				$room_set['products'][] = $room_product;
				$room_set['product_ids'][$room_product->get_id()] = true;
				if (count($room_set['products']) >= 4) break 2;
			}
		}
	}
	unset($room_set['product_ids']);
}
unset($room_set);

$real_home_products = wc_get_products(array(
	'status'  => 'publish',
	'limit'   => 5,
	'orderby' => 'popularity',
	'order'   => 'DESC',
));

$hero_products = array(
	array('slug' => 'shoe-racks-storage', 'image' => get_stylesheet_directory_uri() . '/assets/images/prod-sofa.jpg', 'label' => array('Living & Hallway', 'Sảnh & Phòng khách')),
	array('slug' => 'wardrobes', 'image' => get_stylesheet_directory_uri() . '/assets/images/prod-bed.jpg', 'label' => array('Bedroom Sanctuary', 'Chốn nghỉ ngơi dịu êm')),
);
?>

<div class="despace fv-home">
	<main class="fv-home-main" id="main-content">
		<!-- Above-the-Fold Full-Width Editorial Hero (Hero first for instant visual impact & clear CTAs) -->
		<section class="fv-featured-hero fv-reveal fv-reveal-fade" aria-label="<?php echo esc_attr($home_seasonal ? despace_t('DeSpace Winter Atelier 2026', 'DeSpace Winter Atelier 2026') : despace_t('Featured collection', 'Bộ sưu tập nổi bật')); ?>">
			<div class="fv-featured-hero__grid fv-wrap">
				<div class="fv-featured-hero__stage" id="dsHeroStage">
					<div class="fv-hero-stage-inner">
						<picture>
							<source srcset="<?php echo esc_url($hero_webp_url); ?>" type="image/webp" />
							<img src="<?php echo esc_url($hero_url); ?>" width="1376" height="768" alt="<?php echo esc_attr($home_seasonal ? despace_t('Scandinavian living room styled for Christmas with warm walnut credenza, pine branches, beeswax candles and snowy view', 'Không gian phòng khách Bắc Âu mùa Giáng Sinh ấm áp với tủ gỗ óc chó, cành thông tươi, nến ấm và khung cửa sổ tuyết') : despace_t('Warm Scandinavian living room with natural wood furniture', 'Không gian phòng khách Bắc Âu ấm áp với nội thất gỗ tự nhiên')); ?>" loading="eager" fetchpriority="high" decoding="async" />
						</picture>
						<div class="fv-home-hero-copy">
							<span class="fv-eyebrow"><?php echo esc_html($home_seasonal ? despace_t('DESPACE · WINTER ATELIER 2026', 'DESPACE · WINTER ATELIER 2026') : despace_t('Designed for the everyday', 'Thiết kế cho nhịp sống mỗi ngày')); ?></span>
							<h1 class="fv-home-hero-title">
								<?php if ($home_seasonal) : ?>
									<?php echo esc_html(despace_t('A Season to Feel at Home.', 'Mùa lễ hội, chạm vào cảm giác an yên')); ?>
								<?php else : ?>
									<?php echo wp_kses_post(despace_t('Quiet form.<br>Lasting presence.', 'Đường nét tĩnh lặng.<br>Vẻ đẹp bền lâu.')); ?>
								<?php endif; ?>
							</h1>
							<p class="fv-home-hero-sub">
								<?php echo esc_html($home_seasonal
									? despace_t('Nordic craft & calm holiday living — inspect every piece in 360° 3D and preview true-to-scale AR in your room.', 'Nội thất Bắc Âu tinh giản cho những phút giây sum vầy — xoay 360° mô hình 3D và đặt thử AR 1:1 ngay trong tổ ấm của bạn.')
									: despace_t('Thoughtful furniture for a home that feels like you.', 'Nội thất được chọn lọc để ngôi nhà mang dấu ấn riêng của bạn.')
								); ?>
							</p>
							<div class="fv-home-hero-actions">
								<a class="fv-home-hero-cta fv-home-hero-cta--primary" href="<?php echo esc_url($home_seasonal ? $winter_url : $shop_url); ?>">
									<span><?php echo esc_html($home_seasonal ? despace_t('Discover the Collection', 'Khám phá bộ sưu tập') : despace_t('Discover the Collection', 'Khám phá bộ sưu tập')); ?></span>
									<span aria-hidden="true">↗</span>
								</a>
								<a class="fv-home-hero-cta fv-home-hero-cta--secondary" href="<?php echo esc_url($shop_3d_url); ?>">
									<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
									<span><?php echo esc_html($home_seasonal ? despace_t('Explore 3D Experience', 'Trải nghiệm 3D') : despace_t('Explore 3D Experience', 'Trải nghiệm 3D')); ?></span>
								</a>
							</div>
						</div>
					</div>
				</div>
				<div class="fv-featured-hero__aside" aria-label="<?php echo esc_attr(despace_t('Explore more spaces', 'Khám phá thêm không gian')); ?>">
					<?php foreach ($hero_products as $index => $feature) :
						$term = get_term_by('slug', $feature['slug'], 'product_cat');
						$link = $term && ! is_wp_error($term) ? despace_url(get_term_link($term)) : $shop_url;
					?>
						<a href="<?php echo esc_url($link); ?>" aria-label="<?php echo esc_attr(despace_t($feature['label'][0], $feature['label'][1])); ?>">
							<img src="<?php echo esc_url($feature['image']); ?>" alt="" loading="lazy" decoding="async" />
							<span class="fv-home-feature-caption"><?php echo esc_html(despace_t($feature['label'][0], $feature['label'][1])); ?> <span class="fv-home-feature-arrow" aria-hidden="true">↗</span></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section class="fv-concierge fv-reveal fv-reveal-up" aria-labelledby="fv-concierge-title">
			<div class="fv-wrap fv-concierge__inner">
				<div class="fv-concierge__copy">
					<p class="fv-concierge__hello"><?php echo esc_html(despace_t('A more considered home', 'Không gian sống được chăm chút')); ?></p>
					<h2 id="fv-concierge-title"><?php echo esc_html(despace_t('What are you furnishing today?', 'Hôm nay bạn muốn làm mới không gian nào?')); ?></h2>
				</div>
				<form class="fv-concierge__search" action="<?php echo esc_url(despace_url('/')); ?>" method="get" role="search">
					<label class="sr-only" for="fv-home-search"><?php echo esc_html(despace_t('Search products', 'Tìm sản phẩm')); ?></label>
					<span class="fv-search-glyph" aria-hidden="true">⌕</span>
					<input id="fv-home-search" name="s" type="search" placeholder="<?php echo esc_attr(despace_t('Search furniture and home accents…', 'Tìm nội thất và đồ trang trí…')); ?>" />
					<input type="hidden" name="post_type" value="product" />
					<button type="submit" aria-label="<?php echo esc_attr(despace_t('Search', 'Tìm kiếm')); ?>">→</button>
				</form>
			</div>
			<?php if ($home_categories) : ?>
				<nav class="fv-start-chips fv-wrap" aria-label="<?php echo esc_attr(despace_t('Shop by category', 'Mua sắm theo danh mục')); ?>">
					<?php foreach ($home_categories as $category) : ?>
						<a class="fv-start-chip" href="<?php echo esc_url(despace_url(get_term_link($category))); ?>">
							<span class="fv-start-chip__image"><img src="<?php echo esc_url($category_image_url($category)); ?>" alt="" loading="lazy" decoding="async" /></span>
							<span><?php echo esc_html(despace_term_label($category->name, 'product_cat')); ?></span>
						</a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</section>

		<section class="fv-promise fv-wrap fv-reveal fv-reveal-up" aria-labelledby="fv-promise-title">
			<div class="fv-promise__heading">
				<h2 id="fv-promise-title"><?php echo esc_html(despace_t('The DeSpace Promise', 'Cam kết từ DeSpace')); ?></h2><span><?php echo esc_html(despace_t('Thoughtful by nature', 'Chu đáo từ những điều nhỏ')); ?></span>
			</div>
			<div class="fv-promise__grid">
				<article class="fv-promise__item"><span class="fv-promise__icon" aria-hidden="true">✧</span>
					<h3><?php echo esc_html(despace_t('Complimentary delivery', 'Giao hàng tận nơi')); ?></h3>
					<p><?php echo esc_html(despace_t('Safe white-glove room placement', 'Lắp đặt & bài trí chu đáo')); ?></p>
				</article>
				<article class="fv-promise__item"><span class="fv-promise__icon" aria-hidden="true">◇</span>
					<h3><?php echo esc_html(despace_t('Crafted with care', 'Chế tác chuẩn mực')); ?></h3>
					<p><?php echo esc_html(despace_t('Made to be lived with', 'Đồng hành bền bỉ cùng tổ ấm')); ?></p>
				</article>
				<article class="fv-promise__item"><span class="fv-promise__icon" aria-hidden="true">⌂</span>
					<h3><?php echo esc_html(despace_t('Considered materials', 'Chất liệu được chọn lọc')); ?></h3>
					<p><?php echo esc_html(despace_t('Natural textures, honest finishes', 'Vân gỗ và bề mặt giàu cảm xúc')); ?></p>
				</article>
				<article class="fv-promise__item"><span class="fv-promise__icon" aria-hidden="true">♡</span>
					<h3><?php echo esc_html(despace_t('Here to help', 'Luôn sẵn sàng hỗ trợ')); ?></h3>
					<p><?php echo esc_html(despace_t('Guidance for choosing with care', 'Tư vấn để bạn chọn đúng điều mình cần')); ?></p>
				</article>
			</div>
		</section>

		<?php
		$verified_coupon = function_exists('despace_get_verified_coupon')
			? despace_get_verified_coupon($home_seasonal ? (string) ($home_seasonal['promo_code'] ?? '') : null)
			: null;
		$offer_code      = $verified_coupon ? $verified_coupon['code'] : '';
		$count_3d_live   = function_exists('despace_get_3d_product_ids') ? count(despace_get_3d_product_ids()) : 0;
		$count_ar_live   = function_exists('despace_get_ar_product_ids') ? count(despace_get_ar_product_ids()) : 0;
		$count_wa_live   = function_exists('despace_get_winter_atelier_product_ids') ? count(despace_get_winter_atelier_product_ids()) : 0;
		$offer_kicker    = $home_seasonal
			? despace_t('DeSpace — A Home for the Holidays · Winter Atelier 2026', 'DESPACE — TỔ ẤM MÙA LỄ HỘI · WINTER ATELIER 2026')
			: despace_t('A DeSpace welcome', 'ƯU ĐÃI TỪ DeSpace');
		$offer_heading   = $home_seasonal
			? despace_t('Warm spaces crafted for festive gatherings.', 'Tổ ấm nồng ấm cho mùa Giáng sinh an lành.')
			: despace_t('A more thoughtful home starts here.', 'Bắt đầu một không gian sống thật có gu.');
		$offer_sub       = $verified_coupon
			? sprintf(
				despace_t('Apply active code %1$s at checkout for %2$s on your furniture order.', 'Áp dụng mã đang hoạt động %1$s tại trang thanh toán để được %2$s cho đơn nội thất của bạn.'),
				$verified_coupon['code'],
				despace_is_vi() ? $verified_coupon['label_vi'] : $verified_coupon['label_en']
			)
			: despace_t('Explore handcrafted timber pieces with 360° 3D inspection and 1:1 AR room preview.', 'Khám phá nội thất gỗ tinh giản hỗ trợ xoay 3D 360° và đặt thử AR tỷ lệ 1:1.');
		$show_atelier_card = $home_seasonal && (! empty($home_seasonal['countdown_enabled']) || ! empty($home_seasonal['gift_box_enabled']));
		?>
		<?php if ($show_atelier_card) : ?>
		<section class="ds-holiday-atelier fv-wrap fv-reveal fv-reveal-fade" id="despace-holiday-atelier" aria-label="<?php echo esc_attr($offer_kicker); ?>">
			<div class="ds-holiday-card">
				<div class="ds-holiday-card__grid">
					<div>
						<div class="ds-holiday-astro-row">
							<picture class="ds-holiday-astro-pic">
								<source srcset="<?php echo esc_url($astro_webp); ?>" type="image/webp" />
								<img src="<?php echo esc_url($astro_jpg); ?>" width="56" height="56" alt="<?php echo esc_attr(despace_t('Astro — DeSpace Winter Atelier Companion', 'Astro — Linh vật Winter Atelier DeSpace')); ?>" loading="lazy" decoding="async" />
							</picture>
							<div>
								<span class="ds-holiday-kicker">❄ <?php echo esc_html($offer_kicker); ?></span>
								<span class="ds-holiday-astro-note"><?php echo esc_html(despace_t('Astro welcomes you home for the season', 'Astro cùng bạn chuẩn bị không gian đón lễ ấm áp')); ?></span>
							</div>
						</div>
						<h2 class="ds-holiday-title"><?php echo esc_html($offer_heading); ?></h2>
						<p class="ds-holiday-sub"><?php echo esc_html($offer_sub); ?></p>
						<?php if (! empty($home_seasonal['countdown_enabled'])) : ?>
						<div class="ds-holiday-countdown" id="dsHolidayCountdown" aria-label="<?php echo esc_attr(despace_t('Countdown to Christmas', 'Đếm ngược đến Giáng sinh')); ?>">
							<div class="ds-cd-unit"><span class="ds-cd-val" data-cd="days">--</span><span class="ds-cd-lbl"><?php echo esc_html(despace_t('Days', 'Ngày')); ?></span></div>
							<div class="ds-cd-unit"><span class="ds-cd-val" data-cd="hours">--</span><span class="ds-cd-lbl"><?php echo esc_html(despace_t('Hours', 'Giờ')); ?></span></div>
							<div class="ds-cd-unit"><span class="ds-cd-val" data-cd="mins">--</span><span class="ds-cd-lbl"><?php echo esc_html(despace_t('Mins', 'Phút')); ?></span></div>
							<div class="ds-cd-unit"><span class="ds-cd-val" data-cd="secs">--</span><span class="ds-cd-lbl"><?php echo esc_html(despace_t('Secs', 'Giây')); ?></span></div>
						</div>
						<?php endif; ?>
					</div>

					<?php if (! empty($home_seasonal['gift_box_enabled']) && '' !== $offer_code) : ?>
					<div class="ds-holiday-gift-box" id="dsHolidayGiftBox">
						<div class="ds-gift-sealed">
							<button type="button" class="ds-gift-seal-btn" id="dsHolidayUnwrapBtn">
								<span class="ds-wax-seal" aria-hidden="true">❄</span>
								<span class="ds-gift-seal-title"><?php echo esc_html(despace_t('Unwrap Holiday Privilege', 'Mở phong bao ưu đãi Noel')); ?></span>
								<span class="ds-gift-seal-hint"><?php echo esc_html(despace_t('Tap the brass seal to reveal your active store code ✦', 'Chạm con dấu đồng thau để mở mã ưu đãi đang áp dụng ✦')); ?></span>
							</button>
						</div>
						<div class="ds-gift-revealed">
							<span class="ds-holiday-kicker" style="justify-content:center;margin-bottom:4px;">✦ <?php echo esc_html(despace_t('Active Store Coupon', 'Mã Ưu Đãi Đang Áp Dụng')); ?></span>
							<div class="ds-gift-code-pill"><?php echo esc_html($offer_code); ?></div>
							<button type="button" class="ds-gift-copy-btn" id="dsHolidayCopyGiftBtn" data-code="<?php echo esc_attr($offer_code); ?>">
								<?php echo esc_html(sprintf(despace_t('Copy %s', 'Sao chép mã %s'), $offer_code)); ?> ↗
							</button>
						</div>
					</div>
					<?php elseif ('' !== $offer_code) : ?>
					<div class="ds-holiday-gift-box is-unwrapped">
						<div class="ds-gift-revealed" style="display:block;">
							<span class="ds-holiday-kicker" style="justify-content:center;margin-bottom:4px;">✦ <?php echo esc_html(despace_t('Active Store Coupon', 'Mã Ưu Đãi Đang Áp Dụng')); ?></span>
							<div class="ds-gift-code-pill"><?php echo esc_html($offer_code); ?></div>
							<button type="button" class="ds-gift-copy-btn f-copy-coupon" data-code="<?php echo esc_attr($offer_code); ?>">
								<?php echo esc_html(sprintf(despace_t('Copy %s', 'Sao chép %s'), $offer_code)); ?> ↗
							</button>
						</div>
					</div>
					<?php endif; ?>
				</div>

				<div class="ds-holiday-tiers">
					<a class="ds-holiday-tier-link" href="<?php echo esc_url($winter_url); ?>">
						<div>
							<small><?php echo esc_html(despace_t('Winter Atelier Collection', 'Bộ Sưu Tập Winter Atelier')); ?></small>
							<strong><?php echo esc_html(sprintf(despace_t('%d Curated Holiday Pieces', '%d Thiết Kế Tuyển Chọn Mùa Lễ'), $count_wa_live)); ?></strong>
						</div>
						<span class="ds-holiday-tier-arrow" aria-hidden="true">→</span>
					</a>
					<a class="ds-holiday-tier-link" href="<?php echo esc_url($shop_3d_url); ?>">
						<div>
							<small><?php echo esc_html(despace_t('360° Interactive 3D Studio', 'Không Gian 3D 360°')); ?></small>
							<strong><?php echo esc_html(sprintf(despace_t('Inspect %d Pieces in True 3D', 'Xoay 360° %d Mẫu Nội Thất Gỗ'), $count_3d_live)); ?></strong>
						</div>
						<span class="ds-holiday-tier-arrow" aria-hidden="true">→</span>
					</a>
					<a class="ds-holiday-tier-link" href="<?php echo esc_url($shop_ar_url); ?>">
						<div>
							<small><?php echo esc_html(despace_t('True-to-Scale 1:1 AR Ready', 'Đặt Thử AR Tỷ Lệ 1:1')); ?></small>
							<strong><?php echo esc_html(sprintf(despace_t('%d Designs with Mobile AR Assets', '%d Thiết Kế Hỗ Trợ AR Di Động'), $count_ar_live)); ?></strong>
						</div>
						<span class="ds-holiday-tier-arrow" aria-hidden="true">→</span>
					</a>
				</div>
			</div>
		</section>
		<?php elseif ('' !== $offer_code) : ?>
		<section class="fv-diwali-banner fv-wrap fv-reveal fv-reveal-fade" id="despace-welcome-offer" data-legacy-id="despace-welcome-offer" aria-label="<?php echo esc_attr($offer_kicker); ?>">
			<span class="fv-diwali-banner__lamp" aria-hidden="true"><?php echo $home_seasonal ? '❄' : '✧'; ?></span>
			<div class="fv-diwali-banner__copy">
				<p><?php echo esc_html($offer_kicker); ?></p>
				<h2><?php echo esc_html($offer_heading); ?></h2>
				<span><?php echo esc_html($offer_sub); ?></span>
			</div>
			<button class="fv-diwali-banner__button f-copy-coupon" type="button" data-code="<?php echo esc_attr($offer_code); ?>"><?php echo esc_html(sprintf(despace_t('Copy %s', 'Sao chép %s'), $offer_code)); ?> <span aria-hidden="true">↗</span></button>
		</section>
		<?php endif; ?>

		<section class="fv-section fv-wrap fv-home-product-section fv-reveal fv-reveal-up" aria-labelledby="fv-best-title">
			<div class="fv-section-heading">
				<div><span class="fv-eyebrow"><?php echo esc_html(despace_t('Well-loved pieces', 'Được yêu thích')); ?></span>
					<h2 id="fv-best-title"><?php echo esc_html(despace_t('Best sellers', 'Sản phẩm bán chạy')); ?></h2>
					<p><?php echo esc_html(despace_t('A few favourites that feel right at home.', 'Những thiết kế được nhiều khách hàng yêu mến.')); ?></p>
				</div><a class="fv-text-link" href="<?php echo esc_url($shop_url); ?>"><?php echo esc_html(despace_t('Shop all pieces', 'Xem tất cả sản phẩm')); ?> <span aria-hidden="true">→</span></a>
			</div>
			<?php echo do_shortcode('[best_selling_products limit="4" columns="4" class="f-products"]'); ?>
		</section>

		<?php if ($promo_categories) : ?>
			<section class="fv-section fv-wrap fv-home-promo-rail fv-reveal fv-reveal-up" aria-label="<?php echo esc_attr(despace_t('Explore the collection', 'Khám phá bộ sưu tập')); ?>">
				<div class="fv-promo-rail">
					<?php foreach ($promo_categories as $index => $category) : ?>
						<a href="<?php echo esc_url(despace_url(get_term_link($category))); ?>" aria-label="<?php echo esc_attr(sprintf(despace_t('Explore %s', 'Khám phá %s'), despace_term_label($category->name, 'product_cat'))); ?>">
							<img src="<?php echo esc_url($category_image_url($category)); ?>" alt="" loading="lazy" />
							<span class="fv-promo-caption"><small><?php echo esc_html(despace_t('Explore the collection', 'Khám phá bộ sưu tập')); ?></small><strong><?php echo esc_html(despace_term_label($category->name, 'product_cat')); ?></strong></span>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ($home_categories) : ?>
			<section class="fv-section fv-wrap fv-home-collections fv-reveal fv-reveal-up" aria-labelledby="fv-collections-title">
				<div class="fv-section-heading fv-section-heading--stacked">
					<div><span class="fv-eyebrow"><?php echo esc_html(despace_t('Find your room', 'Chọn theo không gian')); ?></span>
						<h2 id="fv-collections-title"><?php echo esc_html(despace_t('A considered home, room by room.', 'Từng góc nhà, đều đáng được chăm chút.')); ?></h2>
						<p><?php echo esc_html(despace_t('Start with the room you return to most.', 'Bắt đầu từ không gian bạn yêu thích nhất.')); ?></p>
					</div>
				</div>
				<div class="fv-room-rail">
					<?php foreach ($home_categories as $category) : ?>
						<?php
						$room_recommendations = wc_get_products(array(
							'status'   => 'publish',
							'limit'    => 3,
							'orderby'  => 'popularity',
							'order'    => 'DESC',
							'category' => array($category->slug),
						));
						$recommendation_id = 'fv-room-recommendations-' . absint($category->term_id);
						?>
						<article class="fv-room-card" data-room-card>
							<a class="fv-room-tile" href="<?php echo esc_url(despace_url(get_term_link($category))); ?>">
								<img src="<?php echo esc_url($category_image_url($category)); ?>" alt="" loading="lazy" />
								<span class="fv-room-tile__scrim" aria-hidden="true"></span>
								<span class="fv-room-tile__copy"><strong><?php echo esc_html(despace_term_label($category->name, 'product_cat')); ?></strong><span><?php echo esc_html(sprintf(despace_t('%d pieces', '%d sản phẩm'), (int) $category->count)); ?> <span aria-hidden="true">↗</span></span></span>
							</a>
							<?php if ($room_recommendations) : ?>
								<button class="fv-room-card__trigger" type="button" data-room-recommend-trigger aria-expanded="false" aria-controls="<?php echo esc_attr($recommendation_id); ?>" aria-label="<?php echo esc_attr(sprintf(despace_t('Show popular %s', 'Xem sản phẩm nổi bật: %s'), despace_term_label($category->name, 'product_cat'))); ?>">
									<span aria-hidden="true">✦</span><?php echo esc_html(despace_t('Popular', 'Nổi bật')); ?>
								</button>
								<div class="fv-room-card__recommendations" id="<?php echo esc_attr($recommendation_id); ?>" aria-label="<?php echo esc_attr(sprintf(despace_t('Popular in %s', 'Sản phẩm nổi bật trong %s'), despace_term_label($category->name, 'product_cat'))); ?>" aria-hidden="true">
									<div class="fv-room-card__recommend-heading"><span><?php echo esc_html(despace_t('Popular in this collection', 'Được yêu thích trong danh mục')); ?></span><a href="<?php echo esc_url(despace_url(get_term_link($category))); ?>"><?php echo esc_html(despace_t('View all', 'Xem tất cả')); ?> <span aria-hidden="true">↗</span></a></div>
									<?php foreach ($room_recommendations as $room_product) : ?>
										<a class="fv-room-card__product" href="<?php echo esc_url(despace_url(get_permalink($room_product->get_id()))); ?>">
											<span class="fv-room-card__product-image"><?php echo wp_kses_post('<img src="' . esc_url( despace_get_verified_image_url( (int) $room_product->get_image_id(), array( 'woocommerce_single', 'large', 'full' ) ) ) . '" alt="" loading="lazy" />'); ?></span>
											<span class="fv-room-card__product-copy"><strong><?php echo esc_html($room_product->get_name()); ?></strong><span><?php echo wp_kses_post($room_product->get_price_html()); ?></span></span>
											<span class="fv-room-card__product-arrow" aria-hidden="true">↗</span>
										</a>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<section class="fv-section fv-wrap fv-lookbook fv-reveal fv-reveal-up" aria-labelledby="fv-look-title" data-fv-lookbook>
			<div class="fv-lookbook__header">
				<div><span class="fv-eyebrow"><?php echo esc_html(despace_t('Shop the look', 'Chọn theo không gian')); ?></span>
					<h2 id="fv-look-title"><?php echo esc_html(despace_t('Every piece, considered together.', 'Từng món đồ, hài hòa trong cùng không gian.')); ?></h2>
					<p><?php echo esc_html(despace_t('Choose a room to explore products from the current collection.', 'Chọn một không gian để khám phá sản phẩm trong bộ sưu tập hiện tại.')); ?></p>
				</div>
				<div class="fv-lookbook__controls">
					<div class="fv-look-tabs" role="tablist" aria-label="<?php echo esc_attr(despace_t('Choose a room', 'Chọn không gian')); ?>">
						<?php foreach ($room_sets as $index => $room_set) : ?>
							<button id="fv-look-tab-<?php echo esc_attr($room_set['key']); ?>" role="tab" type="button" data-fv-look-tab aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>" aria-controls="fv-look-panel-<?php echo esc_attr($room_set['key']); ?>" tabindex="<?php echo 0 === $index ? '0' : '-1'; ?>"><?php echo esc_html(despace_t($room_set['label'][0], $room_set['label'][1])); ?></button>
						<?php endforeach; ?>
					</div>
					<div class="fv-lookbook__arrows" aria-label="<?php echo esc_attr(despace_t('Browse rooms', 'Duyệt không gian')); ?>">
						<button type="button" data-fv-look-step="-1" aria-label="<?php echo esc_attr(despace_t('Previous room', 'Không gian trước')); ?>">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
						</button>
						<button type="button" data-fv-look-step="1" aria-label="<?php echo esc_attr(despace_t('Next room', 'Không gian tiếp theo')); ?>">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
						</button>
					</div>
				</div>
			</div>
			<?php
			foreach ($room_sets as $room_index => $room_set) :
				$room_term = $home_category_by_slug[$room_set['cover']] ?? null;
				$room_link = $room_term ? despace_url(get_term_link($room_term)) : $shop_url;
				$panel_products = array_slice($room_set['products'], 0, 4);
			?>
				<div class="fv-lookbook__panel" id="fv-look-panel-<?php echo esc_attr($room_set['key']); ?>" role="tabpanel" aria-labelledby="fv-look-tab-<?php echo esc_attr($room_set['key']); ?>" data-fv-look-panel <?php echo 0 === $room_index ? '' : 'hidden'; ?> tabindex="0">
					<div class="fv-look-stage fv-look-mosaic">
						<?php foreach ($panel_products as $product_index => $room_product) :
							$num_label = str_pad((string) ($product_index + 1), 2, '0', STR_PAD_LEFT);
							$tile_sizes = array('large', 'full', 'woocommerce_single');
							$tile_img = $room_product->get_image_id() ? despace_get_verified_image_url((int) $room_product->get_image_id(), $tile_sizes) : $room_set['image'];
							$product_permalink = despace_url(get_permalink($room_product->get_id()));
							$short_title = $room_product->get_name();
							$short_title_parts = explode(' - ', $short_title, 2);
							$tile_caption = $short_title_parts[0];
						?>
							<a class="fv-look-tile fv-look-tile--<?php echo esc_attr((string) ($product_index + 1)); ?>"
								href="<?php echo esc_url($product_permalink); ?>"
								data-fv-look-index="<?php echo esc_attr((string) $product_index); ?>"
								aria-label="<?php echo esc_attr($num_label . ' · ' . $room_product->get_name()); ?>">
								<img src="<?php echo esc_url($tile_img); ?>" alt="<?php echo esc_attr($room_product->get_name()); ?>" loading="lazy" decoding="async" />
								<span class="fv-look-tile__scrim" aria-hidden="true"></span>
								<span class="fv-look-tile__pin" aria-hidden="true">
									<span class="fv-look-tile__num"><?php echo esc_html($num_label); ?></span>
									<span class="fv-look-tile__cap"><?php echo esc_html($tile_caption); ?></span>
								</span>
							</a>
						<?php endforeach; ?>
					</div>
					<div class="fv-lookbook__detail">
						<div class="fv-lookbook__detail-head">
							<span class="fv-lookbook__room-name"><?php echo esc_html(despace_t($room_set['label'][0], $room_set['label'][1])); ?></span>
							<span class="fv-lookbook__room-count"><?php echo esc_html(sprintf(despace_t('%d curated pieces', '%d thiết kế hài hòa'), count($panel_products))); ?></span>
						</div>
						<div class="fv-lookbook__items">
							<?php foreach ($panel_products as $product_index => $room_product) :
								$num_label = str_pad((string) ($product_index + 1), 2, '0', STR_PAD_LEFT);
								$card_img = $room_product->get_image_id() ? despace_get_verified_image_url((int) $room_product->get_image_id(), array('woocommerce_single', 'large', 'full')) : $room_set['image'];
							?>
								<a class="fv-look-item"
									href="<?php echo esc_url(despace_url(get_permalink($room_product->get_id()))); ?>"
									data-fv-look-index="<?php echo esc_attr((string) $product_index); ?>">
									<span class="fv-look-item__thumb">
										<img src="<?php echo esc_url($card_img); ?>" alt="" loading="lazy" decoding="async" />
										<span class="fv-look-item__num" aria-hidden="true"><?php echo esc_html($num_label); ?></span>
									</span>
									<span class="fv-look-item__meta">
										<strong><?php echo esc_html($room_product->get_name()); ?></strong>
										<small><?php echo wp_kses_post($room_product->get_price_html()); ?></small>
									</span>
									<span class="fv-look-item__arrow" aria-hidden="true">↗</span>
								</a>
							<?php endforeach; ?>
						</div>
						<div class="fv-lookbook__total">
							<span><?php echo esc_html(despace_t('Explore full collection', 'Khám phá trọn bộ sưu tập')); ?></span>
							<a class="fv-text-link" href="<?php echo esc_url($room_link); ?>"><?php echo esc_html(despace_t('See all', 'Xem tất cả')); ?> <span aria-hidden="true">→</span></a>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</section>

		<section class="fv-section fv-wrap fv-home-new" aria-labelledby="fv-new-title">
			<div class="fv-section-heading">
				<div><span class="fv-eyebrow"><?php echo esc_html(despace_t('Just arrived', 'Vừa lên kệ')); ?></span>
					<h2 id="fv-new-title"><?php echo wp_kses_post(despace_t('Fresh from the <em>workshop.</em>', 'Thiết kế mới từ <em>xưởng chế tác.</em>')); ?></h2>
					<p><?php echo esc_html(despace_t('Discover the latest additions to the collection.', 'Khám phá những thiết kế mới nhất trong bộ sưu tập.')); ?></p>
				</div><a class="fv-text-link" href="<?php echo esc_url($shop_url); ?>"><?php echo esc_html(despace_t('Discover what is new', 'Khám phá sản phẩm mới')); ?> <span aria-hidden="true">→</span></a>
			</div>
			<?php echo do_shortcode('[recent_products limit="4" columns="4" class="f-products"]'); ?>
		</section>

		<!-- THE DeSpace EDIT Bento Grid Section -->
		<?php
		$bento_room_url = static function ($slug) use ($home_category_by_slug, $shop_url) {
			if (isset($home_category_by_slug[$slug])) {
				return despace_url(get_term_link($home_category_by_slug[$slug]));
			}
			return $shop_url;
		};
		?>
		<section class="fv-bento-section fv-wrap fv-reveal fv-reveal-up" id="the-despace-edit" aria-labelledby="fv-bento-title">
			<div class="fv-bento-header">
				<!-- Left Column: Eyebrow + Title + Subtitle -->
				<div class="fv-bento-header__left">
					<div class="fv-bento-eyebrow-wrap">
						<span class="fv-bento-eyebrow"><?php echo esc_html(despace_t('THE DeSpace EDIT', 'THE DeSpace EDIT')); ?></span>
						<span class="fv-bento-eyebrow-line" aria-hidden="true"></span>
					</div>
					<h2 id="fv-bento-title" class="fv-bento-title"><?php echo wp_kses_post(despace_t("Curated choices that shape<br>a home with character.", "Những lựa chọn tạo nên<br>một ngôi nhà có gu.")); ?></h2>
					<p class="fv-bento-desc"><?php echo wp_kses_post(despace_t("Explore curated furniture spaces,<br>designed to inspire calm, refined modern living.", "Khám phá các bộ sưu tập được tuyển chọn,<br>truyền cảm hứng cho không gian sống hiện đại và tinh tế hơn.")); ?></p>
				</div>

				<!-- Middle Column: 4 commitments with thin SVG icons in #7A6855 and 3 dividers #DFD8CE -->
				<div class="fv-bento-header__middle">
					<div class="fv-bento-commitments">
						<!-- Item 1: Diamond -->
						<div class="fv-bento-commit-item">
							<div class="fv-bento-commit-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24" fill="none" stroke="#7A6855" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
									<path d="M6 3h12l4 7-10 11L2 10l4-7z" />
									<path d="M2 10h20" />
									<path d="M12 21L8 10l4-7 4 7-4 11z" />
								</svg>
							</div>
							<div class="fv-bento-commit-text">
								<span><?php echo esc_html(despace_t('Curated', 'Thiết kế')); ?></span>
								<span><?php echo esc_html(despace_t('design', 'tuyển chọn')); ?></span>
							</div>
						</div>

						<span class="fv-bento-commit-divider" aria-hidden="true"></span>

						<!-- Item 2: House -->
						<div class="fv-bento-commit-item">
							<div class="fv-bento-commit-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24" fill="none" stroke="#7A6855" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
									<path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9.5z" />
								</svg>
							</div>
							<div class="fv-bento-commit-text">
								<span><?php echo esc_html(despace_t('Fits every', 'Phù hợp')); ?></span>
								<span><?php echo esc_html(despace_t('living space', 'mọi không gian')); ?></span>
							</div>
						</div>

						<span class="fv-bento-commit-divider" aria-hidden="true"></span>

						<!-- Item 3: Leaf -->
						<div class="fv-bento-commit-item">
							<div class="fv-bento-commit-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24" fill="none" stroke="#7A6855" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
									<path d="M11 20A7 7 0 0 1 4 13C4 7 11 3 20 3c0 9-4 16-11 16z" />
									<path d="M4 13c7 0 13-3 16-10" />
									<path d="M2 22l7-7" />
								</svg>
							</div>
							<div class="fv-bento-commit-text">
								<span><?php echo esc_html(despace_t('Lasting', 'Vật liệu')); ?></span>
								<span><?php echo esc_html(despace_t('materials', 'bền vững')); ?></span>
							</div>
						</div>

						<span class="fv-bento-commit-divider" aria-hidden="true"></span>

						<!-- Item 4: Heart -->
						<div class="fv-bento-commit-item">
							<div class="fv-bento-commit-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24" fill="none" stroke="#7A6855" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
									<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
								</svg>
							</div>
							<div class="fv-bento-commit-text">
								<span><?php echo esc_html(despace_t('Elevated', 'Nâng tầm')); ?></span>
								<span><?php echo esc_html(despace_t('living', 'cuộc sống')); ?></span>
							</div>
						</div>
					</div>
				</div>

				<!-- Right Column: Handwriting Cursive Signature with curved underline -->
				<div class="fv-bento-header__right">
					<div class="fv-bento-signature">
						<span class="fv-bento-sig-line">Good design</span>
						<span class="fv-bento-sig-line">Better living</span>
						<svg class="fv-bento-sig-underline" viewBox="0 0 118 14" fill="none" stroke="#9C8974" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">
							<path d="M2 11c30-8 62-10 114 1" />
						</svg>
					</div>
				</div>
			</div>

			<!-- Bento Grid: 6 cards -->
			<div class="fv-bento-grid">
				<!-- Upper Block: Left 7 cols (Card 1), Right 5 cols (Card 2 + Card 3 stacked) -->
				<div class="fv-bento-row fv-bento-row--upper">
					<!-- Card 1 - Phòng Khách (7 cols, 520px) -->
					<?php
					$living_bento_slides = array(
						array(
							'image' => get_stylesheet_directory_uri() . '/assets/images/bento/bento-living.jpg',
							'tag'   => despace_t('ROOM', 'PHÒNG'),
							'title' => despace_t('Living', 'Khách'),
							'sub1'  => despace_t('Entryway Storage · Sideboards', 'Tủ giày thông minh · Tủ trang trí'),
							'sub2'  => despace_t('Living Room Cabinets · Accent Storage', 'Kệ trưng bày · Nội thất phòng khách'),
							'href'  => $bento_room_url('shoe-racks-storage'),
						),
						array(
							'image' => get_stylesheet_directory_uri() . '/assets/images/room-entryway.jpg',
							'tag'   => despace_t('SPACE', 'KHÔNG GIAN'),
							'title' => despace_t('Entryway', 'Sảnh Đón'),
							'sub1'  => despace_t('Modular Shoe Cabinets · Consoles', 'Tủ giày module · Kệ cửa vào'),
							'sub2'  => despace_t('Warm Oak & Minimalist Organization', 'Gỗ sồi ấm áp · Sắp đặt gọn gàng'),
							'href'  => $bento_room_url('shoe-racks-storage'),
						),
						array(
							'image' => get_stylesheet_directory_uri() . '/assets/images/room-bedroom.jpg',
							'tag'   => despace_t('ROOM', 'PHÒNG'),
							'title' => despace_t('Bedroom', 'Ngủ'),
							'sub1'  => despace_t('Wardrobes · Chest of Drawers', 'Tủ quần áo · Tủ ngăn kéo'),
							'sub2'  => despace_t('Calm, Clutter-Free Sanctuary', 'Không gian nghỉ ngơi tinh giản'),
							'href'  => $bento_room_url('wardrobes'),
						),
						array(
							'image' => get_stylesheet_directory_uri() . '/assets/images/room-office.jpg',
							'tag'   => despace_t('SPACE', 'KHÔNG GIAN'),
							'title' => despace_t('Study', 'Làm Việc'),
							'sub1'  => despace_t('Glass-Door Bookshelves · Shelving', 'Tủ sách cánh kính · Kệ trưng bày'),
							'sub2'  => despace_t('Focused Architectural Workspace', 'Góc đọc sách & làm việc tập trung'),
							'href'  => $bento_room_url('bookshelves'),
						),
					);
					?>
					<article class="fv-bento-card fv-bento-card--living"
						role="region"
						aria-roledescription="carousel"
						aria-label="<?php echo esc_attr(despace_t('Featured room spaces', 'Không gian phòng nổi bật')); ?>"
						data-bento-slides="<?php echo esc_attr(wp_json_encode($living_bento_slides)); ?>"
						style="--bento-bg: url('<?php echo esc_url($living_bento_slides[0]['image']); ?>');">
						<div class="fv-bento-card__bg" aria-hidden="true"></div>
						<div class="fv-bento-card__scrim" aria-hidden="true"></div>
						<div class="fv-bento-card__content">
							<span class="fv-bento-card__tag"><?php echo esc_html($living_bento_slides[0]['tag']); ?></span>
							<h3 class="fv-bento-card__title"><?php echo esc_html($living_bento_slides[0]['title']); ?></h3>
							<span class="fv-bento-card__rule" aria-hidden="true"></span>
							<div class="fv-bento-card__subcats">
								<span><?php echo esc_html($living_bento_slides[0]['sub1']); ?></span>
								<span><?php echo esc_html($living_bento_slides[0]['sub2']); ?></span>
							</div>
							<a class="fv-bento-pill-btn" href="<?php echo esc_url($living_bento_slides[0]['href']); ?>">
								<?php echo esc_html(despace_t('Explore now', 'Khám phá ngay')); ?> <span class="fv-btn-arrow" aria-hidden="true">→</span>
							</a>
						</div>
						<div class="fv-bento-card__footer">
							<div class="fv-bento-card__progress">
								<span class="fv-bento-card__counter" aria-live="polite">01 / 04</span>
								<div class="fv-bento-progress-bars" aria-hidden="true">
									<span class="active"></span>
									<span></span>
									<span></span>
									<span></span>
								</div>
							</div>
							<div class="fv-bento-card__nav" aria-label="<?php echo esc_attr(despace_t('Slide navigation', 'Điều hướng ảnh')); ?>">
								<button type="button" class="fv-bento-nav-btn" aria-label="Previous">&lt;</button>
								<button type="button" class="fv-bento-nav-btn" aria-label="Next">&gt;</button>
							</div>
						</div>
					</article>

					<!-- Right Stack: Card 2 (Ăn) & Card 3 (Ngủ) (5 cols, each 250px) -->
					<div class="fv-bento-col-stack">
						<!-- Card 2 - Phòng Ăn -->
						<article class="fv-bento-card fv-bento-card--dining" style="--bento-bg: url('<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/images/bento/bento-dining.jpg'); ?>');">
							<div class="fv-bento-card__bg" aria-hidden="true"></div>
							<div class="fv-bento-card__scrim" aria-hidden="true"></div>
							<div class="fv-bento-card__content">
								<span class="fv-bento-card__tag"><?php echo esc_html(despace_t('ROOM', 'PHÒNG')); ?></span>
								<h3 class="fv-bento-card__title"><?php echo esc_html(despace_t('Dining & Kitchen', 'Ăn & Bếp')); ?></h3>
								<div class="fv-bento-card__subcats">
									<span><?php echo esc_html(despace_t('Kitchen Cabinets · Pantry Storage', 'Tủ bếp đa năng · Kệ đồ bếp')); ?></span>
									<span><?php echo esc_html(despace_t('Sideboards · Dining Organization', 'Tủ lưu trữ · Sắp đặt phòng ăn')); ?></span>
								</div>
								<a class="fv-bento-pill-btn" href="<?php echo esc_url($bento_room_url('kitchen-cabinets')); ?>">
									<?php echo esc_html(despace_t('Explore now', 'Khám phá ngay')); ?> <span class="fv-btn-arrow" aria-hidden="true">→</span>
								</a>
							</div>
						</article>

						<!-- Card 3 - Phòng Ngủ -->
						<article class="fv-bento-card fv-bento-card--bedroom" style="--bento-bg: url('<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/images/bento/bento-bedroom.jpg'); ?>');">
							<div class="fv-bento-card__bg" aria-hidden="true"></div>
							<div class="fv-bento-card__scrim" aria-hidden="true"></div>
							<div class="fv-bento-card__content">
								<span class="fv-bento-card__tag"><?php echo esc_html(despace_t('ROOM', 'PHÒNG')); ?></span>
								<h3 class="fv-bento-card__title"><?php echo esc_html(despace_t('Bedroom', 'Ngủ')); ?></h3>
								<div class="fv-bento-card__subcats">
									<span><?php echo esc_html(despace_t('Wardrobes · Chest of Drawers', 'Tủ quần áo · Tủ ngăn kéo')); ?></span>
									<span><?php echo esc_html(despace_t('Modular Bedroom Storage', 'Lưu trữ phòng ngủ hiện đại')); ?></span>
								</div>
								<a class="fv-bento-pill-btn" href="<?php echo esc_url($bento_room_url('wardrobes')); ?>">
									<?php echo esc_html(despace_t('Explore now', 'Khám phá ngay')); ?> <span class="fv-btn-arrow" aria-hidden="true">→</span>
								</a>
							</div>
						</article>
					</div>
				</div>

				<!-- Lower Block: 3 equal cols (Card 4, Card 5, Card 6) (4 cols each, height 260px) -->
				<div class="fv-bento-row fv-bento-row--lower">
					<!-- Card 4 - Góc Làm việc -->
					<article class="fv-bento-card fv-bento-card--workspace" style="--bento-bg: url('<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/images/bento/bento-workspace.jpg'); ?>');">
						<div class="fv-bento-card__bg" aria-hidden="true"></div>
						<div class="fv-bento-card__scrim" aria-hidden="true"></div>
						<div class="fv-bento-card__content">
							<h3 class="fv-bento-card__title fv-bento-card__title--split">
								<span><?php echo esc_html(despace_t('Home', 'Góc')); ?></span>
								<span><?php echo esc_html(despace_t('Study', 'Làm việc')); ?></span>
							</h3>
							<div class="fv-bento-card__subcats">
								<span><?php echo esc_html(despace_t('Bookshelves · Display Shelving', 'Kệ sách · Tủ trưng bày')); ?></span>
								<span><?php echo esc_html(despace_t('Study Storage · Organization', 'Tủ lưu trữ · Không gian đọc')); ?></span>
							</div>
							<a class="fv-bento-pill-btn" href="<?php echo esc_url($bento_room_url('bookshelves')); ?>">
								<?php echo esc_html(despace_t('Explore now', 'Khám phá ngay')); ?> <span class="fv-btn-arrow" aria-hidden="true">→</span>
							</a>
						</div>
					</article>

					<!-- Card 5 - Tủ Ngăn Kéo & Sideboard -->
					<article class="fv-bento-card fv-bento-card--lighting" style="--bento-bg: url('<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/images/bento/bento-lighting.jpg'); ?>');">
						<div class="fv-bento-card__bg" aria-hidden="true"></div>
						<div class="fv-bento-card__scrim" aria-hidden="true"></div>
						<div class="fv-bento-card__content">
							<h3 class="fv-bento-card__title fv-bento-card__title--split">
								<span><?php echo esc_html(despace_t('Calm', 'Góc')); ?></span>
								<span><?php echo esc_html(despace_t('Storage', 'Lưu trữ')); ?></span>
							</h3>
							<div class="fv-bento-card__subcats">
								<span><?php echo esc_html(despace_t('Chest of Drawers · Sideboards', 'Tủ ngăn kéo · Tủ console')); ?></span>
								<span><?php echo esc_html(despace_t('Compact Accent Cabinets', 'Tủ phụ tinh gọn cho mọi góc')); ?></span>
							</div>
							<a class="fv-bento-pill-btn" href="<?php echo esc_url($bento_room_url('chest-of-drawers-sideboards')); ?>">
								<?php echo esc_html(despace_t('Explore now', 'Khám phá ngay')); ?> <span class="fv-btn-arrow" aria-hidden="true">→</span>
							</a>
						</div>
					</article>

					<!-- Card 6 - Trải Nghiệm 3D/AR -->
					<article class="fv-bento-card fv-bento-card--decor" style="--bento-bg: url('<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/images/bento/bento-decor.jpg'); ?>');">
						<div class="fv-bento-card__bg" aria-hidden="true"></div>
						<div class="fv-bento-card__scrim" aria-hidden="true"></div>
						<div class="fv-bento-card__content">
							<h3 class="fv-bento-card__title fv-bento-card__title--split">
								<span><?php echo esc_html(despace_t('3D & AR', 'Không gian')); ?></span>
								<span><?php echo esc_html(despace_t('Ready', '3D / AR')); ?></span>
							</h3>
							<div class="fv-bento-card__subcats">
								<span><?php echo esc_html(despace_t('Interactive 3D Models', 'Xem trước mô hình 3D thực tế')); ?></span>
								<span><?php echo esc_html(despace_t('Try Furniture in Your Room', 'Đặt thử nội thất vào phòng bạn')); ?></span>
							</div>
							<a class="fv-bento-pill-btn" href="<?php echo esc_url(add_query_arg('has_3d', 'yes', $shop_url)); ?>">
								<?php echo esc_html(despace_t('Explore 3D/AR', 'Khám phá 3D/AR')); ?> <span class="fv-btn-arrow" aria-hidden="true">→</span>
							</a>
						</div>
					</article>
				</div>
			</div>
		</section>

		<section class="fv-trust-section fv-wrap fv-reveal fv-reveal-up" aria-labelledby="fv-trust-title">
			<div class="fv-packing-photo">
				<img src="<?php echo esc_url($hero_url); ?>" alt="<?php echo esc_attr(despace_t('Warm and natural DeSpace living room', 'Không gian phòng khách DeSpace ấm áp, gần gũi thiên nhiên')); ?>" loading="lazy" />
				<span class="fv-packing-photo__caption"><span aria-hidden="true">✧</span><?php echo esc_html(despace_t('Thoughtful details for everyday living', 'Chăm chút cho nhịp sống mỗi ngày')); ?></span>
			</div>
			<div class="fv-trust-copy"><span class="fv-eyebrow"><?php echo esc_html(despace_t('Here to help', 'DeSpace đồng hành cùng bạn')); ?></span>
				<h2 id="fv-trust-title"><?php echo esc_html(despace_t('A little more clarity, before you choose.', 'Thêm thông tin rõ ràng trước khi bạn chọn.')); ?></h2>
				<p><?php echo esc_html(despace_t('Find product details, order information and a direct way to reach our team.', 'Xem thông tin sản phẩm, đơn hàng và cách liên hệ trực tiếp với đội ngũ DeSpace.')); ?></p>
			</div>
			<div class="fv-faq" aria-labelledby="fv-faq-title">
				<h3 id="fv-faq-title"><?php echo esc_html(despace_t('Frequently asked', 'Câu hỏi thường gặp')); ?></h3>
				<?php
				$home_faq = array(
					array('How do I choose the right piece?', 'Làm sao để chọn sản phẩm phù hợp?', 'Open a product page to review its photos, description and available details. If you need help deciding, our team can help.', 'Mở trang sản phẩm để xem ảnh, mô tả và các thông tin hiện có. Nếu cần tư vấn trước khi chọn, đội ngũ DeSpace sẵn sàng hỗ trợ.', 'Browse the collection', 'Khám phá bộ sưu tập', $shop_url),
					array('Where can I find delivery information?', 'Xem thông tin giao hàng ở đâu?', 'Delivery options and details are shown during checkout. You can also contact us with your location and the product you are considering.', 'Các lựa chọn và thông tin giao hàng sẽ hiển thị trong quá trình thanh toán. Bạn cũng có thể liên hệ và cho chúng tôi biết khu vực cùng sản phẩm đang quan tâm.', 'Contact our team', 'Liên hệ đội ngũ DeSpace', $contact_url),
					array('How can I ask about an order?', 'Tôi có thể hỏi về đơn hàng bằng cách nào?', 'Send us your order number through the contact page and our team will help you find the right information.', 'Gửi mã đơn hàng qua trang liên hệ, đội ngũ DeSpace sẽ hỗ trợ bạn tra cứu thông tin phù hợp.', 'Get in touch', 'Gửi lời nhắn', $contact_url),
					array('Can I check payment and return terms first?', 'Tôi có thể xem điều khoản thanh toán và đổi trả trước không?', 'Please review the current information on the relevant store pages or contact us before placing your order.', 'Vui lòng xem thông tin hiện hành trên các trang chính sách của cửa hàng hoặc liên hệ với chúng tôi trước khi đặt hàng.', 'Read store information', 'Xem thông tin cửa hàng', despace_url('/chinh-sach-giao-hang/')),
				);
				foreach ($home_faq as $faq_index => $faq) :
					$question_id = 'fv-faq-question-' . $faq_index;
					$answer_id = 'fv-faq-answer-' . $faq_index;
				?>
					<div class="fv-faq__item">
						<h4><button id="<?php echo esc_attr($question_id); ?>" type="button" data-fv-faq-trigger aria-expanded="<?php echo 0 === $faq_index ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr($answer_id); ?>"><span class="fv-faq__icon" aria-hidden="true"><?php echo 0 === $faq_index ? '◇' : '✧'; ?></span><span><?php echo esc_html(despace_t($faq[0], $faq[1])); ?></span><span class="fv-faq__toggle" aria-hidden="true"><?php echo 0 === $faq_index ? '−' : '+'; ?></span></button></h4>
						<div class="fv-faq__answer" id="<?php echo esc_attr($answer_id); ?>" role="region" aria-labelledby="<?php echo esc_attr($question_id); ?>" <?php echo 0 === $faq_index ? '' : 'hidden'; ?>>
							<p><?php echo esc_html(despace_t($faq[2], $faq[3])); ?></p><a href="<?php echo esc_url($faq[6]); ?>"><?php echo esc_html(despace_t($faq[4], $faq[5])); ?> <span aria-hidden="true">→</span></a>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</section>

		<?php
		$latest_posts = new WP_Query(array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 3,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		));
		if ($latest_posts->have_posts()) :
		?>
			<section class="fv-section fv-wrap fv-home-journal fv-reveal fv-reveal-up" aria-labelledby="fv-journal-title">
				<div class="fv-section-heading">
					<div><span class="fv-eyebrow"><?php echo esc_html(despace_t('Ideas & inspiration', 'Ý tưởng và cảm hứng')); ?></span>
						<h2 id="fv-journal-title"><?php echo esc_html(despace_t('A thoughtful life at home.', 'Cảm hứng cho cuộc sống tại nhà.')); ?></h2>
						<p><?php echo esc_html(despace_t('Stories, practical guides and inspiration from our journal.', 'Câu chuyện, hướng dẫn hữu ích và ý tưởng từ tạp chí DeSpace.')); ?></p>
					</div><a class="fv-text-link" href="<?php echo esc_url(despace_url(get_permalink(get_option('page_for_posts')) ?: home_url('/blog/'))); ?>"><?php echo esc_html(despace_t('Read the journal', 'Đọc tạp chí')); ?> <span aria-hidden="true">→</span></a>
				</div>
				<div class="fv-home-journal-grid fv-stagger">
					<?php while ($latest_posts->have_posts()) : $latest_posts->the_post();
						$post_link = despace_url(get_permalink()); ?>
						<article class="fv-home-article">
							<a class="fv-home-article__image" href="<?php echo esc_url($post_link); ?>" aria-label="<?php echo esc_attr(get_the_title()); ?>"><?php if (has_post_thumbnail()) {
																												the_post_thumbnail('large', array('loading' => 'lazy'));
																											} else { ?><img src="<?php echo esc_url($hero_url); ?>" alt="" loading="lazy" /><?php } ?></a>
							<div class="fv-home-article__meta"><span><?php echo esc_html(get_the_date()); ?></span><?php $article_categories = get_the_category();
																														if ($article_categories) : ?><span><?php echo esc_html(despace_term_label($article_categories[0]->name, 'category')); ?></span><?php endif; ?></div>
							<h3><a href="<?php echo esc_url($post_link); ?>"><?php the_title(); ?></a></h3>
							<p><?php echo esc_html(despace_post_excerpt(get_the_ID(), 22)); ?></p>
							<a class="fv-home-article__link" href="<?php echo esc_url($post_link); ?>"><?php echo esc_html(despace_t('Read the story', 'Đọc bài viết')); ?> <span aria-hidden="true">→</span></a>
						</article>
					<?php endwhile;
					wp_reset_postdata(); ?>
				</div>
			</section>
		<?php endif; ?>

		<?php
		$home_reviews = get_comments(array(
			'status'    => 'approve',
			'type'      => 'review',
			'post_type' => 'product',
			'number'    => 6,
			'orderby'   => 'comment_date_gmt',
			'order'     => 'DESC',
		));
		if ($home_reviews) :
		?>
			<section class="fv-section fv-wrap fv-home-reviews fv-reveal fv-reveal-up" aria-labelledby="fv-reviews-title">
				<div class="fv-section-heading">
					<div><span class="fv-eyebrow"><?php echo esc_html(despace_t('Kind words', 'Lời thương mến')); ?></span>
						<h2 id="fv-reviews-title"><?php echo esc_html(despace_t('Chosen for the moments that matter.', 'Được chọn cho những khoảnh khắc đáng nhớ.')); ?></h2>
						<p><?php echo esc_html(despace_t('Notes shared by customers about the pieces they brought home.', 'Chia sẻ của khách hàng về những món đồ đã chọn cho ngôi nhà.')); ?></p>
					</div>
				</div>
				<div class="fv-review-rail fv-stagger">
					<?php foreach ($home_reviews as $review) :
						$product = wc_get_product($review->comment_post_ID);
						$rating  = (int) get_comment_meta($review->comment_ID, 'rating', true);
					?>
						<article class="fv-review-card">
							<div class="fv-review-card__top"><span class="fv-stars" aria-label="<?php echo esc_attr(sprintf(despace_t('%d out of 5 stars', '%d trên 5 sao'), $rating)); ?>"><?php echo esc_html(str_repeat('★', max(0, min(5, $rating))) . str_repeat('☆', max(0, 5 - min(5, $rating)))); ?></span><time datetime="<?php echo esc_attr(get_comment_date('c', $review)); ?>"><?php echo esc_html(get_comment_date('', $review)); ?></time></div>
							<div class="fv-review-card__body">
								<div><?php if ($product) : ?><h3><?php echo esc_html($product->get_name()); ?></h3><?php endif; ?><blockquote><?php echo esc_html(wp_trim_words(wp_strip_all_tags($review->comment_content), 32)); ?></blockquote>
								</div><?php if ($product) : ?><a href="<?php echo esc_url(despace_url(get_permalink($product->get_id()))); ?>" aria-label="<?php echo esc_attr($product->get_name()); ?>"><?php echo '<img src="' . esc_url( despace_get_verified_image_url( (int) $product->get_image_id(), array( 'woocommerce_single', 'large', 'full' ) ) ) . '" alt="" loading="lazy" />'; ?></a><?php endif; ?>
							</div>
							<div class="fv-review-card__foot"><span class="fv-review-avatar" aria-hidden="true"><?php echo esc_html(mb_substr($review->comment_author, 0, 1)); ?></span>
								<div><strong><?php echo esc_html($review->comment_author); ?></strong><span><?php echo esc_html(despace_t('Verified customer', 'Khách hàng đã mua')); ?></span></div><span class="fv-verified">✓ <?php echo esc_html(despace_t('Verified', 'Đã xác thực')); ?></span>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ($real_home_products) : ?>
			<section class="fv-section fv-wrap" aria-labelledby="fv-edit-title">
				<div class="fv-section-heading">
					<div><span class="fv-eyebrow"><?php echo esc_html(despace_t('The DeSpace edit', 'Tuyển chọn từ DeSpace')); ?></span>
						<h2 id="fv-edit-title"><?php echo esc_html(despace_t('Details that make a room.', 'Những chi tiết làm nên không gian.')); ?></h2>
					</div><a class="fv-text-link" href="<?php echo esc_url($shop_url); ?>"><?php echo esc_html(despace_t('Explore all pieces', 'Khám phá mọi sản phẩm')); ?> <span aria-hidden="true">→</span></a>
				</div>
				<div class="fv-social-rail">
					<?php foreach (array_slice($real_home_products, 0, 5) as $edit_product) : ?>
						<a class="fv-social-card" href="<?php echo esc_url(despace_url(get_permalink($edit_product->get_id()))); ?>">
							<?php echo $edit_product->get_image('woocommerce_single', array('alt' => '', 'loading' => 'lazy')); ?>
							<span><?php echo esc_html($edit_product->get_name()); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<section class="fv-closing fv-reveal fv-reveal-up" aria-labelledby="fv-closing-title">
			<div class="fv-wrap"><span class="fv-eyebrow"><?php echo esc_html(despace_t('Make yourself at home', 'Chào mừng bạn về nhà')); ?></span>
				<h2 id="fv-closing-title"><?php echo esc_html(despace_t('Find the pieces that feel like yours.', 'Tìm thấy những món đồ thật sự thuộc về bạn.')); ?></h2>
				<p><?php echo esc_html(despace_t('Explore the collection or talk with our team about finding the right fit.', 'Khám phá bộ sưu tập hoặc trò chuyện cùng chúng tôi để tìm lựa chọn phù hợp.')); ?></p>
				<div><a class="fv-button fv-button--primary" href="<?php echo esc_url($shop_url); ?>"><?php echo esc_html(despace_t('Shop all products', 'Xem tất cả sản phẩm')); ?></a><a class="fv-button fv-button--secondary" href="<?php echo esc_url($contact_url); ?>"><?php echo esc_html(despace_t('Talk to our team', 'Liên hệ với chúng tôi')); ?></a></div>
			</div>
		</section>
	</main>
</div>

<?php get_footer(); ?>