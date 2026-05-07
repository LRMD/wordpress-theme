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
        'primary'             => __('Pagrindinis meniu',      'lrmd-theme'),
        'section-ardf'        => __('ARDF skyrelio meniu',    'lrmd-theme'),
        'section-utb'         => __('UTB skyrelio meniu',     'lrmd-theme'),
        'section-tb'          => __('TB skyrelio meniu',      'lrmd-theme'),
        'section-valdyba'     => __('Valdybos skyrelio meniu','lrmd-theme'),
        'section-diplomai'    => __('Diplomų skyrelio meniu', 'lrmd-theme'),
        'section-saskrydziai' => __('Sąskrydžių meniu',       'lrmd-theme'),
        'footer'              => __('Apatinis meniu',          'lrmd-theme'),
    ]);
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
