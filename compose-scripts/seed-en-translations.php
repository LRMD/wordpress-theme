<?php
/**
 * Tag the LT test content with the 'lt' language and create EN counterparts
 * linked as translations via Polylang's PHP API.
 *
 * Run via: wp eval-file /scripts/seed-en-translations.php --allow-root
 *
 * Idempotent — re-running updates languages and re-links translations
 * without duplicating posts.
 */

if (!function_exists('pll_set_post_language') || !function_exists('pll_save_post_translations')) {
    fwrite(STDERR, "[seed-translations] Polylang API not available.\n");
    exit(1);
}

/**
 * Translation table.
 *   lt_slug:   slug created by seed-test-data.sh
 *   en_title:  translated title
 *   en_slug:   slug for the EN counterpart
 *   en_excerpt:translated excerpt (posts only)
 *   en_content:translated body
 *   template:  optional page template slug (matches LT page template)
 */
$pages = [
    ['kas-mes-esame', 'About us',          'about-us',         '<!-- wp:paragraph --><p>About LRMD — placeholder content.</p><!-- /wp:paragraph -->', ''],
    ['valdyba',       'Board',             'board',            '<!-- wp:paragraph --><p>Board members.</p><!-- /wp:paragraph -->', ''],
    ['qsl-biuras',    'QSL bureau',        'qsl-bureau',       '<!-- wp:paragraph --><p>QSL bureau information.</p><!-- /wp:paragraph -->', ''],
    ['saskrydziai',   'Annual gatherings', 'annual-gatherings','<!-- wp:paragraph --><p>Annual LY gatherings.</p><!-- /wp:paragraph -->', 'page-section-saskrydziai'],
    ['jaunimas',      'Youth',             'youth',            '<!-- wp:paragraph --><p>Youth activities.</p><!-- /wp:paragraph -->', ''],
    ['nariai',        'Members',           'members',          '<!-- wp:paragraph --><p>Members directory.</p><!-- /wp:paragraph -->', ''],
    ['varzybos',      'Contests',          'contests',         '<!-- wp:paragraph --><p>Contests and on-air competitions.</p><!-- /wp:paragraph -->', ''],
    ['apdovanojimai', 'Awards',            'awards',           '<!-- wp:paragraph --><p>LRMD awards and honours.</p><!-- /wp:paragraph -->', ''],
    ['tb-trafikai',   'HF traffic',        'hf-traffic',       '<!-- wp:paragraph --><p>HF traffic nets.</p><!-- /wp:paragraph -->', 'page-section-tb'],
    ['ly-qtc',        'LY QTC magazine',   'ly-qtc-magazine',  '<!-- wp:paragraph --><p>LY QTC magazine.</p><!-- /wp:paragraph -->', ''],
    ['ardf',          'ARDF',              'ardf-en',          '<!-- wp:paragraph --><p>Amateur Radio Direction Finding.</p><!-- /wp:paragraph -->', 'page-section-ardf'],
    ['utb',           'UHF / Microwave',   'uhf-microwave',    '<!-- wp:paragraph --><p>UHF and microwave activities.</p><!-- /wp:paragraph -->', 'page-section-utb'],
    ['diplomai',      'Diploma programs',  'diploma-programs', '<!-- wp:paragraph --><p>Diploma programs.</p><!-- /wp:paragraph -->', 'page-section-diplomai'],
];

