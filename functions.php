<?php
/**
 * LRMD 2027 – lengva blokų tema (theme A).
 *
 * Meniu ateina iš WordPress meniu sistemos (vieta „primary“), dviejų lygių viršutinė juosta.
 * Kalbų perjungimas ir vertimų ryšiai – Polylang.
 *
 * @package lrmd2027
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LRMD2027_VERSION', '1.6.0' );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'title-tag' );
	register_nav_menus( array(
		'primary'  => 'Pagrindinis meniu',
		'board'    => 'Valdybos meniu',
		'hamfests' => 'Sąskrydžių metų meniu',
		'contests' => 'Varžybų meniu',
		'about'    => 'Apie LRMD meniu',
	) );
	// Šablonų dizaineris neturi siūlyti pilnų spalvų / šriftų rinkinių iš WP branduolio.
	remove_theme_support( 'core-block-patterns' );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'lrmd2027', get_stylesheet_uri(), array(), LRMD2027_VERSION );
	wp_enqueue_script(
		'lrmd2027',
		get_theme_file_uri( 'assets/lrmd.js' ),
		array(),
		LRMD2027_VERSION,
		array( 'strategy' => 'defer', 'in_footer' => false )
	);
} );

/*
 * Šrifto dydis pritaikomas dar prieš piešiant puslapį, kad nemirgėtų.
 */
add_action( 'wp_head', function () {
	echo "<script>try{var s=localStorage.getItem('lrmd-txt');if(s==='txt-1'||s==='txt-2')document.documentElement.classList.add(s)}catch(e){}</script>\n";
}, 1 );

/*
 * Lengvumui: be emoji skriptų ir be oEmbed atradimo žymų.
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );

/*
 * Svetainės ikona (favicon) iš LRMD logotipo. Rodoma tik kol administratorius
 * nenustatė savos (Išvaizda → Tinkinti → Svetainės tapatybė → Svetainės ikona).
 */
add_action( 'wp_head', function () {
	if ( has_site_icon() ) {
		return;
	}
	printf( "<link rel=\"icon\" href=\"%s\" sizes=\"32x32\" />\n", esc_url( get_theme_file_uri( 'assets/icons/favicon-32.png' ) ) );
	printf( "<link rel=\"icon\" href=\"%s\" sizes=\"192x192\" />\n", esc_url( get_theme_file_uri( 'assets/icons/favicon-192.png' ) ) );
	printf( "<link rel=\"apple-touch-icon\" href=\"%s\" />\n", esc_url( get_theme_file_uri( 'assets/icons/apple-touch-icon.png' ) ) );
}, 99 );

add_action( 'init', function () {
	register_block_pattern_category( 'lrmd', array( 'label' => 'LRMD' ) );
} );

/* Dabartinės kalbos tekstai (LT numatyta, EN – kai Polylang kalba „en“). */
function lrmd2027_is_en() {
	return function_exists( 'pll_current_language' ) && 'en' === pll_current_language();
}

/*
 * [lrmd_menu] – viršutinis dviejų lygių meniu iš WordPress meniu vietos „primary“.
 * Polylang pagal kalbą parenka atitinkamą meniu (LT arba EN).
 */
add_shortcode( 'lrmd_menu', function () {
	$menu = wp_nav_menu( array(
		'theme_location' => 'primary',
		'container'      => 'nav',
		'container_id'   => 'lrmd-topnav',
		'container_class' => 'lrmd-topnav',
		'menu_class'     => 'lrmd-menu',
		'depth'          => 2,
		'fallback_cb'    => false,
		'echo'           => false,
	) );
	return $menu ? $menu : '';
} );

/*
 * [lrmd_lang] – kalbos jungiklis: nurodo kitos kalbos to paties puslapio versiją.
 */
