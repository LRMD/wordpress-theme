<?php
/**
 * In Memoriam index: the list is built from the obituary pages (child pages of /silent-key/), grouped by the
 * year of death. A new page appears in it by itself. The introduction comes from the page content; a list
 * typed there by hand is replaced.
 *
 * @package lrmd2027
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The index pages: /silent-key/ and /en/silent-key/. One is enough to find the other, also if its address was changed.
function lrmd_sk_index_ids(): array {
	$ids = get_posts( array( 'post_type' => 'page', 'name' => 'silent-key', 'post_parent' => 0, 'post_status' => 'publish', 'fields' => 'ids', 'numberposts' => -1, 'lang' => '' ) );
	if ( function_exists( 'pll_get_post_translations' ) ) {
		foreach ( $ids as $id ) {
			$ids = array_merge( $ids, array_filter( array_map( 'intval', array_values( pll_get_post_translations( $id ) ) ), fn( $t ) => 'publish' === get_post_status( $t ) ) );
		}
	}
	return array_values( array_unique( $ids ) );
}

// All obituaries, published ones unless $query says otherwise.
function lrmd_sk_obituaries( array $query = array() ): array {
	$ids   = lrmd_sk_index_ids();
	$pages = $ids ? get_posts( $query + array( 'post_type' => 'page', 'post_parent__in' => $ids, 'post_status' => 'publish', 'numberposts' => -1, 'lang' => '' ) ) : array();
	if ( function_exists( 'pll_get_post' ) && function_exists( 'pll_default_language' ) ) {
		// A translation of an obituary is not another person.
		$all   = array_column( $pages, 'ID', 'ID' );
		$pages = array_filter( $pages, function ( $p ) use ( $all ) {
			$original = (int) pll_get_post( $p->ID, pll_default_language() );
			return $original === $p->ID || ! isset( $all[ $original ] );
		} );
	}
	return array_values( $pages );
}

/*
 * The first lines of an obituary: "Šaukinys:", "Vardas, pavardė:", "Gimimo ir mirties datos:" and "Gyveno:".
 * They are written with these names, and read also with the former ones and with others that editors may type.
 */
const LRMD_SK_LABELS = array( 'calls' => 'Šaukinys', 'name' => 'Vardas, pavardė', 'dates' => 'Gimimo ir mirties datos', 'place' => 'Gyveno' );
const LRMD_SK_LABELS_READ = array(
	'calls' => 'Šaukin(?:ys|iai)',
	'name'  => 'Vardas,? (?:ir )?pavardė',
	'dates' => 'Gimimo ir mir(?:ties|imo) dat(?:os|a)',
	'place' => '(?:Gyveno|Gyvenvietė|(?:Paskutinė )?Gyvenamoji vieta)',
);

