<?php
/**
 * DeSpace — Integrated WordPress Admin "Dựng 3D" Studio Page
 *
 * Brings the complete photo-to-3D PBR v4.0 blueprint workflow directly into the
 * WordPress Admin Cockpit: upload multi-angle product photos, analyze geometry &
 * colors (Gemini 2.5 Flash Vision + offline Canvas palette extraction), preview
 * interactive articulated 3D models in real time with Three.js, compile native
 * Khronos .GLB + 64-byte aligned Apple AR .USDZ right in the browser, and
 * publish the finished WooCommerce product with 3D/AR attached in one click.
 *
 * @package DeSpace\Product3D
 */

namespace DeSpace\Product3D;

defined( 'ABSPATH' ) || exit;

/**
 * Class Builder3DStudioPage
 */
class Builder3DStudioPage {

	/**
	 * Admin page slug.
	 */
	public const PAGE_SLUG = 'despace-3d-builder';

	/**
	 * Nonce actions.
	 */
	public const NONCE_ANALYZE = 'despace_3d_builder_analyze';
	public const NONCE_PUBLISH = 'despace_3d_builder_publish';

	/**
	 * Default Vision AI model & thinking level (Gemini 4 Neon).
	 */
	public const DEFAULT_VISION_MODEL   = 'gemini-4-neon';
	public const DEFAULT_THINKING_LEVEL = 'high';

	/**
	 * Supported Gemini Vision models for photo-to-3D architectural analysis.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_supported_vision_models(): array {
		return array(
			'gemini-4-neon'     => array(
				'label'           => 'Gemini 4 Neon (Mới nhất • Khuyên dùng)',
				'short'           => 'Gemini 4 Neon',
				'is_gemini_4'     => true,
				'thinking_levels' => array( 'low', 'medium', 'high', 'xhigh' ),
				'default_level'   => 'high',
			),
			'gemini-4-carbon'   => array(
				'label'           => 'Gemini 4 Carbon (Phân tích kiến trúc sâu)',
				'short'           => 'Gemini 4 Carbon',
				'is_gemini_4'     => true,
				'thinking_levels' => array( 'low', 'medium', 'high' ),
				'default_level'   => 'medium',
			),
			'gemini-4-argon'    => array(
				'label'           => 'Gemini 4 Argon (Cân bằng tốc độ & chi tiết)',
				'short'           => 'Gemini 4 Argon',
				'is_gemini_4'     => true,
				'thinking_levels' => array( 'low', 'medium', 'high' ),
				'default_level'   => 'medium',
			),
			'gemini-4-hydrogen' => array(
				'label'           => 'Gemini 4 Hydrogen (Siêu tốc độ)',
				'short'           => 'Gemini 4 Hydrogen',
				'is_gemini_4'     => true,
				'thinking_levels' => array( 'low', 'medium', 'high', 'xhigh' ),
				'default_level'   => 'medium',
			),
			'gemini-3.8-flash'  => array(
				'label'           => 'Gemini 3.8 Flash (Vision nhanh)',
				'short'           => 'Gemini 3.8 Flash',
				'is_gemini_4'     => false,
				'thinking_levels' => array(),
				'default_level'   => '',
			),
			'gemini-2.5-flash'  => array(
				'label'           => 'Gemini 2.5 Flash (Dự phòng Free Tier)',
				'short'           => 'Gemini 2.5 Flash',
				'is_gemini_4'     => false,
				'thinking_levels' => array(),
				'default_level'   => '',
			),
		);
	}

	/**
	 * Resolve configured default Vision model ID.
	 */
	public static function get_default_vision_model(): string {
		$models = self::get_supported_vision_models();
		$saved  = function_exists( 'get_option' ) ? sanitize_key( (string) get_option( 'despace_gemini_vision_model', '' ) ) : '';
		return isset( $models[ $saved ] ) ? $saved : self::DEFAULT_VISION_MODEL;
	}

	/**
	 * Resolve configured default thinking level for Gemini 4 models.
	 */
	public static function get_default_thinking_level(): string {
		$allowed = array( 'low', 'medium', 'high', 'xhigh' );
		$saved   = function_exists( 'get_option' ) ? sanitize_key( (string) get_option( 'despace_gemini_thinking_level', '' ) ) : '';
		return in_array( $saved, $allowed, true ) ? $saved : self::DEFAULT_THINKING_LEVEL;
	}

	/**
	 * Build a standards-compliant Gemini generateContent request body (Gemini 4 thinkingConfig + JSON output).
	 *
	 * @param string                          $model_id       Target Gemini model ID.
	 * @param string                          $sys_prompt     System instruction text.
	 * @param array<int, array<string,mixed>> $image_parts    Inline image parts (1-4 angles).
	 * @param string                          $user_text      User prompt text.
	 * @param string                          $thinking_level Requested thinkingLevel for Gemini 4 models.
	 * @return array<string, mixed>
	 */
	public static function build_gemini_request_body(
		string $model_id,
		string $sys_prompt,
		array $image_parts,
		string $user_text,
		string $thinking_level = self::DEFAULT_THINKING_LEVEL
	): array {
		$models = self::get_supported_vision_models();
		$spec   = $models[ $model_id ] ?? $models[ self::DEFAULT_VISION_MODEL ];
		$parts  = $image_parts;
		$parts[] = array( 'text' => $user_text );

		$gen_cfg = array(
			'responseMimeType' => 'application/json',
		);

		if ( ! empty( $spec['is_gemini_4'] ) ) {
			$allowed_levels = is_array( $spec['thinking_levels'] ?? null ) ? $spec['thinking_levels'] : array( 'low', 'medium', 'high' );
			$level          = in_array( $thinking_level, $allowed_levels, true )
				? $thinking_level
				: ( in_array( 'high', $allowed_levels, true ) ? 'high' : (string) ( $spec['default_level'] ?? 'medium' ) );

			// Gemini 4 uses thinkingConfig.thinkingLevel (thinkingBudget is deprecated and causes HTTP 400 if paired).
			$gen_cfg['thinkingConfig']  = array(
				'thinkingLevel' => $level,
			);
			$gen_cfg['maxOutputTokens'] = 4096;
		} else {
			$gen_cfg['temperature']     = 0.2;
			$gen_cfg['maxOutputTokens'] = 1500;
		}

		return array(
			'systemInstruction' => array(
				'parts' => array( array( 'text' => $sys_prompt ) ),
			),
			'contents'          => array(
				array(
					'role'  => 'user',
					'parts' => $parts,
				),
			),
			'generationConfig'  => $gen_cfg,
		);
	}

	/**
	 * Extract non-thought text content from a Gemini generateContent response (Gemini 4 thinking-safe).
	 *
	 * @param array<string, mixed> $decoded Decoded JSON response from Gemini API.
	 * @return string
	 */
	public static function extract_gemini_response_text( array $decoded ): string {
		$parts = $decoded['candidates'][0]['content']['parts'] ?? array();
		if ( ! is_array( $parts ) ) {
			return '';
		}
		$text = '';
		foreach ( $parts as $part ) {
			if ( ! is_array( $part ) || ! empty( $part['thought'] ) ) {
				continue;
			}
			if ( isset( $part['text'] ) && is_string( $part['text'] ) ) {
				$text .= $part['text'];
			}
		}
		return trim( (string) preg_replace( '/^```(?:json)?\s*|\s*```$/m', '', trim( $text ) ) );
	}

	/**
	 * Singleton guard.
	 *
	 * @var bool
	 */
	private static bool $initialized = false;

