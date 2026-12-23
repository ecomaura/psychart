<?php
/**
 * Customer uploads: photos / video clips on the contact form, garment photos on reviews.
 * Files go in their own uploads folders with random names, not the Media Library,
 * so they are not listed publicly (contact files are reachable only through the emailed link).
 */
defined( 'ABSPATH' ) || exit;

/** 'contact' or 'review' upload rules. */
function psychart_media_rules( $context ) {
	$images = array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
	$mb     = 1024 * 1024;
	if ( 'review' === $context ) {
		return array( 'mimes' => $images, 'max' => 3, 'size' => min( 8 * $mb, wp_max_upload_size() ), 'total' => min( 20 * $mb, wp_max_upload_size() ) );
	}
	$mimes = $images + array( 'heic' => 'image/heic', 'mp4|m4v' => 'video/mp4', 'mov|qt' => 'video/quicktime', 'webm' => 'video/webm' );
	return array( 'mimes' => $mimes, 'max' => 5, 'size' => min( 50 * $mb, wp_max_upload_size() ), 'total' => min( 60 * $mb, wp_max_upload_size() ) );
}

/** The "add photos" button. */
function psychart_media_field( $context, $label ) {
	$r      = psychart_media_rules( $context );
	$accept = array();
	foreach ( array_keys( $r['mimes'] ) as $exts ) {
		foreach ( explode( '|', $exts ) as $e ) {
			$accept[] = '.' . $e;
		}
	}
	/* translators: 1: number of files, 2: size per file, 3: total size */
	$hint = sprintf( __( 'Up to %1$d files, %2$s each, %3$s in total.', 'psychart' ), $r['max'], size_format( $r['size'] ), size_format( $r['total'] ) );
	return '<div class="psy-files" data-psy-files data-max="' . (int) $r['max'] . '" data-size="' . (int) $r['size'] . '" data-total="' . (int) $r['total'] . '">'
		. '<label class="psy-files__btn"><input type="file" name="psy_media[]" multiple accept="' . esc_attr( implode( ',', $accept ) ) . '"><span>+ ' . esc_html( $label ) . '</span></label>'
		. '<small>' . esc_html( $hint ) . '</small><ul aria-live="polite"></ul></div>';
}

/** Chosen files as a list of single-file arrays. */
function psychart_media_files() {
	$f   = isset( $_FILES['psy_media'] ) ? $_FILES['psy_media'] : array(); // phpcs:ignore WordPress.Security
	$out = array();
	if ( empty( $f['name'] ) || ! is_array( $f['name'] ) ) {
		return $out;
	}
	foreach ( $f['name'] as $i => $name ) {
		if ( UPLOAD_ERR_NO_FILE !== (int) $f['error'][ $i ] ) {
			$out[] = array( 'name' => $name, 'type' => $f['type'][ $i ], 'tmp_name' => $f['tmp_name'][ $i ], 'error' => $f['error'][ $i ], 'size' => $f['size'][ $i ] );
		}
	}
	return $out;
}

/** True when every file is within the count, size and type limits. */
function psychart_media_valid( $files, $context ) {
	$r = psychart_media_rules( $context );
	if ( count( $files ) > $r['max'] || array_sum( wp_list_pluck( $files, 'size' ) ) > $r['total'] ) {
		return false;
	}
	foreach ( $files as $f ) {
		$type = wp_check_filetype( $f['name'], $r['mimes'] );
		if ( UPLOAD_ERR_OK !== (int) $f['error'] || $f['size'] > $r['size'] || ! $type['type'] ) {
			return false;
		}
	}
	return true;
}

