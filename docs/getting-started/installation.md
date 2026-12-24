---
title: "Installation"
verified: 2026-12-24
source: https://phenix-projects.test/blog/blocks-docs/installation/
source_modified: 2025-03-31
---

# Installation

Phenix Blocks is the WordPress plugin of the Phenix Design System: a block library, the Phenix CSS/JS framework, and tools for content types, fields and patterns. It needs **WordPress 7.0 and PHP 8.0** or newer. (On WordPress 6.8 and 6.9, use [1.9.3](https://github.com/EngCode/phenix-blocks/releases).)

## Download

- The plugin: the latest ZIP (`pds-blocks-{version}.zip`) from [GitHub releases](https://github.com/EngCode/phenix-blocks-v2/releases).
- A theme is optional. Phenix Blocks works with other themes too; if yours is built with WordPress's own layout blocks, read [Layout styles and your theme](#layout-styles-and-your-theme). For a theme built for it, use the [starter theme](https://github.com/EngCode/pds-starter-free) or a theme from Phenix Themes.

## Install

1. Log in to the dashboard (`https://your-site.com/wp-admin`).
2. Set **Settings → Permalinks** to **Post name**.
3. **Plugins → Add New → Upload Plugin**, choose `pds-blocks-{version}.zip`, install and activate it. (A Phenix theme's setup wizard can install it for you instead.)
4. Only if you downloaded a theme: **Appearance → Themes → Add New → Upload Theme**, choose the theme ZIP and activate it.
5. Follow the theme's setup wizard, if it has one.

![Post name chosen on the Permalinks screen](/images/getting-started/permalinks.webp)

![The Upload Plugin form](/images/getting-started/upload-plugin.webp)

![The Upload Theme form](/images/getting-started/upload-theme.webp)

A **Design System** menu appears in the dashboard. Choose your fonts and icons there ([General Settings](./general-settings)), then [build your first page](./first-page).

## Layout styles and your theme

Phenix themes turn off WordPress's own layout styles on purpose, with WordPress's `disable-layout-styles` theme support. WordPress adds many of them inside the page itself, as inline styles and generated classes, where a stylesheet can't easily change them, so they get in the way of the design system. Phenix has its own blocks for the same work: [Container](/blocks/container), [Grid Row](/blocks/grid-row), [Grid Column](/blocks/grid-column) and [Group](/blocks/group).

**In a Phenix theme** there is nothing to set.

**In another block theme** (the default WordPress theme, for example) a new site keeps the theme's layout styles, so its header, menu, columns and content width work, and **Full-Width Phenix Sections** keeps your Containers full width. A site that already ran Phenix Blocks keeps **Remove Core Layout Styles** on, as before; if page titles sit at the edge of the screen or menu links lose the space between them, turn it off and turn on Full-Width Phenix Sections. Both are in **Design System → Optimization**; see [Optimization Settings](/editor/optimization#remove-core-layout-styles).

## Updates

The plugin updates itself from its GitHub releases: new versions show on the **Plugins** screen like any other update. A site is only offered releases of the major version it runs, so a 1.x site stays on 1.x until you install 2.x yourself: see [Migration from v1 to v2](/migration/). Pre-releases are offered only when "Include pre-releases" is on under Design System → Optimization.

## Import demo data

Themes from Phenix Themes come with their demo content as an All-in-One WP Migration file:

1. **All-in-One WP Migration → Import**.
2. **Import From → File**, and choose the theme's `.wpress` file.
3. When it's done, save **Settings → Permalinks** once again.

For single content types, Data Manager → Import/Export moves posts between sites as JSON.
