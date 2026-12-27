---
title: "Optimization Settings"
verified: 2026-12-24
source: https://phenix-projects.test/blog/design-docs/performance-optimize/
---

# Optimization Settings

These settings are on the **Design System → Optimization** page (the loading screen is the **Loading Screen** tab of **Design System**). Each switch is a plugin option (listed in [Options](/developer/options)), and the code behind most of them is `Phenix_Optimizer` in `inc/pds-optimizer.php`. Unless a section says otherwise, an option only changes the front end: the admin and the editor are left alone.

## Core optimization

::: tip New and existing sites
On a new site every switch that changes the output of WordPress, the theme or other plugins is off, and all image sizes are generated. Full-Width Phenix Sections is on: it only touches Phenix blocks. A site that already ran Phenix Blocks keeps everything as it was, also the switches it never saved. Your saved choices are never changed.
:::

### Remove jQuery
`phenix_jquery_remove`, off on new sites. Removes jQuery and jQuery Migrate from front-end pages; Phenix does not need jQuery. While WooCommerce is active, jQuery is kept (WooCommerce needs it) and the screen says so.

Turn it off if a plugin or the theme needs jQuery on the front end, for example a slider or a form plugin. Its scripts would fail with `jQuery is not defined`.

### Header Optimizer
`phenix_head_cleaner`, off on new sites. Removes from the page `<head>`:
- the RSD and Windows Live Writer links
- the comments feed link
- the emoji script, and emoji conversion in feeds and e-mails
- the oEmbed discovery links and the `wp-embed` script
- the duotone SVG filters

Turn it off if you use emoji images, or need other sites to embed your posts.

### GB Blocks Optimizer
`phenix_blocks_optimizer`, off on new sites. Dequeues WordPress's core block styles on the front end:
- `wp-block-library` and `wp-block-library-theme`
- the list, image, heading, paragraph and template-part block styles

Phenix styles its own blocks, and the theme styles the core content.

Turn it off if you use core blocks (Columns, Cover, Gallery …) and they show up unstyled.

### Remove Core Layout Styles
`phenix_remove_layout_support`, off on new sites (it was always on in v1). Stops WordPress from adding its layout and elements classes and inline styles to blocks (`is-layout-flex`, `wp-container-*`, link colour rules …), so they don't clash with Phenix layouts: inline styles are hard to change from a stylesheet, and Phenix has its own layout blocks (Container, Grid Row, Grid Column, Group). A theme whose templates use the core layouts (Group, Row, Stack, Grid), such as Phenix Starter, declares `add_theme_support('phenix-core-layout')` and keeps them whatever this switch says.

Phenix themes don't need this switch: they turn the layout styles off with WordPress's own `add_theme_support('disable-layout-styles')`. In another block theme, leave it off: the theme's header, menu, columns and content width need the layout styles.

### Full-Width Phenix Sections
`phenix_full_width_sections`, on for new sites. In a theme that limits the content width, a Phenix Container placed directly in the content spans the full width, as it does in a Phenix theme. A container size, an alignment (wide, left, right) or a vertical margin set on the Container is kept. Other Phenix blocks placed directly in the content (accordion, tabs, timer) take the theme's content width; put them in a Container for full width.

It adds nothing in themes that declare `disable-layout-styles` or `phenix-core-layout`. Turn it off if you want the theme to limit the width of Containers too.

### Remove Admin Bar Top Spacing
`phenix_remove_adminbar_spacing`, off on new sites. Removes the CSS WordPress adds to push the page down for the admin bar (`html { margin-top: 32px }`); the theme handles that space. Turn it off if the admin bar covers your header.

### Remove Menu IDs
`phenix_remove_menu_ids`, off on new sites. Removes the `id` attributes from menus and menu items, so a menu shown twice on a page (header and footer, desktop and mobile) doesn't repeat IDs, and the markup stays smaller. Turn it off if your CSS or scripts target menu item IDs (`#menu-item-42`); the `menu-item-42` classes stay either way.

### Image Title, Alt and Caption from File Name
`phenix_image_metadata`, off on new sites. When an image is uploaded, its title is cleaned up ("my-photo_2" → "My Photo 2") and copied to its alt text, caption and description. Turn it off to keep WordPress's defaults (the file name as title, empty alt and caption).

### Post Title as Missing Image Alt
`phenix_missing_image_alt`, off on new sites. Images in post content that have no `alt` attribute get the post title as their alt text. Turn it off if you write your own alt text and prefer images without it to stay empty.

