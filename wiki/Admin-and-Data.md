# Admin and Data

## Admin menu

`phenix_admin_menu()` (`admin/pds-admin.php`, on `admin_menu` priority 99) adds three screens:
- **Design System** (`?page=phenix-admin`, `admin/main.php`): the Design Fonts and Loading Screen tabs (`panels/fonts-settings.php`, `panels/loading.php`), settings group `phenix-admin`.
- **Design System → Data Manager** (`?page=phenix-data-collection`, `admin/data-collection.php`).
- **Design System → Optimization** (`?page=phenix-optimization`, `admin/optimization.php`): the Optimization and Image Sizes tabs (`panels/optimization.php`, `panels/image-sizes.php`), settings group `phenix-optimization`.

All need `manage_options`. Each settings page posts to `options.php` with its own group. `options.php` sets every option of the posted group that is missing from the form to empty (an unchecked switch), so an option must be in the group of the page that shows it: a page never touches another page's options. The same function also changes the core admin menu:
- **Comments** moves under **Users**.
- **Core Updates** moves under **Settings**.
- A WooCommerce submenu item is removed.

The screens are printed with `phenix_print_admin_page()` (`phenix_add_admin_page()` returns the same page as a string). Each tab's content is a panel file in `admin/panels/`. A page whose slug starts with `phenix-` (`phenix_is_plugin_page()`) gets the plugin's admin UI: `pds-phenix-ui.css`, `pds-admin.css`, `phenix.js` and `admin/scripts.js`. The Data Manager also gets `admin/data-collection.js`.

Data Manager lists (PB-542): each panel prints its head with `phenix_data_panel_head()` (title, search, import, export, Add) and an empty list with `phenix_data_panel_list()` (`admin/data-collection.php`). `data-collection.js` loads the options once into `LISTS`, draws rows (`item_row()`, the per-list columns and quick options in `ROWS`), and handles every row action with one delegated listener. Text from the options is escaped (`esc()`) before it goes into the markup. A save changes one list with `save_items()`, posts the options back and reloads the page, since registrations change on the next request. The full form locks the key (`.pds-dm-key`) when it edits an item.

## Options

`phenix_get_options_list()` is the master list. Each entry is `array(name, settings group, api, type)`:

```php
array('phenix_icon_font', 'phenix-admin', true, 'string'),   // name, register_setting() group, readable/writable through /options, saved type
```

- **Registration.** `phenix_create_options()` calls `register_setting()` for every entry, with its type and `phenix_sanitize_setting()` as the callback, on `admin_init`, but only on `options.php`, where the plugin's settings forms post. Other admin screens skip it; `get_option()` and the `/options` endpoint don't need it. An option missing from the list can't be saved by a form.
- **Defaults.** The defaults live in `assets/json/pds-defaults.json`, read from the plugin folder. `phenix_blocks_default_values()` adds them with `add_option()`, which never overwrites a stored value. It runs once per plugin version: the stored version is in `phenix_defaults_version`, and activation forces a run. It also adds the `phenix_loading` defaults, builds the countries list and rescans the theme parts.
- **Defaults only existing sites keep.** Since 1.9.2 new sites start with empty `phenix_types`, `phenix_block_patterns`, `phenix_theme_parts` and `phenix_templates_meta`. On the first load of a new version, `phenix_options_keep_defaults()` (`inc/pds-options.php`) stores the old values, from `assets/json/pds-defaults-existing.json`, on a site that ran Phenix before and never stored them. `phenix_jquery_remove`, `phenix_blocks_optimizer`, `phenix_remove_layout_support` (on for existing sites, off for new ones) and `phenix_full_width_sections` (the opposite) work the same way since 2.0.0, and the other optimizer switches and `phenix_enable_thumbnails_sizes` since 2.0.1. Activation adds the defaults again on the same version, so `phenix_blocks_default_values(true)` calls it first. To change a default for new sites only, put the old value in that file, and keep the option before `phenix_types` in `pds-defaults.json` (the comment in the function says why).
- **Names.** Every option starts with `phenix_`. Up to 2.0.0 they started with `pds_`, and thirteen had no prefix up to 1.9.0; `phenix_option_renames()` in `inc/pds-options.php` lists both. `phenix_options_migrate()` copies the values to the new names once per site, when the plugin loads and before anything reads an option (flag `phenix_options_moved`), and only on a site that already ran Phenix, because the oldest names are generic.
  - The `pds_` value wins over the one without a prefix, and a site with the flag `pds_options_prefixed` (1.9.1 to 2.0.0) copies only `pds_` names. A value already saved under the new name is never overwritten.
  - `phenix_site_ran_before()` looks for both `phenix_` and `pds_` names, so a 2.0.0 site counts as an existing one.
  - Several requests can run it at the same time on the first load after an update. It clears the `notoptions` and `alloptions` caches before and after, and `phenix_blocks_default_values()` clears `notoptions` before it adds the defaults: `add_option()` overwrites a stored value when the request remembers the option as missing.
  - The old rows stay, not autoloaded. For a 1.9.0 or older site the same run brings the page loader switch and the core image sizes up to date.
  - Keep it: without it, a site updated from an old version loses all its settings.
  - In the GitHub package `inc/pds-legacy.php` answers `get_option()` and `update_option()` of an old name with the new option. It also keeps the old functions (`inc/pds-legacy-functions.php`), classes, constants, hooks, AJAX actions, handles, admin page links and JavaScript globals. The WordPress.org package has neither file. `php scripts/scan-old-names.php <theme folder>` lists where a theme still uses an old name (`--wporg`: what breaks without the files).
  - The `/options` endpoint answers with the new names and accepts the old ones, for older exports.
