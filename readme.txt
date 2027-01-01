=== Phenix Design System - Blocks ===
Contributors: abdullahramadan
Tags: blocks, design system, rtl, custom post types, utility classes
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 2.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A design system for the block editor: blocks that share one set of utility classes, RTL support, and tools for post types and custom fields.

== Description ==

Phenix Blocks brings the Phenix Design System to the block editor. Every block speaks the same utility classes (`pd-15`, `col-md-6`, `flexbox`), so layouts stay consistent from page to page, survive a theme switch, and are easy to read, reuse and generate.

The plugin is the engine and the theme is the paint: the plugin holds the blocks, the CSS framework, the front-end scripts and the admin tools; a theme only supplies `theme.json`, template parts and colours.

= Blocks =

* **Layout:** Container, Grid Row, Grid Column, Group.
* **Content:** Text Element, Button, Icon Element, Multimedia (images, video, sliders), Phenix Logo, List Item, Card, Progress (bar, circle or radial meter), Google Maps (a map with optional locations beside it, no API key needed).
* **Navigation:** Dynamic Menu, Menu Item, Breadcrumb, Page Head, Languages (a language switcher for Polylang, WPML, TranslatePress or your own list).
* **Dynamic content:** Posts Query, Users Query, Taxonomies, User Template, Theme Part, Logic Content.
* **Interactive:** Popup/Modal, Tabs, Accordion, Countdown Timer (to a date and time, or a stopwatch).

Every block has the same options: spacing, sizes, colours, typography, borders, flexbox, grid, position, effects, animations, sliders, and values per screen size with visibility toggles.

= Dynamic values =

Bind block text, links and images to post fields, custom fields and site data.

= CSS framework and front-end runtime =

* Utility classes on a 0 to 100 spacing scale, a 12-column grid and breakpoints (`sm`, `md`, `lg`, `xl`).
* Right-to-left stylesheets built in.
* `window.Phenix`, a small library for menus, dropdowns, popups, tabs, sliders, sticky headers, counters, scroll animations and form validation. Extra libraries load only on pages that use them.

= Data Manager =

Create custom post types, taxonomies, custom fields, theme parts and menu locations from one screen, move them between sites with JSON import and export, and add demo content (a Services post type, sample posts and pages) that you can remove again.

= Patterns =

Ready-made sections (hero, features, services, pricing, team, testimonials, FAQ, stats, contact) and full pages (home, about, services, contact), built from Phenix blocks.

= Optimization =

Optional clean-up of head tags, scripts, styles, images and core features, a page loading screen, and a spacing collector that turns custom spacing values into one small stylesheet.

= WooCommerce =

Theme support, product query and cart helpers, and a separate WooCommerce script, loaded only when WooCommerce is active.

= Documentation =

* Documentation: https://design.phenixthemes.com/
* Source code and build steps: see the Source code section below.

== Source code ==

The JavaScript and CSS in `assets/js` and `assets/css` are compiled. Their readable source is public:

* **Version 2, the source of everything in this package:** https://github.com/EngCode/phenix-blocks-v2 (the exact code of this version is the tag v2.0.3: https://github.com/EngCode/phenix-blocks-v2/tree/v2.0.3)
* **Version 1.x, the earlier versions of the plugin and their release history:** https://github.com/EngCode/phenix-blocks (not needed to build this package)

= Build it yourself =

You need Node.js 20 or newer.

1. Get the version 2 repository: `git clone --branch v2.0.3 https://github.com/EngCode/phenix-blocks-v2.git`
2. In its folder, run `npm install`.
3. Run `npm run build`. It writes all the compiled files below.

= Which source makes which file =

All paths are in the version 2 repository.

* `assets/js/phenix.js`: from `src/scripts/index.ts` and the TypeScript files it imports in `src/scripts/` (built with `typescript.webpack.js`)
* `assets/js/woocommerce.js`: from `src/scripts/integration/woocommerce.ts` (built with `typescript.webpack.ext.js`)
* `assets/js/blocks/<block>/index.js`: from `src/blocks/<block>/index.js`, with the shared editor controls in `src/blocks/px-controls/` (built with `webpack.config.js`). These sources are also in this package.
* `assets/js/editor/data-manager.js`: from `src/editor/data-manager/index.js` (built with `webpack.config.js`). This source is also in this package.
* `assets/css/*.css`: from the file with the same name in `src/sass/`, for example `src/sass/phenix.scss` (built with Sass)
* `assets/css/animations/*.css`: from the file with the same name in `src/animations/` (built with Sass)

