<?php
declare(strict_types=1);

add_action('after_setup_theme', function (): void {
    load_theme_textdomain('lrmd-theme', get_template_directory() . '/languages');

    add_theme_support('wp-block-styles');
    add_theme_support('editor-styles');
    add_theme_support('responsive-embeds');
    add_theme_support('align-wide');

    add_action('wp_enqueue_scripts', function (): void {
        wp_enqueue_style(
            'lrmd-theme',
            get_template_directory_uri() . '/assets/css/theme.css',
            [],
            (string) filemtime(get_template_directory() . '/assets/css/theme.css')
        );
    });

    register_nav_menus([
        'primary'              => __('Pagrindinis meniu',       'lrmd-theme'),
        'section-ardf'         => __('ARDF skyrelio meniu',     'lrmd-theme'),
        'section-utb'          => __('UTB skyrelio meniu',      'lrmd-theme'),
        'section-tb'           => __('TB skyrelio meniu',       'lrmd-theme'),
        'section-valdyba'      => __('Valdybos skyrelio meniu', 'lrmd-theme'),
        'section-diplomai'     => __('Diplomų skyrelio meniu',  'lrmd-theme'),
        'section-saskrydziai'  => __('Sąskrydžių meniu',        'lrmd-theme'),
        'sidebar-quick-links'  => __('Greitų nuorodų meniu',    'lrmd-theme'),
        'footer'               => __('Apatinis meniu',          'lrmd-theme'),
    ]);
});

// Bootstrap default classic menus: create empty menus and assign to locations.
// Items are NOT seeded — editors populate via Appearance → Menus, dev populates
// via compose-scripts/seed-test-data.sh. Hooked to init so missing menus or
// missing location assignments are self-healed on every request; the function
// is idempotent and only writes when something actually needs updating.
function lrmd_bootstrap_menus(): void
{
    $defaults = [
        'Main Menu'   => 'primary',
        'Divisions'   => 'section-valdyba',
        'Quick Links' => 'sidebar-quick-links',
    ];

    $locations = (array) get_theme_mod('nav_menu_locations', []);
    $changed = false;

    foreach ($defaults as $name => $location) {
        $menu = wp_get_nav_menu_object($name);
        if (!$menu) {
            $id = wp_create_nav_menu($name);
            if (is_wp_error($id)) {
                continue;
            }
            $menu = wp_get_nav_menu_object($id);
            if (!$menu) {
                continue;
            }
        }
        if (($locations[$location] ?? null) !== (int) $menu->term_id) {
            $locations[$location] = (int) $menu->term_id;
            $changed = true;
        }
    }

    if ($changed) {
        set_theme_mod('nav_menu_locations', $locations);
    }
}
add_action('init', 'lrmd_bootstrap_menus');

// Bypass wpautop for core/shortcode blocks that contain [lrmd_menu]. The
// default core/shortcode render is `wpautop(do_shortcode(...))`, which corrupts
// the menu's mixed inline/block markup with stray <p> tags. Other shortcodes
// (e.g. [lrmd_language_switcher]) are unaffected.
add_filter('pre_render_block', function ($pre_render, $block) {
    if (
        ($block['blockName'] ?? '') === 'core/shortcode'
        && is_string($block['innerHTML'] ?? null)
        && strpos($block['innerHTML'], '[lrmd_menu') !== false
    ) {
        return do_shortcode(shortcode_unautop($block['innerHTML']));
    }
    return $pre_render;
}, 10, 2);