- **Cleaning.** `phenix_sanitize_option_value($option, $value)` cleans every value before it is saved, from the settings forms (through `phenix_sanitize_setting()`, the `sanitize_callback`, which takes the option name from the filter it runs on) and from the `/options` endpoint. `phenix_clean_value()` is the general rule (text without tags, numbers and switches keep their type); on/off switches (`phenix_switch_options()`), fonts, the loading screen, the excerpt length, the API key and the old patterns have their own. A new option that may hold HTML needs its own case there.
- **Missing values.** A plugin option that was never stored reads its bundled default through the `default_option_{name}` filter (`phenix_default_option_fallback()`). The JSON is parsed only when that happens.
- **Resetting an option.** Set `phenix_reset` to an option name through the REST endpoint.

**Demo Content** (`inc/pds-demo.php`): links in the Import/Export panel go to `admin-post.php?action=phenix_demo_content&do=install|remove` with the `phenix_demo_content` nonce; `phenix_demo_request()` checks `manage_options` and `import`. `phenix_demo_install()` adds a `services` entry to `phenix_types` (has_archive off, so the Services page keeps `/services/`), posts made by `phenix_demo_post()` with covers copied from `assets/img/patterns/` into the uploads folder by `phenix_demo_cover()`, and pages from the patterns (`phenix_demo_pattern_content()` expands `core/pattern` references; the Services page is the hidden `pds-blocks/demo-services`). Every item gets the `_phenix_demo` meta, and the option `phenix_demo_content` keeps the IDs, whether the type was added, and the old front page settings. It deletes `rewrite_rules`, so the Services addresses work on the next request. `phenix_demo_remove()` trashes only items that still carry `_phenix_demo`, deletes the demo attachments and restores the settings. `phenix_apply_reset()` restores that option's bundled default and sets `phenix_reset` back to `off`.
- **Theme parts.** `phenix_update_theme_parts()` rescans the active theme's `template-parts/` into the `phenix_theme_parts` option:
  - at most every 5 minutes on admin screens;
  - on theme switch;
  - on a version change.

  It only runs when the theme declares `phenix_support()`.

**Adding an option:**
1. Add it to `phenix_get_options_list()`.
2. Add a control to the panel in `admin/panels/`; `phenix_toggle_controls()` gives a switch.
3. Add the default to `pds-defaults.json`.
4. Read it with `get_option('name')` and a strict comparison (`=== 'on'`).
5. Run `npm run docs:ref`: the options page is generated, and `docs:check` fails until it is current.

Switches save `'on'`; unchecked saves nothing, so test `=== 'on'`.