add_shortcode( 'lrmd_lang', function () {
	// Kalbos jungiklis: tas pats puslapis kita kalba (pagal Polylang vertimo ryšį). Jei vertimo nėra – nerodoma.
	if ( ! function_exists( 'pll_current_language' ) ) {
		return '';
	}
	$cur   = pll_current_language();
	$other = ( 'en' === $cur ) ? 'lt' : 'en';
	$url   = '';
	if ( is_front_page() || is_home() ) {
		$url = pll_home_url( $other );
	} elseif ( get_queried_object_id() ) {
		$t = pll_get_post( (int) get_queried_object_id(), $other );
		if ( $t ) {
			$url = get_permalink( $t );
		}
	}
	if ( ! $url ) {
		return '';
	}
	$label = ( 'en' === $other ) ? 'English' : 'Lietuviškai';
	return '<a class="lrmd-lang" href="' . esc_url( $url ) . '" lang="' . esc_attr( $other ) . '" hreflang="' . esc_attr( $other ) . '">' . esc_html( $label ) . '</a>';
} );

/*
 * [lrmd_news_archive] – nuoroda į naujienų archyvą (LT „naujienos“, EN „news“), rodoma visada.
 */
function lrmd_news_archive_url(): string {
	$en   = function_exists( 'pll_current_language' ) && 'en' === pll_current_language();
	$slug = $en ? 'news' : 'naujienos';
	$p    = get_page_by_path( $slug, OBJECT, 'page' );
	return $p ? get_permalink( $p ) : home_url( '/' . $slug . '/' );
}

add_shortcode( 'lrmd_news_archive', function () {
	$en = function_exists( 'pll_current_language' ) && 'en' === pll_current_language();
	return '<a class="lrmd-archive-link" href="' . esc_url( lrmd_news_archive_url() ) . '">' . esc_html( $en ? 'All news' : 'Visos naujienos' ) . ' &rarr;</a>';
} );

/*
 * [lrmd_news_list] – naujienų archyvas: 10 įrašų puslapyje, puslapiavimas (?paged=N), kalba pagal Polylang.
 */
add_shortcode( 'lrmd_news_list', function () {
	$en    = function_exists( 'pll_current_language' ) && 'en' === pll_current_language();
	$paged = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
	$q     = new WP_Query( [
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 10,
		'paged'               => $paged,
		'ignore_sticky_posts' => true,
	] );
	if ( ! $q->have_posts() ) {
		return '<p>' . ( $en ? 'No news yet.' : 'Naujienų dar nėra.' ) . '</p>';
	}
	$out = '<ul class="lrmd-news lrmd-news-archive">';
	while ( $q->have_posts() ) {
		$q->the_post();
		$out .= '<li><span class="lrmd-news-date">' . esc_html( get_the_date( 'Y-m-d' ) ) . '</span>'
			. '<h3 class="lrmd-news-title"><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></h3>'
			. '<div class="lrmd-news-excerpt">' . wp_kses_post( get_the_excerpt() ) . '</div></li>';
	}
	wp_reset_postdata();
	$out .= '</ul>';
	if ( $q->max_num_pages > 1 ) {
		$out .= '<nav class="lrmd-pager" aria-label="' . ( $en ? 'News pages' : 'Naujienų puslapiai' ) . '">' . paginate_links( [
			'base'      => add_query_arg( 'paged', '%#%', get_permalink() ),
			'format'    => '',
			'current'   => $paged,
			'total'     => $q->max_num_pages,
			'prev_text' => $en ? '&larr; Newer' : '&larr; Naujesni',
			'next_text' => $en ? 'Older &rarr;' : 'Senesni &rarr;',
		] ) . '</nav>';
	}
	return $out;
} );

/*
 * [lrmd_subnav] – vertical submenu of the top menu item that points to the current page
 * (on the Archyvas page: Nuorodos / LY QTC / Silent Key). Rendered from the WordPress menu.
 */
add_shortcode( 'lrmd_subnav', function () {
	$loc = get_nav_menu_locations();
	if ( empty( $loc['primary'] ) ) { return ''; }
	$items = wp_get_nav_menu_items( $loc['primary'] );
	if ( ! $items ) { return ''; }
	$here = (int) get_queried_object_id();
	$parent = null;
	foreach ( $items as $it ) {
		if ( 0 === (int) $it->menu_item_parent && 'page' === $it->object && (int) $it->object_id === $here ) { $parent = $it; break; }
	}
	if ( ! $parent ) { return ''; }
	$kids = array_filter( $items, function ( $i ) use ( $parent ) { return (int) $i->menu_item_parent === (int) $parent->ID; } );
	if ( ! $kids ) { return ''; }
	$out = '<nav class="lrmd-subnav" aria-label="' . esc_attr( $parent->title ) . '"><h2 class="lrmd-subnav-title">' . esc_html( $parent->title ) . '</h2><ul>';
	foreach ( $kids as $k ) {
		$out .= '<li><a href="' . esc_url( $k->url ) . '">' . esc_html( $k->title ) . '</a></li>';
	}
	return $out . '</ul></nav>';
} );

