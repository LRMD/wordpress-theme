<?php
/**
 * In Memoriam index: the portrait of a person is the featured image of the obituary page, without one a candle.
 *
 * @package lrmd2027
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Where the face is in the photo: [ x %, y %, zoom ] from inc/silent-key-focus.php, or the top centre.
function lrmd_sk_portrait_focus( int $photo ): array {
	static $focus = null;
	$focus ??= require get_theme_file_path( 'inc/silent-key-focus.php' );
	return $focus[ preg_replace( '#-scaled(?=\.\w+$)#', '', (string) get_post_meta( $photo, '_wp_attached_file', true ) ) ] ?? array( 50, 0, 1 );
}

// After a photo is cropped in the media library WordPress keeps sizes larger than the crop from the old picture: use the full one then.
function lrmd_sk_photo_size( int $photo, string $size ): string {
	$file = wp_get_attachment_metadata( $photo )['sizes'][ $size ]['file'] ?? '';
	return preg_match( '#.*(-e\d{13})#', (string) get_post_meta( $photo, '_wp_attached_file', true ), $edit ) && ! str_contains( $file, $edit[1] ) ? 'full' : $size;
}

// No "auto" in the sizes attribute: it counts the width of the box only, and a landscape photo fills its height.
add_filter( 'wp_img_tag_add_auto_sizes', fn( $add ) => $add && ! lrmd_sk_is_index() );

// The part of the photo that is shown in the 4:5 frame.
function lrmd_sk_portrait_style( int $photo ): string {
	[ $x, $y, $zoom ] = lrmd_sk_portrait_focus( $photo );
	// Zoom by the size of the image box, not by transform: the browser then picks a source file that is sharp enough.
	return "object-position:{$x}% {$y}%" . ( $zoom > 1 ? sprintf( ';width:%1$s%%;height:%1$s%%;left:%2$s%%;top:%3$s%%', round( 100 * $zoom, 2 ), round( $x * ( 1 - $zoom ), 2 ), round( $y * ( 1 - $zoom ), 2 ) ) : '' );
}

function lrmd_sk_portrait( int $photo ): string {
	$img = '';
	if ( $photo ) {
		$zoom = lrmd_sk_portrait_focus( $photo )[2];
		// The width the photo is drawn with: it covers a 4:5 box, which is about 45% of a phone screen (80% on the narrowest ones) or up to 240px wide.
		$full  = (array) wp_get_attachment_metadata( $photo );
		$cover = $zoom * max( 1, 1.25 * (int) ( $full['width'] ?? 1 ) / max( 1, (int) ( $full['height'] ?? 1 ) ) );
		// The name follows in the same link, so the picture itself has an empty alt.
		$img = wp_get_attachment_image( $photo, lrmd_sk_photo_size( $photo, 'medium' ), false, array(
			'class'    => 'lrmd-obit-portrait-img',
			'alt'      => '',
			'loading'  => 'lazy',
			'decoding' => 'async',
			'sizes'    => sprintf( '(max-width: 340px) %dvw, (max-width: 599px) %dvw, %dpx', ceil( 80 * $cover ), ceil( 45 * $cover ), ceil( 240 * $cover ) ),
			'style'    => lrmd_sk_portrait_style( $photo ),
		) );
	}
	if ( '' === $img ) {
		$img = '<img class="lrmd-obit-portrait-img" src="' . esc_url( get_theme_file_uri( 'assets/silent-key-candle.jpg' ) ) . '" width="400" height="500" alt="" loading="lazy" decoding="async">';
	}
	return '<span class="lrmd-obit-portrait">' . $img . '</span>';
}