## The options REST endpoint

`/wp-json/pds-blocks/v2/options`, registered with `phenix_add_api()` in `admin/pds-admin.php`:

| Method | Permission | Does |
|---|---|---|
| GET | `edit_posts` | Returns every option with `api = true`. `phenix_gfonts_api_key` is left out for users without `manage_options` |
| POST / PUT / PATCH | `manage_options` and a valid `X-WP-Nonce` | Saves the parameters whose names are API options; other names are skipped and returned in `skipped` |

The editor reads it to fill selects (theme parts, template options, menu locations, patterns, countries, the icon font). The Data Manager reads it, changes one list, and posts it back.

## Data Manager data

Each Data Manager list is a single option holding an array of objects. They are all autoloaded except `phenix_block_patterns`. That option is the old Block Patterns list: the screen was removed in PB-315, and `phenix_migrate_patterns()` (`admin/modules/patterns-migration.php`) copies its entries into not-synced editor patterns once (on `admin_init` for an administrator with `unfiltered_html`, on a multisite a super admin; and again when the option changes, for example an import; WordPress filters the markup of anyone else), keeps a name → `wp_block` ID map in `phenix_patterns_map`, and rewrites `phenix_types` templates `phenix/{name}` to `wp_block:{id}`. `phenix_register_patterns()` keeps `phenix/{name}` registered from the copies (hidden from the inserter) on admin, REST and front-end requests that render it. The option itself stays until the copies are confirmed.

| Option | Item shape (main keys) | Registered by |
|---|---|---|
| `phenix_types` | `enable`, `name`, `label`, `label-singular`, `singular`, `rewrite`, `template` (a pattern slug), `menu_icon`, `menu_position`, `taxonomies`, `hierarchical`, `disable-editor` | `phenix_cpt_create()` for enabled items. A `post` item with `"name": "post"` replaces the core Posts menu |
| `phenix_taxonomies` | `enable`, `name`, `label`, `label-singular`, `singular`, `post_types`, `hierarchical` | `phenix_tax_create()` |
| `phenix_menu_locations` | `title`, `name` | `register_nav_menu()`. The old `{ name: title }` shape is converted on load |
| `phenix_templates_meta` | Theme Part and Card options: the theme's `template-parts/**/*.json` (`name`, `options`, `features`, read by `phenix_templates_meta_files()`) plus `phenix_parts_meta`, stored as `{name: {features, options}}` | `phenix_templates_meta_register()` (admin/pds-default.php): with the theme parts scan and when `phenix_parts_meta` changes |
| `phenix_parts_meta` | Options added in Data Manager → Theme Parts (`admin/parts-options.js`): `{name: {options: {key: {type: text/number/select/switch, value, label, choices}}}}`; keys the theme declares are skipped (`phenix_parts_meta_clean()`) | merged after the JSON options into `phenix_templates_meta`; the Theme Part sidebar (`px-controls/sets/template-meta.js`) shows text, number, select and switch |
| `phenix_metabox` | `name`, `label`, `datatype` (post types or taxonomies), `post_types` / `taxonomies`, `position`, `fields`. Each field has `name`, `label` and `type` (text-like inputs, `textarea`, `select`, `multi-select`, `option-checkbox`, `option-radio`, `option-switch`, `media-file`, `repeater` with `sub_fields`), plus `options` for choice fields (rows of `value`/`label`, an older `value => label` array, or `post_type:a,b`). Builder settings (PB-545): `help`, `placeholder`, `default`, `required`, `width` (`half`, `third`) per field, `enable` per group (missing counts as on). Repeater `sub_fields` take the same field settings, nested repeaters included; rows are rendered by `phenix_metabox_field_html()` / `phenix_metabox_repeater_html()` (a `<template>` row whose `__rowN__` token `admin/fields.js` replaces with the row number) and saved through `phenix_metabox_save_field()` / `phenix_metabox_clean_rows()`. Each field is also registered in REST on `init` (priority 99) by `phenix_metabox_rest_register()`: schema from `phenix_metabox_rest_schema()`, sanitising by `phenix_metabox_rest_clean()`, `auth_callback` on `edit_post` / `edit_term`; `_` keys skipped; `custom-fields` support added to the group's post types (PB-546). The builder is `admin/field-builder.js` (`window.PdsFieldBuilder.load()` / `.read()`, called by `data-collection.js`) | `phenix_metabox_create()`: meta boxes on post screens and fields on term screens, saved as post/term meta |
| `phenix_block_patterns` | `title`, `name`, `category`, `width`, `content` | No screen since PB-315; copied to editor patterns by `phenix_migrate_patterns()` (see above) |
| `phenix_users_roles` | a copy of `$wp_roles->roles` | `phenix_users_roles_register()` on `init` |
| `phenix_countries_list` | keyed by lower-case code: `name`, `code`, `dial_code`, `capital`, `flag`, `flag_1x1` | `phenix_countries_register()`, with the default options |
| `phenix_theme_parts` | the `template-parts/` tree | `phenix_update_theme_parts()` |
| `phenix_templates_meta` | per template part: the `features` and `options` that part declares | read by the Query, Taxonomies, Users Query and Theme Part blocks to build their **Template Options** panel |

