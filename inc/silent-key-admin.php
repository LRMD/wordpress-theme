<?php
/**
 * wp-admin → Silent Key, for those who may edit pages (editors, administrators): all obituaries with a search box,
 * the last changed first, each with a link to the form (inc/silent-key-edit.php) and to the ordinary page editor.
 *
 * @package lrmd2027
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Entries in wp-admin: also those that are not public yet.
const LRMD_SK_STATES = array( 'publish', 'draft', 'pending', 'private', 'future' );

add_action( 'admin_menu', function () {
	$hook = add_menu_page( 'Silent Key', 'Silent Key', 'publish_pages', 'lrmd-silent-key', 'lrmd_sk_admin_list', 'dashicons-groups', 21 );
	add_action( 'admin_print_scripts-' . $hook, function () {
		wp_enqueue_script( 'lrmd-silent-key-admin', get_theme_file_uri( 'assets/silent-key-admin.js' ), array(), LRMD2027_VERSION, true );
	} );
} );

function lrmd_sk_admin_list(): void {
	$pages = lrmd_sk_obituaries( array( 'post_status' => LRMD_SK_STATES, 'orderby' => 'modified', 'order' => 'DESC' ) );
	echo '<div class="wrap"><h1 class="wp-heading-inline">Silent Key</h1> <a href="' . esc_url( admin_url( 'admin.php?page=lrmd-silent-key-new' ) ) . '" class="page-title-action">Pridėti naują</a><hr class="wp-header-end">'
		. '<p>Viršuje yra naujausi ir paskutiniai keisti įrašai. „Redaguoti“ atidaro tą pačią formą, kuria įrašas pridedamas. Išsaugojus viešas sąrašas pasikeičia pats. „Puslapio redaktorius“ reikalingas tik nuotraukų galerijai, PDF ir kitam, ko formoje nėra.</p>'
		. '<p><label for="sk_find"><strong>Rasti įrašą</strong></label><br><input type="search" id="sk_find" class="regular-text" placeholder="Šaukinys, vardas ar vietovė" autocomplete="off"> <span id="sk_found" aria-live="polite"></span></p>'
		. '<table class="wp-list-table widefat striped"><thead><tr><th scope="col" class="column-primary">Šaukinys, vardas</th><th scope="col">Gimimo ir mirties datos</th><th scope="col">Gyveno</th><th scope="col">Veiksmai</th></tr></thead><tbody id="sk_rows">';
	$states = array( 'draft' => 'Juodraštis', 'pending' => 'Laukia peržiūros', 'private' => 'Privatus', 'future' => 'Suplanuotas' );
	foreach ( $pages as $p ) {
		if ( ! current_user_can( 'edit_post', $p->ID ) ) {
			continue;
		}
		$d     = lrmd_sk_details( $p );
		$title = html_entity_decode( $p->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$live  = 'publish' === $p->post_status;
		$edit  = lrmd_sk_form_url( $p->ID );
		echo '<tr data-calls="' . esc_attr( lrmd_sk_calls( $p, $d['call'] ) ) . '"><td class="column-primary"><strong><a href="' . esc_url( $edit ) . '">' . esc_html( $title ) . '</a></strong>' . ( $live ? '' : ' (' . esc_html( mb_strtolower( $states[ $p->post_status ] ?? $p->post_status ) ) . ', sąraše nematyti)' )
			. '<button type="button" class="toggle-row"><span class="screen-reader-text">Rodyti daugiau</span></button></td>'
			. '<td data-colname="Datos">' . esc_html( $d['dates'] ) . '</td><td data-colname="Gyveno">' . esc_html( $d['place'] ) . '</td>'
			. '<td data-colname="Veiksmai"><a href="' . esc_url( $edit ) . '" aria-label="' . esc_attr( 'Redaguoti: ' . $title ) . '">Redaguoti</a> | <a href="' . esc_url( get_edit_post_link( $p->ID, 'raw' ) ) . '" aria-label="' . esc_attr( 'Puslapio redaktorius: ' . $title ) . '">Puslapio redaktorius</a> | <a href="' . esc_url( $live ? get_permalink( $p ) : get_preview_post_link( $p ) ) . '" aria-label="' . esc_attr( 'Peržiūrėti: ' . $title ) . '">Peržiūrėti</a></td></tr>';
	}
	echo '</tbody></table></div>';
}
