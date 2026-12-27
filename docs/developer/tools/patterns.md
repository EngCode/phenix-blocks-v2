---
title: "Block Patterns"
verified: 2026-12-01
---

# Block Patterns

`phenix_add_pattern()` registers a block pattern under the `phenix/` namespace. It hooks itself to `init`.

Patterns from the old **Data Manager → Block Patterns** screen (removed in 2.0.0) are copied once into editor patterns (`wp_block`, not synced) by `phenix_migrate_patterns()` in `admin/modules/patterns-migration.php`; `phenix_patterns_map` keeps the name → post ID map. `phenix_register_patterns()` keeps the old `phenix/{name}` slugs working (hidden from the inserter, content from the editor pattern) on admin screens, REST requests, and front-end requests that render that pattern. A post type template `wp_block:{id}` is registered as `phenix-template/{id}`.

```php
if (function_exists('phenix_add_pattern')) {
    phenix_add_pattern('service-card', array(
        'title'    => 'Service Card',
        'content'  => '<!-- wp:phenix/group … /-->',   // block markup, as copied from the code editor
        'category' => array('cards', 'phenix'),          // default: array('phenix')
        'width'    => 360,                               // inserter preview width in pixels, default 300
    ));
}
// registered as "phenix/service-card"
```

| Key | Default | Notes |
|---|---|---|
| `title` | — | Required |
| `content` | — | Required. Block markup |
| `category` | `array('phenix')` | Pattern category slugs |
| `width` | `300` | `viewportWidth` of the inserter preview |

The plugin registers these pattern categories on `init` (`phenix_patterns_cats()`):

| Slug | Label |
|---|---|
| `sections` | Sections |
| `slides` | Hero Slides |
| `cards` | Cards |
| `elements` | Elements |
| `headers` | Headers |
| `pages` | General Pages |
| `single` | Single Pages |
| `footers` | Footers |
| `phenix` | Phenix |

A pattern slug can also be a post type's `template` (see [Post Types](./post-types)), so new posts of that type start with the pattern.

The old `phenix_block_patterns` option is kept, unchanged, until the copies are checked; see [Block Patterns](/editor/data-manager/block-patterns-templates). `phenix_get_patterns()` (see [Custom Functions](./custom-functions)) returns every registered pattern; `phenix_get_template_choices()` returns what a post type can start with.