The meta-box save handler checks `edit_post` and a nonce per box. Labels of Data Manager post types and taxonomies are registered with Polylang (`pll_register_string`) when it is active.

The singular label is saved as `label-singular` by the Data Manager form; older items (and the `post` type bundled up to 1.9.1) use `label_singular`. Read it with `phenix_data_label_singular($item)`, which accepts both. It is the type's or taxonomy's `singular_name` (the `singular` slug when it is empty) and is registered with Polylang.

## Import, export and Remove All Posts

`inc/import-export.php`, called from `admin/data-collection.js` through `admin-ajax.php` with the REST nonce (`_ajax_nonce`):

| Action | Capability | Does |
|---|---|---|
| `phenix_posts_exporter` | `export` | Exports the posts of a type, with chosen meta, as JSON |
| `phenix_import_posts` | `import` | Creates posts from that JSON. The title, content and meta are passed through `wp_slash()`, so backslashes survive (PB-211). Custom fields are cleaned for every user, see [Security](Security) |
| `phenix_posts_remover` | `manage_options` | Trashes (or, with **Delete permanently**, deletes) every post of a type. The post type is validated first |

The options themselves are exported and imported as JSON in the browser (`pds-options.json`), through the REST endpoint.

## Public PHP helpers

The helpers in `admin/modules/` are the same ones the Data Manager uses. Theme developers call them directly: `phenix_cpt_create()`, `phenix_tax_create()`, `phenix_metabox_create()`, `phenix_add_pattern()`, `phenix_add_api()`, `phenix_add_admin_page()`, `phenix_toggle_controls()`. Their arguments are documented on the docs site under **Developer**.

## Abilities for agents (PB-557)

`inc/pds-abilities.php` registers 18 abilities on `wp_abilities_api_init` (the category `phenix-blocks` on `wp_abilities_api_categories_init`). The hooks never fire before WordPress 6.9, so 1.x sites on 6.8 get nothing and need no fallback. Each ability is a plain function; `phenix_abilities_register()` maps names to label, description, callback, permission and the read-only, destructive and idempotent flags, and `phenix_abilities_schemas()` holds the input schemas. `meta.public`, `meta.show_in_rest` and `meta.mcp.public` follow the `phenix_abilities_public` filter (default true).

