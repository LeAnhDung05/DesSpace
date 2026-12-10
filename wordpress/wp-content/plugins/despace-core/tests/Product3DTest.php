<?php
/**
 * Comprehensive Test Suite for DeSpace Product 3D & AR Module (Issue #6).
 *
 * Verifies MIME types, GLB/USDZ binary magic byte inspection, upload size guard (20MB),
 * metadata attachment ID handling, physical dimensions, and REST API contract compliance.
 *
 * @package DeSpace\Tests
 */

namespace DeSpace\Tests;

use DeSpace\Product3D\Product3DModule;
use DeSpace\REST\RestApiModule;
use WP_REST_Request;

/**
 * Class Product3DTest
 */
class Product3DTest {

	/**
	 * Run all tests in suite.
	 */
	public function run(): array {
		$results = array(
			'test_3d_mime_types'                     => $this->test_3d_mime_types(),
			'test_glb_magic_bytes_validation'        => $this->test_glb_magic_bytes_validation(),
			'test_usdz_magic_bytes_validation'       => $this->test_usdz_magic_bytes_validation(),
			'test_reject_fake_glb'                   => $this->test_reject_fake_glb(),
			'test_max_filesize_guard'                => $this->test_max_filesize_guard(),
			'test_meta_box_attachment_and_dimensions'=> $this->test_meta_box_attachment_and_dimensions(),
			'test_rest_api_contract_structure'       => $this->test_rest_api_contract_structure(),
		);

		return $results;
	}

	/**
	 * Test 1: Verify 3D/AR MIME types are registered for privileged users.
	 */
	public function test_3d_mime_types(): bool {
		if ( function_exists( 'wp_set_current_user' ) ) {
			wp_set_current_user( 1 ); // Authenticate as admin with upload capabilities
		}

		$module = new Product3DModule();
		$mimes  = $module->register_mime_types( array( 'jpg' => 'image/jpeg' ) );

		assert( isset( $mimes['glb'] ), 'GLB MIME type must be registered.' );
		assert( 'model/gltf-binary' === $mimes['glb'], 'GLB MIME must be model/gltf-binary.' );
		assert( isset( $mimes['usdz'] ), 'USDZ MIME type must be registered.' );
		assert( 'model/vnd.usdz+zip' === $mimes['usdz'], 'USDZ MIME must be model/vnd.usdz+zip.' );
		assert( isset( $mimes['gltf'] ), 'GLTF MIME type must be registered.' );
		assert( 'model/gltf+json' === $mimes['gltf'], 'GLTF MIME must be model/gltf+json.' );

		return true;
	}

	/**
	 * Test 2: Verify binary inspection of valid glTF 2.0 header ('glTF' + version 2).
	 */
	public function test_glb_magic_bytes_validation(): bool {
		$module = new Product3DModule();

		$json = '{"asset":{"version":"2.0"}} ';
		$valid_glb = 'glTF' . pack( 'V3', 2, 20 + strlen( $json ), strlen( $json ) ) . 'JSON' . $json;
		$tmp_file  = tempnam( sys_get_temp_dir(), 'glb_test_' );
		file_put_contents( $tmp_file, $valid_glb );

		$file_arr = array(
			'name'     => 'test-model.glb',
			'type'     => 'application/octet-stream',
			'tmp_name' => $tmp_file,
			'error'    => 0,
			'size'     => strlen( $valid_glb ),
		);

		$validated = $module->validate_3d_upload_file( $file_arr );
		@unlink( $tmp_file );

		assert( empty( $validated['error'] ), 'Valid glTF 2.0 header must pass validation without error.' );
		return true;
	}

	/**
	 * Test 3: Verify binary inspection of valid USDZ header ("PK\x03\x04").
	 */
	public function test_usdz_magic_bytes_validation(): bool {
		$module = new Product3DModule();

		// Construct valid USDZ zip package header
		$valid_usdz = "PK\x03\x04" . str_repeat( "\0", 36 );
		$tmp_file   = tempnam( sys_get_temp_dir(), 'usdz_test_' );
		file_put_contents( $tmp_file, $valid_usdz );

		$file_arr = array(
			'name'     => 'test-model.usdz',
			'type'     => 'application/octet-stream',
			'tmp_name' => $tmp_file,
			'error'    => 0,
			'size'     => strlen( $valid_usdz ),
		);

		$validated = $module->validate_3d_upload_file( $file_arr );
		@unlink( $tmp_file );

		assert( empty( $validated['error'] ), 'Valid USDZ header must pass validation without error.' );
		return true;
	}