### Excerpts, Archive Titles and Widgets Clean-up
`phenix_output_cleaner`, off on new sites. Up to 2.0.0 these ran on every site without a switch:
- **Excerpts**: automatic excerpts have the length set in **Post Excerpt Length**, end with `...` and are not wrapped in `<p>`.
- **Archive titles**: category, tag, taxonomy and post type archive titles lose the "Category:" / "Archives:" prefix; date and author archives keep theirs. The Phenix Page Head, Breadcrumb and dynamic values show the title without the prefix either way.
- **Recent Comments widget**: its inline CSS is removed.
- **External assets**: stylesheets and scripts of the theme and other plugins loaded from CDN or font hosts get `crossorigin` and `referrerpolicy` attributes.
- **Admin menu**: shortcuts to Comments and Updates are added to other menus.

## Plugins optimization

### Contact Form 7
`phenix_wpc7_cleaner`, off on new sites. When Contact Form 7 is active, on the front end:
- removes Contact Form 7's own script and stylesheet
- removes the `<span class="wpcf7-form-control-wrap">` around each field
- stops CF7 adding `<p>` and `<br>` tags
- removes CF7's server-side check that a select, checkbox or radio value is one of its listed options, so the [dynamic selects](/developer/tools/custom-functions#contact-form-7-dynamic-selects) can be submitted

Forms are then styled by Phenix [form controls](/design-system/forms/form-controls).

Without CF7's script, forms submit with a normal page load instead of AJAX. Turn the switch off if you need CF7's AJAX messages, or an add-on that depends on its script.

### Newsletter CSS
`phenix_newsletter_css`. Removes the stylesheet of the Newsletter plugin.

### Enable WooCommerce, WooCommerce JS, WooCommerce CSS
`phenix_woo_status` turns on the plugin's WooCommerce integration. It only works while WooCommerce is active, and the screen says so when it isn't. The integration adds:
- the `woocommerce.js` extension and the `pds-woocommerce` body class
- the cart fragments and AJAX cart update
- product sorting and filter queries
- the attribute select helper

With the integration on, two more switches remove WooCommerce's own front-end files, for themes that style the shop with Phenix:
- `phenix_woo_js` removes WooCommerce's scripts (cart fragments, zoom, PhotoSwipe, select2 …) and the generator tag.
- `phenix_woo_css` removes WooCommerce's stylesheets and the product gallery lightbox support.

## Updates

**Include pre-releases (alpha, beta)** (`phenix_update_prerelease`) also offers alpha and beta releases as updates. It is on by default while a pre-release is installed.

**Check for updates now** clears the cached release list and asks GitHub again. See [Installation](/getting-started/installation).

## Loading screen

**Enable Loading Screen** (`phenix_loading_enable`) shows a full-screen overlay until the page is ready. It is off on new sites, and kept on for sites that had a loader in v1. The overlay never shows in the admin or the editor, and always fades out after 2.5 seconds.

The settings below the switch are saved in `phenix_loading` and shown in a live preview:
- **Type**: an image or your own code
- the image
- **Text** and **Show Loading Text**
- **Size**: one CSS length, such as `3.5rem`, `80px` or `calc(2rem + 2vw)`
- **Background**: a CSS color, a gradient or `var(--name)`. An image address (`url()`) is not accepted; anything that is not one color or gradient is left out and the default is used
- **Show Progress Bar**
- **Custom Loading**: uses the theme's `template-parts/loading.php`

See [Page Loader](/design-system/helpers/page-loader).

## Other options

**Post Excerpt Length** (`phenix_excerpt_length`, default 175) is the number of words in automatic excerpts. It works while **Excerpts, Archive Titles and Widgets Clean-up** is on.

## Image sizes

- **Sizes list** (`phenix_image_sizes`): only the checked sizes are generated when an image is uploaded, so unused copies don't fill the disk.
  - Until the list is first saved, it holds `medium`, `large` and the sizes added by the theme or plugins.
  - Images uploaded earlier keep the files they already have.
- **Generate all image sizes** (`phenix_enable_thumbnails_sizes`) ignores the list and lets WordPress generate every size. It is on for new sites.
- **Keep large originals as uploaded** (`phenix_keep_original_images`) turns off WordPress's big-image threshold, so no `-scaled` copy is made.
  - v1 always behaved this way, so it is on for sites that come from v1.

v1 set the four core sizes (thumbnail, medium, medium_large, large) to 0. v2 restores them on the next page load whenever all four are 0, so `srcset` works again. Images uploaded under v1 have no smaller sizes until they are regenerated, for example with `wp media regenerate`.

## Always on

These run whatever the settings:

- **Uploads**: SVG uploads are allowed for administrators only, and each file is sanitised.
- **Phenix assets**: the plugin's own files loaded from a CDN or font host get `crossorigin` and `referrerpolicy` attributes.
