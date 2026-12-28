<?php
/**
 * wp-admin → Silent Key → Pridėti naują: a form for a new obituary (call sign, name, dates, place, photo, text).
 * It creates a child page of /silent-key/ with the same layout as the other obituaries; the index picks it up by
 * itself (inc/silent-key-list.php). The same form, filled in, edits an existing one (inc/silent-key-edit.php).
 *
 * @package lrmd2027
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Priority 11: after the menu itself (inc/silent-key-admin.php).
add_action( 'admin_menu', function () {
	add_submenu_page( 'lrmd-silent-key', 'Silent Key', 'Visi įrašai', 'publish_pages', 'lrmd-silent-key', 'lrmd_sk_admin_list' );
	$hook = add_submenu_page( 'lrmd-silent-key', isset( $_GET['id'] ) ? 'Redaguoti Silent Key' : 'Naujas Silent Key', 'Pridėti naują', 'publish_pages', 'lrmd-silent-key-new', 'lrmd_sk_form_page' );
	add_action( 'load-' . $hook, 'lrmd_sk_form_submit' );
	add_action( 'admin_print_scripts-' . $hook, function () {
		wp_enqueue_media();
		wp_enqueue_script( 'lrmd-silent-key-form', get_theme_file_uri( 'assets/silent-key-form.js' ), array( 'media-editor' ), LRMD2027_VERSION, true );
	} );
}, 11 );

// While an existing entry is edited, the menu marks "Visi įrašai", not "Pridėti naują".
add_filter( 'submenu_file', fn( $file ) => isset( $_GET['id'] ) && 'lrmd-silent-key-new' === ( $_GET['page'] ?? '' ) ? 'lrmd-silent-key' : $file );

const LRMD_SK_NO_TEXT = 'Biografinės informacijos šaltinyje nėra.';

// The address of the form: for a new obituary, or for changes in an existing one.
function lrmd_sk_form_url( int $id = 0 ): string {
	return admin_url( 'admin.php?page=lrmd-silent-key-new' . ( $id ? '&id=' . $id : '' ) );
}

// The Lithuanian index page: obituaries are its child pages.
function lrmd_sk_form_parent(): int {
	foreach ( lrmd_sk_index_ids() as $id ) {
		if ( ! function_exists( 'pll_get_post_language' ) || 'en' !== pll_get_post_language( $id ) ) {
			return $id;
		}
	}
	return 0;
}

// A photo every browser can show: not HEIC or TIFF.
function lrmd_sk_form_is_photo( int $id ): bool {
	return wp_attachment_is_image( $id ) && in_array( get_post_mime_type( $id ), array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif' ), true );
}

// No invisible characters, which come with text pasted from Word: a non-breaking space becomes an ordinary one.
function lrmd_sk_form_visible( string $text ): string {
	return preg_replace( array( '#[\x{00AD}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2069}\x{FEFF}]#u', '#[\x{00A0}\x{202F}]#u' ), array( '', ' ' ), $text );
}

// Free text as typed: sanitize_text_field() would drop "%C5%A0" from links. It is escaped when the page is made.
function lrmd_sk_form_text( string $text ): string {
	$text = preg_replace( '#<(https?://[^\s<>]+)>#i', '$1', wp_check_invalid_utf8( $text ) );
	return trim( preg_replace( '#(?![\r\n\t])\p{Cc}#u', '', lrmd_sk_form_visible( str_replace( "\r\n", "\n", $text ) ) ) );
}

// The values of the form, from the browser or from an existing obituary, in the same shape so that they can be compared.
function lrmd_sk_form_clean( array $raw ): array {
	$raw  = array_map( fn( $value ) => is_scalar( $value ) ? (string) $value : '', $raw );
	$line = fn( $key ) => trim( lrmd_sk_form_visible( sanitize_text_field( $raw[ $key ] ?? '' ) ) );
	return array(
		'call'   => mb_strtoupper( $line( 'call' ) ),
		// Words between the call signs ("nuo 1981") stay as typed.
		'other'  => preg_replace_callback( '#\S*\d\S*#u', fn( $m ) => mb_strtoupper( $m[0] ), $line( 'other' ) ),
		'name'   => $line( 'name' ),
		'born'   => $line( 'born' ),
		'died'   => $line( 'died' ),
		'place'  => $line( 'place' ),
		'photo'  => absint( $raw['photo'] ?? 0 ),
		'text'   => lrmd_sk_form_text( $raw['text'] ?? '' ),
		'source' => preg_replace( '#\s+#u', ' ', lrmd_sk_form_text( $raw['source'] ?? '' ) ),
	);
}

function lrmd_sk_form_values(): array {
	$raw = array();
	foreach ( array( 'call', 'other', 'name', 'born', 'died', 'place', 'photo', 'text', 'source' ) as $key ) {
		$raw[ $key ] = wp_unslash( $_POST[ 'sk_' . $key ] ?? '' );
	}
	return lrmd_sk_form_clean( $raw );
}

// The "Šaukinys:" line as in the other obituaries: "LY3ET, DK1XT", "LY1T (ex LY4BI, UP2PBI)" or "LY3ET, DK1XT (ex UP2ABC)".
function lrmd_sk_form_calls( string $call, string $other ): string {
	$parts = preg_split( '#\bEX\b\.?:?#iu', str_replace( array( '(', ')' ), ' ', $other ), 2 );
	$list  = fn( string $calls ) => implode( ', ', array_filter( array_map( 'trim', preg_split( '#\s*[,;]\s*(?:EX\b\.?:?\s*)?|\s+(?:EX\b\.?:?\s*)?(?=[\d/-]*[A-Z][A-Z/-]*\d|\d+[A-Z])#iu', $calls ) ), 'strlen' ) );
	$now   = $list( $parts[0] );
	$ex    = $list( $parts[1] ?? '' );
	return $call . ( '' === $now ? '' : ', ' . $now ) . ( '' === $ex ? '' : ' (ex ' . $ex . ')' );
}

// "1950-6-5" => "1950.06.05", "1950", "1950.06.xx" and "198x" stay, "" => "?". Null when it is not a date.
function lrmd_sk_form_date( string $date ): ?string {
	if ( '' === $date || '?' === $date ) {
		return '?';
	}
	if ( ! preg_match( '#^((?:18|19|20)(?:\d\d|\dx|xx))(?:[.\-/ ]+(\d{1,2}|xx)(?:[.\-/ ]+(\d{1,2}|xx))?)?\.?$#i', $date, $m ) ) {
		return null;
	}
	[ $y, $mo, $d ] = array( strtolower( $m[1] ), strtolower( $m[2] ?? '' ), strtolower( $m[3] ?? '' ) );
	if ( ctype_digit( $mo ) && ( $mo < 1 || $mo > 12 ) || ctype_digit( $d ) && ( $d < 1 || $d > 31 ) || ctype_digit( $y . $mo . $d ) && '' !== $d && ! checkdate( (int) $mo, (int) $d, (int) $y ) ) {
		return null;
	}
	return implode( '.', array_filter( array( $y, str_pad( $mo, '' === $mo ? 0 : 2, '0', STR_PAD_LEFT ), str_pad( $d, '' === $d ? 0 : 2, '0', STR_PAD_LEFT ) ), 'strlen' ) );
}

// False after a new sign-in or a day: the form is then shown again with everything that was typed.
function lrmd_sk_form_nonce(): bool {
	$nonce = $_POST['_wpnonce'] ?? '';
	return is_string( $nonce ) && wp_verify_nonce( $nonce, 'lrmd_sk_add' );
}

// $old: the present values of the obituary $edit. What was not changed is not checked, so an old entry with a date
// such as "1922-~1995" or without a name can still be corrected elsewhere.
function lrmd_sk_form_errors( array $v, ?WP_Post $edit = null, array $old = array() ): array {
	$errors  = array();
	$changed = fn( string ...$keys ) => ! $edit || array_filter( $keys, fn( $key ) => $v[ $key ] !== $old[ $key ] );
	if ( ! lrmd_sk_form_nonce() ) {
		$errors[] = 'Prisijungimas atsinaujino, todėl įrašas dar neišsaugotas. Paspauskite mygtuką dar kartą.';
	}
	if ( $edit && ( $_POST['sk_modified'] ?? '' ) !== $edit->post_modified ) {
		$errors[] = 'Kol buvo atidaryta ši forma, įrašą kažkas pakeitė, todėl jūsų pakeitimai dar neišsaugoti. Pasižiūrėkite, kas pasikeitė („Peržiūrėti puslapį“). Paspaudus mygtuką dar kartą, liks tai, kas įrašyta čia.';
	}
	if ( $changed( 'call' ) && ! preg_match( '#^(?=.*\d)[A-Z0-9]{2,8}(?:[-/][A-Z0-9]{1,5})*$#', $v['call'] ) ) {
		$errors[] = 'Įrašykite šaukinį, pavyzdžiui, LY2ABC.';
	} elseif ( $changed( 'call' ) ) {
		$slug = sanitize_title( $v['call'] );
		foreach ( lrmd_sk_obituaries( array( 'post_status' => LRMD_SK_STATES ) ) as $p ) {
			if ( $edit && $p->ID === $edit->ID ) {
				continue;
			}
			if ( sanitize_title( preg_split( '#[^\p{L}\p{N}/-]+#u', $p->post_title, 2 )[0] ) === $slug ) {
				$errors[] = 'Šaukinys ' . $v['call'] . ' jau yra: ' . $p->post_title . '. Jį rasite ir pataisysite skiltyje „Visi įrašai“.';
			} elseif ( $p->post_name === $slug ) {
				$errors[] = 'Adresą /silent-key/' . $slug . '/ jau turi kitas įrašas: ' . $p->post_title . '. Skiltyje „Visi įrašai“ atidarykite jo puslapio redaktorių ir pataisykite nuorodą (angl. „Slug“).';
			}
		}
	}
	if ( '' === $v['name'] && $changed( 'name' ) ) {
		$errors[] = 'Įrašykite vardą ir pavardę.';
	}
	$born = lrmd_sk_form_date( $v['born'] );
	$died = lrmd_sk_form_date( $v['died'] );
	if ( null === $born && $changed( 'born' ) ) {
		$errors[] = 'Tokios gimimo datos nėra arba ji parašyta netinkamai. Pavyzdžiai: 1950.06.15 arba 1950.';
	}
	if ( null === $died && $changed( 'died' ) ) {
		$errors[] = 'Tokios mirties datos nėra arba ji parašyta netinkamai. Pavyzdžiai: 2026.12.24 arba 2026.';
	}
	// Only the parts known in both dates are compared: "1950.06.xx" and "1950.06.15" are not in the wrong order, 199x and 1985 are.
	$later = function ( ?string $a, ?string $b ): bool {
		preg_match( '#^\d{2,4}(?:(?<=\d{4})(?:\.\d\d)*)?#', (string) $a, $a );
		preg_match( '#^\d{2,4}(?:(?<=\d{4})(?:\.\d\d)*)?#', (string) $b, $b );
		$length = min( strlen( $a[0] ?? '' ), strlen( $b[0] ?? '' ) );
		return $length && strcmp( substr( $a[0], 0, $length ), substr( $b[0], 0, $length ) ) > 0;
	};
	if ( $changed( 'born', 'died' ) && ( $later( $born, $died ) || $later( $born, wp_date( 'Y.m.d' ) ) || $later( $died, wp_date( 'Y.m.d' ) ) ) ) {
		$errors[] = 'Patikrinkite datas: mirties data negali būti ankstesnė už gimimo, o abi negali būti vėlesnės už šiandieną.';
	}
	if ( $v['photo'] && $changed( 'photo' ) && ! lrmd_sk_form_is_photo( $v['photo'] ) ) {
		$errors[] = 'Tinka tik JPG, PNG arba WebP nuotrauka.';
	}
	if ( ! lrmd_sk_form_parent() ) {
		$errors[] = 'Nerastas puslapis „In Memoriam: LY Silent Key“ (/silent-key/).';
	}
	return $errors;
}

function lrmd_sk_form_paragraph( string $html, string $class = '' ): string {
	return '<!-- wp:paragraph' . ( $class ? ' {"className":"' . $class . '"}' : '' ) . " -->\n<p" . ( $class ? ' class="' . $class . '"' : '' ) . '>' . $html . "</p>\n<!-- /wp:paragraph -->\n\n";
}

// Text with its addresses made into links. $anchors: links with a text of their own, put back where that text still is.
function lrmd_sk_form_links( string $text, array $anchors = array() ): string {
	foreach ( $anchors as $i => $anchor ) {
		$name = preg_replace( '#\s+#u', ' ', lrmd_sk_form_text( html_entity_decode( wp_strip_all_tags( $anchor ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		// Whole words only, and "hamradio.lt" not inside "old.hamradio.lt" or "https://hamradio.lt/wiki".
		$after = str_contains( $name, '.' ) ? '|[./][\p{L}\p{N}]' : '';
		$text = '' === $name ? $text : preg_replace( '#(?<![\p{L}\p{N}@]|[\p{L}\p{N}]\.|//)' . preg_quote( $name, '#' ) . '(?![\p{L}\p{N}@]' . $after . ')#u', "\x01" . str_repeat( "\x03", $i + 1 ) . "\x02", $text, 1 );
	}
	// Quotes stay as they are: make_clickable() would take "&quot;" for a part of the address.
	// An address ends before a typographic quote or an ellipsis.
	$html = implode( '', array_map( 'make_clickable', preg_split( '#([“”„«»…\x01])#u', htmlspecialchars( $text, ENT_NOQUOTES, 'UTF-8' ), -1, PREG_SPLIT_DELIM_CAPTURE ) ) );
	return preg_replace_callback( '#\x01(\x03+)\x02#', fn( $m ) => $anchors[ strlen( $m[1] ) - 1 ], $html );
}

/*
 * The page content in four parts: the same blocks and classes as in the existing obituaries.
 * An edited obituary may bring its own 'calls' and 'dates' (lines that were not changed), 'lines' (others at the top),
 * 'kept' (paragraphs that were not changed: text => HTML) and 'anchors' (see above).
 */