	/**
	 * Test 4: Reject fake/malicious file masquerading with a .glb extension.
	 */
	public function test_reject_fake_glb(): bool {
		$module = new Product3DModule();

		// Fake PHP or text file disguised as .glb
		$fake_content = "<?php echo 'malicious'; ?>";
		$tmp_file     = tempnam( sys_get_temp_dir(), 'fake_glb_' );
		file_put_contents( $tmp_file, $fake_content );

		$file_arr = array(
			'name'     => 'shell.glb',
			'type'     => 'application/octet-stream',
			'tmp_name' => $tmp_file,
			'error'    => 0,
			'size'     => strlen( $fake_content ),
		);

		$validated = $module->validate_3d_upload_file( $file_arr );
		@unlink( $tmp_file );

		assert( ! empty( $validated['error'] ), 'Fake GLB file without glTF header must be rejected.' );
		return true;
	}

	/**
	 * Test 5: Verify upload size guard rejects files exceeding 20MB limit.
	 */
	public function test_max_filesize_guard(): bool {
		$module = new Product3DModule();

		$oversized_bytes = 21 * 1024 * 1024; // 21MB > 20MB limit
		$file_arr = array(
			'name'     => 'huge-furniture.glb',
			'type'     => 'model/gltf-binary',
			'tmp_name' => '/tmp/dummy',
			'error'    => 0,
			'size'     => $oversized_bytes,
		);

		$validated = $module->validate_3d_upload_file( $file_arr );

		assert( ! empty( $validated['error'] ), '3D files larger than 20MB must be rejected by upload guard.' );
		assert( false !== strpos( $validated['error'], '20MB' ), 'Error message must clearly state the 20MB limit.' );
		return true;
	}

	/**
	 * Test 6: Verify attachment ID storage and physical dimensions metadata.
	 */
	public function test_meta_box_attachment_and_dimensions(): bool {
		$product_id = wc_get_product_id_by_sku( 'AXG-STR-001' );
		$attachment_id = (int) get_post_meta( $product_id, '_despace_glb_attachment_id', true );
		$info = Product3DModule::get_product_3d_info( $product_id );
		return $attachment_id > 0
			&& $attachment_id === $info['glb_attachment_id']
			&& strtok( $info['glb_url'], '?' ) === wp_get_attachment_url( $attachment_id )
			&& ! empty( $info['thumbnail'] )
			&& isset( $info['width'], $info['depth'], $info['height'], $info['unit'] );
	}

	/**
	 * Test 7: Verify REST API contract structure (/products/{id}/model-3d).
	 */
	public function test_rest_api_contract_structure(): bool {
		$test_post_id = wc_get_product_id_by_sku( 'AXG-STR-001' );

		$rest    = new RestApiModule();
		$request = new WP_REST_Request( 'GET', '/despace/v1/products/' . $test_post_id . '/model-3d' );
		$request->set_url_params( array( 'id' => $test_post_id ) );

		$response = $rest->get_product_3d( $request );
		$data     = $response->get_data();
		if ( 200 !== $response->get_status() ) {
			return false;
		}

		assert( isset( $data['product_id'] ), 'Response must have product_id.' );
		assert( isset( $data['has_3d'] ), 'Response must have has_3d.' );
		assert( isset( $data['glb'] ), 'Response must have glb object.' );
		assert( isset( $data['glb']['attachment_id'] ), 'GLB object must have attachment_id.' );
		assert( isset( $data['glb']['url'] ), 'GLB object must have url.' );
		assert( isset( $data['poster'] ), 'Response must have poster object.' );
		assert( isset( $data['poster']['attachment_id'] ), 'Poster object must have attachment_id.' );
		assert( isset( $data['config'] ), 'Response must have config object.' );
		assert( isset( $data['config']['enable_ar'] ), 'Config object must have enable_ar.' );
		assert( isset( $data['config']['dimensions'] ), 'Config object must have dimensions.' );

		return true;
	}
}
