<?php
/**
 * wp-admin → Silent Key → Pridėti naują: a form for a new obituary (call sign, name, dates, place, photo, text).
 * It creates a child page of /silent-key/ with the same layout as the other obituaries; the index picks it up by
 * itself (inc/silent-key-list.php). Later changes are made in the ordinary page editor.
 *
 * @package lrmd2027
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Priority 11: after the menu itself (inc/silent-key-admin.php).
add_action( 'admin_menu', function () {
	add_submenu_page( 'lrmd-silent-key', 'Silent Key', 'Visi įrašai', 'publish_pages', 'lrmd-silent-key', 'lrmd_sk_admin_list' );
	$hook = add_submenu_page( 'lrmd-silent-key', 'Naujas Silent Key', 'Pridėti naują', 'publish_pages', 'lrmd-silent-key-new', 'lrmd_sk_form_page' );
	add_action( 'load-' . $hook, 'lrmd_sk_form_submit' );
	add_action( 'admin_print_scripts-' . $hook, function () {
		wp_enqueue_media();
		wp_enqueue_script( 'lrmd-silent-key-form', get_theme_file_uri( 'assets/silent-key-form.js' ), array( 'media-editor' ), LRMD2027_VERSION, true );
	} );
}, 11 );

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
function lrmd_sk_form_text( string $key ): string {
	$text = is_string( $_POST[ $key ] ?? null ) ? wp_check_invalid_utf8( wp_unslash( $_POST[ $key ] ) ) : '';
	$text = preg_replace( '#<(https?://[^\s<>]+)>#i', '$1', $text );
	return trim( preg_replace( '#(?![\r\n\t])\p{Cc}#u', '', lrmd_sk_form_visible( $text ) ) );
}

function lrmd_sk_form_values(): array {
	$get = fn( $key ) => trim( lrmd_sk_form_visible( sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) ) ) );
	return array(
		'call'   => mb_strtoupper( $get( 'sk_call' ) ),
		'other'  => mb_strtoupper( $get( 'sk_other' ) ),
		'name'   => $get( 'sk_name' ),
		'born'   => $get( 'sk_born' ),
		'died'   => $get( 'sk_died' ),
		'place'  => $get( 'sk_place' ),
		'photo'  => absint( $_POST['sk_photo'] ?? 0 ),
		'text'   => lrmd_sk_form_text( 'sk_text' ),
		'source' => preg_replace( '#\s+#u', ' ', lrmd_sk_form_text( 'sk_source' ) ),
	);
}

// The "Šaukinys:" line as in the other obituaries: "LY3ET, DK1XT", "LY1T (ex LY4BI, UP2PBI)" or "LY3ET, DK1XT (ex UP2ABC)".
function lrmd_sk_form_calls( string $call, string $other ): string {
	$parts = preg_split( '#\bEX\b\.?:?#u', str_replace( array( '(', ')' ), ' ', $other ), 2 );
	$list  = fn( string $calls ) => implode( ', ', array_filter( array_map( 'trim', preg_split( '#[,;\s]+(?:EX\b\.?:?\s*)?#u', $calls ) ), 'strlen' ) );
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

function lrmd_sk_form_errors( array $v ): array {
	$errors = array();
	if ( ! lrmd_sk_form_nonce() ) {
		$errors[] = 'Prisijungimas atsinaujino, todėl įrašas dar neišsaugotas. Paspauskite mygtuką dar kartą.';
	}
	if ( ! preg_match( '#^(?=.*\d)[A-Z0-9]{2,8}(?:[-/][A-Z0-9]{1,5})*$#', $v['call'] ) ) {
		$errors[] = 'Įrašykite šaukinį, pavyzdžiui, LY2ABC.';
	} else {
		$slug = sanitize_title( $v['call'] );
		foreach ( lrmd_sk_obituaries( array( 'post_status' => LRMD_SK_STATES ) ) as $p ) {
			if ( sanitize_title( preg_split( '#[^\p{L}\p{N}/-]+#u', $p->post_title, 2 )[0] ) === $slug ) {
				$errors[] = 'Šaukinys ' . $v['call'] . ' jau yra: ' . $p->post_title . '. Jį rasite ir pataisysite skiltyje „Visi įrašai“.';
			} elseif ( $p->post_name === $slug ) {
				$errors[] = 'Adresą /silent-key/' . $slug . '/ jau turi kitas įrašas: ' . $p->post_title . '. Skiltyje „Visi įrašai“ atidarykite jį ir pataisykite nuorodą (angl. „Slug“).';
			}
		}
	}
	if ( '' === $v['name'] ) {
		$errors[] = 'Įrašykite vardą ir pavardę.';
	}
	$born = lrmd_sk_form_date( $v['born'] );
	$died = lrmd_sk_form_date( $v['died'] );
	if ( null === $born ) {
		$errors[] = 'Tokios gimimo datos nėra arba ji parašyta netinkamai. Pavyzdžiai: 1950.06.15 arba 1950.';
	}
	if ( null === $died ) {
		$errors[] = 'Tokios mirimo datos nėra arba ji parašyta netinkamai. Pavyzdžiai: 2026.12.24 arba 2026.';
	}
	// Only the parts known in both dates are compared: "1950.06.xx" and "1950.06.15" are not in the wrong order, 199x and 1985 are.
	$later = function ( ?string $a, ?string $b ): bool {
		preg_match( '#^\d{2,4}(?:(?<=\d{4})(?:\.\d\d)*)?#', (string) $a, $a );
		preg_match( '#^\d{2,4}(?:(?<=\d{4})(?:\.\d\d)*)?#', (string) $b, $b );
		$length = min( strlen( $a[0] ?? '' ), strlen( $b[0] ?? '' ) );
		return $length && strcmp( substr( $a[0], 0, $length ), substr( $b[0], 0, $length ) ) > 0;
	};
	if ( $later( $born, $died ) || $later( $born, wp_date( 'Y.m.d' ) ) || $later( $died, wp_date( 'Y.m.d' ) ) ) {
		$errors[] = 'Patikrinkite datas: mirimo data negali būti ankstesnė už gimimo, o abi negali būti vėlesnės už šiandieną.';
	}
	if ( $v['photo'] && ! lrmd_sk_form_is_photo( $v['photo'] ) ) {
		$errors[] = 'Tinka tik JPG, PNG arba WebP nuotrauka.';
	}
	if ( ! lrmd_sk_form_parent() ) {
		$errors[] = 'Nerastas puslapis „In Memoriam: LY Silent Key“ (/silent-key/).';
	}
	return $errors;
}

// The page content: the same blocks and classes as in the existing obituaries.
function lrmd_sk_form_content( array $v ): string {
	$born  = lrmd_sk_form_date( $v['born'] );
	$died  = lrmd_sk_form_date( $v['died'] );
	$lines = array(
		'Šaukinys'               => lrmd_sk_form_calls( $v['call'], $v['other'] ),
		'Vardas, pavardė'        => $v['name'],
		'Gimimo ir mirimo datos' => '?' === $born && '?' === $died ? 'nežinoma' : $born . ' – ' . $died,
		'Gyvenvietė'             => $v['place'],
	);
	$meta = array();
	foreach ( array_filter( $lines, 'strlen' ) as $label => $value ) {
		$meta[] = '<strong>' . $label . ':</strong> ' . esc_html( $value );
	}
	// Quotes stay as they are: make_clickable() would take "&quot;" for a part of the address.
	// An address ends before a typographic quote or an ellipsis.
	$link = fn( string $text ) => implode( '', array_map( 'make_clickable', preg_split( '#([“”„«»…])#u', htmlspecialchars( $text, ENT_NOQUOTES, 'UTF-8' ), -1, PREG_SPLIT_DELIM_CAPTURE ) ) );
	$p    = fn( string $html, string $class = '' ) => '<!-- wp:paragraph' . ( $class ? ' {"className":"' . $class . '"}' : '' ) . " -->\n<p" . ( $class ? ' class="' . $class . '"' : '' ) . '>' . $html . "</p>\n<!-- /wp:paragraph -->\n\n";
	$html = $p( implode( '<br>', $meta ), 'lrmd-obit-meta' );
	if ( $v['photo'] ) {
		$size  = lrmd_sk_photo_size( $v['photo'], 'large' );
		$src   = wp_make_link_relative( (string) wp_get_attachment_image_url( $v['photo'], $size ) );
		$html .= '<!-- wp:image {"id":' . $v['photo'] . ',"sizeSlug":"' . $size . '","linkDestination":"none","className":"lrmd-obit-photo"} -->' . "\n"
			. '<figure class="wp-block-image size-' . $size . ' lrmd-obit-photo"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( $v['call'] ) . '" class="wp-image-' . $v['photo'] . '"/></figure>' . "\n<!-- /wp:image -->\n\n";
	}
	foreach ( array_filter( array_map( 'trim', preg_split( '#\R\s*\R#u', $v['text'] ) ), 'strlen' ) as $part ) {
		$html .= $p( preg_replace( '#\R#u', '<br>', $link( $part ) ) );
	}
	if ( '' === $v['text'] ) {
		$html .= $p( 'Biografinės informacijos šaltinyje nėra.', 'lrmd-obit-none' );
	}
	return $html . ( '' === $v['source'] ? '' : $p( $link( $v['source'] ), 'lrmd-obit-source' ) );
}

function lrmd_sk_form_submit(): void {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		return;
	}
	if ( ! str_starts_with( (string) ( $_SERVER['HTTP_REFERER'] ?? '' ), admin_url( 'admin.php?page=lrmd-silent-key-new' ) ) ) {
		check_admin_referer( 'lrmd_sk_add' ); // Not sent from the form itself.
	}
	if ( ! current_user_can( 'publish_pages' ) ) {
		wp_die( 'Neturite teisės kurti puslapių.' );
	}
	$v = lrmd_sk_form_values();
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
		'post_content' => lrmd_sk_form_content( $v ),
		'meta_input'   => $v['photo'] ? array( '_thumbnail_id' => $v['photo'] ) : array(),
	) ), true );
	if ( is_wp_error( $id ) ) {
		wp_die( esc_html( $id->get_error_message() ) );
	}
	if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_get_post_language' ) ) {
		pll_set_post_language( $id, pll_get_post_language( $parent ) ?: 'lt' );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=lrmd-silent-key-new&added=' . $id ) );
	exit;
}

// Other obituaries with one of the call signs of this one, for example as a former call sign.
function lrmd_sk_form_same_calls( WP_Post $page ): array {
	$calls = fn( WP_Post $p ) => explode( ' ', lrmd_sk_calls( $p, lrmd_sk_details( $p )['call'] . ' ' . $p->post_title ) );
	$mine  = $calls( $page );
	return array_filter( lrmd_sk_obituaries( array( 'post_status' => LRMD_SK_STATES ) ), fn( $p ) => $p->ID !== $page->ID && array_intersect( $calls( $p ), $mine ) );
}

function lrmd_sk_form_page(): void {
	$posted = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
	$v      = $posted ? lrmd_sk_form_values() : array_fill_keys( array( 'call', 'other', 'name', 'born', 'died', 'place', 'photo', 'text', 'source' ), '' );
	$errors = $posted ? lrmd_sk_form_errors( $v ) : array();
	if ( ! lrmd_sk_form_is_photo( (int) $v['photo'] ) ) {
		$v['photo'] = 0;
	}
	$row    = function ( string $key, string $label, string $hint = '', string $attr = '' ) use ( $v ) {
		echo '<tr><th scope="row"><label for="sk_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><input type="text" class="regular-text" id="sk_' . esc_attr( $key ) . '" name="sk_' . esc_attr( $key ) . '" value="' . esc_attr( $v[ $key ] ) . '" autocomplete="off" ' . $attr . '>' // phpcs:ignore WordPress.Security.EscapeOutput
			. ( $hint ? '<p class="description">' . esc_html( $hint ) . '</p>' : '' ) . '</td></tr>';
	};
	echo '<div class="wrap"><h1>Naujas Silent Key</h1>';
	$added = $posted ? null : get_post( absint( $_GET['added'] ?? 0 ) );
	if ( $added && in_array( (int) $added->post_parent, lrmd_sk_index_ids(), true ) && in_array( $added->post_status, array( 'publish', 'draft' ), true ) && current_user_can( 'edit_post', $added->ID ) ) {
		$draft = 'publish' !== $added->post_status;
		echo '<div class="notice notice-success"><p><strong>' . esc_html( $added->post_title ) . '</strong>: ' . ( $draft ? 'juodraštis išsaugotas, sąraše jo dar nesimato.' : 'puslapis paskelbtas ir jau yra sąraše.' ) . '</p><p>'
			. '<a href="' . esc_url( $draft ? get_preview_post_link( $added ) : get_permalink( $added ) ) . '">Peržiūrėti puslapį</a> | <a href="' . esc_url( get_edit_post_link( $added->ID, 'raw' ) ) . '">Redaguoti</a> | <a href="' . esc_url( get_permalink( $added->post_parent ) ) . '">Visas sąrašas</a></p></div>';
		foreach ( lrmd_sk_form_same_calls( $added ) as $other ) {
			echo '<div class="notice notice-warning"><p>Toks šaukinys jau minimas kitame įraše: <a href="' . esc_url( get_edit_post_link( $other->ID, 'raw' ) ) . '">' . esc_html( $other->post_title ) . '</a>. Jei tai tas pats žmogus, palikite vieną įrašą.</p></div>';
		}
	}
	foreach ( $errors as $error ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
	}
	echo '<p>Užpildykite ir paspauskite „Paskelbti“. Puslapis sukuriamas pats ir atsiranda sąraše prie mirimo metų.</p>'
		. '<form method="post" id="sk_form" action="' . esc_url( admin_url( 'admin.php?page=lrmd-silent-key-new' ) ) . '">';
	wp_nonce_field( 'lrmd_sk_add' );
	echo '<table class="form-table" role="presentation"><tbody>';
	$row( 'call', 'Šaukinys *', '', 'required' );
	$row( 'other', 'Kiti šaukiniai', 'Nebūtina. Per kablelį, prieš buvusius parašykite „ex“. Pavyzdžiui: DK1XT arba ex UP2ABC, RP2ABC. Pagal juos žmogų irgi ras paieška.' );
	$row( 'name', 'Vardas, pavardė *', '', 'required' );
	$row( 'born', 'Gimimo data', 'Pavyzdžiui, 1950.06.15 arba tik 1950. Jei nežinoma, palikite tuščią.' );
	$row( 'died', 'Mirimo data', 'Pavyzdžiui, 2026.12.24 arba tik 2026. Pagal metus žmogus patenka į sąrašo skyrių.' );
	$row( 'place', 'Gyvenvietė' );
	$src = $v['photo'] ? (string) wp_get_attachment_image_url( $v['photo'], lrmd_sk_photo_size( $v['photo'], 'medium' ) ) : '';
	echo '<tr><th scope="row">Nuotrauka</th><td><input type="hidden" id="sk_photo" name="sk_photo" value="' . esc_attr( $v['photo'] ?: '' ) . '">'
		. '<img id="sk_photo_view" src="' . esc_url( $src ) . '" alt="" style="display:' . ( $src ? 'block' : 'none' ) . ';width:176px;height:220px;object-fit:cover;object-position:50% 0;border:1px solid #c3c4c7;margin-bottom:8px">'
		. '<button type="button" class="button" id="sk_photo_pick">Pasirinkti nuotrauką</button> <button type="button" class="button-link" id="sk_photo_clear"' . ( $src ? '' : ' hidden' ) . '>Pašalinti</button>'
		. '<p class="description">Čia matyti, kaip nuotrauka atrodys sąraše. Jei veidas nupjautas, apkirpkite nuotrauką iki portreto. Be nuotraukos sąraše rodoma žvakė.</p></td></tr>';
	echo '<tr><th scope="row"><label for="sk_text">Aprašymas</label></th><td><textarea class="large-text" rows="10" id="sk_text" name="sk_text" autocomplete="off">' . esc_textarea( $v['text'] ) . '</textarea><p class="description">Nebūtina. Rodomas žmogaus puslapyje. Pastraipas atskirkite tuščia eilute.</p></td></tr>';
	$row( 'source', 'Informacijos šaltinis', 'Nebūtina. Pavyzdžiui: Informaciją suteikė Vardas LY2ABC.' );
	echo '</tbody></table><p class="submit"><button type="submit" class="button button-primary" name="sk_publish" value="1">Paskelbti</button> <button type="submit" class="button" name="sk_draft" value="1">Išsaugoti juodraštį</button></p></form></div>';
}