- **Markup check** (`phenix_abilities_check_markup()`): walks the block comments with one regex and a stack (closers in order, nothing left open), decodes the attribute JSON, refuses unregistered `phenix/*` blocks (other namespaces only warn), and validates Phenix attributes with `rest_validate_value_from_schema()` against `assets/json/block-schemas.json`. WordPress's validator does not follow `$ref`, so `phenix_abilities_block_schema()` replaces each `#/definitions/…` link with its definition once per request. It cannot run `save()`: the editor-side check stays in `npm run blocks:validate` and the skill's `check.mjs`.
- **Create Content**: patterns are expanded with `phenix_demo_pattern_content()` (nested `core/pattern` references included), the markup is checked, then `wp_insert_post(wp_slash(…))`. Core's kses filters still apply for users without `unfiltered_html`. A `wp_block` gets `wp_pattern_sync_status = unsynced` unless `synced` is true.
- **Data Manager writes** add an item to `phenix_types`, `phenix_taxonomies` or `phenix_metabox` with the keys the Data Manager form saves (`label-singular`, `enable`, …), after `phenix_abilities_add_item()` refuses a name already in the option or registered. The existing `update_option_*` hooks flag the rewrite flush; registration happens on the next request.
- **Edit Content** shares `phenix_abilities_build_content()` (patterns, markup, check) with Create Content. `phenix_abilities_check_extras()` checks the `template` against `phenix_abilities_post_templates()` (classic page templates and the block theme's custom templates for that post type) and each `fields` key against `get_registered_meta_keys()` (registered with `show_in_rest`, not protected; it also checks the `parent` and `featured_image` ids: the Data Manager registers its fields this way in `phenix_metabox_rest_register()`), before anything is saved. `update_post_meta()` then runs each field's sanitize callback. `trash-content` is marked destructive, so the Abilities REST API runs it only with `DELETE`.
- **Site settings** (`phenix_abilities_update_site()`): checks the page and image ids first, then writes `blogname`, `blogdescription`, `show_on_front` / `page_on_front`, `page_for_posts`, the permalink structure through `$wp_rewrite->set_permalink_structure()` and `flush_rewrite_rules(false)`, `custom_logo` (theme mod) with `site_logo`, and `site_icon`. `get-site` also scans the template parts for `phenix/navigation` blocks and reports their `menu_id`: the block's classic menu render passes it as both `theme_location` and `menu`.
- **Menus** (`phenix_abilities_set_menu()`): finds the menu by name or creates it, deletes its items, adds the new ones with `wp_update_nav_menu_item()` (a `parent` is the position of an earlier item), and sets `nav_menu_locations`. Not marked destructive: it only replaces that menu's items.
- **Templates**: `get_block_templates()` / `get_block_template()` for the active block theme. `update-template` writes a `wp_template` or `wp_template_part` post (the Site Editor's customization) with the `wp_theme` term and, for a part, the `wp_template_part_area` term; the Site Editor's reset removes it.
- **Media**: base64 `data` goes to a `wp_tempnam()` file (refused above `wp_max_upload_size()`), a URL through `download_url()` (which uses `wp_safe_remote_get()`); then `wp_get_image_mime()` on the file (JPEG, PNG, GIF, WebP, AVIF), then `media_handle_sideload()`; the temporary file is deleted on every failure.
- **Design tokens** read `wp_get_global_settings()`: the theme and custom origins (the theme origin includes the Phenix defaults from `inc/pds-theme-json.php`), the WordPress defaults only without a theme origin. Breakpoints come from `src/sass/assets/mixin/_breakpoints.scss`; change both together.

Checked with Playground (`npm run test:server`) through `/wp-json/wp-abilities/v1/abilities/pds-blocks/<name>/run`: read-only abilities run with GET (`input[name]=…`), destructive ones (`trash-content`) with DELETE and the input in the query string, the others with POST. `check-markup` is not marked read-only so long markup can go in a POST body.

## Data Manager in the Site Editor (PB-547)

`phenix_data_manager_editor_assets()` (inc/pds-assets.php) enqueues `assets/js/editor/data-manager.js` on `enqueue_block_editor_assets` when the screen is `site-editor` and the user has `manage_options`. Source: `src/editor/data-manager/index.js`, built by `npm run blocks:build` (webpack.config.js adds every `src/editor/*/index.js` as `assets/js/editor/<name>.js`). It registers a `PluginSidebar` whose buttons open a full-screen `Modal` with an iframe of `admin.php?page=phenix-data-collection&phenix-embed=1#<tab>`. `phenix_data_manager_embed()` hides the admin chrome on that URL and prints a small script that posts `{source: 'phenix-data-manager', type: 'saved' | 'escape'}` to the parent. The Site Editor runs with Document-Isolation-Policy, so the parent cannot reach into the frame directly. The parent accepts only messages from its own origin and frame.

