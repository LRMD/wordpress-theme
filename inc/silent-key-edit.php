<?php
/**
 * wp-admin → Silent Key → Redaguoti: the form for a new obituary (inc/silent-key-form.php), filled in from an existing one.
 * Only what was changed in the form is replaced in the page. Everything else stays as it is: photo galleries, PDF files,
 * dates in an unusual format, links, formatting.
 *
 * @package lrmd2027
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// An obituary that the current user may edit.
function lrmd_sk_edit_find( int $id ): ?WP_Post {
	$p = $id ? get_post( $id ) : null;
	return $p && 'page' === $p->post_type && in_array( (int) $p->post_parent, lrmd_sk_index_ids(), true ) && in_array( $p->post_status, LRMD_SK_STATES, true ) && current_user_can( 'edit_post', $id ) ? $p : null;
}

// The obituary opened in the form (&id=), null when the form is for a new one.
function lrmd_sk_edit_post(): ?WP_Post {
	if ( ! isset( $_GET['id'] ) ) {
		return null;
	}
	$p = lrmd_sk_edit_find( absint( $_GET['id'] ) );
	if ( ! $p ) {
		wp_die( 'Tokio įrašo nėra arba neturite teisės jo keisti.', '', array( 'back_link' => true ) );
	}
	$meta = lrmd_sk_edit_html( lrmd_sk_edit_pieces( $p->post_content ) )['meta'];
	if ( '' === $meta || preg_match( '#<(?!/?(?:p|strong|b|span|br)\b|!--)#i', $meta ) ) {
		wp_die( '<p>Šio įrašo viršutinėse eilutėse (šaukinys, vardas, datos) yra paveikslėlis, nuoroda ar kitoks formatavimas, kurį ši forma ištrintų.</p><p><a href="' . esc_url( get_edit_post_link( $p->ID, 'raw' ) ) . '">Atidaryti puslapio redaktorių</a></p>', '', array( 'response' => 200, 'back_link' => true ) );
	}
	return $p;
}

/*
 * The content cut into pieces, which put together are the content again: [ [ key, html ], ... ].
 * The keys are those of lrmd_sk_form_parts(); '' is what the form does not show (a gallery, a PDF file).
 */
function lrmd_sk_edit_pieces( string $content ): array {
	// Without blocks, the visual editor saves line breaks instead of <p> and <br>.
	if ( ! has_blocks( $content ) && preg_match( '#\R#', trim( $content ) ) ) {
		$content = wpautop( $content );
	}
	$part   = fn( string $tag, string $class ) => '(?:<!-- wp:\w[^>]*-->\s*)?<' . $tag . '\b[^>]*\blrmd-obit-' . $class . '\b[^>]*>.*?</' . $tag . '>(?:\s*<!-- /wp:\w+ -->)?\s*';
	$rest   = '(?:<!-- wp:\w[^>]*-->\s*)?(?:<(?:h\d|figure|p)\b[^>]*\b(?:lrmd-obit-gallery(?:-title)?|wp-block-gallery|lrmd-obit-pdf)\b|(?:<p\b[^>]*>\s*)?\[(?:gallery|playlist|audio|video|embed)\b)';
	$pieces = array();
	$from   = 0;
	$hidden = false;
	$add    = function ( string $html ) use ( &$pieces, &$hidden, $rest ) {
		// The text ends where a gallery or a PDF file begins.
		if ( ! $hidden && preg_match( "#$rest#iu", $html, $m, PREG_OFFSET_CAPTURE ) ) {
			$hidden   = true;
			$pieces[] = array( 'text', substr( $html, 0, $m[0][1] ) );
			$html     = substr( $html, $m[0][1] );
		}
		$pieces[] = array( $hidden ? '' : 'text', $html );
	};
	// A line added with Enter in the editor makes a second paragraph of the same class.
	preg_match_all( '#(?<meta>(?:' . $part( 'p', 'meta' ) . ')+)|(?<photo>' . $part( 'figure', 'photo' ) . ')|(?<source>(?:' . $part( 'p', 'source' ) . ')+)#siu', $content, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL );
	$seen = array();
	foreach ( $found as $m ) {
		$key = array_values( array_filter( array( 'meta', 'photo', 'source' ), fn( $k ) => null !== $m[ $k ][0] ) )[0];
		if ( isset( $seen[ $key ] ) ) {
			continue;
		}
		$seen[ $key ] = true;
		$add( substr( $content, $from, $m[0][1] - $from ) );
		$pieces[] = array( $key, $m[0][0] );
		$from     = $m[0][1] + strlen( $m[0][0] );
	}
	$add( substr( $content, $from ) );
	return array_values( array_filter( $pieces, fn( $piece ) => '' !== $piece[1] ) );
}