/*
 * Side menus from WordPress menu locations (Appearance > Menus, one menu per language, assigned by Polylang).
 * lrmd_location_menu_items() returns null when no menu is assigned to the location: the shortcode then uses
 * its stored list (options lrmd_hamfest_years / lrmd_contests) as a fallback.
 * Items that point to an unpublished page or post are left out.
 */
function lrmd_location_menu_items( string $location ): ?array {
	$loc = get_nav_menu_locations(); // Polylang returns the menu of the current language
	if ( empty( $loc[ $location ] ) ) { return null; }
	$items = wp_get_nav_menu_items( $loc[ $location ] ) ?: [];
	return array_values( array_filter( $items, function ( $mi ) {
		return 'post_type' !== $mi->type || 'publish' === get_post_status( (int) $mi->object_id );
	} ) );
}

function lrmd_menu_item_current( $mi, int $id ): string {
	return ( 'post_type' === $mi->type && (int) $mi->object_id === $id ) ? ' aria-current="page"' : '';
}

function lrmd_side_box( string $class, string $title, string $items ): string {
	if ( '' === $items ) { return ''; }
	return '<nav class="lrmd-subnav ' . esc_attr( $class ) . '" aria-label="' . esc_attr( $title ) . '"><h2 class="lrmd-subnav-title">' . esc_html( $title ) . '</h2><ul>' . $items . '</ul></nav>';
}

/*
 * [lrmd_hamfest_years] – vertical list of the hamfest (Sąskrydžiai / LY Hamfests) years in the page language.
 * Items: WordPress menu in location "hamfests" (hamfests-lt / hamfests-en), in menu order.
 * Fallback: option lrmd_hamfest_years (lang => year => page ID), newest first.
 */
add_shortcode( 'lrmd_hamfest_years', function () {
	// Once per page: [insert page=...] in old hamfest content can pull in another hamfest page that has this box.
	static $shown = false;
	if ( $shown ) { return ''; }
	$shown = true;
	$id    = (int) get_queried_object_id();
	$lang  = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $id, 'slug' ) : '';
	$en    = ( 'en' === $lang );
	$title = $en ? 'LY Hamfests' : 'Sąskrydžiai';
	$out   = '';
	$menu  = lrmd_location_menu_items( 'hamfests' );
	if ( null !== $menu ) {
		foreach ( $menu as $mi ) {
			$out .= '<li' . ( (int) $mi->menu_item_parent ? ' class="lrmd-subnav-child"' : '' ) . '><a href="' . esc_url( $mi->url ) . '"' . lrmd_menu_item_current( $mi, $id ) . '>' . esc_html( $mi->title ) . '</a></li>';
		}
		return lrmd_side_box( 'lrmd-years', $title, $out );
	}
	$all = get_option( 'lrmd_hamfest_years', [] );
	if ( empty( $all[ $lang ] ) || ! is_array( $all[ $lang ] ) ) { return ''; }
	krsort( $all[ $lang ] );
	foreach ( $all[ $lang ] as $year => $pid ) {
		$pid = (int) $pid;
		if ( ! $pid || 'publish' !== get_post_status( $pid ) ) { continue; }
		$cur  = $pid === $id ? ' aria-current="page"' : '';
		$out .= '<li><a href="' . esc_url( get_permalink( $pid ) ) . '"' . $cur . '>' . esc_html( ( $en ? 'Hamfest ' : 'Sąskrydis ' ) . $year ) . '</a></li>';
	}
	return lrmd_side_box( 'lrmd-years', $title, $out );
} );

/*
 * Contests (Varžybos / Contests) in the page language: WordPress menu in location "contests"
 * (contests-lt / contests-en). The menu item Description is the text of the yellow block.
 * Fallback: option lrmd_contests (lang => [ pid, title, desc ]).
 */
