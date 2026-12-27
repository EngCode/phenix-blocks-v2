# Optimizer and Spacing

## `Phenix_Optimizer` (`inc/pds-optimizer.php`)

`Phenix_Optimizer::init()` runs when the file loads. Each group is a private static method that checks its option and adds its hooks:

| Method | Runs | Option |
|---|---|---|
| `head_optimizer` | front end | `phenix_head_cleaner`: RSD/WLW links, comments feed, emoji, oEmbed discovery, `wp-embed`, duotone SVG |
| `scripts_optimizer` | front end | `phenix_jquery_remove` (skipped while WooCommerce is active): jQuery and jQuery Migrate. `phenix_wpc7_cleaner`: the CF7 script |
| `styles_optimizer` | front end | `phenix_newsletter_css`, `phenix_wpc7_cleaner`; `phenix_output_cleaner` dequeues `wp-reset-editor-styles` |
| `comments_optimizer` | front end | `phenix_output_cleaner`: the Recent Comments widget CSS |
| `adminbar_optimizer` | front end | `phenix_remove_adminbar_spacing`: the admin-bar bump CSS |
| `cf7_optimizer` | front end | `phenix_wpc7_cleaner`, and only when `WPCF7_VERSION` is defined (checked on `plugins_loaded`): unwraps fields, no autop, no enum validation for selects/checkboxes |
| `navigation_optimizer` | front end | `phenix_remove_menu_ids`: strips `id` attributes from menus and menu items |
| `gutenberg_optimizer` | front end (hooked on `wp_enqueue_scripts`) | `phenix_blocks_optimizer`: core block library and block styles |
| `layout_optimizer` | everywhere | `phenix_remove_layout_support` (off on new sites; on where it was never stored and the site ran Phenix before): removes the core layout and elements `render_block` filters on `after_setup_theme`, unless the theme declares `add_theme_support('phenix-core-layout')` (Phenix Starter does) |
| `full_width_sections` | front end (hooked on `wp_enqueue_scripts`) | `phenix_full_width_sections` (stored `on` for new sites only): a small rule after `phenix-utils` that keeps a Container placed directly in a constrained layout full width. Not in themes with `disable-layout-styles` or `phenix-core-layout` |
| `image_metadata_optimizer` | everywhere | `phenix_image_metadata`: on upload, cleans the image title and copies it to alt, caption and description |
| `thumbnail_optimizer` | everywhere | `phenix_image_sizes`, `phenix_enable_thumbnails_sizes`, `phenix_keep_original_images`, and the v1 size repair (below) |
| `cdn_optimizer` | everywhere | `crossorigin` / `referrerpolicy` on assets from `cdn.`, `fonts.` and Cloudflare URLs: always on the plugin's own handles (`pds-`), on the others with `phenix_output_cleaner` |
| `image_alt_optimizer` | everywhere | `phenix_missing_image_alt`: images in `the_content` without `alt` get the post title |
| `archive_optimizer` | everywhere | `phenix_output_cleaner`: `get_the_archive_title_prefix` returns `''` on category, tag, taxonomy and post type archives |
| `excerpt_optimizer` | everywhere | `phenix_output_cleaner`: `phenix_excerpt_length` (default 175); no `wpautop` on excerpts; `...` as the "more" text |
| `svg_optimizer` | everywhere | **always**: SVG uploads through `Phenix_SVG_Sanitizer` (see [Security](Security)) |

**A new site changes nothing of WordPress, the theme or other plugins** until the owner turns a switch on; a site that ran Phenix before keeps what it had (2.0.1). `Phenix_Optimizer::is_on()` reads the switches: a stored value wins, and a switch that was never stored is on only when `phenix_site_ran_before()` is true. An unchecked switch saves `''`. The old values for existing sites are in `assets/json/pds-defaults-existing.json` (see [Admin and Data](Admin-and-Data)). The plugin's own blocks take archive titles without the prefix from `Phenix_Optimizer::archive_title()`, whatever the switch says. A new clean-up needs a switch that is off for new sites. Give a new switch a new option name: options that were registered but missing from the form were saved as `''` on every save, so an old name would start out off (this is why `adminbar_css`, `comments_css` and `phenix_seo_image_alt` were dropped rather than reused). The user-facing description is on the docs site: **Editor & admin → Optimization Settings**.

### Image sizes

