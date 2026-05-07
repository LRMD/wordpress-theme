<?php
/**
 * Bootstrap Polylang languages without `wp pll`.
 *
 * The free Polylang plugin does not register a `wp pll` WP-CLI subcommand
 * (that ships with Polylang Pro and the third-party polylang-cli package).
 * This script calls Polylang's PHP API directly so the docker compose setup
 * step can configure languages on a clean install.
 *
 * Run via: wp eval-file /scripts/setup-polylang.php --allow-root
 */

if (!function_exists('PLL') || !PLL() || !isset(PLL()->model)) {
    fwrite(STDERR, "[setup-polylang] Polylang not loaded; activate the plugin first.\n");
    exit(1);
}

$model = PLL()->model;

$languages = [
    [
        'name'       => 'Lietuvių',
        'slug'       => 'lt',
        'locale'     => 'lt_LT',
        'rtl'        => 0,
        'term_group' => 0,
        'flag'       => 'lt',
    ],
    [
        'name'       => 'English',
        'slug'       => 'en',
        'locale'     => 'en_US',
        'rtl'        => 0,
        'term_group' => 1,
        'flag'       => 'us',
    ],
];

foreach ($languages as $lang) {
    if ($model->get_language($lang['slug'])) {
        echo "[setup-polylang] Language '{$lang['slug']}' already exists.\n";
        continue;
    }

    $result = $model->add_language($lang);
    if (is_wp_error($result)) {
        fwrite(STDERR, "[setup-polylang] Failed to create '{$lang['slug']}': "
            . $result->get_error_message() . "\n");
        continue;
    }
    echo "[setup-polylang] Created language '{$lang['slug']}'.\n";
}

$model->clean_languages_cache();

// Make 'lt' the default language if it isn't set yet.
$options = get_option('polylang');
if (is_array($options) && empty($options['default_lang'])) {
    $options['default_lang'] = 'lt';
    update_option('polylang', $options);
    echo "[setup-polylang] Default language set to 'lt'.\n";
}