function lrmd_contest_entries( string $lang ): array {
	$menu = lrmd_location_menu_items( 'contests' );
	$list = [];
	if ( null !== $menu ) {
		foreach ( $menu as $mi ) {
			$list[] = [ 'url' => $mi->url, 'title' => $mi->title, 'desc' => trim( (string) $mi->description ), 'item' => $mi,
				'child' => (int) $mi->menu_item_parent > 0 ];
		}
		return $list;
	}
	$all = get_option( 'lrmd_contests', [] );
	foreach ( $all[ $lang ] ?? [] as $c ) {
		$pid = (int) $c['pid'];
		if ( 'publish' !== get_post_status( $pid ) ) { continue; }
		$list[] = [ 'url' => get_permalink( $pid ), 'title' => $c['title'], 'desc' => $c['desc'],
			'item' => (object) [ 'type' => 'post_type', 'object_id' => $pid ], 'child' => false ];
	}
	return $list;
}

/*
 * [lrmd_contests_menu] – vertical list of the contests, on every contest page and on the index page.
 */
add_shortcode( 'lrmd_contests_menu', function () {
	$id   = (int) get_queried_object_id();
	$lang = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $id, 'slug' ) : '';
	$out  = '';
	foreach ( lrmd_contest_entries( $lang ) as $c ) {
		$out .= '<li' . ( $c['child'] ? ' class="lrmd-subnav-child"' : '' ) . '><a href="' . esc_url( $c['url'] ) . '"' . lrmd_menu_item_current( $c['item'], $id ) . '>' . esc_html( $c['title'] ) . '</a></li>';
	}
	return lrmd_side_box( 'lrmd-contests', 'en' === $lang ? 'Contests' : 'Varžybos', $out );
} );

/*
 * [lrmd_contest_blocks] – yellow block for every contest (Varžybos / Contests index page). Sub-items are not blocks.
 */
add_shortcode( 'lrmd_contest_blocks', function () {
	$id   = (int) get_queried_object_id();
	$lang = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $id, 'slug' ) : '';
	$out  = '';
	foreach ( lrmd_contest_entries( $lang ) as $c ) {
		if ( $c['child'] ) { continue; }
		$out .= '<li><a class="lrmd-cblock" href="' . esc_url( $c['url'] ) . '"><b>' . esc_html( $c['title'] ) . '</b>'
			. ( '' !== $c['desc'] ? '<span>' . esc_html( $c['desc'] ) . '</span>' : '' ) . '</a></li>';
	}
	return '' === $out ? '' : '<ul class="lrmd-cblocks">' . $out . '</ul>';
} );

/*
 * Pradžios puslapio tekstai pagal kalbą (LT numatyta, EN – kai Polylang kalba „en“).
 * Nuorodos: to paties puslapio EN versija, jei yra; kitaip – LT adresas.
 */
function lrmd_is_en_now() {
	return function_exists( 'pll_current_language' ) && 'en' === pll_current_language();
}

function lrmd_t( string $lt, string $en ): string {
	return lrmd_is_en_now() ? $en : $lt;
}

function lrmd_home_link( string $lt_slug ): string {
	// EN targets are set explicitly (translation links in the old data are not always the right page)
	$en_map = [ 'mokejimai' => 'members', 'biuras' => 'bureau', 'varzybos' => 'contests' ];
	if ( lrmd_is_en_now() && isset( $en_map[ $lt_slug ] ) ) {
		$p = get_page_by_path( $en_map[ $lt_slug ], OBJECT, 'page' );
		if ( $p ) {
			return get_permalink( $p );
		}
	}
	// no English page for this link: the Lithuanian page is used
	return home_url( '/' . $lt_slug . '/' );
}