- **`allowed_image_sizes()`** returns the sizes to generate. That is the saved `phenix_image_sizes` list. Until the list is saved, it is `medium`, `large` and the theme and plugin sizes, without core's `1536x1536` and `2048x2048`.
- **`filter_image_sizes()`** limits `intermediate_image_sizes_advanced` to that list, unless **Generate all image sizes** is on, which it is for new sites.
- **`phenix_keep_original_images`** turns `big_image_size_threshold` off.
- **Core sizes of old sites.** 1.x before 1.7.0 set the four core sizes to 0. `phenix_options_migrate()` (`inc/pds-options.php`) restores them (150, 300, 768, 1024) and adds `phenix_keep_original_images = on`, once, when a site updates from 1.9.0 or older with all four at 0.

## `Phenix_Spacing_Collector` (`inc/pds-spacing-collector.php`)

The renderers write a class for any spacing or position value, such as `pdt-md-17`, `mt--20` or `pos-top--12`. The Sass only has the scales (0–100 in steps of 5 for padding and margin, 0–50 in steps of 5 for positions). The collector fills the gap at render time:

1. **`collect()`** runs on `render_block` for every `phenix/*` block. It walks the attribute groups and finds keys that match `^(pdt|pdb|pds|pde|mt|mb|ms|me|pos-top|pos-bottom|pos-start|pos-end)(-(sm|md|lg|xl))?$` with a numeric value off the scale. It skips negative padding.
2. **`add($property, $direction, $value, $breakpoint)`** stores one rule per class (`$property` is `padding`, `margin` or `position`). The class name is built exactly as the renderers build it: `pd`/`m` plus the side letter, or `pos-` plus the side, then `-<breakpoint>`, then `-<value>`.
3. **`output()`** adds the rules that haven't been printed yet as inline CSS of the `phenix-custom-spacing` style handle, which loads after `phenix-utils`. It runs on `wp_enqueue_scripts` (priority 9999) and again on `wp_footer` (priority 5, handle `phenix-custom-spacing-late`), which catches blocks rendered after the head, such as template parts. Values are converted to rem, sides use logical properties (`padding-inline-start`, `inset-inline-start` …), and breakpoint rules go in `min-width` media queries.

**In the editor**, `OptionsRenderer` (`src/blocks/pds-helpers.js`) passes each block's classes to `PhenixBlocks.customSpacing()`, which builds the same rules and writes them into `<style id="phenix-custom-spacing-editor">` in the canvas iframe (`iframe[name="editor-canvas"]`, or the page when there is no iframe). Keep its class pattern, scales and breakpoints in step with the collector.

Keep the breakpoint widths in `$breakpoints` (500, 768, 1200 and 1400px) the same as `src/sass/assets/mixin/_breakpoints.scss`.

Limits:
- **Front end only.** `output()` doesn't run in the admin; the editor uses `PhenixBlocks.customSpacing()` instead.
- **Gaps aren't collected.** The gap controls step by 10 up to 70, and every step has a `gp*` class.
- **Order.** The collector's rules print after `phenix-utils.css` with the same specificity, so a custom base value (`pdt-12`) alone would win over a scale value at a breakpoint on the same element (`pdt-md-20`). So when a side of a block (padding-top, margin-start …) has any custom value, `extract_spacing()` adds every breakpoint class of that side, scale ones too, and `output()` prints them again with each new rule (`$companions`), so the base and breakpoint rules keep their order in each sheet. `customSpacing()` does the same in the editor (PB-256).
- **`walk_blocks()`** walks parsed blocks without rendering, for tools and tests.

## Page loader

The page loader code is in `inc/pds-assets.php`, and its markup in `inc/loading.php`.

- **`phenix_loader_enabled()`**: `phenix_loading_enable === 'on'`, and not the admin, AJAX, JSON/REST, a feed, an embed, the Customizer preview or the editor (`phenix_is_editor_context()`).
- **Sites from 1.9.0 or older.** `phenix_options_migrate()` sets `phenix_loading_enable` to `on`, once, if the site has `phenix_loading` settings and never saved the switch: v1 printed the loader everywhere.
- **`phenix_loader_template()`** (`wp_body_open`): prints the theme's `template-parts/loading.php` when **Custom Loading** is on, or `inc/loading.php` otherwise. `phenix_loader_failsafe()` enqueues its CSS and script.
- **`phenix_loader_failsafe()`** (`wp_enqueue_scripts`): inline CSS and a small script on the `phenix-loader` handles, both in the head, once per page:
  - The CSS fades the overlay out after 2.5s even without JavaScript.
  - The script adds `pds-loaded` to `<html>` on `DOMContentLoaded` and `pageshow`.
  - Reduced motion turns the animation off.
- **`phenix_body_class()`** adds `phenix-loader` while the loader is on.