/** Store the files. Returns the saved ones as array( 'file' => path, 'url' => url ). */
function psychart_media_save( $files, $context ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$r      = psychart_media_rules( $context );
	$folder = function ( $u ) use ( $context ) {
		$u['subdir'] = '/psychart-' . $context;
		$u['path']   = $u['basedir'] . $u['subdir'];
		$u['url']    = $u['baseurl'] . $u['subdir'];
		return $u;
	};
	add_filter( 'upload_dir', $folder );
	$saved = array();
	foreach ( $files as $f ) {
		$ext       = strtolower( pathinfo( $f['name'], PATHINFO_EXTENSION ) );
		$f['name'] = wp_generate_password( 24, false ) . '.' . $ext;
		$res       = wp_handle_upload( $f, array( 'test_form' => false, 'mimes' => $r['mimes'] ) );
		if ( empty( $res['file'] ) ) {
			continue;
		}
		$index = dirname( $res['file'] ) . '/index.php';
		if ( ! file_exists( $index ) ) {
			file_put_contents( $index, "<?php // Silence.\n" );
		}
		// Public review photos are re-saved with GD, which removes location and camera data.
		if ( 'review' === $context && ! psychart_media_clean( $res['file'] ) ) {
			wp_delete_file( $res['file'] );
			continue;
		}
		$saved[] = array( 'file' => $res['file'], 'url' => $res['url'] );
	}
	remove_filter( 'upload_dir', $folder );
	return $saved;
}

/** Rotate upright, shrink to 1600px and drop metadata. */
function psychart_media_clean( $path ) {
	$gd = function () {
		return array( 'WP_Image_Editor_GD' );
	};
	add_filter( 'wp_image_editors', $gd );
	$img = wp_get_image_editor( $path );
	$ok  = false;
	if ( ! is_wp_error( $img ) ) {
		$img->maybe_exif_rotate();
		$size = $img->get_size();
		if ( max( $size['width'], $size['height'] ) > 1600 ) {
			$img->resize( 1600, 1600 );
		}
		$res = $img->save( $path );
		$ok  = ! is_wp_error( $res ) && $res['path'] === $path;
	}
	remove_filter( 'wp_image_editors', $gd );
	return $ok;
}

/* ---------- Reviews ---------- */

add_filter( 'preprocess_comment', function ( $data ) {
	$files = psychart_media_files();
	if ( $files && 'product' === get_post_type( $data['comment_post_ID'] ) && ! psychart_media_valid( $files, 'review' ) ) {
		wp_die( esc_html__( 'Please add up to 3 JPG, PNG or WebP photos within the size limit.', 'psychart' ), '', array( 'response' => 400, 'back_link' => true ) );
	}
	return $data;
} );

// A review with photos always waits for approval.
add_filter( 'pre_comment_approved', function ( $approved, $data ) {
	if ( psychart_media_files() && 'product' === get_post_type( $data['comment_post_ID'] ) && 'spam' !== $approved && 'trash' !== $approved && ! is_wp_error( $approved ) ) {
		return 0;
	}
	return $approved;
}, 20, 2 );

add_action( 'comment_post', function ( $comment_id ) {
	$files   = psychart_media_files();
	$comment = get_comment( $comment_id );
	if ( ! $files || ! $comment || 'product' !== get_post_type( $comment->comment_post_ID ) || ! psychart_media_valid( $files, 'review' ) ) {
		return;
	}
	$saved = psychart_media_save( $files, 'review' );
	if ( $saved ) {
		add_comment_meta( $comment_id, 'psychart_review_photos', wp_slash( $saved ) );
	}
} );

/** Thumbnails for one review. */
function psychart_review_photos( $comment_id ) {
	$html = '';
	foreach ( (array) get_comment_meta( $comment_id, 'psychart_review_photos', true ) as $p ) {
		if ( ! empty( $p['url'] ) ) {
			$html .= '<a href="' . esc_url( $p['url'] ) . '" target="_blank" rel="noopener"><img src="' . esc_url( $p['url'] ) . '" alt="' . esc_attr__( 'Customer photo of the garment', 'psychart' ) . '" width="88" height="88" loading="lazy"></a>';
		}
	}
	return $html ? '<div class="psy-photos">' . $html . '</div>' : '';
}

// Show the photos in wp-admin so they can be checked before approving.
add_filter( 'comment_text', function ( $text, $comment = null ) {
	return is_admin() && $comment ? $text . psychart_review_photos( $comment->comment_ID ) : $text;
}, 20, 2 );

// Remove the files when a review is permanently deleted.
add_action( 'delete_comment', function ( $comment_id ) {
	foreach ( (array) get_comment_meta( $comment_id, 'psychart_review_photos', true ) as $p ) {
		if ( ! empty( $p['file'] ) ) {
			wp_delete_file( $p['file'] );
		}
	}
} );
