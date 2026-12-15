<?php
/**
 * DeSpace Studio — 3D Model & AI Render Pipeline
 *
 * @package DeSpace\Product3D
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 3D MIME types & magic-byte validation are enforced centrally by despace-core (Product3DModule).
// Do NOT re-register permissive wp_check_filetype_and_ext filters in the theme.

/**
 * Đảm bảo nạp wp.media trên trang sửa sản phẩm trong WP Admin
 */
add_action( 'admin_enqueue_scripts', function( $hook ) {
	global $post;
	if ( ( 'post.php' === $hook || 'post-new.php' === $hook ) && isset( $post->post_type ) && 'product' === $post->post_type ) {
		wp_enqueue_media();
	}
} );

/**
 * 2. Đăng ký Meta Box 3D & AR Management trong trang Admin Sản phẩm
 */
add_action( 'add_meta_boxes', function() {
	add_meta_box(
		'despace_3d_ai_metabox',
		'DeSpace Studio — Quản Lý Mô Hình 3D & Augmented Reality (AR)',
		'despace_render_3d_metabox_html',
		'product',
		'normal',
		'high'
	);
} );

function despace_render_3d_metabox_html( $post ) {
	if ( ! current_user_can( 'edit_products' ) ) {
		echo '<p>Bạn không có quyền chỉnh sửa thông tin 3D của sản phẩm.</p>';
		return;
	}

	wp_nonce_field( 'despace_save_3d_ai_meta', 'despace_3d_ai_nonce' );
	
	$glb_url   = get_post_meta( $post->ID, '_despace_model_glb', true )
		?: get_post_meta( $post->ID, '_glb_file', true )
		?: get_post_meta( $post->ID, '_ar_glb_url', true )
		?: get_post_meta( $post->ID, '_model_3d', true );
	$usdz_url  = get_post_meta( $post->ID, '_despace_model_usdz', true )
		?: get_post_meta( $post->ID, '_usdz_file', true )
		?: get_post_meta( $post->ID, '_ar_usdz_url', true );
	
	// Safety: Clear fake models
	if ( strpos( $glb_url, 'GlamVelvetSofa' ) !== false || strpos( $glb_url, 'SheenChair' ) !== false ) {
		$glb_url = '';
	}
	if ( strpos( $usdz_url, 'GlamVelvetSofa' ) !== false || strpos( $usdz_url, 'SheenChair' ) !== false ) {
		$usdz_url = '';
	}

	$ar_enabled = get_post_meta( $post->ID, '_ar_enabled', true );
	if ( '' === $ar_enabled ) {
		$ar_enabled = ! empty( $glb_url ) ? 'yes' : 'no';
	}
	
	$model_status = get_post_meta( $post->ID, '_despace_3d_status', true ) ?: ( ! empty( $glb_url ) ? 'published' : 'draft' );
	
	// Follow DeSpace / WooCommerce dimension convention consistently across Desktop Sync, Admin 3D Manager, Quick View & Concierge:
	// _length = Width (Chiều rộng mặt ngang), _width = Depth (Chiều sâu), _height = Height (Chiều cao).
	$width  = get_post_meta( $post->ID, '_length', true );
	if ( '' === $width ) {
		$width = get_post_meta( $post->ID, 'despace_dim_width', true );
	}
	$depth  = get_post_meta( $post->ID, '_width', true );
	if ( '' === $depth ) {
		$depth = get_post_meta( $post->ID, 'despace_dim_depth', true );
	}
	$height = get_post_meta( $post->ID, '_height', true );
	if ( '' === $height ) {
		$height = get_post_meta( $post->ID, 'despace_dim_height', true );
	}

	$full_glb = ( $glb_url && strpos( $glb_url, 'http' ) !== 0 ) ? home_url( '/' . ltrim( $glb_url, '/' ) ) : $glb_url;
	?>
	<div style="padding: 16px 8px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
		<p style="margin-top:0; color:#57534e; font-size:13.5px; line-height:1.5;">
			Quản lý liên kết mô hình 3D (.GLB), Apple AR Quick Look (.USDZ) và cấu hình kích thước vật lý chuẩn xác cho từng sản phẩm. Mỗi sản phẩm được gắn định danh 3D độc lập, tuyệt đối không dùng model mặc định.
		</p>
		
		<table class="form-table" style="margin-top:0;">
			<!-- GLB File -->
			<tr>
				<th style="width:220px;"><label for="despace_model_glb"><strong>File 3D Model (.GLB)</strong></label></th>
				<td>
					<input type="text" id="despace_model_glb" name="despace_model_glb" value="<?php echo esc_attr( $glb_url ); ?>" class="regular-text" style="width:70%;" placeholder="/wp-content/uploads/3d/AXG-METRO-001/model.glb" />
					<button type="button" class="button" id="despace_upload_glb_btn">📁 Chọn / Tải file .GLB</button>
					<p class="description" style="margin-top:4px;">
						Định dạng chuẩn WebGL &amp; Android Scene Viewer / WebXR. Đường dẫn tương đối hoặc URL tuyệt đối.
					</p>
				</td>
			</tr>

			<!-- USDZ File -->
			<tr>
				<th><label for="despace_model_usdz"><strong>File Apple AR (.USDZ)</strong></label></th>
				<td>
					<input type="text" id="despace_model_usdz" name="despace_model_usdz" value="<?php echo esc_attr( $usdz_url ); ?>" class="regular-text" style="width:70%;" placeholder="/wp-content/uploads/3d/AXG-METRO-001/model.usdz" />
					<button type="button" class="button" id="despace_upload_usdz_btn">📁 Chọn / Tải file .USDZ</button>
					<p class="description" style="margin-top:4px;">
						Định dạng dành riêng cho Apple AR Quick Look trên iPhone / iPad (Safari).
					</p>
				</td>
			</tr>

			<!-- Physical Dimensions (cm) -->
			<tr>
				<th><strong>Kích Thước Thực Tế (cm)</strong></th>
				<td>
					<div style="display:flex; gap:16px; align-items:center;">
						<div>
							<label style="font-size:12px; color:#69645D;">Chiều Rộng (W):</label><br>
							<input type="number" step="any" name="despace_dim_width" value="<?php echo esc_attr( $width ); ?>" style="width:90px;" placeholder="114" /> cm
						</div>
						<div>
							<label style="font-size:12px; color:#69645D;">Chiều Sâu (D):</label><br>
							<input type="number" step="any" name="despace_dim_depth" value="<?php echo esc_attr( $depth ); ?>" style="width:90px;" placeholder="33" /> cm
						</div>
						<div>
							<label style="font-size:12px; color:#69645D;">Chiều Cao (H):</label><br>
							<input type="number" step="any" name="despace_dim_height" value="<?php echo esc_attr( $height ); ?>" style="width:90px;" placeholder="76" /> cm
						</div>
					</div>
					<p class="description" style="margin-top:4px;">
						Đồng bộ với thông số kỹ thuật và bounding box thực tế của mô hình trong AR.
					</p>
				</td>
			</tr>

			<!-- AR Enabled & Model Status -->
			<tr>
				<th><strong>Cấu Hình Kích Hoạt</strong></th>
				<td>
					<label style="margin-right:24px;">
						<input type="checkbox" name="despace_ar_enabled" value="yes" <?php checked( $ar_enabled, 'yes' ); ?> />
						<strong>Bật chức năng AR (Xem trong phòng)</strong>
					</label>

					<label style="margin-left:12px;">
						<strong>Trạng thái Model:</strong>
						<select name="despace_model_status" style="margin-left:6px;">
							<option value="published" <?php selected( $model_status, 'published' ); ?>>✓ Đã xuất bản (Published)</option>
							<option value="draft" <?php selected( $model_status, 'draft' ); ?>>⏳ Đang hoàn thiện (Draft / Coming Soon)</option>
							<option value="disabled" <?php selected( $model_status, 'disabled' ); ?>>✕ Tắt hiển thị (Disabled)</option>
						</select>
					</label>
				</td>
			</tr>

			<!-- 3D Preview Box -->
			<?php if ( ! empty( $full_glb ) ) : ?>
			<tr>
				<th><strong>Xem Trước Mô Hình 3D</strong></th>
				<td>
					<div style="width:100%; max-width:540px; height:280px; background:#FAF7F2; border:1px solid #D5C9BC; border-radius:12px; overflow:hidden;">
						<model-viewer src="<?php echo esc_url( $full_glb ); ?>"
							camera-controls
							auto-rotate
							shadow-intensity="1.1"
							exposure="1.0"
							style="width:100%; height:100%;">
						</model-viewer>
					</div>
					<p class="description" style="margin-top:6px; color:#15803d; font-weight:600;">
						✓ Mô hình đã được gắn kết và sẵn sàng hiển thị cho khách hàng.
					</p>
				</td>
			</tr>
			<?php endif; ?>
		</table>
	</div>

	<script>
	jQuery(function($){
		// Upload GLB handler
		$('#despace_upload_glb_btn').on('click', function(e){
			e.preventDefault();
			var frame = wp.media({ title: 'Chọn hoặc tải lên file 3D Model (.GLB)', multiple: false });
			frame.on('select', function(){
				var attachment = frame.state().get('selection').first().toJSON();
				$('#despace_model_glb').val(attachment.url);
			});
			frame.open();
		});

		// Upload USDZ handler
		$('#despace_upload_usdz_btn').on('click', function(e){
			e.preventDefault();
			var frame = wp.media({ title: 'Chọn hoặc tải lên file Apple AR (.USDZ)', multiple: false });
			frame.on('select', function(){
				var attachment = frame.state().get('selection').first().toJSON();
				$('#despace_model_usdz').val(attachment.url);
			});
			frame.open();
		});
	});
	</script>
	<?php
}