	/**
	 * Register WordPress hooks.
	 */
	public static function init(): void {
		if ( self::$initialized ) {
			return;
		}
		self::$initialized = true;

		if ( ! function_exists( 'add_action' ) ) {
			return;
		}

		add_action( 'admin_menu', array( __CLASS__, 'register_standalone_menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'script_loader_tag', array( __CLASS__, 'filter_module_script_tag' ), 10, 3 );

		add_action( 'wp_ajax_despace_3d_builder_analyze', array( __CLASS__, 'ajax_analyze_photo' ) );
		add_action( 'wp_ajax_despace_3d_builder_publish', array( __CLASS__, 'ajax_publish_product' ) );
	}

	/**
	 * Check whether the current user can access the Dựng 3D studio.
	 */
	public static function can_access(): bool {
		if ( ! function_exists( 'current_user_can' ) ) {
			return false;
		}
		return current_user_can( 'manage_despace_3d' )
			|| current_user_can( 'manage_woocommerce' )
			|| current_user_can( 'manage_options' );
	}

	/**
	 * Check whether the current user can create/publish WooCommerce products with 3D models.
	 */
	public static function can_publish(): bool {
		if ( ! self::can_access() ) {
			return false;
		}
		return current_user_can( 'edit_products' )
			|| current_user_can( 'edit_despace_products' )
			|| current_user_can( 'manage_woocommerce' )
			|| current_user_can( 'manage_options' );
	}

	/**
	 * Register standalone admin menu fallback when unified DeSpace Cockpit is not active.
	 */
	public static function register_standalone_menu(): void {
		if ( function_exists( 'despace_register_admin_hub_menu' ) ) {
			return;
		}
		if ( ! self::can_access() ) {
			return;
		}
		$cap = current_user_can( 'manage_despace_3d' ) ? 'manage_despace_3d' : 'manage_woocommerce';
		add_menu_page(
			'DeSpace — Dựng 3D',
			'Dựng 3D',
			$cap,
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-hammer',
			58
		);
	}

	/**
	 * Emit type="module" for our ES module Three.js builder script.
	 *
	 * @param string $tag    Original script tag.
	 * @param string $handle Script handle.
	 * @param string $src    Script src.
	 * @return string
	 */
	public static function filter_module_script_tag( string $tag, string $handle, string $src ): string {
		if ( 'despace-3d-builder' !== $handle ) {
			return $tag;
		}
		if ( false !== strpos( $tag, 'type="module"' ) || false !== strpos( $tag, "type='module'" ) ) {
			return $tag;
		}
		if ( preg_match( '/\btype=[\'"][^\'"]*[\'"]/', $tag ) ) {
			return (string) preg_replace( '/\btype=[\'"][^\'"]*[\'"]/', 'type="module"', $tag, 1 );
		}
		return (string) preg_replace( '/<script\b/', '<script type="module"', $tag, 1 );
	}

	/**
	 * Enqueue styles, ES module script, and localized configuration strictly on Dựng 3D screen.
	 *
	 * @param string $hook_suffix Current admin hook suffix.
	 */
	public static function enqueue_assets( string $hook_suffix ): void {
		if ( false === strpos( $hook_suffix, self::PAGE_SLUG ) ) {
			return;
		}
		if ( ! self::can_access() ) {
			return;
		}

		$css_path = DESPACE_CORE_PATH . 'assets/css/despace-3d-builder.css';
		$js_path  = DESPACE_CORE_PATH . 'assets/js/despace-3d-builder.js';
		$css_ver  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : DESPACE_CORE_VERSION;
		$js_ver   = file_exists( $js_path ) ? (string) filemtime( $js_path ) : DESPACE_CORE_VERSION;

		wp_enqueue_style(
			'despace-3d-builder',
			DESPACE_CORE_URL . 'assets/css/despace-3d-builder.css',
			array(),
			$css_ver
		);

		wp_enqueue_script(
			'despace-3d-builder',
			DESPACE_CORE_URL . 'assets/js/despace-3d-builder.js',
			array(),
			$js_ver,
			true
		);

		$three_vendor_url = trailingslashit( content_url( 'themes/despace-child/assets/vendor/three' ) );
		if ( function_exists( 'get_stylesheet_directory' ) && file_exists( get_stylesheet_directory() . '/assets/vendor/three/three.module.min.js' ) ) {
			$three_vendor_url = trailingslashit( get_stylesheet_directory_uri() . '/assets/vendor/three' );
		}

		$config = array(
			'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
			'analyzeNonce'    => wp_create_nonce( self::NONCE_ANALYZE ),
			'publishNonce'    => wp_create_nonce( self::NONCE_PUBLISH ),
			'threeVendorUrl'  => $three_vendor_url,
			'hasGeminiKey'    => '' !== self::get_gemini_api_key(),
			'defaultAiModel'  => self::get_default_vision_model(),
			'defaultThinking' => self::get_default_thinking_level(),
			'aiModels'        => self::get_supported_vision_models(),
			'aiSettingsUrl'   => admin_url( 'admin.php?page=despace-3d-manager&tab=ai' ),
			'managerUrl'      => admin_url( 'admin.php?page=despace-3d-manager' ),
			'suggestedSku'    => self::suggest_next_sku(),
			'canPublish'      => self::can_publish(),
			'categories'      => self::get_product_categories(),
		);

		wp_add_inline_script(
			'despace-3d-builder',
			'window.DESPACE_3D_BUILDER_CONFIG = ' . wp_json_encode( $config ) . ';',
			'before'
		);
	}

	/**
	 * Fetch Gemini API key from env, constant, or WP option.
	 */
	private static function get_gemini_api_key(): string {
		$env_key = getenv( 'GEMINI_API_KEY' );
		if ( is_string( $env_key ) && '' !== trim( $env_key ) ) {
			return trim( $env_key );
		}
		if ( defined( 'DESPACE_GEMINI_API_KEY' ) && '' !== trim( (string) DESPACE_GEMINI_API_KEY ) ) {
			return trim( (string) DESPACE_GEMINI_API_KEY );
		}
		if ( function_exists( 'get_option' ) ) {
			return trim( (string) get_option( 'despace_gemini_api_key', '' ) );
		}
		return '';
	}

	/**
	 * Suggest next sequential AXG-STR-NNN SKU based on existing WooCommerce catalog.
	 */
	public static function suggest_next_sku(): string {
		global $wpdb;
		$max_num = 40;
		if ( isset( $wpdb->postmeta ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$skus = $wpdb->get_col(
				"SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_sku' AND meta_value LIKE 'AXG-STR-%'"
			);
			if ( is_array( $skus ) ) {
				foreach ( $skus as $sku ) {
					if ( preg_match( '/^AXG-STR-(\d+)$/i', (string) $sku, $m ) ) {
						$n = (int) $m[1];
						if ( $n > $max_num ) {
							$max_num = $n;
						}
					}
				}
			}
		}
		return sprintf( 'AXG-STR-%03d', $max_num + 1 );
	}

	/**
	 * Load WooCommerce product categories for the dropdown.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function get_product_categories(): array {
		if ( ! function_exists( 'get_terms' ) ) {
			return array();
		}
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return array();
		}
		$out = array();
		foreach ( $terms as $term ) {
			if ( 'uncategorized' === $term->slug ) {
				continue;
			}
			$out[] = array(
				'id'   => (int) $term->term_id,
				'slug' => (string) $term->slug,
				'name' => (string) $term->name,
			);
		}
		return $out;
	}

	/**
	 * AJAX Handler: Analyze uploaded product photo(s) via Gemini 4 Neon Vision (with automatic fallback chain).
	 */
	public static function ajax_analyze_photo(): void {
		check_ajax_referer( self::NONCE_ANALYZE, 'nonce' );

		if ( ! self::can_access() ) {
			wp_send_json_error(
				array( 'message' => 'Bạn không có quyền sử dụng công cụ Dựng 3D.' ),
				403
			);
		}

		$hint_name     = isset( $_POST['product_name'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['product_name'] ) ) : '';
		$models        = self::get_supported_vision_models();
		$req_model     = isset( $_POST['ai_model'] ) ? sanitize_key( (string) wp_unslash( $_POST['ai_model'] ) ) : self::get_default_vision_model();
		$selected_mod  = isset( $models[ $req_model ] ) ? $req_model : self::get_default_vision_model();
		$req_thinking  = isset( $_POST['thinking_level'] ) ? sanitize_key( (string) wp_unslash( $_POST['thinking_level'] ) ) : self::get_default_thinking_level();
		$allowed_mimes = array( 'image/jpeg', 'image/png', 'image/webp' );

		// Support multi-angle photo array (images_json) or single image_base64 payload.
		$raw_images = array();
		if ( ! empty( $_POST['images_json'] ) ) {
			$decoded_imgs = json_decode( (string) wp_unslash( $_POST['images_json'] ), true );
			if ( is_array( $decoded_imgs ) ) {
				$raw_images = array_slice( $decoded_imgs, 0, 4 );
			}
		}
		if ( empty( $raw_images ) && ! empty( $_POST['image_base64'] ) ) {
			$raw_images[] = array(
				'angle'       => 'front',
				'mime'        => isset( $_POST['image_mime'] ) ? (string) wp_unslash( $_POST['image_mime'] ) : 'image/jpeg',
				'data_base64' => (string) wp_unslash( $_POST['image_base64'] ),
			);
		}

		if ( empty( $raw_images ) ) {
			wp_send_json_error( array( 'message' => 'Vui lòng tải lên ít nhất 1 ảnh sản phẩm để phân tích.' ), 400 );
		}

		$image_parts  = array();
		$angle_labels = array();
		foreach ( $raw_images as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$b64  = trim( (string) ( $item['data_base64'] ?? '' ) );
			$mime = sanitize_mime_type( (string) ( $item['mime'] ?? 'image/jpeg' ) );
			if ( false !== strpos( $b64, ',' ) ) {
				$split = explode( ',', $b64, 2 );
				$b64   = $split[1];
			}
			if ( ! in_array( $mime, $allowed_mimes, true ) ) {
				$mime = 'image/jpeg';
			}
			$bytes = base64_decode( $b64, true );
			if ( false === $bytes || strlen( $bytes ) < 64 || strlen( $bytes ) > 6 * 1024 * 1024 ) {
				continue;
			}
			$angle          = sanitize_key( (string) ( $item['angle'] ?? 'front' ) );
			$angle_labels[] = $angle;
			$image_parts[]  = array(
				'inlineData' => array(
					'mimeType' => $mime,
					'data'     => $b64,
				),
			);
		}

		if ( empty( $image_parts ) ) {
			wp_send_json_error( array( 'message' => 'Ảnh tải lên không hợp lệ hoặc vượt quá 6MB.' ), 400 );
		}

		$api_key = self::get_gemini_api_key();
		if ( '' === $api_key ) {
			wp_send_json_success(
				array(
					'mode'    => 'offline_palette',
					'message' => 'Chưa cấu hình Google Gemini API Key — đã chuyển sang chế độ hút màu gỗ & PBR offline ngay trên trình duyệt.',
				)
			);
		}

		$sys_prompt = <<<'PROMPT'
You are a senior furniture 3D CAD architect for DeSpace Luxury Furniture.
Carefully inspect ALL uploaded product photo angles and output ONLY a single raw JSON object (no markdown fences, no prose) describing the furniture piece's exact architectural silhouette, physical dimensions, doors, drawers, interior shelves, hardware, legs, and calibrated PBR surface materials.

Allowed enum values:
- archetype: "shoe_cabinet" | "cabinet" | "wardrobe" | "bookcase" | "sofa" | "chair" | "table" | "bed" | "lamp"
- door_style: "flat" | "open_louver" | "vent_slot" | "grooved" | "glass_framed" | "mirror" | "x_brace" | "quilted_weave" | "barn_door" | "panel_recessed"
- handle_style: "bar" | "curved_bow" | "cup" | "knob" | "wood_block" | "recessed" | "none"
- handle_pos: "edge_mid" | "edge_top" | "center" | "top_bar"
- handle_mat: "dark_iron" | "matte_black" | "chrome" | "brass" | "oak_natural" | "white_matte"
- leg_style: "tapered_square" | "tapered_round" | "a_frame" | "steel_frame" | "plinth" | "none"
- preset names (for primary_preset, secondary_preset, top_preset, accent_preset, interior_preset):
  "oak_natural", "oak_honey", "oak_smoked", "oak_warm_grey", "oak_light_ash", "oak_rustic", "oak_amber",
  "walnut_medium", "walnut_dark", "walnut_espresso", "brown_mocha", "white_pure", "white_cream",
  "beige_linen", "grey_warm_taupe", "grey_slate_blue", "charcoal_matte", "black_matte",
  "fabric_charcoal_quilted", "wood_basketweave", "metal_dark_iron", "metal_black_steel",
  "metal_chrome", "metal_brass"

Return exact JSON keys:
{
  "name_vi": "Tên sản phẩm gợi ý bằng tiếng Việt",
  "name_en": "English product name",
  "archetype": "shoe_cabinet",
  "width": 120,
  "depth": 38,
  "height": 110,
  "doors": 2,
  "drawers": 1,
  "shelves": 4,
  "door_style": "flat",
  "handle_style": "bar",
  "handle_pos": "edge_mid",
  "handle_mat": "matte_black",
  "leg_style": "tapered_square",
  "leg_h": 14,
  "open_center_niche": false,
  "open_top_niche": false,
  "external_drawer": false,
  "has_sliding_door": false,
  "has_lock": false,
  "thick_top": false,
  "asymmetric_shelves": false,
  "glass_cubbies": false,
  "stacked_lock_tiers": false,
  "primary_preset": "oak_natural",
  "secondary_preset": "oak_natural",
  "top_preset": "oak_natural",
  "accent_preset": "metal_black_steel",
  "interior_preset": "oak_light_ash",
  "primary_hex": "#c89b6e",
  "secondary_hex": "#b7865a",
  "top_hex": "#c89b6e",
  "notes_vi": "Tóm tắt ngắn 1 câu bằng tiếng Việt về kiến trúc, kiểu cánh, tay nắm, chân và tông màu gỗ nhận diện được."
}
PROMPT;

		$user_text = sprintf(
			'Phân tích chi tiết sản phẩm nội thất từ %d góc ảnh (%s) để dựng mô hình 3D chuẩn tỷ lệ, đúng số cánh cửa, kiểu mặt cánh, số ngăn kéo, vị trí tay nắm, kiểu chân đế và mã màu hex chính xác nhất.',
			count( $image_parts ),
			implode( ', ', $angle_labels )
		);
		if ( '' !== $hint_name ) {
			$user_text .= ' Tên sản phẩm gợi ý: ' . $hint_name;
		}

		// Build automatic fallback chain starting with the user's selected model (default: gemini-4-neon).
		$candidate_models = array_values(
			array_unique(
				array(
					$selected_mod,
					'gemini-4-hydrogen',
					'gemini-3.8-flash',
					'gemini-2.5-flash',
				)
			)
		);

		$parsed        = null;
		$used_model    = '';
		$last_http     = 0;
		$last_err_text = '';

		foreach ( $candidate_models as $model_id ) {
			if ( ! isset( $models[ $model_id ] ) ) {
				continue;
			}
			$endpoint = sprintf(
				'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
				rawurlencode( $model_id )
			);
			$body     = self::build_gemini_request_body( $model_id, $sys_prompt, $image_parts, $user_text, $req_thinking );
			$timeout  = ! empty( $models[ $model_id ]['is_gemini_4'] ) ? 45 : 25;

			$resp = wp_remote_post(
				$endpoint,
				array(
					'timeout' => $timeout,
					'headers' => array(
						'Content-Type'   => 'application/json',
						'x-goog-api-key' => $api_key,
					),
					'body'    => wp_json_encode( $body ),
				)
			);

			if ( is_wp_error( $resp ) ) {
				$last_err_text = $resp->get_error_message();
				continue;
			}

			$http_code = (int) wp_remote_retrieve_response_code( $resp );
			$last_http = $http_code;
			$resp_body = (string) wp_remote_retrieve_body( $resp );
			$decoded   = json_decode( $resp_body, true );

			if ( 200 !== $http_code || ! is_array( $decoded ) ) {
				$last_err_text = (string) ( $decoded['error']['message'] ?? ( 'HTTP ' . $http_code ) );
				// Invalid API key (401) won't succeed on fallback models either; stop immediately.
				if ( 401 === $http_code ) {
					break;
				}
				continue;
			}

			$raw_txt = self::extract_gemini_response_text( $decoded );
			$cand    = json_decode( $raw_txt, true );
			if ( is_array( $cand ) ) {
				$parsed     = $cand;
				$used_model = $model_id;
				break;
			}
		}

		if ( ! is_array( $parsed ) || '' === $used_model ) {
			$reason = '' !== $last_err_text ? " ({$last_err_text})" : ( $last_http > 0 ? " (HTTP {$last_http})" : '' );
			wp_send_json_success(
				array(
					'mode'    => 'offline_palette',
					'message' => 'Không gọi được ' . ( $models[ $selected_mod ]['short'] ?? $selected_mod ) . $reason . ' — đã tự động chuyển sang bộ hút màu & PBR offline.',
				)
			);
		}

		$blueprint   = self::sanitize_blueprint( $parsed );
		$used_short  = (string) ( $models[ $used_model ]['short'] ?? $used_model );
		$is_fallback = ( $used_model !== $selected_mod );
		$prefix_note = $is_fallback
			? sprintf( '%s (tự chuyển từ %s • %d ảnh): ', $used_short, $models[ $selected_mod ]['short'] ?? $selected_mod, count( $image_parts ) )
			: sprintf( '%s (%d góc ảnh): ', $used_short, count( $image_parts ) );

		wp_send_json_success(
			array(
				'mode'            => 'gemini_vision',
				'model_used'      => $used_model,
				'model_label'     => $used_short,
				'fallback_from'   => $is_fallback ? $selected_mod : '',
				'angles_analyzed' => count( $image_parts ),
				'blueprint'       => $blueprint,
				'message'         => $prefix_note . ( ! empty( $blueprint['notes_vi'] )
					? $blueprint['notes_vi']
					: 'Đã nhận diện xong kiến trúc, tay nắm, chân đế và bảng màu vật liệu từ ảnh!' ),
			)
		);
	}

	/**
	 * Sanitize & clamp blueprint values against strict whitelists.
	 *
	 * @param array<string, mixed> $raw Raw blueprint data.
	 * @return array<string, mixed>
	 */
	public static function sanitize_blueprint( array $raw ): array {
		$archetypes   = array( 'shoe_cabinet', 'cabinet', 'wardrobe', 'bookcase', 'sofa', 'chair', 'table', 'bed', 'lamp' );
		$door_styles  = array( 'flat', 'open_louver', 'vent_slot', 'grooved', 'glass_framed', 'mirror', 'x_brace', 'quilted_weave', 'barn_door', 'panel_recessed' );
		$handle_style = array( 'bar', 'curved_bow', 'cup', 'knob', 'wood_block', 'recessed', 'none' );
		$handle_pos   = array( 'edge_mid', 'edge_top', 'center', 'top_bar' );
		$handle_mat   = array( 'dark_iron', 'matte_black', 'chrome', 'brass', 'oak_natural', 'white_matte' );
		$leg_styles   = array( 'tapered_square', 'tapered_round', 'a_frame', 'steel_frame', 'plinth', 'none' );
		$presets      = array(
			'oak_natural', 'oak_honey', 'oak_smoked', 'oak_warm_grey', 'oak_light_ash', 'oak_rustic', 'oak_amber',
			'walnut_medium', 'walnut_dark', 'walnut_espresso', 'brown_mocha', 'white_pure', 'white_cream',
			'beige_linen', 'grey_warm_taupe', 'grey_slate_blue', 'charcoal_matte', 'black_matte',
			'fabric_charcoal_quilted', 'wood_basketweave', 'metal_dark_iron', 'metal_black_steel',
			'metal_chrome', 'metal_brass',
		);

		$pick = static function ( $val, array $allowed, string $default ): string {
			$s = sanitize_key( (string) $val );
			return in_array( $s, $allowed, true ) ? $s : $default;
		};
		$hex  = static function ( $val, string $fallback ): string {
			$s = trim( (string) $val );
			return preg_match( '/^#[0-9a-fA-F]{6}$/', $s ) ? strtolower( $s ) : $fallback;
		};

		return array(
			'name_vi'            => sanitize_text_field( (string) ( $raw['name_vi'] ?? '' ) ),
			'name_en'            => sanitize_text_field( (string) ( $raw['name_en'] ?? '' ) ),
			'archetype'          => $pick( $raw['archetype'] ?? '', $archetypes, 'shoe_cabinet' ),
			'width'              => max( 25, min( 360, round( (float) ( $raw['width'] ?? 100 ), 1 ) ) ),
			'depth'              => max( 20, min( 240, round( (float) ( $raw['depth'] ?? 38 ), 1 ) ) ),
			'height'             => max( 30, min( 260, round( (float) ( $raw['height'] ?? 110 ), 1 ) ) ),
			'doors'              => max( 0, min( 4, (int) ( $raw['doors'] ?? 2 ) ) ),
			'drawers'            => max( 0, min( 5, (int) ( $raw['drawers'] ?? 1 ) ) ),
			'shelves'            => max( 1, min( 7, (int) ( $raw['shelves'] ?? 4 ) ) ),
			'door_style'         => $pick( $raw['door_style'] ?? '', $door_styles, 'flat' ),
			'handle_style'       => $pick( $raw['handle_style'] ?? '', $handle_style, 'bar' ),
			'handle_pos'         => $pick( $raw['handle_pos'] ?? '', $handle_pos, 'edge_mid' ),
			'handle_mat'         => $pick( $raw['handle_mat'] ?? '', $handle_mat, 'matte_black' ),
			'leg_style'          => $pick( $raw['leg_style'] ?? '', $leg_styles, 'tapered_square' ),
			'leg_h'              => max( 0, min( 45, round( (float) ( $raw['leg_h'] ?? 14 ), 1 ) ) ),
			'open_center_niche'  => ! empty( $raw['open_center_niche'] ),
			'open_top_niche'     => ! empty( $raw['open_top_niche'] ),
			'external_drawer'    => ! empty( $raw['external_drawer'] ),
			'has_sliding_door'   => ! empty( $raw['has_sliding_door'] ),
			'has_lock'           => ! empty( $raw['has_lock'] ),
			'thick_top'          => ! empty( $raw['thick_top'] ),
			'asymmetric_shelves' => ! empty( $raw['asymmetric_shelves'] ),
			'glass_cubbies'      => ! empty( $raw['glass_cubbies'] ),
			'stacked_lock_tiers' => ! empty( $raw['stacked_lock_tiers'] ),
			'primary_preset'     => $pick( $raw['primary_preset'] ?? '', $presets, 'oak_natural' ),
			'secondary_preset'   => $pick( $raw['secondary_preset'] ?? '', $presets, 'oak_natural' ),
			'top_preset'         => $pick( $raw['top_preset'] ?? ( $raw['primary_preset'] ?? '' ), $presets, 'oak_natural' ),
			'accent_preset'      => $pick( $raw['accent_preset'] ?? '', $presets, 'metal_black_steel' ),
			'interior_preset'    => $pick( $raw['interior_preset'] ?? '', $presets, 'oak_light_ash' ),
			'primary_hex'        => $hex( $raw['primary_hex'] ?? '', '' ),
			'secondary_hex'      => $hex( $raw['secondary_hex'] ?? '', '' ),
			'top_hex'            => $hex( $raw['top_hex'] ?? '', '' ),
			'accent_hex'         => $hex( $raw['accent_hex'] ?? '', '' ),
			'interior_hex'       => $hex( $raw['interior_hex'] ?? '', '' ),
			'use_custom_hex'     => ! empty( $raw['use_custom_hex'] ),
			'notes_vi'           => sanitize_text_field( (string) ( $raw['notes_vi'] ?? '' ) ),
		);
	}

	/**
	 * AJAX Handler: Save compiled .GLB + .USDZ + product photos & create/publish WooCommerce Product.
	 */
	public static function ajax_publish_product(): void {
		check_ajax_referer( self::NONCE_PUBLISH, 'nonce' );

		if ( ! self::can_publish() ) {
			wp_send_json_error(
				array( 'message' => 'Tài khoản của bạn chưa có quyền tạo sản phẩm mới kèm mô hình 3D.' ),
				403
			);
		}

		$meta_raw = isset( $_POST['meta_json'] ) ? (string) wp_unslash( $_POST['meta_json'] ) : '';
		$meta     = json_decode( $meta_raw, true );
		if ( ! is_array( $meta ) ) {
			wp_send_json_error( array( 'message' => 'Dữ liệu sản phẩm không hợp lệ.' ), 400 );
		}

		$name = sanitize_text_field( (string) ( $meta['name'] ?? '' ) );
		$sku  = strtoupper( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $meta['sku'] ?? '' ) ) );
		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => 'Vui lòng nhập tên sản phẩm.' ), 400 );
		}
		if ( '' === $sku ) {
			$sku = self::suggest_next_sku();
		}

		$allow_update = ! empty( $meta['allow_update_existing'] );
		$existing_id  = 0;
		if ( function_exists( 'wc_get_product_id_by_sku' ) ) {
			$existing_id = (int) wc_get_product_id_by_sku( $sku );
		}
		if ( $existing_id > 0 && ! $allow_update ) {
			wp_send_json_error(
				array(
					'message' => sprintf(
						'Mã SKU "%s" đã tồn tại (ID #%d). Hãy đổi sang mã SKU mới hoặc bật tùy chọn "Cho phép cập nhật nếu SKU đã tồn tại".',
						$sku,
						$existing_id
					),
				),
				409
			);
		}

		// Read compiled GLB binary from uploaded multipart file.
		$glb_b64  = '';
		$glb_size = 0;
		if ( ! empty( $_FILES['glb_file']['tmp_name'] ) && is_uploaded_file( $_FILES['glb_file']['tmp_name'] ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$glb_bytes = file_get_contents( $_FILES['glb_file']['tmp_name'] );
			if ( false === $glb_bytes || strlen( $glb_bytes ) < 20 || 'glTF' !== substr( $glb_bytes, 0, 4 ) ) {
				wp_send_json_error( array( 'message' => 'Tệp .GLB dựng ra không đạt chuẩn Khronos glTF 2.0.' ), 400 );
			}
			if ( strlen( $glb_bytes ) > 25 * 1024 * 1024 ) {
				wp_send_json_error( array( 'message' => 'Tệp .GLB vượt quá giới hạn 25MB.' ), 400 );
			}
			$glb_size = strlen( $glb_bytes );
			$glb_b64  = base64_encode( $glb_bytes );
		} else {
			wp_send_json_error( array( 'message' => 'Thiếu tệp mô hình 3D (.GLB) từ trình dựng.' ), 400 );
		}

		// Read compiled USDZ binary (optional but expected for Apple AR Quick Look).
		$usdz_b64  = '';
		$usdz_size = 0;
		if ( ! empty( $_FILES['usdz_file']['tmp_name'] ) && is_uploaded_file( $_FILES['usdz_file']['tmp_name'] ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$usdz_bytes = file_get_contents( $_FILES['usdz_file']['tmp_name'] );
			if ( false !== $usdz_bytes && strlen( $usdz_bytes ) >= 30 && strlen( $usdz_bytes ) <= 25 * 1024 * 1024 && "PK\x03\x04" === substr( $usdz_bytes, 0, 4 ) ) {
				$usdz_size = strlen( $usdz_bytes );
				$usdz_b64  = base64_encode( $usdz_bytes );
			}
		}

		// Read rendered 3D studio thumbnail PNG.
		$thumb_b64 = '';
		if ( ! empty( $_FILES['thumb_file']['tmp_name'] ) && is_uploaded_file( $_FILES['thumb_file']['tmp_name'] ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$thumb_bytes = file_get_contents( $_FILES['thumb_file']['tmp_name'] );
			if ( false !== $thumb_bytes && strlen( $thumb_bytes ) > 64 && strlen( $thumb_bytes ) <= 5 * 1024 * 1024 ) {
				$thumb_b64 = base64_encode( $thumb_bytes );
			}
		}

		// Collect uploaded multi-angle product photos.
		$angle_keys = array( 'front', 'perspective', 'side', 'back', 'top' );
		$images     = array();
		foreach ( $angle_keys as $angle ) {
			$field = 'photo_' . $angle;
			if ( ! empty( $_FILES[ $field ]['tmp_name'] ) && is_uploaded_file( $_FILES[ $field ]['tmp_name'] ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$photo_bytes = file_get_contents( $_FILES[ $field ]['tmp_name'] );
				if ( false !== $photo_bytes && strlen( $photo_bytes ) > 64 && strlen( $photo_bytes ) <= 5 * 1024 * 1024 ) {
					$images[] = array(
						'angle'       => $angle,
						'data_base64' => base64_encode( $photo_bytes ),
					);
				}
			}
		}

		// If the admin designed from scratch without uploading photos, use the crisp 3D studio render as product featured image!
		if ( empty( $images ) && '' !== $thumb_b64 ) {
			$images[] = array(
				'angle'       => 'front',
				'data_base64' => $thumb_b64,
			);
		}

		$blueprint = is_array( $meta['blueprint'] ?? null ) ? self::sanitize_blueprint( $meta['blueprint'] ) : array();
		$dims      = is_array( $meta['dimensions'] ?? null ) ? $meta['dimensions'] : array();
		$width     = max( 15.0, floatval( $dims['width'] ?? $blueprint['width'] ?? 100 ) );
		$depth     = max( 15.0, floatval( $dims['depth'] ?? $blueprint['depth'] ?? 38 ) );
		$height    = max( 20.0, floatval( $dims['height'] ?? $blueprint['height'] ?? 110 ) );

		$payload = array(
			'name'              => $name,
			'name_en'           => sanitize_text_field( (string) ( $meta['name_en'] ?? '' ) ),
			'sku'               => $sku,
			'regular_price'     => max( 0.0, floatval( $meta['regular_price'] ?? 3990000 ) ),
			'sale_price'        => max( 0.0, floatval( $meta['sale_price'] ?? 0 ) ),
			'stock_quantity'    => max( 0, intval( $meta['stock_quantity'] ?? 20 ) ),
			'category'          => sanitize_text_field( (string) ( $meta['category'] ?? '' ) ),
			'badge'             => sanitize_text_field( (string) ( $meta['badge'] ?? 'New' ) ),
			'color'             => sanitize_text_field( (string) ( $meta['material_label'] ?? '' ) ),
			'material'          => sanitize_text_field( (string) ( $meta['material_label'] ?? '' ) ),
			'short_description' => wp_kses_post( (string) ( $meta['short_description'] ?? '' ) ),
			'description'       => wp_kses_post( (string) ( $meta['description'] ?? '' ) ),
			'dimensions'        => array(
				'width'  => $width,
				'depth'  => $depth,
				'height' => $height,
			),
			'images'            => $images,
			'glb_base64'        => $glb_b64,
			'usdz_base64'       => $usdz_b64,
			'thumbnail_base64'  => $thumb_b64,
			'vertex_count'      => max( 0, intval( $meta['vertex_count'] ?? 0 ) ),
			'face_count'        => max( 0, intval( $meta['face_count'] ?? 0 ) ),
			'file_size'         => $glb_size,
		);

		if ( ! class_exists( 'DeSpace\\Product3D\\Desktop3DSyncModule' ) ) {
			wp_send_json_error( array( 'message' => 'Module đồng bộ 3D chưa sẵn sàng.' ), 500 );
		}

		$result = Desktop3DSyncModule::publish_product_from_desktop( $payload );
		if ( empty( $result['success'] ) || empty( $result['product_id'] ) ) {
			wp_send_json_error( array( 'message' => 'Không thể xuất bản sản phẩm mới. Vui lòng thử lại.' ), 500 );
		}

		$product_id = (int) $result['product_id'];

		// Persist blueprint JSON & v4.0 studio metadata alongside model.glb / model.usdz.
		$upload_dir = wp_upload_dir();
		$safe_sku   = preg_replace( '/[^A-Za-z0-9_-]/', '', sanitize_file_name( $sku ) ) ?: ( 'product-' . $product_id );
		$model_dir  = $upload_dir['basedir'] . '/3d/' . $safe_sku;
		if ( is_dir( $model_dir ) ) {
			$model_config = array(
				'sku'            => $sku,
				'product_id'     => $product_id,
				'name'           => $name,
				'engine_version' => '4.0-wp-admin-builder',
				'created_at'     => current_time( 'c' ),
				'dimensions_cm'  => array(
					'width'  => $width,
					'depth'  => $depth,
					'height' => $height,
				),
				'blueprint'      => $blueprint,
				'glb_bytes'      => $glb_size,
				'usdz_bytes'     => $usdz_size,
			);
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			@file_put_contents( $model_dir . '/model-config.json', wp_json_encode( $model_config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) );
		}

		update_post_meta( $product_id, '_despace_3d_version', '4.0' );
		update_post_meta( $product_id, '_despace_3d_blueprint_json', wp_json_encode( $blueprint, JSON_UNESCAPED_UNICODE ) );

		// Enrich wp_despace_product_3d_models material / color / version columns.
		global $wpdb;
		$table_models = $wpdb->prefix . 'despace_product_3d_models';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_models ) ) === $table_models ) {
			$wpdb->update(
				$table_models,
				array(
					'material'   => sanitize_text_field( (string) ( $meta['material_label'] ?? '' ) ),
					'color'      => sanitize_text_field( (string) ( $blueprint['primary_hex'] ?? '' ) ),
					'version'    => '4.0',
					'updated_by' => get_current_user_id(),
				),
				array( 'product_id' => $product_id ),
				array( '%s', '%s', '%s', '%d' ),
				array( '%d' )
			);
		}

		$result['edit_url']    = admin_url( 'post.php?post=' . $product_id . '&action=edit' );
		$result['manager_url'] = admin_url( 'admin.php?page=despace-3d-manager' );
		$result['glb_bytes']   = $glb_size;
		$result['usdz_bytes']  = $usdz_size;
		$result['next_sku']    = self::suggest_next_sku();

		wp_send_json_success( $result );
	}

	/**
	 * Render the Dựng 3D Admin Studio screen.
	 */
	public static function render_page(): void {
		if ( ! self::can_access() ) {
			wp_die( 'Bạn không có quyền truy cập công cụ Dựng 3D.', 'Truy cập bị từ chối', array( 'response' => 403 ) );
		}

		$has_cockpit  = function_exists( 'despace_render_admin_cockpit_header' );
		$has_gemini   = '' !== self::get_gemini_api_key();
		$categories   = self::get_product_categories();
		$suggested_sk = self::suggest_next_sku();
		$can_publish  = self::can_publish();
		$ai_models    = self::get_supported_vision_models();
		$default_mod  = self::get_default_vision_model();
		$default_lvl  = self::get_default_thinking_level();
		$badge_model  = $ai_models[ $default_mod ]['short'] ?? 'Gemini 4 Neon';

		?>
		<div class="wrap <?php echo $has_cockpit ? 'ds-cockpit-wrap ' : ''; ?>ds3db-wrap">
			<?php
			if ( $has_cockpit ) {
				despace_render_admin_cockpit_header(
					self::PAGE_SLUG,
					'Dựng 3D',
					'Dựng mô hình 3D PBR chuẩn ảnh sản phẩm (.GLB + Apple AR .USDZ) ngay trên Trang quản trị và tự động thêm thành sản phẩm WooCommerce mới.',
					array(
						array(
							'label' => 'Kho 3D & AR Studio',
							'url'   => admin_url( 'admin.php?page=despace-3d-manager' ),
							'style' => 'ghost',
						),
						array(
							'label'  => 'Xem cửa hàng ↗',
							'url'    => home_url( '/' ),
							'style'  => 'ghost',
							'target' => '_blank',
						),
					)
				);
			} else {
				echo '<h1>DeSpace — Công Cụ Dựng 3D</h1>';
			}
			?>

			<!-- 4-Step Pipeline Indicator -->
			<ol class="ds3db-stepper" aria-label="Quy trình dựng 3D">
				<li class="ds3db-stepper__item is-active" data-step="1">
					<span class="ds3db-stepper__num">1</span>
					<span>Tải ảnh &amp; thông tin sản phẩm</span>
				</li>
				<li class="ds3db-stepper__item" data-step="2">
					<span class="ds3db-stepper__num">2</span>
					<span>Nhận diện / Chọn khuôn kiến trúc</span>
				</li>
				<li class="ds3db-stepper__item" data-step="3">
					<span class="ds3db-stepper__num">3</span>
					<span>Tinh chỉnh PBR 2D &amp; đối chiếu ảnh</span>
				</li>
				<li class="ds3db-stepper__item" data-step="4">
					<span class="ds3db-stepper__num">4</span>
					<span>Xuất .GLB / .USDZ &amp; Thêm sản phẩm</span>
				</li>
			</ol>

			<div class="ds3db-workspace">
				<!-- LEFT COLUMN: STICKY 3D SHOWROOM STAGE -->
				<aside class="ds3db-stage-col">
					<section class="ds3db-card ds3db-stage-card">
						<div class="ds3db-stage-head">
							<div>
								<span class="ds3db-eyebrow">Live Showroom Preview • PBR v4.0</span>
								<h2 class="ds3db-stage-title" id="ds3dbPreviewTitle">Tủ Giày Sồi Hiện Đại</h2>
							</div>
							<span class="ds3db-dim-pill" id="ds3dbDimBadge">100 × 36 × 108 cm</span>
						</div>

						<div class="ds3db-viewport-wrap">
							<div id="ds3dbStage" class="ds3db-viewport" aria-label="Khung dựng xem trước 3D tương tác"></div>

							<!-- Reference Photo Overlay for exact silhouette/color calibration -->
							<div id="ds3dbRefOverlay" class="ds3db-ref-overlay" hidden>
								<img id="ds3dbRefImg" src="" alt="Ảnh sản phẩm đối chiếu" />
								<span class="ds3db-ref-tag">Ảnh sản phẩm gốc</span>
							</div>

							<!-- Camera Angle Quick Switcher -->
							<div class="ds3db-cam-bar" role="group" aria-label="Góc camera xem trước">
								<button type="button" class="ds3db-cam-btn is-active" data-cam="three_quarter">Góc 3/4</button>
								<button type="button" class="ds3db-cam-btn" data-cam="front">Chính diện</button>
								<button type="button" class="ds3db-cam-btn" data-cam="side">Mặt bên</button>
								<button type="button" class="ds3db-cam-btn" data-cam="top">Từ trên</button>
							</div>

							<div class="ds3db-stage-hint">Kéo để xoay 360° • Cuộn để phóng to • Click vào cánh cửa / ngăn kéo để mở thử</div>
						</div>

						<!-- Interactive Stage Controls -->
						<div class="ds3db-stage-toolbar">
							<button type="button" class="ds3db-tool-btn ds3db-tool-btn--accent" id="ds3dbBtnToggleOpen">
								<span>🚪</span> Mở hết cửa
							</button>
							<button type="button" class="ds3db-tool-btn" id="ds3dbBtnAutoRotate">
								<span>🔄</span> Tự xoay
							</button>
							<button type="button" class="ds3db-tool-btn" id="ds3dbBtnCompare" disabled title="Tải ảnh chính diện để bật chế độ đối chiếu">
								<span>👁️</span> Đối chiếu ảnh
							</button>
							<button type="button" class="ds3db-tool-btn" id="ds3dbBtnDlGlb" title="Tải nhanh tệp .GLB để kiểm tra">
								<span>⬇</span> .GLB
							</button>
							<button type="button" class="ds3db-tool-btn" id="ds3dbBtnDlUsdz" title="Tải nhanh tệp Apple AR .USDZ">
								<span>⬇</span> .USDZ
							</button>
						</div>

						<!-- Photo Comparison Opacity Control -->
						<div class="ds3db-compare-bar" id="ds3dbCompareBar" hidden>
							<label for="ds3dbCompareMode">Chế độ đối chiếu:</label>
							<select id="ds3dbCompareMode">
								<option value="side">Song song (Góc trên trái)</option>
								<option value="overlay">Chồng mờ lên 3D</option>
							</select>
							<label for="ds3dbCompareOpacity">Độ mờ:</label>
							<input type="range" id="ds3dbCompareOpacity" min="15" max="90" value="48" />
						</div>

						<!-- Interactive Articulated Part Chips -->
						<div class="ds3db-parts-strip" id="ds3dbPartsStrip">
							<span class="ds3db-parts-label">Bộ phận mở được:</span>
							<div class="ds3db-parts-list" id="ds3dbPartsList"></div>
						</div>

						<!-- Live Telemetry -->
						<div class="ds3db-telemetry" id="ds3dbTelemetry">
							<div class="ds3db-stat">
								<span class="ds3db-stat__val" id="ds3dbStatVerts">—</span>
								<span class="ds3db-stat__lbl">Vertices</span>
							</div>
							<div class="ds3db-stat">
								<span class="ds3db-stat__val" id="ds3dbStatTris">—</span>
								<span class="ds3db-stat__lbl">Triangles</span>
							</div>
							<div class="ds3db-stat">
								<span class="ds3db-stat__val" id="ds3dbStatParts">—</span>
								<span class="ds3db-stat__lbl">Khớp động</span>
							</div>
							<div class="ds3db-stat">
								<span class="ds3db-stat__val" id="ds3dbStatMats">—</span>
								<span class="ds3db-stat__lbl">Vật liệu PBR</span>
							</div>
						</div>
					</section>
				</aside>

				<!-- RIGHT COLUMN: BUILDER WORKFLOW FORM -->
				<main class="ds3db-controls-col">
					<!-- CARD 1: PHOTOS & COMMERCIAL METADATA -->
					<section class="ds3db-card">
						<div class="ds3db-card__head">
							<div>
								<span class="ds3db-step-tag">Bước 1</span>
								<h3>Tải ảnh sản phẩm &amp; Thông tin bán hàng</h3>
							</div>
							<span class="ds3db-badge <?php echo $has_gemini ? 'is-ok' : 'is-neutral'; ?>">
								<?php echo $has_gemini ? esc_html( '✓ ' . $badge_model . ' sẵn sàng' ) : 'Chế độ Offline PBR + Hút màu'; ?>
							</span>
						</div>

						<div class="ds3db-upload-zone" id="ds3dbDropZone">
							<input type="file" id="ds3dbMultiPhotoInput" accept="image/jpeg,image/png,image/webp" multiple hidden />
							<div class="ds3db-upload-zone__cta">
								<strong>Kéo thả 1–5 ảnh sản phẩm vào đây</strong> hoặc
								<button type="button" class="ds3db-inline-btn" id="ds3dbBtnPickPhotos">Chọn ảnh từ máy tính</button>
								<p>Hỗ trợ JPG, PNG, WebP (≤ 5MB/ảnh). Ảnh đầu tiên sẽ làm ảnh đại diện sản phẩm &amp; ảnh chuẩn để đối chiếu 3D.</p>
							</div>
							<div class="ds3db-photo-slots" id="ds3dbPhotoSlots">
								<?php
								$slots = array(
									'front'       => 'Chính diện ★',
									'perspective' => 'Góc 45°',
									'side'        => 'Mặt bên',
									'back'        => 'Mặt sau / Nội thất',
									'top'         => 'Góc trên',
								);
								foreach ( $slots as $angle_key => $angle_lbl ) :
									?>
									<div class="ds3db-slot" data-angle="<?php echo esc_attr( $angle_key ); ?>">
										<input type="file" class="ds3db-slot-input" data-angle="<?php echo esc_attr( $angle_key ); ?>" accept="image/jpeg,image/png,image/webp" hidden />
										<div class="ds3db-slot__empty">
											<span class="ds3db-slot__plus">+</span>
											<span class="ds3db-slot__label"><?php echo esc_html( $angle_lbl ); ?></span>
										</div>
										<img class="ds3db-slot__img" src="" alt="" hidden />
										<button type="button" class="ds3db-slot__remove" title="Xóa ảnh" hidden>&times;</button>
									</div>
								<?php endforeach; ?>
							</div>
						</div>

						<div class="ds3db-photo-tools">
							<div class="ds3db-ai-bar">
								<select id="ds3dbAiModel" class="ds3db-ai-select" aria-label="Model AI phân tích ảnh">
									<?php foreach ( $ai_models as $m_id => $m_spec ) : ?>
										<option value="<?php echo esc_attr( $m_id ); ?>" <?php selected( $default_mod, $m_id ); ?>>
											<?php echo esc_html( $m_spec['label'] ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<select id="ds3dbAiThinking" class="ds3db-ai-select ds3db-ai-select--sm" aria-label="Mức suy luận Thinking Level">
									<option value="low" <?php selected( $default_lvl, 'low' ); ?>>Thinking: Low</option>
									<option value="medium" <?php selected( $default_lvl, 'medium' ); ?>>Thinking: Medium</option>
									<option value="high" <?php selected( $default_lvl, 'high' ); ?>>Thinking: High</option>
									<option value="xhigh" <?php selected( $default_lvl, 'xhigh' ); ?>>Thinking: XHigh</option>
								</select>
								<button type="button" class="ds3db-action-btn ds3db-action-btn--ai" id="ds3dbBtnAnalyzeAi">
									✨ AI Phân Tích Ảnh (Gemini 4 Neon)
								</button>
								<button type="button" class="ds3db-action-btn" id="ds3dbBtnExtractColor">
									🎨 Hút Màu Gỗ (Offline)
								</button>
							</div>
							<span class="ds3db-ai-status" id="ds3dbAiStatus"></span>
						</div>

						<div class="ds3db-form-grid">
							<div class="ds3db-field ds3db-field--span2">
								<label for="ds3dbName">Tên sản phẩm (Tiếng Việt) <span class="req">*</span></label>
								<input type="text" id="ds3dbName" placeholder="VD: Tủ Giày Gỗ Sồi Cánh Nan Thoáng DeSpace Metro 120cm" value="" />
							</div>
							<div class="ds3db-field">
								<label for="ds3dbNameEn">Tên tiếng Anh (tùy chọn)</label>
								<input type="text" id="ds3dbNameEn" placeholder="VD: DeSpace Metro Louver Shoe Cabinet" />
							</div>
							<div class="ds3db-field">
								<label for="ds3dbSku">Mã SKU <span class="req">*</span></label>
								<div class="ds3db-input-row">
									<input type="text" id="ds3dbSku" value="<?php echo esc_attr( $suggested_sk ); ?>" />
									<button type="button" class="ds3db-mini-btn" id="ds3dbBtnGenSku" title="Tạo mã SKU mới">Tạo mã</button>
								</div>
							</div>
							<div class="ds3db-field">
								<label for="ds3dbCategory">Danh mục WooCommerce</label>
								<select id="ds3dbCategory">
									<option value="">— Tự chọn theo loại nội thất —</option>
									<?php foreach ( $categories as $cat ) : ?>
										<option value="<?php echo esc_attr( (string) $cat['id'] ); ?>" data-slug="<?php echo esc_attr( $cat['slug'] ); ?>">
											<?php echo esc_html( $cat['name'] ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="ds3db-field">
								<label for="ds3dbBadge">Nhãn hiển thị</label>
								<select id="ds3dbBadge">
									<option value="New" selected>New (Mới ra mắt)</option>
									<option value="Bestseller">Bestseller</option>
									<option value="Limited">Limited Edition</option>
									<option value="Sale">Sale</option>
									<option value="">Không gắn nhãn</option>
								</select>
							</div>
							<div class="ds3db-field">
								<label for="ds3dbRegPrice">Giá niêm yết (VNĐ) <span class="req">*</span></label>
								<input type="number" id="ds3dbRegPrice" min="0" step="10000" value="4890000" />
							</div>
							<div class="ds3db-field">
								<label for="ds3dbSalePrice">Giá khuyến mãi (VNĐ)</label>
								<input type="number" id="ds3dbSalePrice" min="0" step="10000" placeholder="Bỏ trống nếu không giảm" />
							</div>
							<div class="ds3db-field">
								<label for="ds3dbStock">Số lượng tồn kho</label>
								<input type="number" id="ds3dbStock" min="0" step="1" value="15" />
							</div>
							<div class="ds3db-field ds3db-field--dims">
								<label>Kích thước chuẩn 1:1 (Rộng × Sâu × Cao cm)</label>
								<div class="ds3db-dims-row">
									<label class="ds3db-dim-box"><span>W</span><input type="number" id="ds3dbDimW" min="25" max="360" step="1" value="100" /></label>
									<label class="ds3db-dim-box"><span>D</span><input type="number" id="ds3dbDimD" min="20" max="240" step="1" value="36" /></label>
									<label class="ds3db-dim-box"><span>H</span><input type="number" id="ds3dbDimH" min="30" max="260" step="1" value="108" /></label>
								</div>
							</div>
							<div class="ds3db-field ds3db-field--span2">
								<label for="ds3dbShortDesc">Mô tả ngắn sản phẩm</label>
								<textarea id="ds3dbShortDesc" rows="2" placeholder="Tự động sinh mô tả chuẩn kiến trúc nếu để trống..."></textarea>
							</div>
						</div>
					</section>

					<!-- CARD 2: BLUEPRINT TEMPLATES & ARCHITECTURAL STRUCTURE -->
					<section class="ds3db-card">
						<div class="ds3db-card__head">
							<div>
								<span class="ds3db-step-tag">Bước 2</span>
								<h3>Khuôn mẫu &amp; Cấu trúc Kiến trúc 3D</h3>
							</div>
							<span class="ds3db-hint-inline">Chọn nhanh khuôn gần giống ảnh nhất rồi tinh chỉnh</span>
						</div>

						<div class="ds3db-presets-grid" id="ds3dbBlueprintPresets"></div>

						<div class="ds3db-divider"></div>

						<div class="ds3db-form-grid ds3db-form-grid--3">
							<div class="ds3db-field">
								<label for="ds3dbArchetype">Loại nội thất</label>
								<select id="ds3dbArchetype">
									<option value="shoe_cabinet">Tủ giày / Lưu trữ</option>
									<option value="cabinet">Tủ đa năng / Sideboard</option>
									<option value="wardrobe">Tủ quần áo (Wardrobe)</option>
									<option value="bookcase">Tủ sách / Kệ trưng bày</option>
									<option value="sofa">Sofa phòng khách</option>
									<option value="chair">Ghế ngồi / Armchair</option>
									<option value="table">Bàn ăn / Bàn làm việc</option>
									<option value="bed">Giường ngủ</option>
									<option value="lamp">Đèn trang trí</option>
								</select>
							</div>
							<div class="ds3db-field">
								<label for="ds3dbDoors">Số cánh cửa</label>
								<select id="ds3dbDoors">
									<option value="0">0 cánh (Kệ mở)</option>
									<option value="1">1 cánh</option>
									<option value="2" selected>2 cánh</option>
									<option value="3">3 cánh</option>
									<option value="4">4 cánh</option>
								</select>
							</div>
							<div class="ds3db-field">
								<label for="ds3dbDrawers">Số ngăn kéo</label>
								<select id="ds3dbDrawers">
									<option value="0">0 ngăn kéo</option>
									<option value="1" selected>1 ngăn kéo</option>
									<option value="2">2 ngăn kéo</option>
									<option value="3">3 ngăn kéo</option>
									<option value="4">4 ngăn kéo</option>
								</select>
							</div>

							<div class="ds3db-field">
								<label for="ds3dbShelves">Số tầng kệ bên trong</label>
								<select id="ds3dbShelves">
									<option value="2">2 tầng</option>
									<option value="3">3 tầng</option>
									<option value="4" selected>4 tầng</option>
									<option value="5">5 tầng</option>
									<option value="6">6 tầng</option>
									<option value="7">7 tầng</option>
								</select>
							</div>
							<div class="ds3db-field">
								<label for="ds3dbDoorStyle">Kiểu mặt cánh cửa</label>
								<select id="ds3dbDoorStyle">
									<option value="flat">Phẳng tối giản (Flat)</option>
									<option value="open_louver">Nan chớp hở ngang (Open Louver)</option>
									<option value="vent_slot">Khe thoáng gió đứng (Vent Slot)</option>
									<option value="grooved">Khắc 4 rãnh dọc (Grooved)</option>
									<option value="glass_framed">Khung gỗ + Kính trong suốt</option>
									<option value="mirror">Cánh gương soi phản chiếu</option>
									<option value="x_brace">Khung chữ X Farmhouse (X-Brace)</option>
									<option value="quilted_weave">Vải chần bông + Nan đan</option>
									<option value="barn_door">Cửa lùa Barn Door ray sắt</option>
									<option value="panel_recessed">Khung Panel âm cổ điển</option>
								</select>
							</div>
							<div class="ds3db-field">
								<label for="ds3dbHandleStyle">Kiểu tay nắm</label>
								<select id="ds3dbHandleStyle">
									<option value="bar">Thanh thẳng (Bar)</option>
									<option value="curved_bow">Vòng cung (Curved Bow)</option>
									<option value="cup">Tay nắm sò (Cup Pull)</option>
									<option value="knob">Núm tròn tiện (Knob)</option>
									<option value="wood_block">Khối gỗ vuông (Wood Block)</option>
									<option value="recessed">Khoét âm tối giản</option>
									<option value="none">Không tay nắm (Push-to-open)</option>
								</select>
							</div>

							<div class="ds3db-field">
								<label for="ds3dbHandlePos">Vị trí tay nắm</label>
								<select id="ds3dbHandlePos">
									<option value="edge_mid">Giữa mép cửa</option>
									<option value="edge_top">Đỉnh mép cửa</option>
									<option value="center">Chính giữa cánh</option>
									<option value="top_bar">Thanh ngang trên</option>
								</select>
							</div>
							<div class="ds3db-field">
								<label for="ds3dbHandleMat">Vật liệu tay nắm</label>
								<select id="ds3dbHandleMat">
									<option value="matte_black">Sắt đen mờ (Matte Black)</option>
									<option value="dark_iron">Sắt rèn cổ (Dark Iron)</option>
									<option value="chrome">Inox bóng (Chrome)</option>
									<option value="brass">Đồng vàng (Brushed Brass)</option>
									<option value="oak_natural">Gỗ sồi sáng</option>
									<option value="white_matte">Sơn trắng mờ</option>
								</select>
							</div>
							<div class="ds3db-field">
								<label for="ds3dbLegStyle">Kiểu chân đế</label>
								<select id="ds3dbLegStyle">
									<option value="tapered_square">Chân vuông choãi (Scandinavian)</option>
									<option value="tapered_round">Chân tròn choãi</option>
									<option value="a_frame">Khung chân chữ A (A-Frame)</option>
									<option value="steel_frame">Khung sắt công nghiệp</option>
									<option value="plinth">Đế bệ kín sát sàn (Plinth)</option>
									<option value="none">Không chân</option>
								</select>
							</div>

							<div class="ds3db-field">
								<label for="ds3dbLegH">Chiều cao chân (cm): <strong id="ds3dbLegHVal">14</strong></label>
								<input type="range" id="ds3dbLegH" min="0" max="32" step="1" value="14" />
							</div>
						</div>

						<div class="ds3db-toggles-grid">
							<label class="ds3db-toggle"><input type="checkbox" id="ds3dbOpenCenter" /><span>Hộc mở trung tâm (Open Niche)</span></label>
							<label class="ds3db-toggle"><input type="checkbox" id="ds3dbOpenTop" /><span>Hộc mở tầng trên</span></label>
							<label class="ds3db-toggle"><input type="checkbox" id="ds3dbExtDrawer" /><span>Ngăn kéo lộ mặt ngoài</span></label>
							<label class="ds3db-toggle"><input type="checkbox" id="ds3dbSlidingDoor" /><span>Cửa lùa ray trượt trên</span></label>
							<label class="ds3db-toggle"><input type="checkbox" id="ds3dbHasLock" /><span>Gắn ổ khóa kim loại</span></label>
							<label class="ds3db-toggle"><input type="checkbox" id="ds3dbThickTop" /><span>Mặt nóc gỗ dày nhô viền</span></label>
							<label class="ds3db-toggle"><input type="checkbox" id="ds3dbGlassCubbies" /><span>Lưới tủ kính 3×2 (Shelvo)</span></label>
							<label class="ds3db-toggle"><input type="checkbox" id="ds3dbAsymmetric" /><span>Kệ mở bất đối xứng (Aura)</span></label>
						</div>
					</section>

					<!-- CARD 3: PBR MATERIALS & ONE-CLICK PUBLISH -->
					<section class="ds3db-card">
						<div class="ds3db-card__head">
							<div>
								<span class="ds3db-step-tag">Bước 3 &amp; 4</span>
								<h3>Vật liệu PBR 2D &amp; Xuất bản Sản phẩm Mới</h3>
							</div>
							<span class="ds3db-hint-inline">Vân gỗ 2D + Normal Map tự sinh theo thời gian thực</span>
						</div>

						<div class="ds3db-mat-grid">
							<div class="ds3db-mat-item">
								<label for="ds3dbMatPrimary">Thân tủ &amp; Khung chính</label>
								<div class="ds3db-mat-row">
									<select id="ds3dbMatPrimary" class="ds3db-mat-select"></select>
									<input type="color" id="ds3dbColorPrimary" value="#c89b6e" title="Tùy chỉnh sắc độ" />
								</div>
							</div>
							<div class="ds3db-mat-item">
								<label for="ds3dbMatSecondary">Cánh cửa &amp; Mặt trước</label>
								<div class="ds3db-mat-row">
									<select id="ds3dbMatSecondary" class="ds3db-mat-select"></select>
									<input type="color" id="ds3dbColorSecondary" value="#c89b6e" title="Tùy chỉnh sắc độ" />
								</div>
							</div>
							<div class="ds3db-mat-item">
								<label for="ds3dbMatTop">Mặt nóc tủ (Top Panel)</label>
								<div class="ds3db-mat-row">
									<select id="ds3dbMatTop" class="ds3db-mat-select"></select>
									<input type="color" id="ds3dbColorTop" value="#c89b6e" title="Tùy chỉnh sắc độ" />
								</div>
							</div>
							<div class="ds3db-mat-item">
								<label for="ds3dbMatAccent">Chân đế &amp; Điểm nhấn</label>
								<div class="ds3db-mat-row">
									<select id="ds3dbMatAccent" class="ds3db-mat-select"></select>
									<input type="color" id="ds3dbColorAccent" value="#242220" title="Tùy chỉnh sắc độ" />
								</div>
							</div>
							<div class="ds3db-mat-item">
								<label for="ds3dbMatInterior">Nội thất bên trong</label>
								<div class="ds3db-mat-row">
									<select id="ds3dbMatInterior" class="ds3db-mat-select"></select>
									<input type="color" id="ds3dbColorInterior" value="#d9c3a5" title="Tùy chỉnh sắc độ" />
								</div>
							</div>
							<div class="ds3db-mat-item ds3db-mat-item--check">
								<label class="ds3db-toggle">
									<input type="checkbox" id="ds3dbUseCustomHex" />
									<span>Áp dụng màu Hex tùy chỉnh (từ nút Hút Màu hoặc bảng màu)</span>
								</label>
							</div>
						</div>

						<div class="ds3db-publish-box">
							<label class="ds3db-toggle ds3db-toggle--muted">
								<input type="checkbox" id="ds3dbAllowUpdate" />
								<span>Cho phép cập nhật đè nếu mã SKU đã tồn tại trong cửa hàng</span>
							</label>

							<button
								type="button"
								id="ds3dbBtnPublish"
								class="ds3db-publish-btn"
								<?php disabled( ! $can_publish ); ?>
							>
								<span class="ds3db-publish-btn__icon">🚀</span>
								<span class="ds3db-publish-btn__text">Dựng Model 3D (.GLB + .USDZ) &amp; Thêm Sản Phẩm Mới</span>
							</button>

							<?php if ( ! $can_publish ) : ?>
								<p class="ds3db-warn-note">Tài khoản hiện tại chỉ có quyền xem thử 3D (cần quyền <code>edit_products</code> hoặc <code>manage_woocommerce</code> để thêm sản phẩm).</p>
							<?php endif; ?>

							<div class="ds3db-progress" id="ds3dbProgress" hidden>
								<div class="ds3db-progress__bar"><div class="ds3db-progress__fill" id="ds3dbProgressFill"></div></div>
								<p class="ds3db-progress__text" id="ds3dbProgressText">Đang chuẩn bị...</p>
							</div>

							<div class="ds3db-error-box" id="ds3dbErrorBox" hidden></div>

							<div class="ds3db-success-card" id="ds3dbSuccessCard" hidden>
								<div class="ds3db-success-card__head">
									<span class="ds3db-success-check">✓</span>
									<div>
										<h4 id="ds3dbSuccessTitle">Đã dựng 3D &amp; thêm sản phẩm mới thành công!</h4>
										<p id="ds3dbSuccessMeta"></p>
									</div>
								</div>
								<div class="ds3db-success-actions">
									<a id="ds3dbLinkView" href="#" target="_blank" rel="noopener" class="ds3db-btn-primary">Xem sản phẩm &amp; 3D thực tế ↗</a>
									<a id="ds3dbLinkEdit" href="#" class="ds3db-btn-ghost">Chỉnh sửa WooCommerce</a>
									<a id="ds3dbLinkManager" href="<?php echo esc_url( admin_url( 'admin.php?page=despace-3d-manager' ) ); ?>" class="ds3db-btn-ghost">Mở Xưởng 3D &amp; AR</a>
									<button type="button" id="ds3dbBtnResetNew" class="ds3db-btn-ghost">+ Dựng sản phẩm tiếp theo</button>
								</div>
							</div>
						</div>
					</section>
				</main>
			</div>
		</div>
		<?php
	}
}
