<?php
/**
 * Unit Verification Suite for WP Admin "Dựng 3D" Studio (Builder3DStudioPage)
 *
 * Validates:
 * 1. Blueprint sanitization & enum/numeric clamping.
 * 2. ES module <script type="module"> tag transformation (preserving WP attributes).
 * 3. RBAC permission boundaries for Administrator, Shop Manager, DeSpace Staff, and Customer.
 * 4. Admin Cockpit registration & Product3DModule bootstrap wiring.
 * 5. Pure-JS asset presence & syntax/structure guarantees.
 *
 * Run via CLI: php tests/test-3d-builder-unit.php
 *
 * @package DeSpace\Tests
 */

define( 'ABSPATH', __DIR__ . '/../wordpress/' );
define( 'DESPACE_CORE_PATH', __DIR__ . '/../wordpress/wp-content/plugins/despace-core/' );
define( 'DESPACE_CORE_URL', 'http://localhost:8090/wp-content/plugins/despace-core/' );
define( 'DESPACE_CORE_VERSION', '1.0.0' );

$GLOBALS['mock_caps'] = array();

if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( string $cap ): bool {
		return ! empty( $GLOBALS['mock_caps'][ $cap ] );
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( string $key ): string {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( string $str ): string {
		return trim( strip_tags( $str ) );
	}
}

require_once DESPACE_CORE_PATH . 'includes/Product-3D/Builder3DStudioPage.php';

use DeSpace\Product3D\Builder3DStudioPage;

$passed = 0;
$failed = 0;

function ds_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		echo "[PASS] {$label}\n";
		$passed++;
	} else {
		echo "[FAIL] {$label}\n";
		$failed++;
	}
}

// TC-B01: Blueprint sanitization clamps out-of-range dimensions & invalid enums safely.
$sanitized = Builder3DStudioPage::sanitize_blueprint(
	array(
		'name_vi'        => '  <b>Tủ Giày Sồi</b>  ',
		'archetype'      => 'invalid_type',
		'width'          => 9999,
		'depth'          => 2,
		'height'         => 10,
		'doors'          => 99,
		'drawers'        => -5,
		'shelves'        => 0,
		'door_style'     => 'malicious<script>',
		'handle_style'   => 'knob',
		'leg_style'      => 'a_frame',
		'leg_h'          => 150,
		'primary_preset' => 'oak_honey',
		'primary_hex'    => '#C89B6E',
		'secondary_hex'  => 'not-a-hex',
		'has_lock'       => 1,
	)
);
ds_assert( 'Tủ Giày Sồi' === $sanitized['name_vi'], 'TC-B01a: Strips HTML tags from Vietnamese product name' );
ds_assert( 'shoe_cabinet' === $sanitized['archetype'], 'TC-B01b: Falls back to shoe_cabinet for invalid archetype' );
ds_assert( 360.0 === (float) $sanitized['width'], 'TC-B01c: Clamps max width to 360cm' );
ds_assert( 20.0 === (float) $sanitized['depth'], 'TC-B01d: Clamps min depth to 20cm' );
ds_assert( 30.0 === (float) $sanitized['height'], 'TC-B01e: Clamps min height to 30cm' );
ds_assert( 4 === $sanitized['doors'] && 0 === $sanitized['drawers'] && 1 === $sanitized['shelves'], 'TC-B01f: Clamps doors/drawers/shelves' );
ds_assert( 'flat' === $sanitized['door_style'], 'TC-B01g: Rejects invalid door_style' );
ds_assert( 'knob' === $sanitized['handle_style'] && 'a_frame' === $sanitized['leg_style'], 'TC-B01h: Preserves valid handle & leg styles' );
ds_assert( 45.0 === (float) $sanitized['leg_h'], 'TC-B01i: Clamps max leg height to 45cm' );
ds_assert( '#c89b6e' === $sanitized['primary_hex'] && '' === $sanitized['secondary_hex'], 'TC-B01j: Validates hex color codes' );
ds_assert( true === $sanitized['has_lock'], 'TC-B01k: Casts boolean architectural flags' );

// TC-B02: ES module tag filter preserves script ID/attributes and skips unrelated handles.
$raw_tag = "<script src='http://localhost:8090/despace-3d-builder.js?ver=1' id='despace-3d-builder-js'></script>";
$mod_tag = Builder3DStudioPage::filter_module_script_tag( $raw_tag, 'despace-3d-builder', 'http://localhost:8090/despace-3d-builder.js' );
ds_assert(
	false !== strpos( $mod_tag, 'type="module"' ) && false !== strpos( $mod_tag, "id='despace-3d-builder-js'" ),
	'TC-B02a: Injects type="module" while preserving script attributes'
);
$other_tag = Builder3DStudioPage::filter_module_script_tag( $raw_tag, 'jquery-core', 'http://localhost:8090/jquery.js' );
ds_assert( $other_tag === $raw_tag, 'TC-B02b: Leaves unrelated script handles untouched' );