// Pradžios nuotrauka: keičiama wp-admin -> Išvaizda -> Tinkinti -> Pradžios nuotrauka (abi kalbos).
add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'lrmd_home', [ 'title' => 'LRMD pradžios puslapis', 'priority' => 30 ] );
	$wp_customize->add_setting( 'lrmd_home_photo', [ 'type' => 'theme_mod', 'default' => 0, 'sanitize_callback' => 'absint' ] );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'lrmd_home_photo', [
		'label'     => 'Pradžios nuotrauka (LT ir EN)',
		'description' => 'Rekomenduojama horizontali nuotrauka. Ji apkarpoma iki 3:2 rėmelio.',
		'section'   => 'lrmd_home',
		'mime_type' => 'image',
	] ) );
	// Antraštė ir įžangos tekstas, atskirai LT ir EN. Tuščias laukas – rodomas numatytasis tekstas.
	foreach ( lrmd_home_hero_texts() as $key => $t ) {
		$wp_customize->add_setting( $key, [
			'type'              => 'theme_mod',
			'default'           => $t['default'],
			'sanitize_callback' => $t['multiline'] ? 'sanitize_textarea_field' : 'sanitize_text_field',
		] );
		$wp_customize->add_control( $key, [
			'label'       => $t['label'],
			'description' => $t['help'],
			'section'     => 'lrmd_home',
			'type'        => $t['multiline'] ? 'textarea' : 'text',
		] );
	}
} );

/*
 * Home hero texts (Appearance > Customize > LRMD pradžios puslapis), theme_mods per language.
 */
function lrmd_home_hero_texts(): array {
	return [
		'lrmd_home_title_lt' => [ 'label' => 'Antraštė (LT)', 'multiline' => false, 'help' => 'Didžioji pradžios puslapio antraštė lietuviškai.',
			'default' => 'Lietuvos radijo mėgėjų bendruomenė' ],
		'lrmd_home_lead_lt'  => [ 'label' => 'Įžangos tekstas (LT)', 'multiline' => true, 'help' => '1–2 sakiniai po antrašte lietuviškai.',
			'default' => 'Vienijame radijo mėgėjus, rengiame varžybas ir sąskrydžius, aptarnaujame QSL biurą ir padedame pradedantiesiems.' ],
		'lrmd_home_title_en' => [ 'label' => 'Headline (EN)', 'multiline' => false, 'help' => 'Antraštė angliškame pradžios puslapyje (/en/).',
			'default' => 'Lithuanian Radio Amateur Community' ],
		'lrmd_home_lead_en'  => [ 'label' => 'Intro text (EN)', 'multiline' => true, 'help' => 'Įžangos tekstas angliškame pradžios puslapyje (/en/).',
			'default' => 'We unite radio amateurs, organise contests and hamfests, run the QSL bureau and help newcomers.' ],
	];
}

// the saved text for the current language, or the default when the field is empty
function lrmd_home_hero_text( string $field ): string {
	$key   = 'lrmd_home_' . $field . '_' . ( lrmd_is_en_now() ? 'en' : 'lt' );
	$value = trim( (string) get_theme_mod( $key, '' ) );
	return '' !== $value ? $value : lrmd_home_hero_texts()[ $key ]['default'];
}

add_shortcode( 'lrmd_home_hero', function () {
	$photo_id = (int) get_theme_mod( 'lrmd_home_photo', 0 );
	$img      = $photo_id ? wp_get_attachment_image( $photo_id, 'large', false, [ 'class' => 'lrmd-photo-img', 'alt' => '', 'loading' => 'eager', 'decoding' => 'async' ] ) : '';
	$frame    = $img
		? '<div class="lrmd-photo lrmd-photo-set">' . $img . '</div>'
		: '<div class="lrmd-photo"><p>' . esc_html( lrmd_t( '[Tikra nuotrauka: sąskrydis, stotis ar varžybų komanda]', '[Photo: hamfest, station or contest team]' ) ) . '</p></div>';
	return '<section class="lrmd-pad lrmd-hero"><div><h1>' . esc_html( lrmd_home_hero_text( 'title' ) ) . '</h1>'
		. '<p class="lrmd-lead">' . nl2br( esc_html( lrmd_home_hero_text( 'lead' ) ) ) . '</p></div>'
		. $frame . '</section>';
} );

