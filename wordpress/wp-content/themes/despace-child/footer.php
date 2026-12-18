<?php
/**
 * DeSpace storefront footer, adapted to local WordPress and WooCommerce pages.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$shop_id = wc_get_page_id( 'shop' );
$shop_url     = despace_url( function_exists( 'despace_safe_wc_page_url' ) ? despace_safe_wc_page_url( 'shop', '/cua-hang/' ) : ( ( $shop_id > 0 && 'publish' === get_post_status( $shop_id ) ) ? get_permalink( $shop_id ) : home_url( '/cua-hang/' ) ) );
$blog_id      = (int) get_option( 'page_for_posts' );
$blog_url     = despace_url( ( $blog_id > 0 && 'publish' === get_post_status( $blog_id ) ) ? get_permalink( $blog_id ) : home_url( '/blog/' ) );
$account_url  = despace_url( function_exists( 'despace_safe_wc_page_url' ) ? despace_safe_wc_page_url( 'myaccount', '/tai-khoan/' ) : home_url( '/tai-khoan/' ) );
$wishlist_url = home_url( '/wishlist/' );
if ( function_exists( 'YITH_WCWL' ) ) {
	$wl_raw = YITH_WCWL()->get_wishlist_url();
	if ( is_string( $wl_raw ) && '' !== $wl_raw && false === strpos( $wl_raw, '?page_id=' ) ) {
		$wishlist_url = $wl_raw;
	}
}
$wishlist_url = despace_url( $wishlist_url );
$wishlist_count = 0;
if ( function_exists( 'yith_wcwl_count_all_products' ) ) {
	$wishlist_count = yith_wcwl_count_all_products();
} elseif ( function_exists( 'yith_wcwl_count_products' ) ) {
	$wishlist_count = yith_wcwl_count_products();
} elseif ( function_exists( 'YITH_WCWL' ) ) {
	$wishlist_count = count( YITH_WCWL()->get_products() );
}
$footer_categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'number' => 5 ) );
if ( is_wp_error( $footer_categories ) ) $footer_categories = array();
$contact_info = function_exists( 'despace_get_contact_info' ) ? despace_get_contact_info() : array();
$facebook_url = ! empty( $contact_info['facebook_url'] ) ? trim( $contact_info['facebook_url'] ) : '';
?>
<?php if ( ! is_front_page() ) : ?></main><?php endif; ?>

<!-- DeSpace Core Brand Commitments / Trust Bar (From Official Brand Identity) -->
<section class="fv-trust-bar" aria-label="<?php echo esc_attr( despace_t( 'DeSpace Commitments', 'Cam kết thương hiệu DeSpace' ) ); ?>">
	<div class="fv-wrap fv-trust-bar__inner">
		<div class="fv-trust-item">
			<span class="fv-trust-icon" aria-hidden="true">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12l4 6-10 12L2 9z"/><path d="M11 3 8 9l4 12 4-12-3-6"/><path d="M2 9h20"/></svg>
			</span>
			<div class="fv-trust-content">
				<strong><?php echo esc_html( despace_t( 'Premium Craftsmanship', 'Sản phẩm cao cấp' ) ); ?></strong>
				<span><?php echo esc_html( despace_t( 'Selected materials & lasting luxury value', 'Vật liệu tuyển chọn, chuẩn mực thượng lưu' ) ); ?></span>
			</div>
		</div>
		<div class="fv-trust-item">
			<span class="fv-trust-icon" aria-hidden="true">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
			</span>
			<div class="fv-trust-content">
				<strong><?php echo esc_html( despace_t( 'Craftsmanship & Care', 'Chất lượng chế tác' ) ); ?></strong>
				<span><?php echo esc_html( despace_t( 'Project simulation: structural support mock model', 'Mô phỏng đồ án: Hỗ trợ kết cấu bền bỉ' ) ); ?></span>
			</div>
		</div>
		<div class="fv-trust-item">
			<span class="fv-trust-icon" aria-hidden="true">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
			</span>
			<div class="fv-trust-content">
				<strong><?php echo esc_html( despace_t( 'Nationwide Delivery', 'Giao hàng toàn quốc' ) ); ?></strong>
				<span><?php echo esc_html( despace_t( 'Safe white-glove setup at your home', 'Vận chuyển chu đáo, bài trí tận tâm' ) ); ?></span>
			</div>
		</div>
		<div class="fv-trust-item">
			<span class="fv-trust-icon" aria-hidden="true">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.5 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
			</span>
			<div class="fv-trust-content">
				<strong><?php echo esc_html( despace_t( 'Sustainable Living', 'Không gian sống bền vững' ) ); ?></strong>
				<span><?php echo esc_html( despace_t( 'Eco-conscious wood & lasting beauty', 'Gỗ tự nhiên bền bỉ cùng thời gian' ) ); ?></span>
			</div>
		</div>
	</div>
</section>

<footer class="fv-footer">
	<div class="fv-wrap fv-footer__grid">
		<div class="fv-footer__brand">
			<a class="fv-footer__brand-link" href="<?php echo esc_url( despace_url( '/' ) ); ?>" aria-label="DeSpace — <?php echo esc_attr( despace_t( 'Home', 'Trang chủ' ) ); ?>">
				<?php $logo_id = get_theme_mod( 'custom_logo' ); ?>
				<?php if ( $logo_id ) : ?>
					<?php echo wp_get_attachment_image( $logo_id, 'full', false, array( 'alt' => 'DeSpace' ) ); ?>
				<?php else : ?>
					<?php
					$footer_logo_rel = '/assets/images/despace-logo-light.png';
					$footer_logo_ver = file_exists( get_stylesheet_directory() . $footer_logo_rel ) ? (string) filemtime( get_stylesheet_directory() . $footer_logo_rel ) : DESPACE_VER;
					?>
					<img class="fv-brand-logo-img fv-brand-logo-img--footer" src="<?php echo esc_url( add_query_arg( 'v', $footer_logo_ver, get_stylesheet_directory_uri() . $footer_logo_rel ) ); ?>" alt="DeSpace - Home &amp; Living" width="168" height="56" />
				<?php endif; ?>
			</a>
			<p><?php echo esc_html( despace_t( 'Thoughtful furniture for the moments that make a home.', 'Nội thất được chọn lọc cho những khoảnh khắc làm nên tổ ấm.' ) ); ?></p>
		</div>

		<div class="fv-footer__column">
			<h2><?php echo esc_html( despace_t( 'Shop', 'Cửa hàng' ) ); ?></h2>
			<a href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html( despace_t( 'All products', 'Tất cả sản phẩm' ) ); ?></a>
			<a href="<?php echo esc_url( add_query_arg( 'orderby', 'popularity', $shop_url ) ); ?>"><?php echo esc_html( despace_t( 'Best sellers', 'Bán chạy' ) ); ?></a>
			<a href="<?php echo esc_url( add_query_arg( 'orderby', 'date', $shop_url ) ); ?>"><?php echo esc_html( despace_t( 'New arrivals', 'Sản phẩm mới' ) ); ?></a>
			<a href="<?php echo esc_url( $wishlist_url ); ?>"><?php echo esc_html( despace_t( 'Saved items', 'Sản phẩm yêu thích' ) ); ?></a>
		</div>

		<div class="fv-footer__column">
			<h2><?php echo esc_html( despace_t( 'Categories', 'Danh mục' ) ); ?></h2>
			<?php foreach ( $footer_categories as $category ) : if ( 'uncategorized' === $category->slug ) continue; ?>
				<a href="<?php echo esc_url( despace_url( get_term_link( $category ) ) ); ?>"><?php echo esc_html( despace_term_label( $category->name, 'product_cat' ) ); ?></a>
			<?php endforeach; ?>
		</div>

		<div class="fv-footer__column">
			<h2><?php echo esc_html( despace_t( 'Customer care', 'Chăm sóc khách hàng' ) ); ?></h2>
			<a href="<?php echo esc_url( despace_url( '/chinh-sach-giao-hang/' ) ); ?>"><?php echo esc_html( despace_t( 'Shipping policy', 'Chính sách giao hàng' ) ); ?></a>
			<a href="<?php echo esc_url( despace_url( '/chinh-sach-doi-tra-bao-hanh/' ) ); ?>"><?php echo esc_html( despace_t( 'Returns & warranty', 'Đổi trả & bảo hành' ) ); ?></a>
			<a href="<?php echo esc_url( despace_url( '/cau-hoi-thuong-gap/' ) ); ?>"><?php echo esc_html( despace_t( 'FAQs', 'Câu hỏi thường gặp' ) ); ?></a>
			<a href="<?php echo esc_url( despace_url( '/lien-he/' ) ); ?>"><?php echo esc_html( despace_t( 'Contact', 'Liên hệ' ) ); ?></a>
			<a href="<?php echo esc_url( $account_url ); ?>"><?php echo esc_html( despace_t( 'My account', 'Tài khoản' ) ); ?></a>
		</div>

		<div class="fv-footer__column fv-footer__owner">
			<h2><?php echo esc_html( despace_t( 'Store owner & studio', 'Thông tin chủ cửa hàng' ) ); ?></h2>
			<div class="fv-footer__owner-card">
				<div class="fv-footer__owner-avatar" aria-hidden="true">
					<span>DS</span>
				</div>
				<div class="fv-footer__owner-profile">
					<strong class="fv-footer__owner-name">DeSpace</strong>
					<span class="fv-footer__owner-title"><?php echo esc_html( despace_t( 'Founder & Design Director', 'Sáng lập & Giám đốc thiết kế' ) ); ?></span>
				</div>
			</div>
			<p class="fv-footer__owner-desc"><?php echo esc_html( despace_t( 'Direct consultation for bespoke spaces & luxury interior craftsmanship (Course Project Simulation).', 'Tư vấn trực tiếp không gian sống & hoàn thiện nội thất cao cấp (Mô phỏng đồ án).' ) ); ?></p>
			<ul class="fv-footer__owner-details">
				<li>
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
					<span><strong><?php echo esc_html( despace_t( 'Showroom (Demo):', 'Showroom (Mô phỏng):' ) ); ?></strong> <?php echo esc_html( $contact_info['address'] ?? 'Tòa nhà DeSpace, Số 123 Đường Nguyễn Trãi, Thanh Xuân, Hà Nội (Mô phỏng đồ án)' ); ?></span>
				</li>
				<li>
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
					<span><strong><?php echo esc_html( despace_t( 'Hotline (Demo):', 'Hotline (Mô phỏng):' ) ); ?></strong> <?php echo esc_html( $contact_info['hotline'] ?? despace_t( '(024) 0000 0000 (Project Simulation)', '(024) 0000 0000 (Mô phỏng đồ án)' ) ); ?></span>
				</li>
				<li>
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
					<span><strong><?php echo esc_html( despace_t( 'Email (Demo):', 'Email (Mô phỏng):' ) ); ?></strong> <?php echo esc_html( $contact_info['email'] ?? 'contact@despace.test' ); ?></span>
				</li>
				<li>
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
					<span><strong><?php echo esc_html( despace_t( 'Hours:', 'Giờ mở cửa:' ) ); ?></strong> <?php echo esc_html( despace_t( '08:30 – 21:30 (Mon – Sun)', '08:30 – 21:30 (T2 – CN)' ) ); ?></span>
				</li>
			</ul>
			<div class="fv-footer__owner-channels">
				<?php if ( ! empty( $contact_info['zalo_url'] ) ) : ?>
				<a class="fv-owner-badge-link fv-owner-badge-link--zalo" href="<?php echo esc_url( $contact_info['zalo_url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( despace_t( 'Contact DeSpace on Zalo', 'Liên hệ DeSpace qua Zalo' ) ); ?>">
					<svg class="fv-social-svg" viewBox="0 0 48 48" width="18" height="18" fill="none" aria-hidden="true">
						<rect width="48" height="48" rx="12" fill="#0068FF"/>
						<path d="M11 26.5C11 20.15 16.37 15 23 15C29.63 15 35 20.15 35 26.5C35 32.85 29.63 38 23 38C20.85 38 18.83 37.46 17.07 36.51L11.5 38L13.13 33.15C11.79 31.25 11 28.98 11 26.5Z" fill="white"/>
						<path fill="#0068FF" d="M19.49 24.272v-.45h1.347v6.322h-.77a.576.576 0 0 1-.577-.573v.001a3.27 3.27 0 0 1-1.938.632a3.284 3.284 0 0 1-3.284-3.282a3.284 3.284 0 0 1 3.284-3.282a3.27 3.27 0 0 1 1.937.632zM13.919 21.79v.205c0 .382-.051.694-.3 1.06l-.03.034a8 8 0 0 0-.242.285L9.024 28.8h4.895v.768a.576.576 0 0 1-.577.576H7v-.362c0-.444.11-.642.25-.848L11.858 23.23H7.192V21.79h6.727zm8.551 8.355a.48.48 0 0 1-.48-.48v-7.875h1.442v8.355h-1.442zM27.693 23.6c1.826 0 3.307 1.481 3.307 3.304c0 1.826-1.48 3.306-3.307 3.306c-1.826 0-3.306-1.48-3.306-3.306c0-1.824 1.48-3.304 3.306-3.304zm-10.141 5.253c1.068 0 1.933-.865 1.933-1.931c0-1.065-.865-1.93-1.933-1.93s-1.932.865-1.932 1.93c0 1.067.865 1.931 1.932 1.931zm10.141-.003c1.074 0 1.945-.87 1.945-1.945c0-1.073-.871-1.944-1.945-1.944c-1.075 0-1.945.871-1.945 1.944c0 1.075.87 1.945 1.945 1.945z"/>
					</svg>
					<span>Zalo</span>
				</a>
				<?php endif; ?>
				<?php if ( ! empty( $facebook_url ) ) : ?>
				<a class="fv-owner-badge-link fv-owner-badge-link--facebook" href="<?php echo esc_url( $facebook_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( despace_t( 'Contact DeSpace on Facebook', 'Liên hệ DeSpace qua Facebook' ) ); ?>">
					<svg class="fv-social-svg" viewBox="0 0 48 48" width="18" height="18" fill="none" aria-hidden="true">
						<circle cx="24" cy="24" r="24" fill="#1877F2"/>
						<path d="M29.5 25.1l.8-5.3h-5.1v-3.4c0-1.5.7-2.9 3.1-2.9h2.4V9c-.4-.1-1.9-.3-3.7-.3-3.8 0-6.3 2.3-6.3 6.5v3.6h-4.7v5.3h4.7v12.8c.9.1 1.9.2 2.9.2s2-.1 2.9-.2V25.1h4.1z" fill="white"/>
					</svg>
					<span>Facebook</span>
				</a>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div class="fv-wrap fv-footer__newsletter">
		<div class="fv-footer__newsletter-copy">
			<h2><?php echo esc_html( despace_t( 'Studio Consultation & Updates', 'Tư vấn & Liên hệ DeSpace' ) ); ?></h2>
			<p><?php echo esc_html( despace_t( 'Need dimension guidance, wood finish advice, or 3D/AR support? Send a direct consultation inquiry to our studio.', 'Cần tư vấn kích thước, tông gỗ hoàn thiện hoặc hỗ trợ xem 3D/AR? Gửi yêu cầu trực tiếp tới đội ngũ DeSpace.' ) ); ?></p>
		</div>
		<div class="fv-footer__newsletter-form-wrap">
			<div class="fv-footer__consult-cta">
				<a class="fv-footer__consult-btn" href="<?php echo esc_url( despace_url( '/lien-he/' ) ); ?>">
					<span><?php echo esc_html( despace_t( 'Open Consultation Form', 'Gửi yêu cầu tư vấn' ) ); ?></span>
					<span class="fv-footer__consult-arrow" aria-hidden="true">→</span>
				</a>
				<span class="f-news-note"><?php echo esc_html( despace_t( 'Email newsletter subscription is not connected in this project demo; the Contact form uses a live AJAX handler.', 'Đăng ký bản tin email chưa kết nối máy chủ gửi thư trong bản mô phỏng; biểu mẫu Liên hệ hỗ trợ gửi yêu cầu trực tiếp.' ) ); ?></span>
			</div>
		</div>
	</div>

	<div class="fv-wrap fv-footer__legal">
		<div class="fv-footer__legal-text">
			<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> DeSpace — <?php echo esc_html( despace_t( 'Course Project Simulation (For Educational Demo)', 'Website giả lập phục vụ đồ án môn học' ) ); ?></span>
			<span class="fv-legal-sep" aria-hidden="true">·</span>
			<a href="<?php echo esc_url( despace_url( '/chinh-sach-bao-mat/' ) ); ?>"><?php echo esc_html( despace_t( 'Privacy Policy', 'Chính sách bảo mật' ) ); ?></a>
			<span class="fv-legal-sep" aria-hidden="true">·</span>
			<a href="<?php echo esc_url( despace_url( '/dieu-khoan-mua-ban/' ) ); ?>"><?php echo esc_html( despace_t( 'Terms of Sale', 'Điều khoản mua bán' ) ); ?></a>
		</div>
		<?php
		$enabled_gateways = ( function_exists( 'WC' ) && WC()->payment_gateways() )
			? array_keys( WC()->payment_gateways()->get_available_payment_gateways() )
			: array( 'bacs', 'cod' );
		?>
		<div class="f-payments" aria-label="<?php echo esc_attr( despace_t( 'Active checkout payment methods', 'Phương thức thanh toán đang kích hoạt' ) ); ?>">
			<?php if ( in_array( 'bacs', $enabled_gateways, true ) ) : ?>
			<!-- Active Gateway: Bank Transfer / VietQR (bacs) -->
			<span class="f-payment f-payment--bacs" role="img" aria-label="<?php echo esc_attr( despace_t( 'Bank Transfer (BACS / VietQR)', 'Chuyển khoản ngân hàng / VietQR' ) ); ?>" title="<?php echo esc_attr( despace_t( 'Bank Transfer (BACS / VietQR)', 'Chuyển khoản ngân hàng / VietQR' ) ); ?>">
				<svg viewBox="0 0 64 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
					<rect width="64" height="32" rx="4" fill="#183B36" stroke="#BD9A62"/>
					<text x="32" y="19.5" fill="#F4F0E8" font-size="8.5" font-family="-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif" font-weight="700" text-anchor="middle" letter-spacing="0.4">VIETQR</text>
				</svg>
			</span>
			<?php endif; ?>
			<?php if ( in_array( 'ppcp-gateway', $enabled_gateways, true ) || in_array( 'paypal', $enabled_gateways, true ) ) : ?>
			<!-- Active Gateway: PayPal -->
			<span class="f-payment f-payment--paypal" role="img" aria-label="PAYPAL" title="PayPal">
				<svg viewBox="0 0 50 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
					<rect width="50" height="32" rx="4" fill="#ffffff" stroke="#e3ded7"/>
					<path d="M18.5 8.5h6.2c3.4 0 5.2 1.6 4.6 4.8-.5 2.6-2.5 4.2-5.4 4.2h-2.3l-1.3 6H17l3.5-15h-2z" fill="#003087"/>
					<path d="M22 11.5h5.8c2.8 0 4.6 1.4 4.1 4.2-.6 3.1-2.8 4.8-5.8 4.8H24l-1.2 5.5h-3.1l2.3-14.5z" fill="#0079C1"/>
				</svg>
			</span>
			<?php endif; ?>
			<?php if ( in_array( 'cod', $enabled_gateways, true ) ) : ?>
			<!-- Active Gateway: Cash on Delivery (cod) -->
			<span class="f-payment f-payment--cod" role="img" aria-label="COD" title="<?php echo esc_attr( despace_t( 'Cash on delivery (COD)', 'Thanh toán khi nhận hàng (COD)' ) ); ?>">
				<svg viewBox="0 0 64 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
					<rect width="64" height="32" rx="4" fill="#2d221a" stroke="#48382c"/>
					<path d="M7.5 11.5h11v8.5h-11z" stroke="#e3c39e" stroke-width="1.3" stroke-linecap="round"/>
					<circle cx="13" cy="15.8" r="2" fill="#e3c39e"/>
					<path d="M18.5 13.5h4l3 3.2v3.3h-7v-6.5z" stroke="#e3c39e" stroke-width="1.3" stroke-linejoin="round"/>
					<circle cx="11.5" cy="20.5" r="1.5" fill="#e3c39e"/>
					<circle cx="22.5" cy="20.5" r="1.5" fill="#e3c39e"/>
					<text x="44.5" y="19.5" fill="#ffffff" font-size="8.5" font-family="-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif" font-weight="800" text-anchor="middle" letter-spacing="0.4">COD</text>
				</svg>
			</span>
			<?php endif; ?>
		</div>
	</div>
</footer>

<div class="f-toast" id="despace-toast" role="status" aria-live="polite"></div>

<!-- Off-canvas WooCommerce cart drawer -->
<div class="f-drawer-overlay" id="despace-drawer-overlay"></div>
<aside class="f-cart-drawer" id="despace-cart-drawer" aria-label="<?php echo esc_attr( despace_t( 'Shopping cart', 'Giỏ hàng' ) ); ?>">
	<div class="f-drawer-content" id="despace-drawer-content"><?php echo despace_render_cart_drawer_html(); ?></div>
</aside>

<nav class="fv-mobile-shortcuts" aria-label="<?php echo esc_attr( despace_t( 'Mobile navigation', 'Điều hướng di động' ) ); ?>">
	<a class="<?php echo is_front_page() ? 'is-current' : ''; ?>" href="<?php echo esc_url( despace_url( '/' ) ); ?>">
		<span class="fv-shortcut-icon"><?php echo despace_svg( 'home' ); ?></span><span><?php echo esc_html( despace_t( 'Home', 'Trang chủ' ) ); ?></span>
	</a>
	<a class="<?php echo is_shop() || is_product_taxonomy() ? 'is-current' : ''; ?>" href="<?php echo esc_url( $shop_url ); ?>">
		<span class="fv-shortcut-icon"><?php echo despace_svg( 'grid' ); ?></span><span><?php echo esc_html( despace_t( 'Shop', 'Cửa hàng' ) ); ?></span>
	</a>
	<button id="despace-bnav-search" type="button" aria-label="<?php echo esc_attr( despace_t( 'Search', 'Tìm kiếm' ) ); ?>">
		<span class="fv-shortcut-icon"><?php echo despace_svg( 'search' ); ?></span><span><?php echo esc_html( despace_t( 'Search', 'Tìm kiếm' ) ); ?></span>
	</button>
	<a href="<?php echo esc_url( $wishlist_url ); ?>">
		<span class="fv-shortcut-icon"><?php echo despace_svg( 'heart' ); ?><span class="fv-action-count fv-wishlist-count" <?php echo ( $wishlist_count > 0 ) ? '' : 'style="display:none;"'; ?>><?php echo esc_html( $wishlist_count ); ?></span></span><span><?php echo esc_html( despace_t( 'Saved', 'Yêu thích' ) ); ?></span>
	</a>
	<?php $bnav_cart_count = ( despace_wc_active() && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0; ?>
	<button class="f-bnav-cart-trigger" id="despace-bnav-cart" type="button" aria-label="<?php echo esc_attr( despace_t( 'Cart', 'Giỏ hàng' ) ); ?>">
		<span class="fv-shortcut-icon">
			<?php echo despace_svg( 'cart' ); ?>
			<span class="f-bnav-badge f-cart-bnav-count" <?php echo ( $bnav_cart_count > 0 ) ? '' : 'style="display:none;"'; ?>><?php echo esc_html( $bnav_cart_count ); ?></span>
		</span>
		<span><?php echo esc_html( despace_t( 'Cart', 'Giỏ hàng' ) ); ?></span>
	</button>
</nav>

<script type="application/json" id="despace-chat-catalogue">[]</script>

<!-- Bottom-Right Floating AI Assistant & Contact Dock -->
<div class="ax-chat-dock" id="ax-chat-dock">
	<div class="ax-chat-links" aria-label="<?php echo esc_attr( despace_t( 'Contact channels', 'Kênh liên hệ DeSpace' ) ); ?>">
		<?php if ( ! empty( $contact_info['zalo_url'] ) ) : ?>
		<a class="ax-chat-link ax-chat-link--zalo" href="<?php echo esc_url( $contact_info['zalo_url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( despace_t( 'Chat on Zalo', 'Chat Zalo DeSpace' ) ); ?>" title="<?php echo esc_attr( despace_t( 'Chat on Zalo', 'Chat Zalo DeSpace' ) ); ?>">
		<?php else : ?>
		<button type="button" class="ax-chat-link ax-chat-link--zalo is-unconfigured" data-despace-unconfigured-channel="Zalo" aria-label="<?php echo esc_attr( despace_t( 'Zalo (Project simulation — URL not configured)', 'Zalo DeSpace (Mô phỏng đồ án — chưa cấu hình liên kết)' ) ); ?>" title="<?php echo esc_attr( despace_t( 'Zalo (Not configured)', 'Zalo DeSpace (Chưa cấu hình URL)' ) ); ?>">
		<?php endif; ?>
			<svg viewBox="0 0 48 48" width="44" height="44" fill="none" aria-hidden="true">
				<circle cx="24" cy="24" r="24" fill="#0068FF"/>
				<path d="M8.5 23.8C8.5 17.5 15.4 12.5 24 12.5C32.6 12.5 39.5 17.5 39.5 23.8C39.5 30.1 32.6 35.1 24 35.1C21.5 35.1 19.1 34.7 16.9 33.9L10.2 36.6L12.2 31.0C9.9 29.0 8.5 26.5 8.5 23.8Z" fill="#FFFFFF"/>
				<g transform="translate(5.0, -0.9)">
					<path fill="#0068FF" d="M21.49 23.02v-.45h1.347v6.322h-.77a.576.576 0 0 1-.577-.573v.001a3.27 3.27 0 0 1-1.938.632a3.284 3.284 0 0 1-3.284-3.282a3.284 3.284 0 0 1 3.284-3.282a3.27 3.27 0 0 1 1.937.632zM15.919 20.54v.205c0 .382-.051.694-.3 1.06l-.03.034a8 8 0 0 0-.242.285L11.024 27.55h4.895v.768a.576.576 0 0 1-.577.576H9v-.362c0-.444.11-.642.25-.848l4.608-5.704H9.192V20.54h6.727zm8.551 8.355a.48.48 0 0 1-.48-.48V20.54h1.442v8.355h-1.442zm5.223-6.545c1.826 0 3.307 1.481 3.307 3.304c0 1.826-1.48 3.306-3.307 3.306c-1.826 0-3.306-1.48-3.306-3.306c0-1.824 1.48-3.304 3.306-3.304zm-10.141 5.253c1.068 0 1.933-.865 1.933-1.931c0-1.065-.865-1.93-1.933-1.93s-1.932.865-1.932 1.93c0 1.067.865 1.931 1.932 1.931zm10.141-.003c1.074 0 1.945-.87 1.945-1.945c0-1.073-.871-1.944-1.945-1.944c-1.075 0-1.945.871-1.945 1.944c0 1.075.87 1.945 1.945 1.945z"/>
				</g>
			</svg>
		<?php echo ! empty( $contact_info['zalo_url'] ) ? '</a>' : '</button>'; ?>

		<?php if ( ! empty( $facebook_url ) ) : ?>
		<a class="ax-chat-link ax-chat-link--facebook" href="<?php echo esc_url( $facebook_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( despace_t( 'Facebook DeSpace', 'Facebook DeSpace' ) ); ?>" title="<?php echo esc_attr( despace_t( 'Facebook DeSpace', 'Facebook DeSpace' ) ); ?>">
		<?php else : ?>
		<button type="button" class="ax-chat-link ax-chat-link--facebook is-unconfigured" data-despace-unconfigured-channel="Facebook" aria-label="<?php echo esc_attr( despace_t( 'Facebook (Project simulation — URL not configured)', 'Facebook DeSpace (Mô phỏng đồ án — chưa cấu hình liên kết)' ) ); ?>" title="<?php echo esc_attr( despace_t( 'Facebook (Not configured)', 'Facebook DeSpace (Chưa cấu hình URL)' ) ); ?>">
		<?php endif; ?>
			<svg viewBox="0 0 48 48" width="44" height="44" fill="none" aria-hidden="true">
				<circle cx="24" cy="24" r="24" fill="#1877F2"/>
				<path d="M29.8 25.3l.8-5.3h-5.1v-3.4c0-1.5.7-2.9 3.1-2.9h2.4V9.2c-.4-.1-1.9-.3-3.7-.3-3.8 0-6.3 2.3-6.3 6.5V20h-4.7v5.3H21v12.8c.9.1 1.9.2 2.9.2s2-.1 2.9-.2V25.3h3z" fill="#FFFFFF"/>
			</svg>
		<?php echo ! empty( $facebook_url ) ? '</a>' : '</button>'; ?>
	</div>
	<?php
	$footer_seasonal  = function_exists( 'despace_get_active_seasonal_config' ) ? despace_get_active_seasonal_config() : null;
	$chat_avatar_webp = get_stylesheet_directory_uri() . '/assets/images/despace-bot-mascot.webp';
	$chat_avatar_src  = get_stylesheet_directory_uri() . '/assets/images/despace-bot-mascot.png';
	$chat_avatar_alt  = despace_t( 'Astro — DeSpace AI Mascot', 'Astro — Linh vật Trợ lý AI DeSpace' );
	?>
	<section class="ax-chat-panel" id="ax-chat-panel" data-bot-avatar="<?php echo esc_url( $chat_avatar_webp ); ?>" aria-labelledby="ax-chat-title" aria-hidden="true" hidden>
		<header class="ax-chat-panel__head">
			<div class="ax-chat-head-avatar-wrap">
				<picture>
					<source srcset="<?php echo esc_url( $chat_avatar_webp ); ?>" type="image/webp" />
					<img class="ax-chat-panel__avatar" src="<?php echo esc_url( $chat_avatar_src ); ?>" alt="<?php echo esc_attr( $chat_avatar_alt ); ?>" width="40" height="40" />
				</picture>
			</div>
			<div class="ax-chat-head-meta">
				<div class="ax-chat-head-title-row">
					<h2 id="ax-chat-title"><?php echo esc_html( $footer_seasonal ? despace_t( 'Astro · DeSpace Atelier', 'Astro · DeSpace Atelier' ) : despace_t( 'Astro · DeSpace AI', 'Astro · Trợ lý DeSpace' ) ); ?></h2>
					<span class="ax-chat-status-pill"><?php echo esc_html( despace_t( 'Online', 'Sẵn sàng' ) ); ?></span>
				</div>
				<p><?php echo esc_html( despace_t( '1:1 room-fit sizing, 3D/AR & curated advice', 'Đo kích thước 1:1, xem 3D/AR & tư vấn nội thất' ) ); ?></p>
			</div>
			<div class="ax-chat-head-actions">
				<button class="ax-chat-reset" id="ax-chat-reset" type="button" title="<?php echo esc_attr( despace_t( 'New conversation', 'Cuộc trò chuyện mới' ) ); ?>" aria-label="<?php echo esc_attr( despace_t( 'New conversation', 'Cuộc trò chuyện mới' ) ); ?>">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
				</button>
				<button class="ax-chat-close" type="button" aria-label="<?php echo esc_attr( despace_t( 'Close chat', 'Đóng trò chuyện' ) ); ?>">×</button>
			</div>
		</header>
		<div class="ax-chat-messages" id="ax-chat-messages" role="log" aria-live="polite">
			<div class="ax-chat-row ax-chat-row--assistant" data-initial-welcome="1">
				<span class="ax-chat-msg-avatar" aria-hidden="true"><img src="<?php echo esc_url( $chat_avatar_webp ); ?>" alt="" width="25" height="25" /></span>
				<div class="ax-chat-message ax-chat-message--assistant">
					<?php echo esc_html( $footer_seasonal ? despace_t( 'Warm holiday wishes! I am Astro from DeSpace Winter Atelier ✦. Share your room dimensions (e.g. "shoe cabinet 120×35cm under $120") or favorite wood finish — I will match pieces & open 1:1 3D/AR!', 'Chúc bạn mùa lễ hội an yên! Mình là Astro từ DeSpace Winter Atelier ✦. Hãy nhập kích thước góc phòng (VD: "tủ giày ngang 1m2 sâu 35cm dưới 3 triệu") hoặc tông gỗ yêu thích — mình sẽ đo khớp và mở xem 3D/AR 1:1 ngay!' ) : despace_t( 'Hello! I am Astro, DeSpace AI Concierge ✦. Share your space size (e.g. "shoe cabinet 120×35cm under $120"), wood tone, or budget to preview matching furniture in 1:1 3D/AR!', 'Xin chào! Mình là Astro, Trợ lý Nội thất AI DeSpace ✦. Hãy nhập kích thước góc phòng (VD: "tủ giày ngang 1m2 sâu 35cm dưới 3 triệu"), màu gỗ hoặc ngân sách — mình sẽ đo khớp và mở xem thử 3D/AR 1:1 ngay!' ) ); ?>
				</div>
			</div>
		</div>
		<div class="ax-chat-prompts">
			<button type="button" data-chat-prompt="<?php echo esc_attr( despace_t( 'Shoe cabinet width 120cm depth 35cm under $120', 'Tủ giày ngang 1m2 sâu 35cm dưới 3 triệu' ) ); ?>"><?php echo esc_html( despace_t( 'Shoe cabinet ≤120×35cm', 'Tủ giày ≤1m2 × 35cm' ) ); ?></button>
			<button type="button" data-chat-prompt="<?php echo esc_attr( despace_t( 'Bookshelf under $140', 'Kệ sách đẹp dưới 3 triệu 5' ) ); ?>"><?php echo esc_html( despace_t( 'Bookshelves <$140', 'Kệ sách <3,5tr' ) ); ?></button>
			<button type="button" data-chat-prompt="<?php echo esc_attr( despace_t( 'Oak wardrobe', 'Tủ quần áo màu gỗ sồi' ) ); ?>"><?php echo esc_html( despace_t( 'Oak wardrobes', 'Tủ áo gỗ sồi' ) ); ?></button>
			<button type="button" data-chat-prompt="<?php echo esc_attr( despace_t( 'Kitchen cabinet', 'Tủ bếp lưu trữ gọn gàng' ) ); ?>"><?php echo esc_html( despace_t( 'Kitchen storage', 'Tủ bếp gọn' ) ); ?></button>
			<button type="button" data-chat-prompt="<?php echo esc_attr( despace_t( 'Shipping & VietQR payment policy', 'Chính sách giao hàng & thanh toán VietQR' ) ); ?>"><?php echo esc_html( despace_t( 'Shipping & VietQR', 'Giao hàng & VietQR' ) ); ?></button>
		</div>
		<form class="ax-chat-form" id="ax-chat-form">
			<label class="screen-reader-text" for="ax-chat-input"><?php echo esc_html( despace_t( 'Ask the shopping assistant', 'Hỏi trợ lý mua sắm' ) ); ?></label>
			<input id="ax-chat-input" name="message" type="text" maxlength="240" autocomplete="off" placeholder="<?php echo esc_attr( despace_t( 'Ask Astro for sizing, wood tones, 3D/AR…', 'Hỏi Astro kích thước, tông gỗ, 3D/AR…' ) ); ?>" />
			<button type="submit" class="ax-chat-send" aria-label="<?php echo esc_attr( despace_t( 'Send message', 'Gửi câu hỏi' ) ); ?>">
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<line x1="22" y1="2" x2="11" y2="13"/>
					<polygon points="22 2 15 22 11 13 2 9 22 2"/>
				</svg>
			</button>
		</form>
		<p class="ax-chat-note"><?php echo esc_html( despace_t( 'Astro AI · Real catalog dimensions & 1:1 3D/AR matching', 'Astro AI · Tư vấn từ dữ liệu thật & khớp kích thước 3D/AR 1:1' ) ); ?></p>
	</section>
	<button class="ax-chat-toggle <?php echo $footer_seasonal ? 'ax-chat-toggle--astro' : ''; ?>" type="button" id="ax-chat-toggle" aria-expanded="false" aria-controls="ax-chat-panel" aria-label="<?php echo esc_attr( despace_t( 'Chat with Astro — DeSpace AI Concierge', 'Trò chuyện cùng Astro — Trợ lý AI DeSpace' ) ); ?>" title="<?php echo esc_attr( despace_t( 'Chat with Astro ✦', 'Trò chuyện với Astro ✦' ) ); ?>">
		<span class="ax-chat-launcher-pill" aria-hidden="true"><?php echo esc_html( despace_t( 'Ask Astro ✦', 'Hỏi Astro ✦' ) ); ?></span>
		<div class="ax-chat-mascot-wrapper">
			<picture>
				<source srcset="<?php echo esc_url( $chat_avatar_webp ); ?>" type="image/webp" />
				<img class="ax-chat-mascot-img" src="<?php echo esc_url( $chat_avatar_src ); ?>" alt="<?php echo esc_attr( $chat_avatar_alt ); ?>" width="52" height="52" />
			</picture>
		</div>
		<span class="ax-chat-online-dot" aria-hidden="true"></span>
		<svg class="ax-chat-toggle__close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
			<path d="m6 6 12 12M18 6 6 18"/>
		</svg>
	</button>
</div>

<?php
// Global 3D Product & Real AR Interactive Studio Modal + Editorial Quick View Modal
get_template_part( 'template-parts/modal-room-visualizer' );
get_template_part( 'template-parts/modal-quick-view' );
?>

<?php wp_footer(); ?>
</body>
</html>
