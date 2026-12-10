<?php
// From the repository root: Get-Content docker/link-product-models.php -Raw | docker compose exec -T wordpress php
if ( PHP_SAPI !== 'cli' ) {
	exit;
}
require '/var/www/html/wp-load.php';

$uploads = wp_get_upload_dir();
foreach ( wc_get_products( array( 'limit' => -1 ) ) as $product ) {
	$sku = $product->get_sku();
	if ( ! preg_match( '/^AXG-STR-\d{3}$/D', $sku ) ) {
		continue;
	}
	$product_id = $product->get_id();
	$current = (int) get_post_meta( $product_id, '_despace_glb_attachment_id', true );
	if ( $current && despace_valid_glb_attachment( $current ) ) {
		continue;
	}
	$relative = '3d/' . $sku . '/model.glb';
	$file = trailingslashit( $uploads['basedir'] ) . $relative;
	if ( ! is_readable( $file ) ) {
		throw new RuntimeException( 'Missing model for ' . $sku );
	}
	$id = attachment_url_to_postid( trailingslashit( $uploads['baseurl'] ) . $relative );
	if ( ! $id ) {
		$id = wp_insert_attachment( array(
			'post_title' => $sku . ' GLB',
			'post_mime_type' => 'model/gltf-binary',
			'post_status' => 'inherit',
		), $file, $product_id, true );
	}
	if ( is_wp_error( $id ) || ! despace_valid_glb_attachment( $id ) ) {
		throw new RuntimeException( 'Invalid attachment for ' . $sku );
	}
	update_post_meta( $product_id, '_despace_glb_attachment_id', $id );
	echo $sku . ' -> ' . $id . PHP_EOL;
}
