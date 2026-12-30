# Security

Who can do what, and the rules the code has to follow. When you add an endpoint, a form or a render callback, check it against this page.

## The trust boundary: block attributes

Block attributes are saved in post content, and **Contributors and Authors can write post content**. They don't have `unfiltered_html`.

- **What WordPress does.** It runs `wp_kses` over attribute strings for those users. That strips tags and unsafe attributes *inside* the value, but it doesn't stop a value from breaking out of an HTML attribute (`x" onmouseover="…`).
- **The rule.** Every value that comes from an attribute must be escaped where it is printed:
  - `esc_attr()` inside attributes;
  - `esc_url()` for links;
  - `esc_html()` for text.
- **Tag names and file paths.** A tag name from an attribute must be checked against a short whitelist. A file path must be filtered, like `phenix_blocks_template_slug()` does.
- **`phenix_blocks_options_render()`** returns escaped values (see [Renderer](Renderer)).
- **Static blocks** are safe by construction: React escapes attribute values in `save()`, and WordPress filters the saved HTML for users without `unfiltered_html`.

Fixed in 2.0.0-alpha.2 / 1.5.13 (PB-232): Query, Taxonomies, Users Query, Navigation and Page Head printed attribute values unescaped, and the template-part slugs allowed `../`.

### Custom Code block

GitHub package only: the WordPress.org package is built without this block.

| Type | Output | Who can add it |
|---|---|---|
| HTML | the code as saved; WordPress's kses filtering applies to users without `unfiltered_html` | everyone who can edit the post |
| CSS | `<style>` with `wp_strip_all_tags()` | everyone who can edit the post (CSS can still restyle or hide parts of the page) |
| JavaScript | an inline `<script>` | users with `unfiltered_html`. `phenix_custom_code_save_guard()` (`wp_insert_post_data`) removes new or changed JavaScript saved by anyone else, and keeps code an administrator saved earlier |
| Shortcode | `do_shortcode()` | everyone who can edit the post |

## Endpoints and forms

| Entry point | Capability | Nonce |
|---|---|---|
| `GET /wp-json/pds-blocks/v2/options` | `edit_posts` (the Google Fonts key needs `manage_options`) | the REST cookie nonce |
| `POST/PUT/PATCH /wp-json/pds-blocks/v2/options` | `manage_options`; only the API options in `phenix_get_options_list()` are saved, cleaned by `phenix_sanitize_option_value()` | `X-WP-Nonce` checked in `write_prem` |
| Settings forms (`options.php`) | `manage_options` (the menu pages) | `settings_fields()` |
| AJAX `phenix_get_product` (quick view) | public: published, visible products without a password only | none: it reads public data |
| AJAX `phenix_import_posts` | `import`, and the post type's `create_posts` and `publish_posts` for each post; custom fields need `edit_post_meta` on the field (protected ones `manage_options`); content is filtered without `unfiltered_html`, custom fields for everyone; serialized objects are never rebuilt | `_ajax_nonce` (`wp_rest`) |
| AJAX `phenix_posts_exporter` | `export` | the same |
| AJAX `phenix_posts_remover` | `manage_options`; post type validated; trash unless permanent | the same |
| `admin_post_phenix_check_updates` | `update_plugins` | `phenix_check_updates` |
| Meta box save (`save_post`) | `edit_post` | one nonce per box |
| Abilities `pds-blocks/list-blocks`, `list-patterns`, `list-data`, `list-content`, `get-design-tokens`, `get-site`, `check-markup` (`/wp-json/wp-abilities/v1/…`, MCP) | `edit_posts` (one post in `list-content`: `edit_post` on it) | the REST API's own check: cookie nonce or application password |
| Ability `pds-blocks/create-content` | the post type's `create_posts`; `publish_posts` for `publish` and `private`; `read_post` on the parent and the featured image. Never `attachment`, template, global styles or font types (`phenix_abilities_content_type()`) | the same |
| Abilities `pds-blocks/create-post-type`, `create-taxonomy`, `create-field-group`, `update-site-settings` | `manage_options` | the same |
| Ability `pds-blocks/update-content` | `edit_post` on the post; `publish_posts` for `publish` and `private`; field values only for meta registered with `show_in_rest` that the user may edit (`edit_post_meta`; their sanitize callback runs) | the same |
| Ability `pds-blocks/trash-content` | `delete_post` on the post; trash only | the same (REST `DELETE`) |
| Abilities `pds-blocks/set-menu`, `list-templates`, `update-template` | `edit_theme_options` | the same |
| Ability `pds-blocks/upload-media` | `upload_files`, and `edit_post` on `post_id` (checked in the permission callback and again before the download); a URL goes through `download_url()`, which uses `wp_safe_remote_get()` (no local or private addresses); both are limited to the upload size; the type is read from the file, images only | the same |