$posts = [
    ['pasauline-radijo-megeju-diena', 'World Amateur Radio Day',                'world-amateur-radio-day',
     'LRMD invites all members to be active on air on April 18 and present amateur radio to the public.',
     '<!-- wp:paragraph --><p>LRMD invites all members to be active on air on April 18 and present amateur radio to the public. It is the annual celebration of the worldwide amateur radio community.</p><!-- /wp:paragraph -->'],
    ['lrmd-apdovanojimas-2026',       'LRMD Award 2026 — laureates announced', 'lrmd-award-2026',
     'We are delighted to announce the 2026 LRMD Award laureates.',
     '<!-- wp:paragraph --><p>We are delighted to announce the 2026 LRMD Award laureates. This year, the honorary diploma was given to six members for their outstanding contribution to amateur radio in Lithuania.</p><!-- /wp:paragraph -->'],
    ['yota-stovykla-2026',            'YOTA camp 2026 — Lithuania welcomes youth', 'yota-camp-2026',
     'Lithuania will host the IARU youth amateur radio camp this year.',
     '<!-- wp:paragraph --><p>Lithuania will host the IARU YOTA camp this year. July 14–21 in Trakai — a camp for young amateurs up to 25 years old.</p><!-- /wp:paragraph -->'],
    ['nauja-valdyba-2026',            'New LRMD board takes office',           'new-board-2026',
     'After the general member assembly, the new LRMD board has officially taken office.',
     '<!-- wp:paragraph --><p>After the general member assembly, the new LRMD board has officially taken office. The new chair is LY2PAD, secretary LY3AB.</p><!-- /wp:paragraph -->'],
    ['ly-qtc-vasaris-2026',           'LY QTC — February issue online',        'ly-qtc-february-2026',
     'A new issue of the Lithuanian amateur-radio journal LY QTC has been released.',
     '<!-- wp:paragraph --><p>A new issue of the LY QTC journal is online. Inside: EME contacts, an LY contest review, and an ARDF training chronicle.</p><!-- /wp:paragraph -->'],
];

function lrmd_upsert_translation(string $lt_slug, string $en_title, string $en_slug, string $en_content, string $post_type, string $template = '', string $en_excerpt = ''): void
{
    $lt = get_page_by_path($lt_slug, OBJECT, $post_type);
    if (!$lt) {
        echo "[seed-translations]   {$post_type} '{$lt_slug}' (LT) not found, skipping.\n";
        return;
    }

    pll_set_post_language($lt->ID, 'lt');

    $en = get_page_by_path($en_slug, OBJECT, $post_type);
    if ($en) {
        $en_id = (int) $en->ID;
        echo "[seed-translations]   {$post_type} '{$en_slug}' (EN) exists (id {$en_id}).\n";
    } else {
        $en_id = wp_insert_post([
            'post_type'    => $post_type,
            'post_title'   => $en_title,
            'post_name'    => $en_slug,
            'post_status'  => 'publish',
            'post_content' => $en_content,
            'post_excerpt' => $en_excerpt,
        ]);
        if (is_wp_error($en_id) || !$en_id) {
            $msg = is_wp_error($en_id) ? $en_id->get_error_message() : 'unknown error';
            fwrite(STDERR, "[seed-translations]   failed to create EN '{$en_slug}': {$msg}\n");
            return;
        }
        echo "[seed-translations]   created {$post_type} '{$en_slug}' (EN, id {$en_id}).\n";
    }

    pll_set_post_language((int) $en_id, 'en');

    if ($post_type === 'page' && $template !== '') {
        update_post_meta((int) $en_id, '_wp_page_template', $template . '.html');
    }

    pll_save_post_translations([
        'lt' => (int) $lt->ID,
        'en' => (int) $en_id,
    ]);
}

echo "[seed-translations] Linking LT pages and creating EN counterparts...\n";
foreach ($pages as $row) {
    [$lt_slug, $en_title, $en_slug, $en_content, $template] = $row;
    lrmd_upsert_translation($lt_slug, $en_title, $en_slug, $en_content, 'page', $template);
}

echo "[seed-translations] Linking LT posts and creating EN counterparts...\n";
foreach ($posts as $row) {
    [$lt_slug, $en_title, $en_slug, $en_excerpt, $en_content] = $row;
    lrmd_upsert_translation($lt_slug, $en_title, $en_slug, $en_content, 'post', '', $en_excerpt);
}

echo "[seed-translations] Done.\n";