add_action( 'save_post_product', function( $post_id ) {
	if ( ! current_user_can( 'edit_products' ) ) {
		return;
	}
	if ( ! isset( $_POST['despace_3d_ai_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['despace_3d_ai_nonce'] ) ), 'despace_save_3d_ai_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( isset( $_POST['despace_model_glb'] ) ) {
		$glb = sanitize_text_field( wp_unslash( $_POST['despace_model_glb'] ) );
		// Discard fake models
		if ( strpos( $glb, 'GlamVelvetSofa' ) !== false || strpos( $glb, 'SheenChair' ) !== false ) {
			$glb = '';
		}
		update_post_meta( $post_id, '_despace_model_glb', $glb );
	}

	if ( isset( $_POST['despace_model_usdz'] ) ) {
		$usdz = sanitize_text_field( wp_unslash( $_POST['despace_model_usdz'] ) );
		if ( strpos( $usdz, 'GlamVelvetSofa' ) !== false || strpos( $usdz, 'SheenChair' ) !== false ) {
			$usdz = '';
		}
		update_post_meta( $post_id, '_despace_model_usdz', $usdz );
	}

	$ar_enabled = isset( $_POST['despace_ar_enabled'] ) ? 'yes' : 'no';
	update_post_meta( $post_id, '_ar_enabled', $ar_enabled );

	if ( isset( $_POST['despace_model_status'] ) ) {
		update_post_meta( $post_id, '_despace_3d_status', sanitize_text_field( $_POST['despace_model_status'] ) );
	}

	if ( isset( $_POST['despace_dim_width'] ) && '' !== $_POST['despace_dim_width'] ) {
		$clean_w = wc_clean( wp_unslash( $_POST['despace_dim_width'] ) );
		update_post_meta( $post_id, '_length', $clean_w );
		update_post_meta( $post_id, 'despace_dim_width', $clean_w );
	}
	if ( isset( $_POST['despace_dim_depth'] ) && '' !== $_POST['despace_dim_depth'] ) {
		$clean_d = wc_clean( wp_unslash( $_POST['despace_dim_depth'] ) );
		update_post_meta( $post_id, '_width', $clean_d );
		update_post_meta( $post_id, 'despace_dim_depth', $clean_d );
	}
	if ( isset( $_POST['despace_dim_height'] ) && '' !== $_POST['despace_dim_height'] ) {
		$clean_h = wc_clean( wp_unslash( $_POST['despace_dim_height'] ) );
		update_post_meta( $post_id, '_height', $clean_h );
		update_post_meta( $post_id, 'despace_dim_height', $clean_h );
	}

	if ( isset( $_POST['despace_fal_api_key'] ) && current_user_can( 'manage_options' ) ) {
		update_option( 'despace_fal_api_key', sanitize_text_field( wp_unslash( $_POST['despace_fal_api_key'] ) ) );
	}
} );

/**
 * 3. Settings menu page (standalone fallback when unified DeSpace Admin Cockpit is inactive).
 */
add_action( 'admin_menu', function() {
	if ( function_exists( 'despace_register_admin_hub_menu' ) ) {
		return;
	}
	add_options_page(
		'DeSpace 3D AI Settings',
		'DeSpace 3D AI',
		'manage_options',
		'despace-3d-ai-settings',
		'despace_3d_ai_settings_page'
	);
} );

function despace_3d_ai_settings_page( $embedded = false ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Bạn không có quyền truy cập trang cài đặt này.', 403 );
	}
	if ( isset( $_POST['despace_save_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['despace_save_settings_nonce'] ) ), 'despace_save_settings' ) ) {
		$key_fields = array(
			'despace_gemini_api_key' => 'clear_gemini_key',
			'despace_fal_api_key'     => 'clear_fal_key',
			'despace_tripo_api_key'  => 'clear_tripo_key',
		);
		foreach ( $key_fields as $opt_name => $clear_flag ) {
			if ( ! empty( $_POST[ $clear_flag ] ) ) {
				delete_option( $opt_name );
			} elseif ( isset( $_POST[ $opt_name ] ) && '' !== trim( (string) wp_unslash( $_POST[ $opt_name ] ) ) ) {
				update_option( $opt_name, sanitize_text_field( wp_unslash( $_POST[ $opt_name ] ) ) );
			}
		}
		if ( isset( $_POST['despace_gemini_vision_model'] ) ) {
			$allowed_models = array( 'gemini-4-neon', 'gemini-4-carbon', 'gemini-4-argon', 'gemini-4-hydrogen', 'gemini-3.8-flash', 'gemini-2.5-flash' );
			$chosen_model   = sanitize_key( (string) wp_unslash( $_POST['despace_gemini_vision_model'] ) );
			if ( in_array( $chosen_model, $allowed_models, true ) ) {
				update_option( 'despace_gemini_vision_model', $chosen_model );
			}
		}
		if ( isset( $_POST['despace_gemini_thinking_level'] ) ) {
			$allowed_lvls = array( 'low', 'medium', 'high', 'xhigh' );
			$chosen_lvl   = sanitize_key( (string) wp_unslash( $_POST['despace_gemini_thinking_level'] ) );
			if ( in_array( $chosen_lvl, $allowed_lvls, true ) ) {
				update_option( 'despace_gemini_thinking_level', $chosen_lvl );
			}
		}
		echo '<div class="notice notice-success is-dismissible" style="margin:0 0 18px;"><p>Đã lưu cấu hình AI Concierge &amp; Cloud 3D thành công.</p></div>';
	}
	$gemini_key      = get_option( 'despace_gemini_api_key', '' );
	$vision_model    = get_option( 'despace_gemini_vision_model', 'gemini-4-neon' );
	$thinking_level  = get_option( 'despace_gemini_thinking_level', 'high' );
	$fal_key         = get_option( 'despace_fal_api_key', '' );
	$tripo_key       = get_option( 'despace_tripo_api_key', '' );
	?>
	<?php if ( ! $embedded ) : ?>
	<div class="wrap">
		<h1>DeSpace Studio — AI Interior Concierge &amp; Cloud 3D Settings</h1>
		<p>Cấu hình khóa API cho Trợ lý Nội thất AI (Gemini 2.5 Flash RAG) và hệ thống Cloud AI Image-to-3D (Fal.ai Trellis / Tripo3D v2).</p>
	<?php else : ?>
	<section class="ds-panel">
		<div class="ds-panel__header">
			<div>
				<h2 class="ds-panel__title">Cài đặt AI Concierge &amp; Cloud Image-to-3D</h2>
				<p class="ds-panel__desc">Cấu hình khóa API cho Trợ lý Nội thất AI (Gemini 2.5 Flash RAG) và hệ thống dựng 3D đám mây (Fal.ai Trellis / Tripo3D v2).</p>
			</div>
		</div>
	<?php endif; ?>
		<form method="post" action="">
			<?php wp_nonce_field( 'despace_save_settings', 'despace_save_settings_nonce' ); ?>
			<table class="form-table">
				<tr>
					<th><label for="despace_gemini_api_key">Google Gemini API Key (Gemini 4 Neon &amp; RAG)</label></th>
					<td>
						<input type="password" name="despace_gemini_api_key" id="despace_gemini_api_key" value="" placeholder="<?php echo ! empty( $gemini_key ) ? '•••••••••••••••• (Đã lưu — nhập mới để thay đổi)' : 'AIzaSy...'; ?>" class="regular-text" autocomplete="off" />
						<?php if ( ! empty( $gemini_key ) ) : ?>
							<label style="margin-left:10px;"><input type="checkbox" name="clear_gemini_key" value="1" /> Xóa khóa đã lưu</label>
						<?php endif; ?>
						<p class="description">Kích hoạt <strong>AI Phân Tích Ảnh đa góc (Gemini 4 Neon)</strong> trong công cụ <em>Dựng 3D</em> và Trợ lý Nội thất DeSpace. Nếu khóa API ở gói Free Tier, hệ thống tự động dự phòng xuống Gemini Flash hoặc bộ hút màu PBR offline.</p>
					</td>
				</tr>
				<tr>
					<th><label for="despace_gemini_vision_model">Model AI Phân Tích Ảnh (Dựng 3D)</label></th>
					<td>
						<select name="despace_gemini_vision_model" id="despace_gemini_vision_model" style="min-width:300px;">
							<option value="gemini-4-neon" <?php selected( $vision_model, 'gemini-4-neon' ); ?>>Gemini 4 Neon (gemini-4-neon — Mới nhất, khuyên dùng)</option>
							<option value="gemini-4-carbon" <?php selected( $vision_model, 'gemini-4-carbon' ); ?>>Gemini 4 Carbon (gemini-4-carbon — Phân tích kiến trúc sâu)</option>
							<option value="gemini-4-argon" <?php selected( $vision_model, 'gemini-4-argon' ); ?>>Gemini 4 Argon (gemini-4-argon — Cân bằng)</option>
							<option value="gemini-4-hydrogen" <?php selected( $vision_model, 'gemini-4-hydrogen' ); ?>>Gemini 4 Hydrogen (gemini-4-hydrogen — Tốc độ cao)</option>
							<option value="gemini-3.8-flash" <?php selected( $vision_model, 'gemini-3.8-flash' ); ?>>Gemini 3.8 Flash (gemini-3.8-flash)</option>
							<option value="gemini-2.5-flash" <?php selected( $vision_model, 'gemini-2.5-flash' ); ?>>Gemini 2.5 Flash (gemini-2.5-flash — Free Tier)</option>
						</select>
						<select name="despace_gemini_thinking_level" id="despace_gemini_thinking_level" style="margin-left:8px;">
							<option value="low" <?php selected( $thinking_level, 'low' ); ?>>Thinking: Low (Nhanh)</option>
							<option value="medium" <?php selected( $thinking_level, 'medium' ); ?>>Thinking: Medium (Chuẩn)</option>
							<option value="high" <?php selected( $thinking_level, 'high' ); ?>>Thinking: High (Chính xác)</option>
							<option value="xhigh" <?php selected( $thinking_level, 'xhigh' ); ?>>Thinking: XHigh (Siêu chi tiết)</option>
						</select>
						<p class="description">Mặc định dùng <strong>Gemini 4 Neon</strong> với mức suy luận <code>high</code> (có thể đổi nhanh trực tiếp ngay trong trang <strong>Dựng 3D</strong>).</p>
					</td>
				</tr>
				<tr>
					<th><label for="despace_fal_api_key">Fal.ai API Key (Trellis Image-to-3D)</label></th>
					<td>
						<input type="password" name="despace_fal_api_key" id="despace_fal_api_key" value="" placeholder="<?php echo ! empty( $fal_key ) ? '•••••••••••••••• (Đã lưu — nhập mới để thay đổi)' : 'Nhập FAL_KEY...'; ?>" class="regular-text" autocomplete="off" />
						<?php if ( ! empty( $fal_key ) ) : ?>
							<label style="margin-left:10px;"><input type="checkbox" name="clear_fal_key" value="1" /> Xóa khóa đã lưu</label>
						<?php endif; ?>
						<p class="description">Lấy API key tại <a href="https://fal.ai" target="_blank" rel="noopener">fal.ai</a>. Hỗ trợ gửi ảnh trực tiếp dưới dạng Data URI kể cả khi chạy trên <code>localhost</code>.</p>
					</td>
				</tr>
				<tr>
					<th><label for="despace_tripo_api_key">Tripo3D v2 API Key</label></th>
					<td>
						<input type="password" name="despace_tripo_api_key" id="despace_tripo_api_key" value="" placeholder="<?php echo ! empty( $tripo_key ) ? '•••••••••••••••• (Đã lưu — nhập mới để thay đổi)' : 'tsk_...'; ?>" class="regular-text" autocomplete="off" />
						<?php if ( ! empty( $tripo_key ) ) : ?>
							<label style="margin-left:10px;"><input type="checkbox" name="clear_tripo_key" value="1" /> Xóa khóa đã lưu</label>
						<?php endif; ?>
						<p class="description">Tùy chọn thay thế hoặc dùng song song với Fal.ai trên DeSpace 3D Studio Desktop v3.1.</p>
					</td>
				</tr>
			</table>
			<?php submit_button( 'Lưu Cài Đặt AI & 3D' ); ?>
		</form>
	<?php if ( ! $embedded ) : ?>
	</div>
	<?php else : ?>
	</section>
	<?php endif; ?>
	<?php
}

/**
 * 4. AJAX Endpoint gọi AI Image-to-3D (Fal.ai Trellis) và tải file .glb về WordPress
 */
add_action( 'wp_ajax_despace_generate_3d_model', function() {
	check_ajax_referer( 'despace_ai_3d_ajax', 'nonce' );
	if ( ! current_user_can( 'edit_products' ) && ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_despace_3d' ) ) {
		wp_send_json_error( array( 'message' => 'Bạn không có quyền thực hiện thao tác này.' ), 403 );
	}
	$product_id = absint( $_POST['product_id'] ?? 0 );
	if ( ! $product_id || 'product' !== get_post_type( $product_id ) ) {
		wp_send_json_error( array( 'message' => 'Sản phẩm không hợp lệ.' ), 400 );
	}
	if ( ! current_user_can( 'edit_post', $product_id ) && ! current_user_can( 'manage_despace_3d' ) ) {
		wp_send_json_error( array( 'message' => 'Bạn không có quyền chỉnh sửa sản phẩm này.' ), 403 );
	}

	$api_key = '';
	if ( current_user_can( 'manage_options' ) && ! empty( $_POST['api_key'] ) ) {
		$api_key = sanitize_text_field( wp_unslash( $_POST['api_key'] ) );
		update_option( 'despace_fal_api_key', $api_key );
	}
	if ( '' === $api_key ) {
		$api_key = (string) get_option( 'despace_fal_api_key', '' );
	}

	$thumb_id  = (int) get_post_thumbnail_id( $product_id );
	$image_url = $thumb_id ? wp_get_attachment_url( $thumb_id ) : get_the_post_thumbnail_url( $product_id, 'full' );
	if ( ! $image_url ) {
		wp_send_json_error( array( 'message' => 'Sản phẩm chưa có ảnh đại diện.' ) );
	}

	if ( empty( $api_key ) ) {
		update_post_meta( $product_id, '_despace_3d_status', 'procedural_3d_active' );
		wp_send_json_error( array( 'message' => 'Chưa nhập FAL_KEY: Đang dùng chế độ DeSpace Parametric PBR 3D + 64-byte USDZ tự động.' ) );
	}

	// Convert local attachment to Base64 Data URI when running on localhost/private LAN so Fal.ai can read it
	$fal_image_input = $image_url;
	if ( $thumb_id > 0 && preg_match( '/(localhost|127\.0\.0\.1|\.local)/i', $image_url ) ) {
		$local_file = get_attached_file( $thumb_id );
		if ( $local_file && is_readable( $local_file ) && filesize( $local_file ) <= 8 * 1024 * 1024 ) {
			$mime = wp_check_filetype( $local_file )['type'] ?: 'image/jpeg';
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$raw_bytes = file_get_contents( $local_file );
			if ( false !== $raw_bytes ) {
				$fal_image_input = 'data:' . $mime . ';base64,' . base64_encode( $raw_bytes );
			}
		}
	}

	// Gọi Fal.ai Trellis Image-to-3D API
	$response = wp_remote_post( 'https://fal.run/fal-ai/trellis', array(
		'timeout' => 120,
		'headers' => array(
			'Authorization' => 'Key ' . $api_key,
			'Content-Type'  => 'application/json',
		),
		'body' => wp_json_encode( array(
			'image_url'              => $fal_image_input,
			'ss_guidance_strength'   => 7.5,
			'slat_guidance_strength' => 3.0,
			'mesh_simplify'          => 0.95,
			'texture_size'           => 1024,
		) ),
	) );

	if ( is_wp_error( $response ) ) {
		wp_send_json_error( array( 'message' => 'Lỗi kết nối API: ' . $response->get_error_message() ) );
	}

	$body       = json_decode( wp_remote_retrieve_body( $response ), true );
	$remote_glb = esc_url_raw( (string) ( $body['model_mesh']['url'] ?? ( $body['mesh']['url'] ?? '' ) ) );

	if ( empty( $remote_glb ) ) {
		wp_send_json_error( array( 'message' => 'API không trả về file .glb (Kiểm tra lại URL ảnh phải là public HTTPS, không phải localhost).' ) );
	}

	// SSRF guard: strictly enforce HTTPS and allowlisted Fal.ai storage hosts before downloading.
	$parsed_scheme = strtolower( (string) wp_parse_url( $remote_glb, PHP_URL_SCHEME ) );
	$parsed_host   = strtolower( (string) wp_parse_url( $remote_glb, PHP_URL_HOST ) );
	$is_fal_host   = (
		'fal.media' === $parsed_host ||
		str_ends_with( $parsed_host, '.fal.media' ) ||
		'storage.googleapis.com' === $parsed_host
	);
	if ( 'https' !== $parsed_scheme || ! $is_fal_host ) {
		wp_send_json_error( array( 'message' => 'URL mô hình 3D trả về từ API không nằm trong danh sách tên miền tin cậy.' ), 400 );
	}

	// Safely download remote GLB with SSRF protection & 50MB cap.
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$dl_response = wp_safe_remote_get(
		$remote_glb,
		array(
			'timeout'             => 60,
			'reject_unsafe_urls'  => true,
			'limit_response_size' => 50 * MB_IN_BYTES,
		)
	);
	if ( is_wp_error( $dl_response ) || 200 !== (int) wp_remote_retrieve_response_code( $dl_response ) ) {
		wp_send_json_error( array( 'message' => 'Không thể tải an toàn tệp .glb từ máy chủ Fal.ai.' ), 502 );
	}

	$glb_bytes = wp_remote_retrieve_body( $dl_response );
	if ( ! is_string( $glb_bytes ) || strlen( $glb_bytes ) < 12 || 'glTF' !== substr( $glb_bytes, 0, 4 ) ) {
		wp_send_json_error( array( 'message' => 'Tệp tải về không phải định dạng nhị phân glTF (.glb) hợp lệ.' ), 400 );
	}

	$tmp = wp_tempnam( 'despace-3d-product-' . $product_id . '.glb' );
	if ( ! $tmp || false === file_put_contents( $tmp, $glb_bytes ) ) {
		if ( $tmp ) {
			@unlink( $tmp );
		}
		wp_send_json_error( array( 'message' => 'Không thể lưu tệp tạm .glb trên máy chủ.' ), 500 );
	}

	$file_array = array(
		'name'     => 'despace-3d-product-' . $product_id . '.glb',
		'tmp_name' => $tmp,
	);
	$attach_id  = media_handle_sideload( $file_array, $product_id );
	if ( is_wp_error( $attach_id ) ) {
		@unlink( $tmp );
		wp_send_json_error( array( 'message' => 'Không thể nhập tệp .glb vào Media Library.' ), 500 );
	}

	$local_glb_url = wp_get_attachment_url( $attach_id );
	update_post_meta( $product_id, '_despace_glb_attachment_id', (int) $attach_id );
	update_post_meta( $product_id, '_despace_glb_url', esc_url_raw( $local_glb_url ) );
	update_post_meta( $product_id, '_despace_model_glb', esc_url_raw( $local_glb_url ) );
	update_post_meta( $product_id, '_despace_3d_status', 'ai_glb_ready' );

	wp_send_json_success( array( 'glb_url' => $local_glb_url ) );
} );

/**
 * 5. Helper lấy dữ liệu 3D đầy đủ của sản phẩm
 */
function despace_get_product_3d_data( $product_id ) {
	global $wpdb;
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return array();
	}

	$glb_url  = '';
	$usdz_url = '';

	// 1. First priority: Check centralized wp_despace_product_3d_models (memoized table check)
	static $has_3d_table = null;
	$target_table = $wpdb->prefix . 'despace_product_3d_models';
	if ( null === $has_3d_table ) {
		$has_3d_table = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $target_table ) ) ) === $target_table );
	}
	if ( $has_3d_table ) {
		$db_model = $wpdb->get_row( $wpdb->prepare( "SELECT glb_url, usdz_url, ar_enabled, model_status FROM $target_table WHERE product_id = %d LIMIT 1", $product_id ) );
		if ( $db_model && $db_model->model_status === 'published' && ! empty( $db_model->glb_url ) ) {
			$glb_url  = $db_model->glb_url;
			$usdz_url = $db_model->usdz_url;
		}
	}

	// 2. Fallback: Check postmeta keys
	if ( empty( $glb_url ) ) {
		$glb_url = get_post_meta( $product_id, '_despace_model_glb', true )
			?: get_post_meta( $product_id, '_ax_model_glb_url', true )
			?: get_post_meta( $product_id, '_glb_file', true )
			?: get_post_meta( $product_id, '_ar_glb_url', true )
			?: get_post_meta( $product_id, '_model_3d', true )
			?: get_post_meta( $product_id, '_model_glb', true );
	}
	if ( is_numeric( $glb_url ) ) {
		$glb_url = wp_get_attachment_url( $glb_url );
	}

	if ( empty( $usdz_url ) ) {
		$usdz_url = get_post_meta( $product_id, '_despace_model_usdz', true )
			?: get_post_meta( $product_id, '_ax_model_usdz_url', true )
			?: get_post_meta( $product_id, '_usdz_file', true )
			?: get_post_meta( $product_id, '_ar_usdz_url', true )
			?: get_post_meta( $product_id, '_model_usdz', true );
	}
	if ( is_numeric( $usdz_url ) ) {
		$usdz_url = wp_get_attachment_url( $usdz_url );
	}

	// Safety: Discard fake sample models
	if ( strpos( $glb_url, 'GlamVelvetSofa' ) !== false || strpos( $glb_url, 'SheenChair' ) !== false ) {
		$glb_url = '';
	}
	if ( strpos( $usdz_url, 'GlamVelvetSofa' ) !== false || strpos( $usdz_url, 'SheenChair' ) !== false ) {
		$usdz_url = '';
	}

	if ( $glb_url && strpos( $glb_url, 'http' ) !== 0 ) {
		$glb_url = home_url( '/' . ltrim( $glb_url, '/' ) );
	}
	if ( $usdz_url && strpos( $usdz_url, 'http' ) !== 0 ) {
		$usdz_url = home_url( '/' . ltrim( $usdz_url, '/' ) );
	}

	// Append local filemtime cache-buster so browsers never serve an outdated cached GLB/USDZ
	$upload_dir = wp_get_upload_dir();
	if ( ! empty( $upload_dir['baseurl'] ) && ! empty( $upload_dir['basedir'] ) ) {
		foreach ( array( 'glb_url', 'usdz_url' ) as $u_var ) {
			if ( ! empty( $$u_var ) && false === strpos( $$u_var, '?' ) && 0 === strpos( $$u_var, $upload_dir['baseurl'] ) ) {
				$rel_path  = substr( $$u_var, strlen( $upload_dir['baseurl'] ) );
				$disk_file = wp_normalize_path( $upload_dir['basedir'] . $rel_path );
				if ( file_exists( $disk_file ) ) {
					$$u_var = add_query_arg( 'v', (string) filemtime( $disk_file ), $$u_var );
				}
			}
		}
	}

	$image_url = wp_get_attachment_image_url( $product->get_image_id(), 'full' );
	if ( ! $image_url ) {
		$image_url = wc_placeholder_img_src( 'full' );
	}

	// Xác định category type
	$slug = strtolower( $product->get_slug() );
	$title = mb_strtolower( $product->get_name(), 'UTF-8' );
	$terms = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'names' ) );
	$cat_names = is_array( $terms ) ? mb_strtolower( implode( ' ', $terms ), 'UTF-8' ) : '';
	$combined = $title . ' ' . $slug . ' ' . $cat_names;

	$cat_type = 'cabinet';
	if (
		strpos( $title, 'tủ' ) !== false ||
		strpos( $title, 'kệ' ) !== false ||
		strpos( $slug, 'cabinet' ) !== false ||
		strpos( $slug, 'storage' ) !== false ||
		strpos( $slug, 'rack' ) !== false ||
		strpos( $slug, 'metro' ) !== false ||
		strpos( $combined, 'shoe' ) !== false
	) {
		$cat_type = 'cabinet';
	} elseif (
		strpos( $title, 'ghế' ) !== false ||
		strpos( $slug, 'chair' ) !== false ||
		strpos( $slug, 'armchair' ) !== false ||
		strpos( $slug, 'lounge' ) !== false ||
		strpos( $slug, 'stool' ) !== false ||
		strpos( $title, 'chair' ) !== false ||
		strpos( $title, 'armchair' ) !== false
	) {
		if ( strpos( $title, 'sofa' ) !== false || strpos( $slug, 'sofa' ) !== false || strpos( $slug, 'sectional' ) !== false ) {
			$cat_type = 'sofa';
		} else {
			$cat_type = 'chair';
		}
	} elseif ( strpos( $title, 'sofa' ) !== false || strpos( $slug, 'sofa' ) !== false || strpos( $slug, 'couch' ) !== false ) {
		$cat_type = 'sofa';
	} elseif ( strpos( $title, 'bàn' ) !== false || strpos( $slug, 'table' ) !== false || strpos( $slug, 'desk' ) !== false ) {
		$cat_type = 'table';
	} elseif ( strpos( $title, 'đèn' ) !== false || strpos( $slug, 'lamp' ) !== false || strpos( $slug, 'light' ) !== false ) {
		$cat_type = 'lamp';
	} elseif ( strpos( $title, 'giường' ) !== false || strpos( $slug, 'bed' ) !== false ) {
		$cat_type = 'bed';
	} elseif ( strpos( $combined, 'sofa' ) !== false ) {
		$cat_type = 'sofa';
	} elseif ( strpos( $combined, 'table' ) !== false || strpos( $combined, 'desk' ) !== false ) {
		$cat_type = 'table';
	} elseif ( strpos( $combined, 'lamp' ) !== false || strpos( $combined, 'light' ) !== false ) {
		$cat_type = 'lamp';
	} elseif ( strpos( $combined, 'chair' ) !== false ) {
		$cat_type = 'chair';
	}

	// Màu sắc mặc định
	$default_color = '#1c1917';
	if ( strpos( $combined, 'white' ) !== false || strpos( $combined, 'ivory' ) !== false ) {
		$default_color = '#f5f5f0';
	} elseif ( strpos( $combined, 'brown' ) !== false || strpos( $combined, 'walnut' ) !== false || strpos( $combined, 'wood' ) !== false ) {
		$default_color = '#5c3a21';
	}

	return array(
		'product_id'    => $product_id,
		'glb_url'       => $glb_url ? esc_url( $glb_url ) : '',
		'usdz_url'      => $usdz_url ? esc_url( $usdz_url ) : '',
		'has_3d'        => ! empty( $glb_url ),
		'image_url'     => $image_url ? esc_url( $image_url ) : '',
		'category_type' => $cat_type,
		'default_color' => $default_color,
		'name'          => $product->get_name(),
		'price_html'    => $product->get_price_html(),
	);
}