The scripts in `admin/` are not compiled. The libraries in `assets/lib` and the icon fonts are made by others: the Credits section links the readable source of each one.

== External services ==

The plugin connects to these services only in the cases listed.

= Google Fonts =

When you choose a Google font on the Design System screen (font settings, with **Enable Google Fonts** on), the site's pages load that font's stylesheet from fonts.googleapis.com and its files from fonts.gstatic.com. The visitor's browser sends its IP address and user agent to Google. When you also enter a Google Fonts API key, the settings screen asks the Google Fonts Developer API (www.googleapis.com) for the current font list, sending that key.

* Terms of service: https://developers.google.com/fonts/terms
* Privacy policy: https://policies.google.com/privacy

= Google Maps =

When you add the Google Maps block, the pages with that block, and the block editor while you edit it, show Google's embedded map from www.google.com. The browser sends Google its IP address and user agent, the address or coordinates set in the block, and the page's language. Pages without the block load nothing from Google Maps.

* Terms of service: https://maps.google.com/help/terms_maps/
* Privacy policy: https://policies.google.com/privacy

= OpenStreetMap =

When you press **Choose on Map** in the Google Maps block, the block editor shows a map from tile.openstreetmap.org and searches for places with nominatim.openstreetmap.org. Your browser sends OpenStreetMap its IP address and user agent, your site's address, the part of the map you look at, and the text you search for; if the block already has a typed address, it is searched when the popup opens. Nothing is sent before you open the popup, and visitors of your site never connect to OpenStreetMap.

* Terms of use: https://osmfoundation.org/wiki/Terms_of_Use
* Privacy policy: https://osmfoundation.org/wiki/Privacy_Policy

= YouTube and Vimeo =

When you set a Multimedia block or a media popup to a YouTube or Vimeo video, the page shows that service's embedded player from www.youtube.com or player.vimeo.com, in a popup only after it is opened. The browser sends the service its IP address and user agent, the video's address and your site's address, and the service may set cookies. The iFrame and Others types show the address you enter in the same way. Pages without such a video load nothing from these services.

* YouTube terms of service: https://www.youtube.com/t/terms
* YouTube privacy policy: https://policies.google.com/privacy
* Vimeo terms of service: https://vimeo.com/legal
* Vimeo privacy policy: https://vimeo.com/legal/privacy/policy

== Installation ==

1. In WordPress, go to Plugins → Add New Plugin, search for "Phenix Blocks: Design System" and install it. Or upload the plugin folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Open **Design System** in the admin menu to choose fonts, icons and the features you need.
4. Add Phenix blocks from the block inserter. They are grouped under "Phenix".

== Frequently Asked Questions ==

= Do I need a special theme? =

No. The blocks work with any block theme. A theme can map its own colours and fonts through `theme.json`.

= Does it support right-to-left languages? =

Yes. RTL stylesheets load automatically on RTL sites.

= Does the plugin send data anywhere? =

Only when you choose a Google font, add the Google Maps block or show a YouTube, Vimeo or other embedded address, and in the editor when you open the Choose on Map popup (see External services). It has no tracking.

= What happens to my content if I deactivate the plugin? =

Static blocks keep their saved HTML, but their styles and scripts stop loading, so the layout loses its styling. Dynamic blocks (queries, menus, Theme Part) print nothing without the plugin.

= Where do I report a bug? =

In the support forum here, or on GitHub: https://github.com/EngCode/phenix-blocks-v2/issues

== Screenshots ==

1. Phenix blocks in the block editor, with the shared block options.
2. The Design System settings screen.
3. The Data Manager: post types, taxonomies and custom fields.
4. A page built with Phenix blocks on the front end, in English and Arabic.

== Changelog ==

= 2.0.3 =
* Fixed: saving the Design Fonts settings could replace your Style Font with the Primary Font. The field now keeps the font you saved. If yours was replaced, choose it again.