function lrmd_sk_form_parts( array $v ): array {
	$born  = lrmd_sk_form_date( $v['born'] ) ?? $v['born'];
	$died  = lrmd_sk_form_date( $v['died'] ) ?? $v['died'];
	$dates = $v['dates'] ?? ( '?' === $born && '?' === $died ? '' : $born . ' – ' . $died );
	$lines = array(
		'calls' => $v['calls'] ?? lrmd_sk_form_calls( $v['call'], $v['other'] ),
		'name'  => $v['name'],
		'dates' => '' === $dates ? 'nežinoma' : $dates,
		'place' => $v['place'],
	);
	$meta = array();
	foreach ( array_filter( $lines, 'strlen' ) as $key => $value ) {
		$meta[] = '<strong>' . LRMD_SK_LABELS[ $key ] . ':</strong> ' . esc_html( $value );
	}
	$parts = array( 'meta' => lrmd_sk_form_paragraph( implode( '<br>', array_merge( $meta, $v['lines'] ?? array() ) ), 'lrmd-obit-meta' ), 'photo' => '', 'text' => '', 'source' => '' );
	if ( $v['photo'] ) {
		$size           = lrmd_sk_photo_size( $v['photo'], 'large' );
		$src            = wp_make_link_relative( (string) wp_get_attachment_image_url( $v['photo'], $size ) );
		$parts['photo'] = '<!-- wp:image {"id":' . $v['photo'] . ',"sizeSlug":"' . $size . '","linkDestination":"none","className":"lrmd-obit-photo"} -->' . "\n"
			. '<figure class="wp-block-image size-' . $size . ' lrmd-obit-photo"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( $v['call'] ) . '" class="wp-image-' . $v['photo'] . '"/></figure>' . "\n<!-- /wp:image -->\n\n";
	}
	foreach ( array_filter( array_map( 'trim', preg_split( '#\R\s*\R#u', (string) $v['text'] ) ), 'strlen' ) as $part ) {
		$parts['text'] .= $v['kept'][ $part ] ?? lrmd_sk_form_paragraph( preg_replace( '#\R#u', '<br>', lrmd_sk_form_links( $part, $v['anchors'][ $part ] ?? array() ) ) );
	}
	if ( '' === $parts['text'] ) {
		$parts['text'] = lrmd_sk_form_paragraph( LRMD_SK_NO_TEXT, 'lrmd-obit-none' );
	}
	if ( '' !== (string) $v['source'] ) {
		$parts['source'] = lrmd_sk_form_paragraph( lrmd_sk_form_links( $v['source'], $v['anchors']['source'] ?? array() ), 'lrmd-obit-source' );
	}
	return $parts;
}

