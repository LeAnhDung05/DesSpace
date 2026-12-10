<?php
/** Shared product media rules for the WooCommerce editor and storefront. */
defined( 'ABSPATH' ) || exit;

function despace_valid_glb_attachment( $id ) {
	if ( 'attachment' !== get_post_type( $id ) ) {
		return false;
	}
	return despace_valid_glb_file( get_attached_file( $id ) );
}

function despace_valid_glb_file( $file ) {
	if ( ! $file || 'glb' !== strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) || ! is_file( $file ) || ! is_readable( $file ) ) {
		return false;
	}
	return despace_valid_glb_binary( $file );
}

/** Check a GLB container, including uploads whose temporary names lack an extension. */
function despace_valid_glb_binary( $file ) {
	if ( ! is_string( $file ) || ! is_file( $file ) || ! is_readable( $file ) ) {
		return false;
	}
	$size = filesize( $file );
	if ( $size < 24 || $size > 20 * MB_IN_BYTES ) {
		return false;
	}
	$data = file_get_contents( $file );
	if ( false === $data || strlen( $data ) !== $size ) {
		return false;
	}
	$header = unpack( 'a4magic/Vversion/Vlength', $data );
	if ( 'glTF' !== $header['magic'] || 2 !== $header['version'] || $size !== $header['length'] ) {
		return false;
	}
	for ( $offset = 12; $offset < $size; $offset += 8 + $chunk['length'] ) {
		if ( $size - $offset < 8 ) {
			return false;
		}
		$chunk = unpack( 'Vlength/a4type', $data, $offset );
		if ( $chunk['length'] % 4 || $chunk['length'] > $size - $offset - 8 ) {
			return false;
		}
		if ( 12 === $offset ) {
			if ( 'JSON' !== $chunk['type'] ) {
				return false;
			}
			$model = json_decode( substr( $data, 20, $chunk['length'] ), true );
			if ( '2.0' !== ( $model['asset']['version'] ?? '' ) ) {
				return false;
			}
		}
	}
	return true;
}

function despace_product_poster_url( $product_id ) {
	$poster = get_post_meta( $product_id, '_despace_poster_attachment_id', true );
	return ( $poster && wp_attachment_is_image( $poster ) ? wp_get_attachment_image_url( $poster, 'large' ) : '' )
		?: ( get_the_post_thumbnail_url( $product_id, 'large' ) ?: '' );
}
