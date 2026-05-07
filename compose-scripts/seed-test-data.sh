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
# Navigation menu items
# ---------------------------------------------------------------------------
# The theme bootstrap (lrmd-theme/functions.php → lrmd_bootstrap_menus) creates
# the three theme-managed menus (Main Menu, Divisions, Quick Links) and assigns
# them to locations on theme activation. The seed only populates items, matched
# by URL so re-runs are idempotent and won't duplicate. Informational Menu is
# not theme-managed and is created here for dev convenience.
echo "[seed] Ensuring navigation menu items..."

add_menu_item_if_missing() {
    menu=$1
    title=$2
    url=$3
    if $WP menu item list "$menu" --fields=url --format=csv 2>/dev/null \
        | tail -n +2 \
        | grep -Fxq "$url"; then
        return
    fi
    $WP menu item add-custom "$menu" "$title" "$url" >/dev/null
    echo "[seed]   added '$title' to '$menu'."
}

# Theme-managed: Main Menu (location: primary)
add_menu_item_if_missing "Main Menu" "Naujienos" "/"
add_menu_item_if_missing "Main Menu" "Valdyba" "/valdyba"
add_menu_item_if_missing "Main Menu" "QSL biuras" "/qsl-biuras"
add_menu_item_if_missing "Main Menu" "Jaunimas" "/jaunimas"
add_menu_item_if_missing "Main Menu" "Nariai" "/nariai"
add_menu_item_if_missing "Main Menu" "Varžybos" "/varzybos"
add_menu_item_if_missing "Main Menu" "Apdovanojimai" "/apdovanojimai"

# Theme-managed: Divisions (location: section-valdyba)
add_menu_item_if_missing "Divisions" "Prezidentas" "/valdyba#prezidentas"
add_menu_item_if_missing "Divisions" "Sekretorius" "/valdyba#sekretorius"
add_menu_item_if_missing "Divisions" "Iždininkas" "/valdyba#izdininkas"
add_menu_item_if_missing "Divisions" "TB" "/tb-trafikai"
add_menu_item_if_missing "Divisions" "UTB" "/utb"
add_menu_item_if_missing "Divisions" "ARDF" "/ardf"

# Theme-managed: Quick Links (location: sidebar-quick-links)
add_menu_item_if_missing "Quick Links" "QSL biuras" "/qsl-biuras"
add_menu_item_if_missing "Quick Links" "LY QTC žurnalas" "/ly-qtc"
add_menu_item_if_missing "Quick Links" "ARDF varžybos" "/ardf"
add_menu_item_if_missing "Quick Links" "Diplomų programa" "/diplomai"
add_menu_item_if_missing "Quick Links" "Kas mes esame?" "/kas-mes-esame"

# Dev-only: Informational Menu (location: footer) — not theme-bootstrapped.
if ! $WP menu list --fields=name 2>/dev/null | grep -qx "Informational Menu"; then
    $WP menu create "Informational Menu" >/dev/null
    $WP menu location assign "Informational Menu" footer >/dev/null
    echo "[seed]   created 'Informational Menu' and assigned to footer."
fi
add_menu_item_if_missing "Informational Menu" "Kas mes esame" "/kas-mes-esame"
add_menu_item_if_missing "Informational Menu" "Archyvas" "/archyvas"
add_menu_item_if_missing "Informational Menu" "Sąskrydžiai" "/saskrydziai"
add_menu_item_if_missing "Informational Menu" "Nuorodos" "/nuorodos"

# ---------------------------------------------------------------------------
# Polylang: tag LT content + create linked EN translations
# ---------------------------------------------------------------------------
echo "[seed] Seeding EN translations via Polylang..."
$WP eval-file /scripts/seed-en-translations.php

echo "[seed] Done."