function lrmd_sk_form_submit(): void {
	$edit = lrmd_sk_edit_post();
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		return;
	}
	if ( ! str_starts_with( (string) ( $_SERVER['HTTP_REFERER'] ?? '' ), lrmd_sk_form_url() ) ) {
		check_admin_referer( 'lrmd_sk_add' ); // Not sent from the form itself.
	}
	if ( ! current_user_can( 'publish_pages' ) ) {
		wp_die( 'Neturite teisės kurti puslapių.' );
	}
	$v = lrmd_sk_form_values();
	if ( $edit ) {
		$old = lrmd_sk_edit_values( $edit );
		$v   = lrmd_sk_edit_posted( $v, $old );
		if ( ! lrmd_sk_form_errors( $v, $edit, $old ) ) {
			lrmd_sk_edit_save( $edit, $v, $old );
		}
		return;
	}
	if ( lrmd_sk_form_errors( $v ) ) {
		return; // The form is shown again with the values and the messages.
	}
	$parent = lrmd_sk_form_parent();
	$id     = wp_insert_post( wp_slash( array(
		'post_type'    => 'page',
		'post_status'  => isset( $_POST['sk_draft'] ) ? 'draft' : 'publish',
		'post_parent'  => $parent,
		'post_name'    => sanitize_title( $v['call'] ),
		'post_title'   => $v['call'] . ' – ' . $v['name'],
		'post_content' => implode( '', lrmd_sk_form_parts( $v ) ),
		'meta_input'   => $v['photo'] ? array( '_thumbnail_id' => $v['photo'] ) : array(),
	) ), true );
	if ( is_wp_error( $id ) ) {
		wp_die( esc_html( $id->get_error_message() ) );
	}
	if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_get_post_language' ) ) {
		pll_set_post_language( $id, pll_get_post_language( $parent ) ?: 'lt' );
	}
	wp_safe_redirect( lrmd_sk_form_url() . '&added=' . $id );
	exit;
}