// [lrmd_menu location="..."] / [lrmd_menu name="..."] — render a classic menu
// with markup compatible with the theme's existing .wp-block-navigation CSS.
// Optional title="..." wraps the output in a .section-nav-sidebar block.
// Optional responsive="true" wraps the output in a hamburger toggle (used by header).
add_shortcode('lrmd_menu', function ($atts): string {
    $atts = shortcode_atts([
        'location'   => '',
        'name'       => '',
        'title'      => '',
        'responsive' => 'false',
    ], $atts, 'lrmd_menu');

    if ($atts['location'] === '' && $atts['name'] === '') {
        return '';
    }

    $li_filter = function ($classes) {
        $classes[] = 'wp-block-navigation-item';
        return $classes;
    };
    $a_filter = function ($attrs) {
        $existing = isset($attrs['class']) ? $attrs['class'] . ' ' : '';
        $attrs['class'] = trim($existing . 'wp-block-navigation-item__content');
        return $attrs;
    };
    add_filter('nav_menu_css_class', $li_filter);
    add_filter('nav_menu_link_attributes', $a_filter);

    $args = [
        'echo'            => false,
        'fallback_cb'     => false,
        'container'       => 'nav',
        'container_class' => 'wp-block-navigation',
        'menu_class'      => 'wp-block-navigation__container',
        'items_wrap'      => '<ul class="%2$s">%3$s</ul>',
    ];
    if ($atts['location'] !== '') {
        // Resolve the location → menu_id from the raw theme_mods option, bypassing
        // Polylang's `theme_mod_nav_menu_locations` filter that zeroes out
        // unmapped locations on the frontend. Pass menu_id directly to wp_nav_menu
        // so the location lookup never triggers that filter.
        $mods = get_option('theme_mods_' . get_stylesheet());
        $loc_map = (is_array($mods) && isset($mods['nav_menu_locations']) && is_array($mods['nav_menu_locations']))
            ? $mods['nav_menu_locations']
            : [];
        $menu_id = (int) ($loc_map[$atts['location']] ?? 0);
        if ($menu_id > 0) {
            $args['menu'] = $menu_id;
        } else {
            $args['theme_location'] = $atts['location'];
        }
    } else {
        $args['menu'] = $atts['name'];
    }

    $menu_html = (string) wp_nav_menu($args);

    remove_filter('nav_menu_css_class', $li_filter);
    remove_filter('nav_menu_link_attributes', $a_filter);

    if ($menu_html === '') {
        return '';
    }

    if ($atts['responsive'] === 'true') {
        // CSS-only hamburger: hidden checkbox + label sibling toggles the panel
        // via .lrmd-nav-toggle-input:checked ~ .lrmd-nav-panel rule in theme.css.
        return '<div class="lrmd-main-nav">'
             . '<input type="checkbox" id="lrmd-nav-toggle" class="lrmd-nav-toggle-input" aria-hidden="true" tabindex="-1" />'
             . '<label for="lrmd-nav-toggle" class="lrmd-nav-toggle" role="button" tabindex="0" aria-label="' . esc_attr__('Meniu', 'lrmd-theme') . '">'
             . '<span class="lrmd-nav-toggle-icon" aria-hidden="true">☰</span>'
             . '<span class="lrmd-nav-toggle-icon-close" aria-hidden="true">✕</span>'
             . '</label>'
             . '<div class="lrmd-nav-panel">' . $menu_html . '</div>'
             . '</div>';
    }

    if ($atts['title'] !== '') {
        return '<div class="wp-block-group section-nav-sidebar">'
             . '<h3 class="wp-block-heading section-nav-title">' . esc_html($atts['title']) . '</h3>'
             . $menu_html
             . '</div>';
    }

    return $menu_html;
});

// Import the bundled logo on first activation and set it as the site logo
add_action('after_switch_theme', function (): void {
    if (get_option('site_logo')) {
        return;
    }

    $logo_path = get_template_directory() . '/assets/img/logo.png';
    if (!file_exists($logo_path)) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    // Copy to a temp file — media_handle_sideload deletes its source
    $tmp = wp_tempnam('lrmd-logo.png');
    copy($logo_path, $tmp);

    $attachment_id = media_handle_sideload([
        'name'     => 'lrmd-logo.png',
        'type'     => 'image/png',
        'tmp_name' => $tmp,
        'error'    => 0,
        'size'     => filesize($tmp),
    ], 0, 'LRMD Logo');

    if (!is_wp_error($attachment_id)) {
        update_option('site_logo', $attachment_id);
    }
});