add_shortcode( 'lrmd_home_doors', function () {
	$doors = [
		[ 'is-gold', 'jaunimas', lrmd_t( 'Tapti radijo mėgėju', 'Become a radio amateur' ), lrmd_t( 'Ko mokytis, kur laikyti egzaminą, kaip gauti šaukinį', 'What to learn, where to take the exam, how to get a call sign' ) ],
		[ '', 'mokejimai', lrmd_t( 'Narystė ir mokestis', 'Membership and fees' ), lrmd_t( 'Kaip įstoti, kiek kainuoja, kaip sumokėti', 'How to join, what it costs, how to pay' ) ],
		[ '', 'biuras', lrmd_t( 'QSL biuras', 'QSL Bureau' ), lrmd_t( 'Trečiadieniais 17.15–18.00, Gelvonų g. 33', 'Wednesdays 17.15–18.00, Gelvonų g. 33' ) ],
		[ '', 'varzybos', lrmd_t( 'Varžybos ir diplomai', 'Contests and awards' ), lrmd_t( 'TB čempionatas, WAL, Vytautas Magnus, UTB, ARDF', 'TB championship, WAL, Vytautas Magnus, UTB, ARDF' ) ],
	];
	$out = '<ul class="lrmd-pad lrmd-doors" style="padding-top:0;padding-bottom:0">';
	foreach ( $doors as [ $cls, $slug, $title, $text ] ) {
		$out .= '<li><a class="lrmd-door ' . esc_attr( $cls ) . '" href="' . esc_url( lrmd_home_link( $slug ) ) . '"><b>' . esc_html( $title ) . '</b><span>' . esc_html( $text ) . '</span></a></li>';
	}
	return $out . '</ul>';
} );

add_shortcode( 'lrmd_home_news_title', function () {
	return '<h2 class="lrmd-band">' . esc_html( lrmd_t( 'Naujienos', 'News' ) ) . '</h2>';
} );

add_shortcode( 'lrmd_home_side', function () {
	return '<section class="lrmd-side"><h2 class="lrmd-band">' . esc_html( lrmd_t( 'QSL biuras', 'QSL Bureau' ) ) . '</h2>'
		. '<dl class="lrmd-rows">'
		. '<div><dt>' . esc_html( lrmd_t( 'Trečiadieniais', 'Wednesdays' ) ) . '</dt><dd>17.15–18.00</dd></div>'
		. '<div><dt>' . esc_html( lrmd_t( 'Adresas', 'Address' ) ) . '</dt><dd>Gelvonų g. 33, Vilnius</dd></div>'
		. '<div><dt>' . esc_html( lrmd_t( 'Koordinatorius', 'Coordinator' ) ) . '</dt><dd>Rolandas LY4Q</dd></div>'
		. '</dl><a href="' . esc_url( lrmd_home_link( 'biuras' ) ) . '">' . esc_html( lrmd_t( 'Daugiau apie QSL biurą', 'More about the QSL bureau' ) ) . '</a></section>'
		. '<section class="lrmd-side"><h2 class="lrmd-band">' . esc_html( lrmd_t( 'Nario mokestis', 'Membership' ) ) . '</h2>'
		. '<p>' . esc_html( lrmd_t( 'Mokamas kartą per metus pavedimu.', 'Paid once a year by bank transfer.' ) ) . '</p>'
		. '<p>Swedbank: <nobr>LT86 7300 0100 0245 1735</nobr></p>'
		. '<a class="lrmd-btn" href="' . esc_url( lrmd_home_link( 'mokejimai' ) ) . '">' . esc_html( lrmd_t( 'Kaip sumokėti', 'How to pay' ) ) . '</a></section>';
} );

/*
 * [lrmd_board_menu] – right-hand menu of the board and officer pages. Items come from the WordPress menu in the
 * location "board" (Valdybos meniu, board-lt / board-en). lrmd_board_items() is only the fallback when no menu
 * is assigned: LT list; on EN pages only the English pages named in the explicit map.
 */
function lrmd_board_items(): array {
	return [
		'sekretorius'  => [ 'lt' => 'sekretorius', 'en' => 'secretary' ],
		'izdininkas'   => [ 'lt' => 'izdininkas',  'en' => 'treasury' ],
		'tb'           => [ 'lt' => 'tb' ],
		'utb'          => [ 'lt' => 'utb' ],
		'jaunimas'     => [ 'lt' => 'jaunimas' ],
		'wal'          => [ 'lt' => 'diplomai/wal', 'en' => 'wal-contest-en' ],
		'tb-trafikai'  => [ 'lt' => 'tb-trafikai' ],
	];
}