// Other obituaries with one of the call signs of this one, for example as a former call sign.
function lrmd_sk_form_same_calls( WP_Post $page ): array {
	$calls = fn( WP_Post $p ) => explode( ' ', lrmd_sk_calls( $p, lrmd_sk_details( $p )['call'] . ' ' . $p->post_title ) );
	$mine  = $calls( $page );
	return array_filter( lrmd_sk_obituaries( array( 'post_status' => LRMD_SK_STATES ) ), fn( $p ) => $p->ID !== $page->ID && array_intersect( $calls( $p ), $mine ) );
}

function lrmd_sk_form_page(): void {
	$edit   = lrmd_sk_edit_post();
	$old    = $edit ? lrmd_sk_edit_values( $edit ) : array();
	$posted = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
	$v      = $posted ? lrmd_sk_form_values() : ( $old ?: lrmd_sk_form_clean( array() ) );
	if ( $edit && $posted ) {
		$v = lrmd_sk_edit_posted( $v, $old );
	}
	$errors = $posted ? lrmd_sk_form_errors( $v, $edit, $old ) : array();
	if ( ! lrmd_sk_form_is_photo( $v['photo'] ) && $v['photo'] !== ( $old['photo'] ?? 0 ) ) {
		$v['photo'] = 0;
	}
	$row    = function ( string $key, string $label, string $hint = '', string $attr = '' ) use ( $v ) {
		echo '<tr><th scope="row"><label for="sk_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><input type="text" class="regular-text" id="sk_' . esc_attr( $key ) . '" name="sk_' . esc_attr( $key ) . '" value="' . esc_attr( $v[ $key ] ) . '" autocomplete="off" ' . $attr . '>' // phpcs:ignore WordPress.Security.EscapeOutput
			. ( $hint ? '<p class="description">' . esc_html( $hint ) . '</p>' : '' ) . '</td></tr>';
	};
	echo '<div class="wrap"><h1>' . ( $edit ? 'Redaguoti: ' . esc_html( $edit->post_title ) : 'Naujas Silent Key' ) . '</h1>';
	// The links to a page that is public or not yet. In a new tab: what is typed in the form must not be lost.
	$links = fn( WP_Post $p, string $more = '' ) => '<a target="_blank" href="' . esc_url( 'publish' === $p->post_status ? get_permalink( $p ) : get_preview_post_link( $p ) ) . '">Peržiūrėti puslapį</a> | ' . $more . '<a target="_blank" href="' . esc_url( get_permalink( $p->post_parent ) ) . '">Visas sąrašas</a>';
	$added = $posted || $edit ? null : lrmd_sk_edit_find( absint( $_GET['added'] ?? 0 ) );
	if ( $added ) {
		echo '<div class="notice notice-success"><p><strong>' . esc_html( $added->post_title ) . '</strong>: ' . ( 'publish' === $added->post_status ? 'puslapis paskelbtas ir jau yra sąraše.' : 'juodraštis išsaugotas, sąraše jo dar nematyti.' ) . '</p><p>'
			. $links( $added, '<a href="' . esc_url( lrmd_sk_form_url( $added->ID ) ) . '">Redaguoti</a> | ' ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		foreach ( lrmd_sk_form_same_calls( $added ) as $other ) {
			echo '<div class="notice notice-warning"><p>Toks šaukinys jau minimas kitame įraše: <a href="' . esc_url( lrmd_sk_form_url( $other->ID ) ) . '">' . esc_html( $other->post_title ) . '</a>. Jei tai tas pats žmogus, palikite vieną įrašą.</p></div>';
		}
	}
	if ( $edit && ! $posted && isset( $_GET['saved'] ) ) {
		$done = array( 'Nieko nepakeista, todėl nebuvo ką saugoti.', 'Pakeitimai išsaugoti.', 'Pakeitimai išsaugoti. Kartu su šaukiniu pasikeitė ir puslapio adresas, todėl senoji nuoroda nebeveikia.', 'Puslapis paskelbtas ir jau yra sąraše.' );
		echo '<div class="notice notice-success"><p>' . esc_html( $done[ absint( $_GET['saved'] ) ] ?? $done[1] ) . '</p></div>';
	}
	foreach ( $errors as $error ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
	}
	$draft = ! $edit || in_array( $edit->post_status, array( 'draft', 'pending' ), true );
	if ( $edit ) {
		echo '<p>' . $links( $edit ) . '</p>' // phpcs:ignore WordPress.Security.EscapeOutput
			. '<p>Pataisykite, ką reikia, ir paspauskite ' . ( $draft ? '„Išsaugoti juodraštį“ arba, jei įrašas jau baigtas, „Paskelbti“' : '„Išsaugoti“' ) . '. Kas nekeista, lieka kaip buvę. Nuotraukų galerija, PDF ir kita, ko čia nėra, keičiama <a target="_blank" href="' . esc_url( get_edit_post_link( $edit->ID, 'raw' ) ) . '">puslapio redaktoriuje</a>.</p>';
	} else {
		echo '<p>Užpildykite ir paspauskite „Paskelbti“. Puslapis sukuriamas pats ir atsiranda sąraše prie mirties metų.</p>';
	}
	echo '<form method="post" id="sk_form" action="' . esc_url( lrmd_sk_form_url( $edit->ID ?? 0 ) ) . '">';
	wp_nonce_field( 'lrmd_sk_add' );
	if ( $edit ) {
		echo '<input type="hidden" name="sk_modified" value="' . esc_attr( $edit->post_modified ) . '">';
	}
	echo '<table class="form-table" role="presentation"><tbody>';
	$row( 'call', 'Šaukinys *', '', 'required' );
	$row( 'other', 'Kiti šaukiniai', 'Nebūtina. Per kablelį, prieš buvusius parašykite „ex“. Pavyzdžiui: DK1XT arba ex UP2ABC, RP2ABC. Pagal juos žmogų irgi ras paieška.' );
	$row( 'name', 'Vardas, pavardė *', '', $edit && '' === $old['name'] ? '' : 'required' );
	$row( 'born', 'Gimimo data', 'Pavyzdžiui, 1950.06.15 arba tik 1950. Jei nežinoma, palikite tuščią.' );
	$row( 'died', 'Mirties data', 'Pavyzdžiui, 2026.12.24 arba tik 2026. Pagal metus žmogus patenka į sąrašo skyrių.' );
	$row( 'place', 'Gyveno', 'Miestas ar kita vietovė, pavyzdžiui, Klaipėda.' );
	$src = $v['photo'] ? (string) wp_get_attachment_image_url( $v['photo'], lrmd_sk_photo_size( $v['photo'], 'medium' ) ) : '';
	echo '<tr><th scope="row">Nuotrauka</th><td><input type="hidden" id="sk_photo" name="sk_photo" value="' . esc_attr( $v['photo'] ?: '' ) . '">'
		. '<span id="sk_photo_box" style="display:' . ( $src ? 'block' : 'none' ) . ';position:relative;overflow:hidden;width:176px;height:220px;border:1px solid #c3c4c7;margin-bottom:8px"><img id="sk_photo_view" src="' . esc_url( $src ) . '" alt="" style="position:absolute;left:0;top:0;width:100%;height:100%;max-width:none;object-fit:cover;' . esc_attr( lrmd_sk_portrait_style( $v['photo'] ) ) . '"></span>'
		. '<button type="button" class="button" id="sk_photo_pick">Pasirinkti nuotrauką</button> <button type="button" class="button-link" id="sk_photo_clear"' . ( $src ? '' : ' hidden' ) . '>Pašalinti</button>'
		. '<p class="description">Čia matyti, kaip nuotrauka atrodys sąraše. Jei veidas nupjautas, apkirpkite nuotrauką iki portreto. Be nuotraukos sąraše rodoma žvakė.</p></td></tr>';
	$locked = fn( string $label ) => '<tr><th scope="row">' . $label . '</th><td><p>Čia yra antraščių, paveikslėlių ar kitokio formatavimo, kuris šioje formoje dingtų. Keiskite <a target="_blank" href="' . esc_url( get_edit_post_link( $edit->ID, 'raw' ) ) . '">puslapio redaktoriuje</a>.</p></td></tr>';
	echo null === $v['text'] ? $locked( 'Aprašymas' ) // phpcs:ignore WordPress.Security.EscapeOutput
		: '<tr><th scope="row"><label for="sk_text">Aprašymas</label></th><td><textarea class="large-text" rows="10" id="sk_text" name="sk_text" autocomplete="off">' . esc_textarea( $v['text'] ) . '</textarea><p class="description">Nebūtina. Rodomas žmogaus puslapyje. Pastraipas atskirkite tuščia eilute.</p></td></tr>';
	if ( null === $v['source'] ) {
		echo $locked( 'Informacijos šaltinis' ); // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		$row( 'source', 'Informacijos šaltinis', 'Nebūtina. Pavyzdžiui: Informaciją suteikė Vardas LY2ABC.' );
	}
	echo '</tbody></table><p class="submit">' . ( $draft
		? '<button type="submit" class="button button-primary" name="sk_publish" value="1">Paskelbti</button> <button type="submit" class="button" name="sk_draft" value="1">Išsaugoti juodraštį</button>'
		: '<button type="submit" class="button button-primary" name="sk_save" value="1">Išsaugoti</button>' ) . '</p></form></div>';
}