// TC-B03: RBAC checks across user roles.
$GLOBALS['mock_caps'] = array( 'read' => true ); // Customer / Subscriber
ds_assert( ! Builder3DStudioPage::can_access() && ! Builder3DStudioPage::can_publish(), 'TC-B03a: Denies Customer/Subscriber' );

$GLOBALS['mock_caps'] = array( 'manage_despace_3d' => true ); // 3D viewer-only role
ds_assert( Builder3DStudioPage::can_access() && ! Builder3DStudioPage::can_publish(), 'TC-B03b: Allows access but blocks publish without product-edit cap' );

$GLOBALS['mock_caps'] = array( 'manage_despace_3d' => true, 'edit_despace_products' => true ); // DeSpace Staff
ds_assert( Builder3DStudioPage::can_access() && Builder3DStudioPage::can_publish(), 'TC-B03c: Allows DeSpace Staff with 3D + product caps' );

$GLOBALS['mock_caps'] = array( 'manage_options' => true ); // Administrator
ds_assert( Builder3DStudioPage::can_access() && Builder3DStudioPage::can_publish(), 'TC-B03d: Allows Administrator full access & publish' );

// TC-B04: Cockpit menu & plugin bootstrap wiring check.
$admin_mu = file_get_contents( __DIR__ . '/../wordpress/wp-content/mu-plugins/despace-store-admin.php' );
$p3d_mod  = file_get_contents( DESPACE_CORE_PATH . 'includes/Product-3D/Product3DModule.php' );
$js_src   = file_get_contents( DESPACE_CORE_PATH . 'assets/js/despace-3d-builder.js' );
$css_src  = file_get_contents( DESPACE_CORE_PATH . 'assets/css/despace-3d-builder.css' );

ds_assert( false !== strpos( $admin_mu, "'despace-3d-builder'" ) && false !== strpos( $admin_mu, "'Dựng 3D'" ), 'TC-B04a: Registers Dựng 3D inside DeSpace Cockpit menu' );
ds_assert( false !== strpos( $p3d_mod, 'Builder3DStudioPage::init()' ), 'TC-B04b: Bootstraps Builder3DStudioPage in Product3DModule' );
ds_assert( false !== strpos( $js_src, 'GLTFExporter' ) && false !== strpos( $js_src, 'packAlignedUsdz' ) && false !== strpos( $js_src, 'despace_3d_builder_publish' ), 'TC-B04c: JS engine bundles GLB, 64-byte USDZ, and WP publish integration' );
ds_assert( false !== strpos( $css_src, '.ds3db-workspace' ) && false !== strpos( $css_src, '.ds3db-publish-btn' ), 'TC-B04d: CSS stylesheet defines studio layout & publish CTA' );

// TC-B05: Gemini 4 Neon Vision API protocol compliance.
ds_assert( 'gemini-4-neon' === Builder3DStudioPage::DEFAULT_VISION_MODEL, 'TC-B05a: Defaults to Gemini 4 Neon (gemini-4-neon)' );
$req_neon = Builder3DStudioPage::build_gemini_request_body(
	'gemini-4-neon',
	'sys',
	array( array( 'inlineData' => array( 'mimeType' => 'image/jpeg', 'data' => 'AAAA' ) ) ),
	'analyze',
	'xhigh'
);
ds_assert(
	'xhigh' === ( $req_neon['generationConfig']['thinkingConfig']['thinkingLevel'] ?? '' )
	&& ! isset( $req_neon['generationConfig']['thinkingConfig']['thinkingBudget'] )
	&& 4096 === ( $req_neon['generationConfig']['maxOutputTokens'] ?? 0 ),
	'TC-B05b: Gemini 4 Neon emits thinkingConfig.thinkingLevel=xhigh without deprecated thinkingBudget'
);

$req_carbon = Builder3DStudioPage::build_gemini_request_body(
	'gemini-4-carbon',
	'sys',
	array(),
	'analyze',
	'xhigh'
);
ds_assert(
	'high' === ( $req_carbon['generationConfig']['thinkingConfig']['thinkingLevel'] ?? '' ),
	'TC-B05c: Gemini 4 Carbon clamps unsupported xhigh down to high'
);

$extracted = Builder3DStudioPage::extract_gemini_response_text(
	array(
		'candidates' => array(
			array(
				'content' => array(
					'parts' => array(
						array( 'thought' => true, 'text' => 'Internal reasoning tokens...' ),
						array( 'text' => "```json\n{\"archetype\":\"shoe_cabinet\",\"doors\":3}\n```" ),
					),
				),
			),
		),
	)
);
$extracted_json = json_decode( $extracted, true );
ds_assert(
	is_array( $extracted_json ) && 'shoe_cabinet' === ( $extracted_json['archetype'] ?? '' ) && 3 === ( $extracted_json['doors'] ?? 0 ),
	'TC-B05d: Extracts clean JSON while skipping Gemini 4 thought:true blocks'
);

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