/*
 * Side menu items from the WordPress menu in a theme location ("board" by default; Appearance > Menus, one menu
 * per language, assigned by Polylang). Returns null when no menu is assigned, so the fixed list below is used instead.
 */
function lrmd_board_menu_from_location( int $id, string $location = 'board' ): ?string {
	$loc = get_nav_menu_locations(); // Polylang returns the menu of the current language
	if ( empty( $loc[ $location ] ) ) { return null; }
	$menu_items = wp_get_nav_menu_items( $loc[ $location ] );
	if ( ! $menu_items ) { return ''; }
	$items = '';
	foreach ( $menu_items as $mi ) {
		if ( 'post_type' === $mi->type && 'publish' !== get_post_status( (int) $mi->object_id ) ) { continue; }
		$cur    = ( 'post_type' === $mi->type && (int) $mi->object_id === $id ) ? ' aria-current="page"' : '';
		$depth  = (int) $mi->menu_item_parent ? ' class="lrmd-subnav-child"' : '';
		$items .= '<li' . $depth . '><a href="' . esc_url( $mi->url ) . '"' . $cur . '>' . esc_html( $mi->title ) . '</a></li>';
	}
	return $items;
}

add_shortcode( 'lrmd_board_menu', function () {
	$id   = (int) get_queried_object_id();
	$lang = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $id, 'slug' ) : 'lt';
	$en   = 'en' === $lang;
	$items = lrmd_board_menu_from_location( $id );
	// fallback (no menu assigned to the location yet): the fixed list
	if ( null === $items ) { $items = '';
	foreach ( lrmd_board_items() as $item ) {
		$key = $en ? ( $item['en'] ?? '' ) : $item['lt'];
		if ( '' === $key ) { continue; }
		$p = get_page_by_path( $key, OBJECT, 'page' );
		if ( ! $p || 'publish' !== $p->post_status ) { continue; }
		$cur    = $p->ID === $id ? ' aria-current="page"' : '';
		$items .= '<li><a href="' . esc_url( get_permalink( $p->ID ) ) . '"' . $cur . '>' . esc_html( get_the_title( $p->ID ) ) . '</a></li>';
	}
	}
	if ( '' === $items ) { return ''; }
	$title = $en ? 'Board' : 'Valdyba';
	return '<nav class="lrmd-subnav lrmd-board" aria-label="' . esc_attr( $title ) . '"><h2 class="lrmd-subnav-title">' . esc_html( $title ) . '</h2><ul>' . $items . '</ul></nav>';
} );

/*
 * [lrmd_side_menu location="about"] – a right-hand menu box like the board menu, for any theme location
 * (default "about", Apie LRMD meniu; used on /radijas/). Items and the box title (the menu's name) are edited in
 * Appearance > Menus; title="…" overrides the name. Nothing is shown when the page's language has no menu there.
 */
add_shortcode( 'lrmd_side_menu', function ( $atts ) {
	$a     = shortcode_atts( array( 'location' => 'about', 'title' => '' ), $atts, 'lrmd_side_menu' );
	$items = lrmd_board_menu_from_location( (int) get_queried_object_id(), sanitize_key( $a['location'] ) );
	if ( ! $items ) { return ''; }
	$loc   = get_nav_menu_locations();
	$menu  = wp_get_nav_menu_object( $loc[ sanitize_key( $a['location'] ) ] ?? 0 );
	$title = '' !== $a['title'] ? $a['title'] : ( $menu ? $menu->name : '' );
	return '<nav class="lrmd-subnav lrmd-side-menu" aria-label="' . esc_attr( $title ) . '">'
		. ( '' !== $title ? '<h2 class="lrmd-subnav-title">' . esc_html( $title ) . '</h2>' : '' ) . '<ul>' . $items . '</ul></nav>';
} );

/*
 * A page and its translation may have the same address: /silent-key/ and /en/silent-key/. WordPress does not know
 * languages and would rename one of them to "silent-key-2" whenever it is saved.
 */
