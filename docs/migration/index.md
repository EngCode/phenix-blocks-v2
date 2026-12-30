---
title: Migration from v1 to v2
verified: 2026-12-24
---

# Migration from v1 to v2

This page is for moving a site from Phenix Blocks 1.x to 2.x.

::: tip Coming from 1.7.0 or later
Most of what is below already happened on your site: since 1.7.0 the 1.x releases carried the same code as version 2 while it was in development. From 1.9.3, the update to 2.0.0 is small: saved pages and settings stay as they are. Read [Before you update](#before-you-update) and [What changes from 1.9.3](#what-changes-from-1-9-3); the rest is for sites on older versions.
:::

The full list of changes is in the [changelog](/changelog).

## Before you update

- **Requirements.** 2.x needs **WordPress 7.0+** and **PHP 8.0+**; 1.9.x needed WordPress 6.8+ and PHP 8.0+, 1.5.x WordPress 6.0+ and PHP 7.4+. The plugin header says so, and WordPress refuses to activate it on an older site.
- **2.x is not offered as an update to 1.x sites.** The built-in updater only offers releases of the installed major version. To move to 2.x:
  1. Download `pds-blocks-<version>.zip` from the [GitHub releases](https://github.com/EngCode/phenix-blocks-v2/releases).
  2. Go to **Plugins → Add New → Upload Plugin** and upload it.
  3. Choose **Replace current with uploaded**. The folder inside the zip is `pds-blocks`, so it replaces the old version in place. From then on, 2.x updates show on the Plugins screen.
- **The WordPress.org version** is a separate copy, in the folder `phenix-blocks`. Deactivate it before you activate the GitHub version.
- **Older 1.x versions have no updater.** Versions older than 1.5.9 never receive updates from GitHub. To stay on 1.x, install [1.9.3](https://github.com/EngCode/phenix-blocks/releases/tag/v1.9.3) the same way (it needs WordPress 6.8 and PHP 8.0).
- **Back up the database first.** Content, settings and Data Manager data are not changed by the update (see below), but a backup lets you go back.

## What changes from 1.9.3

- **WordPress 7.0** is the minimum.
- **Updates** come from [phenix-blocks-v2](https://github.com/EngCode/phenix-blocks-v2), where version 2 lives.
- **Names.** Since 2.0.1 every function, option, hook and handle starts with `phenix_` or `phenix-`, instead of `pds_` or `pds-`. The GitHub version still answers to the old names: see [Old names](#old-names).
- **Settings.** Yours stay as they are. The new **Full-Width Phenix Sections** switch is off on an existing site, and **Remove Core Layout Styles** stays as it was. Only new sites start with WordPress's own layout styles.
- **Posts Query inside a page.** With a classic theme, a Posts Query that found no posts, or that follows the page's own query, could keep the page loading without end. It no longer does, and a query without results no longer prints an empty slider or the page itself as a card.

## What happens on the first page load

The update needs no manual step. On the first request, 2.x does the following:

- **Settings.** They are copied to their new `phenix_` names, once. The old rows stay in the database, but WordPress no longer loads them on every page. If you go back to 2.0.0 later, it shows the settings as they were on the day of the update.
- **Default options.** Defaults for any new options are added once per version, tracked in `phenix_defaults_version`. Values you already saved are never overwritten.
- **Image sizes.** v1 set the core image sizes (thumbnail, medium, medium_large, large) to 0. While all four are still 0, they are restored to 150×150, 300×300, 768 and 1024×1024, and **Keep large originals as uploaded** is turned on, because v1 always behaved that way. Images uploaded under v1 have no smaller sizes until you regenerate them, for example with `wp media regenerate`.
- **Loading screen.** **Enable Loading Screen** is turned on if the site had loading screen settings in v1; new sites start with it off.
- **Icon font names.** Old names keep working: `fontawesome-6` maps to its free version, every Font Awesome 5 value maps to Font Awesome 6 Free (Font Awesome 5 was removed in 1.8.5), every `*-pro` value maps to the free one, and every UI Icons value maps to Font Awesome 6 Free (UI Icons were removed in 2.0.2).

## Content

- **Saved block markup is unchanged**, so existing posts, templates and patterns keep validating in the editor.
- **The Text block's lists** are edited item by item now. Lists saved by v1, and lists damaged by the v1 importer, are read back from their saved HTML when the post is opened.
- **Imports.** The Data Manager import no longer strips backslashes. Content imported with 1.x may have broken blocks (`u003c` in the text). Text blocks repair themselves; other blocks need a new import from the original export file.
- **Logic Content.** Blocks saved with the condition set to **All** after another value used to be hidden from everyone. They show again.

## Block Migration: old queries and breadcrumbs

Posts Query and Taxonomies blocks saved before 1.7.0 / 2.0.0-alpha.2 (with no Grid Row and Card inside), and Breadcrumbs saved before their wrapper was saved, are drawn by the PHP options renderer `phenix_blocks_options_render()`. It stays in 2.x for these blocks, so they keep working and you don't have to convert them. Converting gives them the current options in the editor:

1. Go to **Design System → Block Migration**. It lists every post, page, pattern, template and template part with old blocks, and how many of each (nothing is changed yet).
2. Templates that still come from the theme's files are skipped unless you tick **Also convert templates that come from the theme's files**: converting one saves a customised copy in the database, as the Site Editor does. Leave them for the theme to update if you can.
3. Click **Convert All**. Each old block is converted the same way the editor converts it when the page is opened, and only that block's markup changes. Every item keeps a revision. The status column says what was converted and what is left.

You can also open each page in the editor and save it. Until then the old blocks keep rendering as before.

## Settings that changed

| v1 | v2 |
|---|---|
| **Phenix Blocks** tab: an on/off switch per block, and the core-blocks panel | Gone. Every Phenix block is always registered; hide blocks under **Preferences → Blocks** in the editor |
| **Admin UI Style** (`pds_admin_style`) | Gone. The plugin's screens always use their own styles |
| **Phenix CDN** (`pds_cdn`) | Gone. Every asset loads from the plugin; only country flag images still come from jsDelivr |
| Image dimensions optimizer (`pds_seo_image_dimensions`) | Gone. WordPress adds image dimensions itself |
| Thumbnail optimizer (always on) | **Image Sizes**: choose the sizes to generate, **Generate all image sizes**, **Keep large originals as uploaded** |
| Loading screen (shown whenever it had settings) | **Enable Loading Screen** switch (`phenix_loading_enable`) |
| Core layout styles removed (always) | **Remove Core Layout Styles** switch (`phenix_remove_layout_support`): stays on for existing sites, off on new sites |
| | **Include pre-releases** (`phenix_update_prerelease`) for the GitHub updater |

The old options are no longer registered, but their stored values are left in the database. Every current option is on [Optimization Settings](/editor/optimization) and in the [options list](/developer/options).

## Removed features

- the **Documentation** admin page
- the login screen restyle
- the **post duplicator** (it broke blocks when copying; existing `_original_post_id` meta is left alone)
- the bundled three.js: the Media Element block's 3D viewer needs a future add-on, and without it the viewer does nothing
- the core-blocks remover
- the bundled text fonts other than Somar Sans and Somar Rounded (Bio Sans, Tarek, Tactic Sans, Dubai, GE SS Two, Palsam Arabic, Ping AR, Bahij TheSansArabic, Ara Hamah, Howdy Party, Space Colony): their licences don't allow the plugin to redistribute them (1.6.0 and older had them). A site that used one shows the system font until the font's CSS and files are put in the theme's `fonts/` folder (see [General Settings](/getting-started/general-settings#design-fonts)) and chosen again, or a Google Font is chosen. New sites default to Somar Sans.

- the Font Awesome Pro icons (1.5.5 and older had them): the plugin ships the Free version, so an icon that only exists in Pro, or in a Pro style such as light or duotone, shows as an empty box. Choose a Free icon, or load your own Pro kit in the theme

The design-system features that are gone are in the [table below](#removed-in-v2).

## Behaviour changes

- **Admin and editor styles.** Phenix CSS (`phenix.css`) loads only on the front end and inside the editor canvas. The plugin's own screens use `pds-phenix-ui.css` and `pds-admin.css`, scoped to `.pds-ui`. If your theme's admin code relied on Phenix classes on WordPress screens, it has to load its own styles. In the block editor's own interface the `phenix` handle is empty: a theme style that depends on it loads, without `phenix.css`. Admin pages built with `phenix_add_admin_page()` under a `phenix-*` slug get the plugin's styles automatically.
- **Page loader.** It is CSS-first: it always fades out after 2.5 s, and never shows in the admin, the editor, feeds, embeds or REST requests.
- **Smooth scrolling** uses the browser's `scroll-behavior`.
- **WooCommerce.** The integration loads only when **Enable WooCommerce** is on and WooCommerce is active.
- **Custom spacing.** Spacing values outside the scale also work in archives, templates and template parts.
- **Data Manager → Remove All Posts** is for administrators only, asks for confirmation, and moves the posts to the trash unless **Delete permanently** is ticked.
- **Custom Code block.** Users without the `unfiltered_html` capability can no longer save new JavaScript in it. JavaScript an administrator saved stays.
- **SVG uploads** are allowed for administrators only, and every file is sanitised.
- **The options REST endpoint** (`/wp-json/pds-blocks/v2/options`):
  - Editors and authors can read it, so the editor's data lists load for them. Only administrators get the Google Fonts key.
  - Writing still needs an administrator, and only the plugin's own options are saved.

## For developers

- **Registration.** Blocks are registered from their built `block.json` (`phenix_blocks_register()` with a block metadata manifest). The v1 per-block registration functions (`px_query_block()`, `px_navigation_block()` …) are gone; the render callbacks (`phenix_query_render()` …) keep their names.
- **Script handles.** Editor scripts use the handles WordPress derives from `block.json` (`phenix-<name>-editor-script`).
- **`phenix_add_api()`** honours `read_prem` for GET requests. Without it, `write_prem` is used for reading as before.
- **Contact Form 7.** Dynamic select names must start with their prefix (`cpt-`, `tax-`, `pds-`), and `tax-{taxonomy}` fields are filled now.
- **New filter:** `phenix_three_utils_url`, for the 3D add-on. See [Hooks](/developer/hooks).
- **Removed functions:** `pds_duplicate_post()`, `pds_add_duplicate_button()`, `pds_login_admin()`, `pds_dash_page()`, `pds_blocks_panel()` and the `px_*_block()` registration functions.

## Old names

Since 2.0.1 every function, class, option, hook, AJAX action and handle of the plugin starts with `phenix_` or `phenix-`. Up to 2.0.0 most of them started with `pds_` or `pds-`, and before 1.9.1 some had no prefix. The **GitHub version** still answers to the old names below, so a theme made for an older version keeps working without a change. The **WordPress.org version** has only the new names: before you use it with an older theme, change the old names in the theme. Your saved settings are copied to the new names in both.

Use the new names in new code.

**Check a theme.** From a copy of the plugin's repository, with PHP on your computer:

```bash
php scripts/scan-old-names.php path/to/wp-content/themes          # with the GitHub version
php scripts/scan-old-names.php path/to/wp-content/themes --wporg  # with the WordPress.org version
```

It only reads the files, and lists every old name with its file, line and new name. **CRASH** means PHP stops with an error when that line runs; **SILENT** means no error, but the feature stops working (an option reads as empty, a style is not loaded); **OLD** means the name still works.

| Old name | New name |
|---|---|
| any `pds_` function | the same name with `phenix_`: `pds_pagination()` is `phenix_pagination()` |
| `pds_phenix_admin_ui()` | `phenix_admin_ui()` |
| `PDS_Optimizer` and the other classes | `Phenix_Optimizer` … |
| `PDS_BLOCKS_VERSION`, `PDS_BLOCKS_URL`, `PDS_BLOCKS_PATH` | `PHENIX_BLOCKS_VERSION`, `PHENIX_BLOCKS_URL`, `PHENIX_BLOCKS_PATH` |
| `pagination()` | `phenix_pagination()` |
| `get_post_views()` | `phenix_get_post_views()`; it only reads the counter and doesn't create an empty one |
| `get_product_price_data()` | `phenix_get_product_price_data()` |
| `get_pds_options_list()` | `phenix_get_options_list()` |
| `create_pds_options()` | `phenix_create_options()` |
| `woo_scripts_optimize()` | `phenix_woo_scripts_optimize()` |
| `PxToREM()` | `phenix_px_to_rem()` |
| `isObjectVal()`, `isBooleanVal()`, `isNormalValue()` | `phenix_is_object_val()`, `phenix_is_boolean_val()`, `phenix_is_normal_value()` |
| `colsRender()` | `phenix_cols_render()` |
| `px_query_render()`, `px_query_render_legacy()` | `phenix_query_render()`, `phenix_query_render_legacy()` |
| `px_navigation_render()`, `px_head_render()` | `phenix_navigation_render()`, `phenix_page_head_render()` |
| `px_theme_part_render()`, `px_logical_block_render()` | `phenix_theme_part_render()`, `phenix_logical_block_render()` |
| `px_users_query_render()`, `px_custom_code_render()` | `phenix_users_query_render()`, `phenix_custom_code_render()` |

- **Options.** A `pds_` option has the same name with `phenix_`. `menu_locations`, `block_patterns`, `users_roles`, `theme_parts`, `countries_list`, `theme_templates`, `templates_meta`, `head_cleaner`, `wpc7_cleaner`, `newsletter_css`, `jquery_remove`, `blocks_optimizer` and `excerpt_length` all got `phenix_` in front of the same name.
- **AJAX actions.** `update_cart` and `pds_update_cart` are `phenix_update_cart`; the other `pds_` actions have the same name with `phenix_`.
- **The options endpoint** (`/pds-blocks/v2/options`) answers with the new names. It still accepts the old ones, so a settings file exported by an older version can be imported.
- **JavaScript.** `PDS_WP_KEY` is `PHENIX_WP_KEY`, and `PdsAdmin` is `PhenixAdmin`.
- **Admin pages.** `?page=pds-admin` is `?page=phenix-admin`, and so on. Old links open the new page in the GitHub version.
- **Theme support.** `add_theme_support('pds-core-layout')` is `phenix-core-layout`; both versions accept both.
- **Handles.** The font styles `pds-primary-font`, `pds-secondary-font`, `pds-style-font` and `pds-icon-font` (`fontawesome` in older versions), and the plugin's admin handles, start with `phenix-`. In the WordPress.org version, a theme style that lists an old handle as a dependency is not loaded until the name is changed.
- **What needs the new name in both versions**, because a stand-in can't cover it:
  - `remove_action()`, `remove_filter()` and `has_filter()` with a function of the plugin: `remove_action('wp_footer', 'phenix_lightbox_template')`;
  - `wp_dequeue_style()` and `wp_dequeue_script()` with a handle of the plugin;
  - `add_submenu_page()` under a page of the plugin;
  - `delete_option()` with an old option name.

These keep their names: the blocks (`phenix/…`), the CSS classes, the pattern names (`pds-blocks/…`), the REST address `pds-blocks/v2`, the abilities (`pds-blocks/…`), the `phenix` and `phenix-utils` handles, `window.Phenix` and its methods (`pds_add_to_cart()`, `pds_quick_view()` …) with the `pds_cart_updated` event, and the `post_views_count` field.

## Going back to 1.x

- **Your content and settings stay usable.** v2 never deletes v1 options.
- **Image sizes.** Versions before 1.7.0 set the core image sizes back to 0. Going back to one of them and then to 2.x again leaves them at 0: set them in Settings → Media.
- **Which version to go back to.** Use the last 1.x release: it has the same blocks and the same option names, so content and settings saved under 2.x open the same way.

## Removed in v2

Design-system features the original docs described that are not in the v2 code.

| Feature | Original post | Status in v2 |
|---|---|---|
| Data Tables | The `datatable()` module was an unfinished stub and was removed (commit `a835c9a2`). Table styles remain: [Tables](/design-system/content/tables). |
| Video Player | No custom player. Videos use the browser's player through [Multimedia](/design-system/components/multimedia) (`data-type="embed"`); the `player` option is ignored. |
| Audio Player | No custom player. Only play/pause buttons remain: a `button[data-audio="file.mp3"]` (or an `.audio-trigger` link with the file in `href`) plays the file in one shared `<audio>` element and swaps `fa-play` / `fa-pause`. |
| Data Generator | Not in the code. |
| Swiper Slider | Sliders use Splide: [Carousel Slider](/design-system/js-components/carousel-slider). A `sets/slider-swiper.js` editor control is still in the source but no block uses it. |
| Popovers | The post had no content and there is no popover code; CSS [tooltips](/design-system/components/tooltip-popovers) remain. |
| `phenix-ui` / `phenix-js` / `phenix-ts` packages | Phenix ships inside this plugin; the npm packages and CDN links are an older release. |

Design-system features that still exist but were documented on their own pages in v1 (Element Remover, Form Repeater, Range Slider, Rating Controller, Offcanvas menu) are covered on [Alerts](/design-system/components/alerts#dismissible-alerts), [JS Utilities](/design-system/javascript/js-utilities) and [Navbars and Menus](/design-system/js-components/navbars-and-menus).
