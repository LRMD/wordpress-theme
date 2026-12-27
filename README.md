# LRMD theme A (klasikinis)

WordPress block theme for https://lrmd.lt.

![Home page](screenshots/home-desktop.png)

![Inner page with the board menu](screenshots/page-desktop.png)

**Requirements:** WordPress 6.6+, PHP 8.2+, Polylang (LT default, EN under `/en/`).

## Installation

1. Download `lrmd-theme-<version>.zip` from the repository's Releases page.
2. In wp-admin, go to **Appearance → Themes → Add New Theme → Upload Theme**, choose the zip and click **Install Now**.
3. On a first install, click **Activate**. On an update, click **Replace active with uploaded**.
4. If WP Super Cache is active, go to **Settings → WP Super Cache → Delete Cache**.

Upload only the release zip. Its theme folder is named `A`, and WordPress stores the menus and Customizer settings under that name, so a theme installed under any other name starts without them.

To roll back, upload the previous release zip the same way.

## First activation

- **Appearance → Menus → Manage Locations:** for each language, assign Pagrindinis meniu, Valdybos meniu, Sąskrydžių metų meniu and Varžybų meniu.
- **Appearance → Customize → LRMD pradžios puslapis:** home page photo and LT/EN headline and intro. An empty field shows the default text.

## Silent Key

- **New obituary:** wp-admin → **Silent Key → Pridėti naują**. Fill in the call sign, name, dates, place, photo and text, then click **Paskelbti**. The page is created under `/silent-key/` and appears in the list under its year of death.
- **Corrections:** wp-admin → **Silent Key**, find the person by call sign, name or place and click **Redaguoti**. The same form opens, filled in. Only what was changed is replaced in the page; galleries, PDF files and anything else the form does not show stay as they are and are changed in the page editor (**Puslapio redaktorius**). Editors and administrators see all entries, drafts too, the last changed first.
- The public list is built from the obituary pages: call sign and name from the page title ("LY1ABC – Vardas Pavardė"), dates and place from the lines "Gimimo ir mirties datos:" and "Gyveno:" (the former "Gimimo ir mirimo datos:" and "Gyvenvietė:" are read too), the portrait from the featured image. Entries without a featured image get a candle.
- Only the introduction is edited on the `/silent-key/` page itself. Lists typed there under a year heading are replaced by the automatic one.