// The values of these lines as plain text, '' when there is none.
function lrmd_sk_lines( string $content ): array {
	$text = html_entity_decode( wp_strip_all_tags( preg_replace( '#<br\b[^>]*>|</(?:p|div|li|h\d)>#i', "\n", $content ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = preg_replace( '#[^\S\n]+#u', ' ', $text );
	return array_map( function ( string $label ) use ( $text ): string {
		$value = preg_match( '#^ ?' . $label . ' ?: ?(.*)$#mui', $text, $m ) ? trim( $m[1] ) : '';
		return trim( preg_replace( '#^nežinoma\b#u', '', $value ) );
	}, LRMD_SK_LABELS_READ );
}

// Call signs, dates, place and year of death.
function lrmd_sk_details( WP_Post $p ): array {
	$lines = lrmd_sk_lines( $p->post_content );
	return array( 'call' => $lines['calls'], 'dates' => $lines['dates'], 'place' => $lines['place'], 'year' => lrmd_sk_death_year( $lines['dates'] ) );
}

/*
 * "1959.11.15 – 2026.03.30" => 2026, "19xx-xx-xx – 2014-06-13" => 2014. 0 when the year of death is not known:
 * "1940.01.13-", "1950 – ?", also when it is only approximate ("1922-~1995").
 */
function lrmd_sk_death_year( string $dates ): int {
	if ( ! preg_match_all( '#(?<!\d)(?:19|20)\d\d(?!\d)#', $dates, $m, PREG_OFFSET_CAPTURE ) ) {
		return 0;
	}
	[ $year, $pos ] = end( $m[0] );
	$before = substr( $dates, 0, $pos );
	// Any kind of dash, as typed or pasted, or a dagger.
	return preg_match( '#[-\x{2010}-\x{2015}\x{2212}†]#u', $before ) && ! preg_match( '#(?:~|apie|\.\.)\s*$#u', $before ) ? (int) $year : 0;
}

// All call signs of a person for the search box: also former and foreign ones, such as DK1XT, UP2BFG or UP2-038-111.
function lrmd_sk_calls( WP_Post $p, string $call ): string {
	$calls = array( strtoupper( $p->post_name ) );
	if ( preg_match_all( '#\b(?:[A-Z]{2,3}[0-9]?(?:-[0-9]+)+|(?=[A-Z0-9]*[A-Z])[A-Z0-9]{1,3}[0-9][A-Z0-9]*)\b#', strtoupper( $call ), $m ) ) {
		$calls = array_merge( $calls, $m[0] );
	}
	return implode( ' ', array_unique( array_map( fn( $c ) => str_replace( '-', '', $c ), $calls ) ) );
}

function lrmd_sk_list_html(): string {
	$text  = fn( string $s ) => esc_html( wptexturize( $s ) );
	$years = array();
	$pages = lrmd_sk_obituaries();
	// Load all photos with one query instead of one per portrait.
	_prime_post_caches( array_filter( array_map( 'get_post_thumbnail_id', $pages ) ), false, true );
	foreach ( $pages as $p ) {
		$d = lrmd_sk_details( $p );
		if ( '' !== $p->post_password ) {
			$d['call'] = $d['dates'] = $d['place'] = '';
		}
		// "LY1ABC – Vardas Pavardė": the call sign and the name go on separate lines.
		$title = preg_split( '#\s+[-–—]\s+#u', html_entity_decode( $p->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 2 );
		$years[ $d['year'] ][ $p->post_name . ' ' . $p->ID ] = '<li data-calls="' . esc_attr( lrmd_sk_calls( $p, $d['call'] ) ) . '"><a href="' . esc_url( wp_make_link_relative( get_permalink( $p ) ) ) . '">'
			. lrmd_sk_portrait( (int) get_post_thumbnail_id( $p ) ) . '<span class="lrmd-obit-call">' . $text( $title[0] ) . '</span>'
			. ( isset( $title[1] ) ? ' <span class="lrmd-obit-name">' . $text( $title[1] ) . '</span>' : '' ) . '</a>'
			. ( '' === $d['dates'] ? '' : ' <span class="lrmd-obit-dates">' . preg_replace( '#[\dx]{4}-[\dx]{1,2}-[\dx]{1,2}#', '<span>$0</span>', $text( $d['dates'] ) ) . '</span>' )
			. ( '' === $d['place'] ? '' : ' <span class="lrmd-obit-place">' . $text( $d['place'] ) . '</span>' ) . '</li>';
	}
	// The latest year first, 0 (not known) last; by call sign within a year.
	krsort( $years );
	$html = '';
	foreach ( $years as $year => $items ) {
		ksort( $items, SORT_STRING );
		$html .= '<h2>' . ( $year ?: esc_html( lrmd_t( 'Mirties metai nežinomi', 'Year unknown' ) ) ) . "</h2>\n<ul class=\"lrmd-obit-list lrmd-obit-grid\">\n" . implode( "\n", $items ) . "\n</ul>\n";
	}
	return $html;
}

// Priority 15: before the search box (20).
add_filter( 'the_content', function ( $content ) {
	if ( ! lrmd_sk_is_index() || get_the_ID() !== get_queried_object_id() || post_password_required() ) {
		return $content;
	}
	$list = lrmd_sk_list_html();
	if ( '' === $list ) {
		return $content;
	}
	// Lists typed by hand, also made of editor blocks: with the class lrmd-obit-list or right after a year heading.
	$tags  = '(?:\s|&nbsp;|</?(?:strong|b|em|span|mark|a)\b[^>]*>)*';
	$empty = '\s*(?:<p\b[^>]*>(?:\s|&nbsp;|<br\b[^>]*>)*</p>\s*)*';
	$typed = '#(?|<h([2-4])\b[^>]*>' . $tags . '(?:(?:19|20)\d\d(?:\s*(?:m\.|metai))?|Mir(?:ties|imo) metai nežinomi|Year unknown):?' . $tags . '</h\1>' . $empty . '<([uo]l)\b.*?</\2>'
		. '|(?:<h([2-4])\b[^>]*>[^<]*(?:<(?!/?h[2-4]\b)[^<]*)*</h\1>' . $empty . ')?<([uo]l)\b[^>]*\blrmd-obit-list\b.*?</\2>)#siu';
	// The automatic list goes in the place of the first one, or after the introduction. Any other text stays.
	$rest = $list;
	$html = preg_replace_callback( $typed, function () use ( &$rest ) {
		$put  = $rest;
		$rest = '';
		return $put;
	}, $content );
	return null === $html ? $content . $list : $html . $rest;
}, 15 );

/*
 * WP Super Cache keeps the index pages as files. Drop them when an obituary is added, changed, moved or deleted,
 * and when its photo is cropped or deleted in the media library.
 */
function lrmd_sk_refresh_index(): void {
	if ( function_exists( 'wpsc_delete_url_cache' ) ) {
		foreach ( lrmd_sk_index_ids() as $id ) {
			wpsc_delete_url_cache( get_permalink( $id ) );
		}
	}
}

add_action( 'wp_after_insert_post', function ( $id, $post, $update, $before ) {
	if ( array_intersect( array( (int) $post->post_parent, (int) ( $before->post_parent ?? 0 ) ), lrmd_sk_index_ids() ) ) {
		lrmd_sk_refresh_index();
	}
}, 10, 4 );

add_action( 'deleted_post', function ( $id, $post ) {
	if ( in_array( (int) $post->post_parent, lrmd_sk_index_ids(), true ) ) {
		lrmd_sk_refresh_index();
	}
}, 10, 2 );

function lrmd_sk_photo_changed( int $photo ): void {
	if ( lrmd_sk_obituaries( array( 'meta_key' => '_thumbnail_id', 'meta_value' => $photo, 'numberposts' => 1 ) ) ) {
		lrmd_sk_refresh_index();
	}
}
add_action( 'delete_attachment', 'lrmd_sk_photo_changed' );
add_action( 'updated_post_meta', function ( $meta_id, $id, $key ) {
	if ( '_wp_attachment_metadata' === $key ) {
		lrmd_sk_photo_changed( (int) $id );
	}
}, 10, 3 );
