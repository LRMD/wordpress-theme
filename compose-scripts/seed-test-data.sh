#!/bin/sh
# Seed development-only test data: sample pages, sample posts, navigation menus.
#
# Run via:
#   wp eval-file is the wrong tool here — this is plain WP-CLI shell.
#   In compose.yml the setup service calls:
#     sh /scripts/seed-test-data.sh
#
# Idempotent: safe to re-run. Existence checks gate every create.
# Requires: WP core installed, lrmd-theme activated.

set -e

WP="wp --allow-root"

# ---------------------------------------------------------------------------
# Sample pages
# ---------------------------------------------------------------------------
# Each row: TITLE | SLUG | TEMPLATE (empty for default page.html)
# Section pages get the matching custom template so editors don't have to
# pick it manually for development testing.
PAGES="\
Kas mes esame?|kas-mes-esame|
Valdyba|valdyba|
QSL biuras|qsl-biuras|
Sąskrydžiai|saskrydziai|page-section-saskrydziai
Jaunimas|jaunimas|
Nariai|nariai|
Varžybos|varzybos|
Apdovanojimai|apdovanojimai|
TB trafikai|tb-trafikai|page-section-tb
LY QTC|ly-qtc|
ARDF|ardf|page-section-ardf
UTB|utb|page-section-utb
Diplomai|diplomai|page-section-diplomai"

echo "[seed] Creating sample pages..."
echo "$PAGES" | while IFS='|' read -r title slug template; do
    [ -z "$title" ] && continue

    existing=$($WP post list --post_type=page --name="$slug" --field=ID 2>/dev/null || true)
    if [ -n "$existing" ]; then
        echo "[seed]   page '$slug' exists (id $existing)."
        continue
    fi

    id=$($WP post create \
        --post_type=page \
        --post_title="$title" \
        --post_name="$slug" \
        --post_status=publish \
        --post_content="<!-- wp:paragraph --><p>$title — placeholder turinys.</p><!-- /wp:paragraph -->" \
        --porcelain)

    if [ -n "$template" ]; then
        $WP post meta update "$id" _wp_page_template "${template}.html"
    fi
    echo "[seed]   created page '$slug' (id $id, template=${template:-default})."
done

# ---------------------------------------------------------------------------
# Sample posts (news items)
# ---------------------------------------------------------------------------
# Format: TITLE|SLUG|EXCERPT|CONTENT
POSTS="\
Pasaulinė radijo mėgėjų diena|pasauline-radijo-megeju-diena|LRMD kviečia visus narius balandžio 18-ąją aktyviai dirbti efire ir pristatyti radijo mėgėjystę visuomenei.|<!-- wp:paragraph --><p>LRMD kviečia visus narius balandžio 18-ąją aktyviai dirbti efire ir pristatyti radijo mėgėjystę visuomenei. Tai kasmetinė šventė, kurią švenčia radijo mėgėjai visame pasaulyje.</p><!-- /wp:paragraph -->
LRMD apdovanojimas 2026 – laureatai paskelbti|lrmd-apdovanojimas-2026|Su didžiuliu džiaugsmu skelbiame 2026 metų LRMD apdovanojimų laureatus.|<!-- wp:paragraph --><p>Su didžiuliu džiaugsmu skelbiame 2026 metų LRMD apdovanojimų laureatus. Šiais metais garbės raštas įteiktas šešiems nariams už išskirtinį indėlį į Lietuvos radijo mėgėjystę.</p><!-- /wp:paragraph -->
YOTA stovykla 2026 – Lietuva kviečia jaunimą|yota-stovykla-2026|Šiais metais Lietuva priims IARU jaunimo radijo mėgėjų stovyklą.|<!-- wp:paragraph --><p>Šiais metais Lietuva priims IARU jaunimo radijo mėgėjų stovyklą (YOTA). Liepos 14–21 d. Trakuose – stovykla jauniesiems mėgėjams iki 25 metų.</p><!-- /wp:paragraph -->
Nauja LRMD valdyba pradėjo darbą|nauja-valdyba-2026|Po visuotinio narių susirinkimo nauja LRMD valdyba oficialiai pradėjo darbą.|<!-- wp:paragraph --><p>Po visuotinio narių susirinkimo nauja LRMD valdyba oficialiai pradėjo darbą. Naujuoju pirmininku išrinktas LY2PAD, sekretore – LY3AB.</p><!-- /wp:paragraph -->
LY QTC – vasario numeris internete|ly-qtc-vasaris-2026|Išleistas naujas Lietuvos radijo mėgėjų žurnalo LY QTC numeris.|<!-- wp:paragraph --><p>Išleistas naujas Lietuvos radijo mėgėjų žurnalo LY QTC numeris. Jame – EME ryšiai, LY kontestu apžvalga ir ARDF treniruočių kronika.</p><!-- /wp:paragraph -->"