= 2.0.2 =
* Imported custom fields are cleaned for every user, administrators too: scripts, iframes and event attributes are removed, other text stays as it was.
* The ready-made sections print each text and link escaped in place. Their content is the same.
* Blocks, admin pages and custom fields escape every value where it is printed.
* The readme names the source of every compiled file and library.
* Removed: UI Icons, an optional icon font, is no longer bundled. Sites that chose it get Font Awesome 6.

= 2.0.1 =
* Every function, option, hook and handle starts with phenix_. Your settings are copied to the new names.
* A new site keeps the output of WordPress, the theme and other plugins as it is; every clean-up is a switch you turn on. Existing sites keep what they had.
* New switch for excerpts, archive titles and widget styles.
* Custom fonts take the address of a font file; the plugin writes the font rule itself.
* The loading screen, custom fonts and menu colors accept only one safe CSS value each.
* Fixed: the abilities for AI agents check every post, image and page id they are given.
* Fixed: the query blocks use only the options of the editor and list published content only.
* Fixed: links with ?post_type= only show public content in a Posts Query.
* Fixed: custom fields, imported posts and settings are cleaned more strictly, without losing quotes or backslashes.

= 2.0.0 =
* WordPress's own styles stay on new sites, with a switch that keeps Phenix sections full width. Existing sites keep their settings.
* Every function, option and hook has one name, starting with pds_.
* Fixed: a Posts Query inside a page of a classic theme could keep the page loading without end.
* Fixed: a marquee slider froze the page while its images were loading.
* See the full changelog: https://github.com/EngCode/phenix-blocks-v2/blob/main/changelog.md

== Upgrade Notice ==

= 2.0.0 =
Requires WordPress 7.0 and PHP 8.0.

== Credits ==

Files made by others, each under its own licence, with a link to the readable source of the bundled version:

* **Splide** 4.1.4, MIT (`assets/lib/splide.min.js`). Source: https://cdn.jsdelivr.net/npm/@splidejs/splide@4.1.4/dist/js/splide.js, project: https://github.com/Splidejs/splide
* **Leaflet** 1.9.4, BSD-2-Clause (`assets/lib/leaflet/`). Source: https://github.com/Leaflet/Leaflet/tree/v1.9.4/src. `leaflet.css` is readable, without the rules for its image files.
* **Masonry** 4.2.2 with its dependencies, MIT (`assets/lib/masonry.min.js`). Source: https://github.com/desandro/masonry/tree/v4.2.2
* **noUiSlider** 14.5.0, MIT (`assets/lib/range-slider/range-slider.js`). Source: https://github.com/leongersen/noUiSlider/blob/14.5.0/src/nouislider.js. Its two CSS files are built from `range-slider.scss` and `range-slider-rtl.scss` in the same folder.
* **marqueee** 1.4.8 by Elnatanv, MIT (`assets/lib/marquee.js`, with one line added that makes it available on `window`). Source: https://cdn.jsdelivr.net/npm/marqueee@1.4.8/marquee-slider.js, project: https://github.com/Elnatanv/marqueee
* **tiny-typewriter** 1.0.4 by cesarlevel, MIT (`assets/lib/typewriter.js`). Source: https://cdn.jsdelivr.net/npm/tiny-typewriter@1.0.4/dist/tinyTypewriter.js, project: https://github.com/cesarlevel/tinyTypewriter.js
* **Font Awesome Free** 6.7.2 (`assets/webfonts/fontawesome-6-free.css`) and 7.2.0 (`assets/webfonts/fontawesome-7-free.css`), icons CC BY 4.0, fonts SIL OFL 1.1, code MIT, https://fontawesome.com/license/free. The CSS is changed to draw the icons on `::before`. Source: https://github.com/FortAwesome/Font-Awesome/tree/6.7.2/scss and https://github.com/FortAwesome/Font-Awesome/tree/7.2.0/scss
* **Somar Sans** and **Somar Rounded** 1.002, fonts by Baianat Type Design, https://www.baianat.com/ (`assets/webfonts/somar-sans.css`, `assets/webfonts/somar-rounded.css`: only `@font-face` rules).