// Register translatable UI strings with Polylang
add_action('init', function (): void {
    if (!function_exists('pll_register_string')) {
        return;
    }
    $strings = [
        'Skaityti daugiau',
        'Ieškoti',
        'Puslapis nerastas',
        'Grįžti į pradžią',
        'Ankstesnis įrašas',
        'Kitas įrašas',
        'Įrašų nerasta.',
        'Paieška nedavė rezultatų.',
    ];
    foreach ($strings as $s) {
        pll_register_string($s, $s, 'lrmd-theme');
    }
});

// Breadcrumb shortcode — [lrmd_breadcrumb]
add_shortcode('lrmd_breadcrumb', function (): string {
    if (is_front_page()) {
        return '';
    }

    $sep   = ' <span class="lrmd-bc-sep" aria-hidden="true">›</span> ';
    $home  = '<a href="' . esc_url(home_url('/')) . '">' . esc_html__('Pradžia', 'lrmd-theme') . '</a>';
    $parts = [$home];

    if (is_page()) {
        foreach (array_reverse(get_post_ancestors(get_the_ID())) as $ancestor_id) {
            $parts[] = '<a href="' . esc_url(get_permalink($ancestor_id)) . '">'
                     . esc_html(get_the_title($ancestor_id)) . '</a>';
        }
        $parts[] = '<span>' . esc_html(get_the_title()) . '</span>';
    } elseif (is_single()) {
        $parts[] = '<span>' . esc_html(get_the_title()) . '</span>';
    } elseif (is_category() || is_tag() || is_tax()) {
        $term = get_queried_object();
        if ($term && isset($term->name)) {
            $parts[] = '<span>' . esc_html($term->name) . '</span>';
        }
    } elseif (is_archive()) {
        $parts[] = '<span>' . esc_html(get_the_archive_title()) . '</span>';
    }

    if (count($parts) < 2) {
        return '';
    }

    return '<nav class="lrmd-breadcrumb" aria-label="breadcrumb">'
         . implode($sep, $parts)
         . '</nav>';
});

// Polylang language switcher — [lrmd_language_switcher]
// Renders a compact "LT | EN" pill matching examples/option-a/. Uses
// pll_the_languages() so it works with the free Polylang plugin.
add_shortcode('lrmd_language_switcher', function (): string {
    if (!function_exists('pll_the_languages')) {
        return '';
    }

    $langs = pll_the_languages([
        'raw'                    => 1,
        'hide_if_empty'          => 0,
        'hide_if_no_translation' => 0,
        'hide_current'           => 0,
        'force_home'             => 0,
        'echo'                   => 0,
    ]);

    if (empty($langs) || !is_array($langs)) {
        return '';
    }

    $items = [];
    foreach ($langs as $lang) {
        $label  = strtoupper((string) ($lang['slug'] ?? ''));
        $url    = (string) ($lang['url'] ?? ($lang['no_translation_url'] ?? '#'));
        $active = !empty($lang['current_lang']) ? ' is-active' : '';
        $items[] = '<a href="' . esc_url($url) . '" hreflang="'
            . esc_attr((string) $lang['slug']) . '" class="lrmd-lang-link'
            . $active . '">' . esc_html($label) . '</a>';
    }

    return '<div class="lrmd-lang">'
        . implode('<span class="lrmd-lang-sep" aria-hidden="true">|</span>', $items)
        . '</div>';
});

// Google Analytics — only when LRMD_GA_ID is defined in wp-config.php
add_action('wp_head', function (): void {
    if (!defined('LRMD_GA_ID') || LRMD_GA_ID === '') {
        return;
    }
    $id = esc_js(LRMD_GA_ID);
    ?>
<!-- Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr(LRMD_GA_ID); ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?php echo $id; ?>');</script>
    <?php
}, 1);