echo "[seed] Creating sample posts..."
echo "$POSTS" | while IFS='|' read -r title slug excerpt content; do
    [ -z "$title" ] && continue

    existing=$($WP post list --post_type=post --name="$slug" --field=ID 2>/dev/null || true)
    if [ -n "$existing" ]; then
        echo "[seed]   post '$slug' exists (id $existing)."
        continue
    fi

    id=$($WP post create \
        --post_type=post \
        --post_title="$title" \
        --post_name="$slug" \
        --post_status=publish \
        --post_excerpt="$excerpt" \
        --post_content="$content" \
        --porcelain)
    echo "[seed]   created post '$slug' (id $id)."
done

# ---------------------------------------------------------------------------
# Navigation menus
# ---------------------------------------------------------------------------
echo "[seed] Creating navigation menus..."

if ! $WP menu list --fields=name 2>/dev/null | grep -qx "Main Menu"; then
    $WP menu create "Main Menu"
    $WP menu item add-custom "Main Menu" "Naujienos" "/"
    $WP menu item add-custom "Main Menu" "Valdyba" "/valdyba"
    $WP menu item add-custom "Main Menu" "QSL biuras" "/qsl-biuras"
    $WP menu item add-custom "Main Menu" "Jaunimas" "/jaunimas"
    $WP menu item add-custom "Main Menu" "Nariai" "/nariai"
    $WP menu item add-custom "Main Menu" "Varžybos" "/varzybos"
    $WP menu item add-custom "Main Menu" "Apdovanojimai" "/apdovanojimai"
    $WP menu location assign "Main Menu" primary
    echo "[seed]   created 'Main Menu' and assigned to primary."
else
    echo "[seed]   menu 'Main Menu' exists."
fi

if ! $WP menu list --fields=name 2>/dev/null | grep -qx "Informational Menu"; then
    $WP menu create "Informational Menu"
    $WP menu item add-custom "Informational Menu" "Kas mes esame" "/kas-mes-esame"
    $WP menu item add-custom "Informational Menu" "Archyvas" "/archyvas"
    $WP menu item add-custom "Informational Menu" "Sąskrydžiai" "/saskrydziai"
    $WP menu item add-custom "Informational Menu" "Nuorodos" "/nuorodos"
    $WP menu location assign "Informational Menu" footer
    echo "[seed]   created 'Informational Menu' and assigned to footer."
else
    echo "[seed]   menu 'Informational Menu' exists."
fi

if ! $WP menu list --fields=name 2>/dev/null | grep -qx "Divisions"; then
    $WP menu create "Divisions"
    $WP menu item add-custom "Divisions" "Prezidentas" "/valdyba#prezidentas"
    $WP menu item add-custom "Divisions" "Sekretorius" "/valdyba#sekretorius"
    $WP menu item add-custom "Divisions" "Iždininkas" "/valdyba#izdininkas"
    $WP menu item add-custom "Divisions" "TB" "/tb-trafikai"
    $WP menu item add-custom "Divisions" "UTB" "/utb"
    $WP menu item add-custom "Divisions" "ARDF" "/ardf"
    $WP menu location assign "Divisions" section-valdyba
    echo "[seed]   created 'Divisions' and assigned to section-valdyba."
else
    echo "[seed]   menu 'Divisions' exists."
fi

# ---------------------------------------------------------------------------
# Polylang: tag LT content + create linked EN translations
# ---------------------------------------------------------------------------
echo "[seed] Seeding EN translations via Polylang..."
$WP eval-file /scripts/seed-en-translations.php

echo "[seed] Done."
