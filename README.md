# LRMD theme A (klasikinis)

WordPress block theme for https://lrmd.lt.

| Home | Inner page |
|---|---|
| ![Home page](screenshots/home-desktop.png) | ![Board page](screenshots/page-desktop.png) |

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