add_filter( 'wp_unique_post_slug', function ( $slug, $id, $status, $type, $parent, $original ) {
	if ( $slug === $original || 'page' !== $type || ! function_exists( 'pll_get_post_translations' ) ) {
		return $slug;
	}
	$same = get_posts( array( 'post_type' => array( 'page', 'attachment' ), 'name' => $original, 'post_parent' => $parent, 'post__not_in' => array( $id ), 'post_status' => 'any', 'fields' => 'ids', 'numberposts' => -1, 'lang' => '' ) );
	return $same && ! array_diff( $same, pll_get_post_translations( $id ) ) ? $original : $slug;
}, 10, 6 );

/**
 * Silent Key obituaries (child pages of /silent-key/): a link back to the index at the end of the page.
 * Skipped when the content already holds such a link (class lrmd-obit-back).
 */
add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'page' ) || get_the_ID() !== get_queried_object_id() || false !== strpos( $content, 'lrmd-obit-back' ) ) {
		return $content;
	}
	$parent = (int) wp_get_post_parent_id( get_the_ID() );
	if ( ! $parent || ! in_array( $parent, lrmd_sk_index_ids(), true ) ) {
		return $content;
	}
	$text = lrmd_t( '← Grįžti į In Memoriam: LY Silent Key sąrašą', '← Back to In Memoriam: LY Silent Key' );
	return $content . '<p class="lrmd-obit-back"><a href="' . esc_url( wp_make_link_relative( get_permalink( $parent ) ) ) . '">' . esc_html( $text ) . '</a></p>';
}, 20 );

/*
 * In Memoriam (LY Silent Key) index /silent-key/ and /en/silent-key/: search box (call sign, name, place).
 * The list itself is built in inc/silent-key-list.php. Every entry has data-calls with all call signs from the
 * "Šaukinys:" line of the obituary (former and foreign calls such as DK1XT or UP2BFG), so they can be found too.
 * Without JavaScript the box stays hidden.
 */
function lrmd_sk_is_index(): bool {
	$p = get_queried_object();
	return is_page() && $p instanceof WP_Post && 0 === (int) $p->post_parent && in_array( $p->ID, lrmd_sk_index_ids(), true );
}

require get_theme_file_path( 'inc/silent-key-list.php' );
require get_theme_file_path( 'inc/silent-key-portrait.php' );
if ( is_admin() ) {
	require get_theme_file_path( 'inc/silent-key-admin.php' );
	require get_theme_file_path( 'inc/silent-key-form.php' );
	require get_theme_file_path( 'inc/silent-key-edit.php' );
}

add_filter( 'the_content', function ( $content ) {
	if ( ! lrmd_sk_is_index() || get_the_ID() !== get_queried_object_id() || false === strpos( $content, 'lrmd-obit-list' ) ) {
		return $content;
	}
	$box = '<div class="lrmd-sk-filter" hidden>'
		. '<label class="lrmd-sk-label" for="lrmd-sk-q">' . esc_html( lrmd_t( 'Ieškoti pagal šaukinį, vardą ar vietovę', 'Search by call sign, name or place' ) ) . '</label>'
		. '<input type="search" id="lrmd-sk-q" class="lrmd-sk-input" placeholder="' . esc_attr( lrmd_t( 'pvz. LY2BO, DK1XT, Kaunas', 'e.g. LY2BO, DK1XT, Kaunas' ) ) . '" autocomplete="off" spellcheck="false">'
		. '<span class="lrmd-sk-count" aria-live="polite" data-of="' . esc_attr( lrmd_t( 'iš', 'of' ) ) . '" data-found="' . esc_attr( lrmd_t( 'Rasta', 'Found' ) ) . '"></span>'
		. '</div>'
		. '<p class="lrmd-sk-empty" hidden>' . esc_html( lrmd_t( 'Nieko nerasta.', 'Nothing found.' ) ) . '</p>';
	// After the intro paragraph, before the first year heading.
	$pos = strpos( $content, '<h2' );
	return false === $pos ? $box . $content : substr_replace( $content, $box, $pos, 0 );
}, 20 );

add_action( 'wp_enqueue_scripts', function () {
	if ( lrmd_sk_is_index() ) {
		wp_enqueue_script( 'lrmd-silent-key', get_theme_file_uri( 'assets/silent-key.js' ), array(), LRMD2027_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
} );