// Addresses that the form itself made into links become plain text again. Links with a text of their own stay.
function lrmd_sk_edit_unlink( string $html ): string {
	return preg_replace( '#<a\s[^>]*\bhref="(?|(https?://[^"]+)|mailto:([^"]+)|http://(www\.[^"]+))"[^>]*>\1</a>#iu', '$1', str_replace( '&#038;', '&amp;', $html ) );
}

// Links with a text of their own, in their order.
function lrmd_sk_edit_anchors( string $html ): array {
	preg_match_all( '#<a\s[^>]*>[^<]*</a>#iu', preg_replace( '#\s+#u', ' ', lrmd_sk_edit_unlink( $html ) ), $m );
	return $m[0];
}

// Paragraphs as they are typed in the form. Null when there is anything the form would lose: headings, pictures, bold text.
function lrmd_sk_edit_text( string $html ): ?string {
	$html = preg_replace( array( '#<!-- /?wp:paragraph\b[^>]*-->#', '#<a\s[^>]*>([^<]*)</a>#iu', '#(?:\s|&nbsp;)+#u' ), array( '', '$1', ' ' ), lrmd_sk_edit_unlink( $html ) );
	$html = preg_replace( array( '#<p(?: class="lrmd-obit-(?:none|source)")?> ?#i', '# ?<br ?/?> ?#i', '# ?</p> ?#i' ), array( '', "\n", "\n\n" ), $html );
	if ( str_contains( $html, '<' ) ) {
		return null;
	}
	$text = preg_replace( '#^ ?' . preg_quote( LRMD_SK_NO_TEXT, '#' ) . ' ?$#mu', '', html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	return lrmd_sk_form_text( preg_replace( '#\n{3,}#', "\n\n", $text ) );
}

// "1935 -2018.06.25" => 1935 and 2018.06.25, "1952-xx-xx - 2018-05-xx" => 1952-xx-xx and 2018-05-xx, "?" => none.
function lrmd_sk_edit_dates( string $dates ): array {
	$known = fn( string $date ) => '?' === $date ? '' : $date;
	$best  = array( 9, $known( $dates ), '' );
	preg_match_all( '#( ?)[-\x{2010}-\x{2015}\x{2212}]( ?)#u', $dates, $dashes, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
	foreach ( $dashes as $m ) {
		$born = trim( substr( $dates, 0, $m[0][1] ) );
		$died = trim( substr( $dates, $m[0][1] + strlen( $m[0][0] ) ) );
		// Between two proper dates, else a dash with a space, else the first one.
		$rank = null !== lrmd_sk_form_date( $born ) && null !== lrmd_sk_form_date( $died ) ? 0 : ( '' !== $m[1][0] . $m[2][0] ? 1 : 2 );
		if ( $rank < $best[0] ) {
			$best = array( $rank, $known( $born ), $known( $died ) );
		}
	}
	return array_slice( $best, 1 );
}

// The paragraphs with their text as typed in the form: [ text => HTML ].
function lrmd_sk_edit_paragraphs( string $html ): array {
	preg_match_all( '#(?:<!-- wp:paragraph\b[^>]*-->\s*)?<p\b[^>]*>.*?</p>(?:\s*<!-- /wp:paragraph -->)?\s*#siu', $html, $m );
	return array_filter( array_combine( array_map( 'lrmd_sk_edit_text', $m[0] ), $m[0] ), 'strlen', ARRAY_FILTER_USE_KEY );
}

// The values for the form. 'text' and 'source' are null when they can be changed only in the page editor.
function lrmd_sk_edit_values( WP_Post $p ): array {
	$html  = lrmd_sk_edit_html( lrmd_sk_edit_pieces( $p->post_content ) );
	$lines = lrmd_sk_lines( $html['meta'] );
	$title = preg_split( '#\s+[-–—]\s+#u', html_entity_decode( $p->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 2 );
	preg_match( '#^([^\s,;(]*)[\s,;]*(.*)$#u', $lines['calls'], $calls );
	[ $born, $died ] = lrmd_sk_edit_dates( $lines['dates'] );
	$text   = lrmd_sk_edit_text( $html['text'] );
	$source = lrmd_sk_edit_text( $html['source'] );
	$values = lrmd_sk_form_clean( array(
		'call'   => $calls[1] ?: $title[0],
		'other'  => $calls[2],
		'name'   => $lines['name'] ?: ( $title[1] ?? '' ),
		'born'   => $born,
		'died'   => $died,
		'place'  => $lines['place'],
		'photo'  => (int) get_post_thumbnail_id( $p ),
		'text'   => (string) $text,
		'source' => (string) $source,
	) );
	return array_merge( $values, array_filter( compact( 'text', 'source' ), 'is_null' ) );
}

// The pieces of each part put together.
function lrmd_sk_edit_html( array $pieces ): array {
	$html = array( 'meta' => '', 'photo' => '', 'text' => '', 'source' => '', '' => '' );
	foreach ( $pieces as [ $key, $piece ] ) {
		$html[ $key ] .= $piece;
	}
	return $html;
}

// The values sent from the form. The text and the source stay as they are when the form had no field for them.
function lrmd_sk_edit_posted( array $v, array $old ): array {
	foreach ( array( 'text', 'source' ) as $key ) {
		if ( null === $old[ $key ] || ! isset( $_POST[ 'sk_' . $key ] ) ) {
			$v[ $key ] = $old[ $key ];
		}
	}
	return $v;
}

// Puts the new parts in the place of the old ones. A part that was not there goes after the lines at the top and the photo, the source to the end.
function lrmd_sk_edit_replace( array $pieces, array $new ): string {
	foreach ( $new as $key => $html ) {
		$at     = array_search( $key, array_column( $pieces, 0 ), true );
		$pieces = array_values( array_filter( $pieces, fn( $piece ) => $piece[0] !== $key ) );
		if ( 'text' === $key || false === $at ) {
			$keys = array_column( $pieces, 0 );
			$at   = 'source' === $key ? count( $pieces ) : 1 + max( (int) array_search( 'meta', $keys, true ), (int) array_search( 'photo', $keys, true ) );
		}
		array_splice( $pieces, $at, 0, array( array( $key, $html ) ) );
	}
	return implode( '', array_column( $pieces, 1 ) );
}

function lrmd_sk_edit_save( WP_Post $p, array $v, array $old ): void {
	$changed = fn( string ...$keys ) => (bool) array_filter( $keys, fn( $key ) => $v[ $key ] !== $old[ $key ] );
	$pieces  = lrmd_sk_edit_pieces( $p->post_content );
	$html    = lrmd_sk_edit_html( $pieces );
	$lines   = lrmd_sk_lines( $html['meta'] );
	if ( ! $changed( 'other' ) ) {
		$v['calls'] = $changed( 'call' ) ? preg_replace( '#^[^\s,;(]*#u', $v['call'], $lines['calls'] ) : $lines['calls'];
	}
	if ( ! $changed( 'born', 'died' ) ) {
		$v['dates'] = $lines['dates'];
	}
	// Lines at the top that the form does not show.
	$known = LRMD_SK_LABELS_READ;
	foreach ( preg_split( '#<br\b[^>]*>|</?p\b[^>]*>|<!--.*?-->#i', preg_replace( '#(?:\s|&nbsp;)+#u', ' ', $html['meta'] ) ) as $line ) {
		$text = trim( wp_strip_all_tags( $line ) );
		$key  = array_key_first( array_filter( $known, fn( $label ) => preg_match( '#^' . $label . ' ?:#iu', $text ) ) );
		if ( $key ) {
			unset( $known[ $key ] );
		} elseif ( '' !== $text ) {
			$v['lines'][] = force_balance_tags( trim( $line ) );
		}
	}
	// Paragraphs that were not changed stay as they are. A changed one gets back the links of the old one in its place.
	$before = lrmd_sk_edit_paragraphs( $html['text'] );
	$after  = array_filter( array_map( 'trim', preg_split( '#\R\s*\R#u', (string) $v['text'] ) ), 'strlen' );
	$gone   = array_values( array_diff_key( $before, array_flip( $after ) ) );
	$v['kept']    = $before;
	$v['anchors'] = array( 'source' => lrmd_sk_edit_anchors( $html['source'] ) );
	foreach ( array_values( array_diff( $after, array_keys( $before ) ) ) as $i => $part ) {
		$v['anchors'][ $part ] = lrmd_sk_edit_anchors( $gone[ $i ] ?? '' );
	}

	$new  = array_intersect_key( lrmd_sk_form_parts( $v ), array_filter( array(
		'meta'   => $changed( 'call', 'other', 'name', 'born', 'died', 'place' ),
		'photo'  => $changed( 'photo' ),
		'text'   => $changed( 'text' ),
		'source' => $changed( 'source' ),
	) ) );
	$post = array( 'ID' => $p->ID );
	if ( isset( $_POST['sk_publish'] ) && 'publish' !== $p->post_status ) {
		$post['post_status'] = 'publish';
	}
	if ( $changed( 'call', 'name' ) ) {
		$post['post_title'] = $v['call'] . ( '' === $v['name'] ? '' : ' – ' . $v['name'] );
	}
	if ( $changed( 'call' ) ) {
		if ( sanitize_title( $old['call'] ) === $p->post_name ) {
			$post['post_name'] = sanitize_title( $v['call'] );
		}
		$new += array( 'photo' => str_replace( 'alt="' . esc_attr( $old['call'] ) . '"', 'alt="' . esc_attr( $v['call'] ) . '"', $html['photo'] ) );
	}
	if ( $changed( 'photo' ) ) {
		$post['_thumbnail_id'] = $v['photo'] ?: -1;
		// Text typed next to the old photo in the page editor is inside its frame.
		$beside        = trim( wp_strip_all_tags( preg_replace( '#<figcaption\b.*?</figcaption>|&nbsp;#is', ' ', $html['photo'] ) ) );
		$new['photo'] .= '' === $beside ? '' : lrmd_sk_form_paragraph( $beside );
	}
	if ( $new ) {
		$post['post_content'] = lrmd_sk_edit_replace( $pieces, $new );
	}
	if ( count( $post ) > 1 ) {
		$id = wp_update_post( wp_slash( $post ), true );
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}
	}
	// The number of the message in lrmd_sk_form_page().
	$saved = isset( $post['post_status'] ) ? 3 : ( isset( $post['post_name'] ) && 'publish' === $p->post_status ? 2 : (int) ( count( $post ) > 1 ) );
	wp_safe_redirect( lrmd_sk_form_url( $p->ID ) . '&saved=' . $saved );
	exit;
}