`phenix_add_api()` takes `read_prem` for GET and `write_prem` for writes; with neither, the route is for administrators. A write permission should check both a capability and the REST nonce, as the `/options` endpoint does.

**What ends up in `PHENIX_WP_KEY`:**
- The REST root and a `wp_rest` nonce go only to administrators and users who can `edit_others_posts`.
- Everyone gets the site URL and the asset paths. They are public anyway.

## Uploads

- **SVG** (`inc/pds-svg-sanitizer.php`, `Phenix_SVG_Sanitizer`):
  - The MIME type is added only for users with `manage_options` or `unfiltered_upload`.
  - Every SVG is parsed with DOMDocument and rebuilt from an element whitelist. Scripts, event handlers, `foreignObject`, and `javascript:`/`data:` links are removed. A file with a DOCTYPE or ENTITY is rejected, and so is `.svgz`.
  - Files uploaded before this was added are not re-checked.
- **glTF / GLB** (3D models) are allowed for everyone who can upload. They are JSON and binary data, not executable.

## Output escaping elsewhere

- **Escape where it is printed.** Print each value with its escaping function in place; don't build markup in a string and echo it. Rendered inner blocks join the string a render callback returns. A function that must return markup wraps the printing one in an output buffer (`phenix_metabox_field_html()` and `phenix_metabox_field_print()`). The only `EscapeOutput` ignore left is the Custom Code block's.
- **Data in scripts.** `wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP)`, never with a `JSON_UNESCAPED` flag.
- **Admin panels.** They use `esc_html__()`, `esc_attr()` and `esc_url()`. The loading-screen Custom HTML is printed with `wp_kses_post()`.
- **Saved values in CSS.** A saved value printed in a style attribute or a style tag goes through `phenix_css_value()` (one color, gradient, length or `var()`; no second declaration, `url()`, quotes or comments), or `phenix_css_font_name()` for a font name, on save and again on output. `esc_attr()` alone does not stop a second declaration. In use: the loading screen, custom fonts, and the Navigation block (its color classes keep only the characters of a class). The spacing collector prints integers only.
- **The page loader's** values are escaped in `inc/loading.php`.
- **Front-end JavaScript.** Some components build HTML from `data-*` attributes with template strings. Those attributes come from saved block markup, which WordPress already filtered for users without `unfiltered_html`. Keep it that way: don't read user input such as the URL or `location.hash` into `innerHTML`.

## Other rules

- **Inputs.** Sanitise every `$_GET` and `$_POST` value: `sanitize_text_field()`, `sanitize_key()`, `absint()`, `wp_unslash()` …
- **Posts Query and the URL.** `?post_type=` and taxonomy parameters reach a query only through `phenix_query_url_post_type()` and `phenix_query_url_taxonomies()` (`src/blocks/query/index.php`), which keep public types and taxonomies. Don't read them from `$_GET` elsewhere.
- **Queries built from block attributes.** Contributors write the attributes, and the `block-renderer` REST route renders them without a saved post. Never pass an attribute on as it is: `phenix_posts_query_clean()`, `phenix_taxonomies_clean()` and `phenix_users_query_args()` build the arguments from a fixed list. A new query option is added there. Post types and taxonomies go through `phenix_query_type_allowed()` and `phenix_query_taxonomy_allowed()` (`src/blocks/blocks.php`), and the statuses always come from `phenix_query_statuses()`.
- **Custom field values** go through `phenix_metabox_clean_value()`, unslashed first and slashed again for `update_metadata()`.
- **Imported JSON** is cleaned by `phenix_import_clean_posts()` right after it is decoded: only the expected keys are kept. Each custom field goes through `phenix_import_clean_value()` for every user, also with `unfiltered_html`: lists and JSON strings value by value, markup with `wp_kses_post()`, web addresses with `sanitize_url()`, other text with `sanitize_textarea_field()` (percent codes, `<` as a sign and the spaces at the ends are kept). `post_content` follows WordPress core: filtered only without `unfiltered_html`.
- **Answers of other servers.** Check the response code, and keep only what you expect before `set_transient()`: `phenix_google_fonts_live()` (font names), `Phenix_Updater::pickRelease()` (a version number, and a file of this repository's releases). Clean the cached copy as it is read.
- **Database.** Use WordPress APIs, and `$wpdb->prepare()` if SQL is unavoidable.
- **Writing posts and meta.** Pass content through `wp_slash()` before `wp_insert_post()` and `update_post_meta()`, or backslashes are lost (PB-211).
- **No external calls with user data.** The updater sends only a generic User-Agent.
- **Removing a security measure** (a nonce, a capability check, escaping) is a maintainer decision.

The Google Fonts API key that was hard-coded in the plugin was removed in PB-201; a site now uses its own key. PB-232 and PB-233 came from reading the code for these pages; a full security audit has not been done yet.
