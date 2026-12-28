<?php
/**
 * Phenix Blocks Assets
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package WordPress
 * @subpackage pds-blocks
 * @since Phenix Blocks 1.0
 * 
 * ========> Reference by Comments <=======
 ** 01 - Phenix Core
 ** 02 - Phenix Assets
 ** 03 - Phenix Admin CSS
*/

if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;

//====> Where Phenix may load <====//
if (!function_exists('phenix_is_editor_shell')) :
	/**
	 * True while WordPress enqueues assets for the block editor page itself (the shell around the canvas).
	 * When WordPress collects the canvas iframe assets it turns should_load_block_editor_scripts_and_styles off,
	 * so this is false there, on the front end and on other admin screens.
	 * @since Phenix Blocks 2.0.0
	 * @return bool
	*/
	function phenix_is_editor_shell() {
		return is_admin() && function_exists('wp_should_load_block_editor_scripts_and_styles') && wp_should_load_block_editor_scripts_and_styles();
	}
endif;

//====> Plugin Admin Pages <====//
if (!function_exists('phenix_is_plugin_page')) :
	/**
	 * Whether this admin screen is a page of the plugin, or one built with phenix_add_admin_page(): its slug starts with phenix-.
	 * The phenix_admin_page_prefixes filter adds other slug beginnings.
	 * @since Phenix Blocks 2.0.1
	 * @return bool
	*/
	function phenix_is_plugin_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reads the admin page slug to load assets; no action is taken
		$page = is_admin() && isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
		foreach ((array) apply_filters('phenix_admin_page_prefixes', array('phenix-')) as $prefix) {
			if ($page !== '' && str_starts_with($page, (string) $prefix)) return true;
		}
		return false;
	}
endif;

//====> PHENIX_WP_KEY (site, REST root and nonce for editors, asset paths) <====//
if (!function_exists('phenix_wp_key_data')) :
	/**
	 * Data localised as PHENIX_WP_KEY on phenix.js, and on admin/scripts.js on the plugin's admin pages (no phenix.js there).
	 * threeUtils: URL of a three-utils.js supplied by a 3D add-on (filter phenix_three_utils_url); empty = 3D viewer off.
	 * @since Phenix Blocks 2.0.0
	 * @return array
	*/
	function phenix_wp_key_data() {
		$assets_url = plugin_dir_url(__DIR__) . 'assets/';
		$data = array(
			'site' => esc_url_raw(site_url()),
			'assetsBasePath' => trailingslashit($assets_url),
			'ajax' => esc_url_raw(admin_url('admin-ajax.php')),
			'threeUtils' => esc_url_raw(apply_filters('phenix_three_utils_url', '')),
		);
		if (is_user_logged_in() && current_user_can('manage_options') || current_user_can('edit_others_posts')) {
			$data['root'] = esc_url_raw(rest_url('pds-blocks/v2/'));
			$data['json'] = esc_url_raw($assets_url . 'json');
			$data['nonce'] = wp_create_nonce('wp_rest');
		}
		return $data;
	}
endif;

//====> Phenix Core <====//
if (!function_exists('phenix_core')) :
	/**
	 * Setup Core Phenix Design Assets
	 * @since Phenix Blocks 1.0
	 * @return void
	*/

    //=====> Phenix Assets [Head] <=====//
    /**
     * Register and enqueue phenix.css, phenix-utils.css (not in the editor shell) and phenix.js with PHENIX_WP_KEY
     * @since Phenix Blocks 1.0
     * @return void
    */
    function phenix_core () {
        //====> define props <====//
        $version = PHENIX_BLOCKS_VERSION;
        $assets_url = plugin_dir_url(__DIR__)."assets/";

        //====> Editor shell: "phenix" is an empty handle there, so a theme style that depends on it doesn't bring phenix.css with it <====//
        $is_shell = phenix_is_editor_shell();
        $phenix_css = $is_shell ? false : $assets_url.(is_rtl() ? 'css/phenix-rtl.css' : 'css/phenix.css');

        //====> The shell and the canvas share their registered styles: register again when the file is not the one for this document <====//
        $registered = wp_styles()->query('phenix', 'registered');
        if ($registered && $registered->src !== $phenix_css) wp_deregister_style('phenix');

        //====> Phenix CSS <====//
        if (!is_rtl()) :
            //====> Phenix LTR <====//
            wp_register_style('phenix', $phenix_css, array(), $version);
            wp_register_style('phenix-utils', $assets_url. 'css/phenix-utils.css', array('phenix'), $version);
        else :
            //====> Phenix RTL <====//
            wp_register_style('phenix', $phenix_css, array(), $version);
            wp_register_style('phenix-utils', $assets_url. 'css/phenix-utils-rtl.css', array('phenix'), $version);
        endif;

        //====> Phenix CSS: front end and canvas iframe; never the editor shell or admin screens <====//
        if (!$is_shell) {
            wp_enqueue_style('phenix');
            wp_enqueue_style('phenix-utils');
        }

        //====> Enqueue Phenix JS <====//
        wp_enqueue_script('phenix', $assets_url.'js/phenix.js', false, $version , true);

        //=====> Create Phenix API Key <=====//
        wp_localize_script('phenix', 'PHENIX_WP_KEY', phenix_wp_key_data());

        //====> Get the Translation Files <====//
        wp_set_script_translations('phenix', 'pds-blocks');
    }

    add_action('wp_enqueue_scripts', 'phenix_core');
    add_action('enqueue_block_assets', 'phenix_core');
endif;

//=====> Theme Fonts <=====//
if (!function_exists('phenix_theme_fonts')) :
	/**
	 * Text fonts from the active theme: each CSS file in the theme's fonts/ folder (child theme first, then parent), keyed by its file name
	 * @since Phenix Blocks 2.0.0
	 * @return array slug => array(name, url)
	*/

    function phenix_theme_fonts() {
        //====> Theme Folders: the child theme wins <====//
        $fonts   = array();
        $folders = array(
            array(get_template_directory(), get_template_directory_uri()),
            array(get_stylesheet_directory(), get_stylesheet_directory_uri()),
        );

        //====> Read Each Folder <====//
        foreach ($folders as $folder) {
            $files = glob(trailingslashit($folder[0]) . 'fonts/*.css');
            if (!is_array($files)) continue;

            foreach ($files as $file) {
                //===> The file name is the font slug; its @font-face must use the name made from it <===//
                $slug = sanitize_file_name(basename($file, '.css'));
                if (!$slug) continue;
                $fonts[$slug] = array(
                    'name' => ucwords(str_replace('-', ' ', $slug)),
                    'url'  => trailingslashit($folder[1]) . 'fonts/' . rawurlencode($slug) . '.css',
                );
            }
        }

        return $fonts;
    }
endif;

//=====> Custom Fonts from the Settings <=====//
if (!function_exists('phenix_custom_fonts')) :
	/**
	 * Text fonts added in Design Fonts → Custom Fonts (the phenix_custom_fonts option): a name and the URL of a font file, checked again as it is read
	 * @since Phenix Blocks 2.0.0
	 * @return array slug => array(name, url, format); format is "css" for a stylesheet
	*/

    function phenix_custom_fonts() {
        $fonts = array();
        foreach (phenix_sanitize_custom_fonts(get_option('phenix_custom_fonts', array())) as $font) {
            $fonts[sanitize_title($font['name'])] = $font + array('format' => phenix_font_file_format($font['url']) ?: 'css');
        }
        return $fonts;
    }
endif;

//=====> Font Files <=====//
if (!function_exists('phenix_font_file_format')) :
	/**
	 * The @font-face format of a font file's URL: woff2, woff, ttf or otf, from an https address or from the site's own uploads.
	 * Empty for any other URL.
	 * @since Phenix Blocks 2.0.1
	 * @return string
	*/

    function phenix_font_file_format($url) {
        //===> The URL is printed inside url("…"): none of the characters that could end it <===//
        if (!is_string($url) || !preg_match('#^https?://[^\s"\'()\\\\<>;{}]+$#Di', $url)) return '';
        $uploads = trailingslashit(wp_get_upload_dir()['baseurl']);
        if (stripos($url, 'https://') !== 0 && !str_starts_with($url, $uploads)) return '';

        $formats = array('woff2' => 'woff2', 'woff' => 'woff', 'ttf' => 'truetype', 'otf' => 'opentype');
        return $formats[strtolower(pathinfo((string) wp_parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION))] ?? '';
    }

	/**
	 * The @font-face rule of a custom font file, written from its cleaned name and URL. A file named "variable" (or "-vf") covers every weight.
	 * @since Phenix Blocks 2.0.1
	 * @return string
	*/

    function phenix_font_face($name, $url) {
        $format = phenix_font_file_format($url);
        $name   = phenix_css_font_name($name);
        if (!$format || !$name) return '';
        $weight = preg_match('/variable|[-_]vf\b/i', basename((string) wp_parse_url($url, PHP_URL_PATH))) ? 'font-weight:100 900;' : '';
        return '@font-face{font-family:"' . $name . '";src:url("' . $url . '") format("' . $format . '");' . $weight . 'font-display:swap}';
    }
endif;

//=====> Sanitize the Custom Fonts Setting <=====//
if (!function_exists('phenix_sanitize_custom_fonts')) :
	/**
	 * Keep the Custom Fonts rows that have a name and the URL of a font file; a row with an empty name is removed
	 * @since Phenix Blocks 2.0.0
	 * @return array
	*/

    function phenix_sanitize_custom_fonts($rows) {
        $fonts = array();
        foreach ((array) $rows as $row) {
            //===> Name and URL <===//
            if (!is_array($row) || !is_string($row['name'] ?? null) || !is_string($row['url'] ?? null)) continue;
            //===> The name is printed in the inline font CSS: keep letters, digits, spaces, hyphens and underscores <===//
            $name = isset($row['name']) ? trim(preg_replace('/[^\p{L}\p{N} _-]/u', '', sanitize_text_field(wp_unslash($row['name'])))) : '';
            $address = esc_url_raw(trim(wp_unslash($row['url'])), array('http', 'https'));
            $url  = phenix_font_file_format($address) ? $address : '';
            //===> GitHub package only: the URL of a stylesheet with @font-face rules (scripts/build-wporg.mjs removes the next line) <===//
            if (!$url) $url = $address;
            if (!$name || !$url || !sanitize_title($name)) continue;
            //===> One Row per Font Name <===//
            $fonts[sanitize_title($name)] = array('name' => $name, 'url' => $url);
        }
        return array_values($fonts);
    }
endif;

//=====> Phenix Assets <=====//
if (!function_exists('phenix_assets')) :
	/**
	 * Font files and names for the chosen text and icon fonts (bundled, Google Fonts or none), with old icon font names migrated
	 * @since Phenix WP 1.0
	 * @return void
	*/

    function phenix_assets () {
        //====> define props <====//
        $prim_font; $sec_font; $style_font;
        $final_files = array();
        $assets_url = plugin_dir_url(__DIR__)."assets/";
        $icons_font  = sanitize_key((string) get_option("phenix_icon_font"));
        
        // Default to Font Awesome v7 Free if not set
        if (empty($icons_font)) {
            $icons_font = "fontawesome-7-free";
        }
        
        // Migrate old icon font values to new naming (remove pro, default to free); Font Awesome 5 was removed in 1.8.5, its sites get Font Awesome 6
        if (in_array($icons_font, array('fontawesome-5', 'fontawesome-5-free', 'fontawesome-5-pro', 'fontawesome-6'), true)) {
            $icons_font = 'fontawesome-6-free';
        } else if ($icons_font === 'fontawesome-6-pro') {
            $icons_font = 'fontawesome-6-free';
        } else if ($icons_font === 'fontawesome-7-pro') {
            $icons_font = 'fontawesome-7-free';
        } else if ($icons_font === 'ui-icons') {
            $icons_font = 'ui-icons-straight';
        }
        $fonts_list  = (array) get_option("phenix_fonts");

        //===> Bundled Fonts (PB-207: only Somar ships with the plugin) and the Theme's Fonts <===//
        $custom_fonts = ["somar-sans", "somar-rounded"];
        $extra_fonts  = array_merge(phenix_theme_fonts(), phenix_custom_fonts());

        //===> Style Font Fallback <===//
        if (is_rtl() && !isset($fonts_list['style_rtl'])) {
            $fonts_list['style_rtl'] = $fonts_list['primary_rtl'];
        } else if (!is_rtl() && !isset($fonts_list['style'])) {
            $fonts_list['style'] = $fonts_list['primary'];
        }

        //====> Define the Fonts List <====//
        $current_fonts = [
            "icon" => $icons_font,
            "text" => array(
                "style" => is_rtl() === true ? $fonts_list['style_rtl'] : $fonts_list['style'],
                "primary" => is_rtl() === true ? $fonts_list['primary_rtl'] : $fonts_list['primary'],
                "secondary" => is_rtl() === true ? $fonts_list['secondary_rtl'] : $fonts_list['secondary']
            ),
        ];

        //===> Loop on the Fonts <===//
        foreach ($current_fonts['text'] as $key => $value) {
            //===> Define the Font File <===//
            if (!is_string($value) || !isset($extra_fonts[$value])) $value = phenix_css_font_name($value);
            $format = $extra_fonts[$value]['format'] ?? '';
            if ($format && $format !== 'css') {
                //===> A font file: no stylesheet to load, its @font-face rule is printed with the font variables <===//
                $final_files[$key] = false;
                $final_files['faces'][$value] = phenix_font_face(ucwords(str_replace('-', ' ', $extra_fonts[$value]['name'])), $extra_fonts[$value]['url']);
            } else if ($format === 'css') {
                $final_files[$key] = $extra_fonts[$value]['url'];
            } else if (isset($extra_fonts[$value])) {
                $final_files[$key] = $extra_fonts[$value]['url'];
            } else if (is_array($fonts_list) && in_array($value, $custom_fonts, true)) {
                $final_files[$key] = $assets_url. 'webfonts/'.$value.'.css';
            } else if (get_option('phenix_gfonts') === "on") {
                $final_files[$key] = 'https://fonts.googleapis.com/css2?family='.str_replace(" ", "+", $value).':wght@100;200;300;400;500;600;700;800;900&display=swap';
            }

            //===> Define Font Css Settings <===//
            //===> Theme and custom fonts use their own name; the others are named from the slug <===//
            $font_name = isset($extra_fonts[$value]) ? $extra_fonts[$value]['name'] : trim(str_replace("-", " ", $value));
            if ($key === "primary") $prim_font = $font_name;
            if ($key === "secondary") $sec_font  = $font_name;
            if ($key === "style") $style_font  = $font_name;
        }

        //===> Validate and Clean-up Files Names from Spaces and replace it with dash (-) <===//
        $final_files['primary_name'] = ucwords(str_replace("-", " ", $prim_font));
        $final_files['secondary_name'] = ucwords(str_replace("-", " ", $sec_font));
        $final_files['style_name'] = ucwords(str_replace("-", " ", $style_font));

        //===> Icon Font Name & Path <===//
        if ($icons_font === "none") {
            $final_files['icons_name'] = "none";
            $final_files['icons_font'] = false;
        } else {
            // Build display name
            $final_files['icons_name'] = str_replace("-", " ", $icons_font);
            
            // Fix display name based on font family
            if (strpos($icons_font, "fontawesome") !== false) {
                $final_files['icons_name'] = str_replace("fontawesome", "Font Awesome", $final_files['icons_name']);
                $final_files['icons_name'] = ucwords($final_files['icons_name']);
            } else if ($icons_font === "ui-icons-straight") {
                //===> The CSS font family name, used by var(--icons-font) <===//
                $final_files['icons_name'] = "uicons-straight";
            } else if ($icons_font === "ui-icons-rounded") {
                $final_files['icons_name'] = "uicons-rounded";
            } else {
                $final_files['icons_name'] = ucwords($final_files['icons_name']);
            }
            
            // Build CSS file path (new naming keeps -free/-pro suffix)
            $final_files['icons_font'] = $assets_url . 'webfonts/' . $icons_font . '.css';
        }

        //===> Return List of the Files <===//
        return $final_files;
    }

    /**
     * Enqueue the text and icon fonts and print the font CSS variables (only the icon font in the editor shell)
     * @since Phenix Blocks 1.0
     * @return void
    */
    function phenix_optimized_asset () {
        //====> Get the Assets Files <====//
        $version = PHENIX_BLOCKS_VERSION;
        $assets_files = phenix_assets();

        //===> Editor shell: only the icon font (the icon picker previews it); text fonts belong to the canvas <===//
        if (phenix_is_editor_shell()) {
            if (!empty($assets_files['icons_font'])) { wp_enqueue_style('phenix-icon-font', $assets_files['icons_font'], false, $version, 'all'); }
            return;
        }

        //===> Load Primary Font <===//
        $assets_files += array('primary' => false, 'secondary' => false, 'style' => false, 'faces' => array());
        //===> Registered first: a font file has no stylesheet, and the handle still prints the font variables <===//
        wp_register_style('phenix-primary-font', $assets_files['primary'], array('phenix'), $version);
        wp_enqueue_style('phenix-primary-font');

        //===> Load Secondary Font <===//
        if ($assets_files['secondary'] && $assets_files['primary'] !== $assets_files['secondary']) {
            wp_enqueue_style('phenix-secondary-font', $assets_files['secondary'], array('phenix'), $version);
        }
        
        //===> Load Style Font <===//
        if ($assets_files['style'] && $assets_files['style'] !== $assets_files['primary']) {
            wp_enqueue_style('phenix-style-font', $assets_files['style'], array('phenix'), $version);
        }

        //===> Load Icons Font <===//
        if (!empty($assets_files['icons_font']) && $assets_files['icons_font'] !== false) {
            wp_enqueue_style('phenix-icon-font', $assets_files['icons_font'], false, $version, 'all');
        }

        //===> Set Font Css Settings <===//
        //===> Once per page: the front end runs this function twice (wp_enqueue_scripts and enqueue_block_assets) <===//
        if (!preg_grep('/--primary-font/', array_filter((array) wp_styles()->get_data('phenix-primary-font', 'after'), 'is_string'))) {
            //=====> Font Names, safe inside the style tag <====//
            $primary_name   = phenix_css_font_name($assets_files['primary_name']);
            $secondary_name = phenix_css_font_name($assets_files['secondary_name']);
            $style_name     = phenix_css_font_name($assets_files['style_name']);
            $icons_name     = phenix_css_font_name($assets_files['icons_name']);

            //=====> Each Font Falls Back to the Other One <====//
            $primary_stack   = $primary_name !== $secondary_name ? $primary_name.', '.$secondary_name : $primary_name;
            $secondary_stack = $primary_name !== $secondary_name ? $secondary_name.', '.$primary_name : $secondary_name;

            wp_add_inline_style('phenix-primary-font', implode('', $assets_files['faces']) . 'body, :root {
                    --primary-font: '.$primary_stack.';
                    --secondary-font: '.$secondary_stack.';
                    --style-font: '.$style_name.', '.$primary_name.';
                    --icons-font: "'.$icons_name.'";
                }');
        }
    };

    add_action('wp_enqueue_scripts', 'phenix_optimized_asset');
    add_action('enqueue_block_assets', 'phenix_optimized_asset');
endif;

//====> Optimized Assets Resources <====//
add_filter( 'wp_resource_hints', function( $hints, $relation_type ) {
    //====> Pre-Connect Hints and DNS Prefetch Hints <====//
    if ('preconnect' === $relation_type || 'dns-prefetch' === $relation_type) {
        //====> Google Fonts <====//
        if (get_option('phenix_gfonts') === "on") {
            $hints[] = 'https://fonts.googleapis.com';
            $hints[] = 'https://fonts.gstatic.com';
        }
    }
    //====> Return the Hints <====//
    return $hints;
}, 10, 2);

//=====> Phenix UI for admin screens <=====//
if (!function_exists('phenix_admin_ui')) :
	/**
	 * Phenix components for the plugin's own admin UI: pds-phenix-ui.css (Phenix partials scoped to .pds-ui, no reset),
	 * pds-admin.css (WordPress tokens and plugin-only rules) and, unless $with_js is false, phenix.js without phenix.css.
	 * @since Phenix Blocks 2.0.0
	 * @return void
	*/
	function phenix_admin_ui($with_js = true) {
		$version = PHENIX_BLOCKS_VERSION;
		$rtl = is_rtl() ? '-rtl' : '';
		wp_enqueue_style('phenix-ui', PHENIX_BLOCKS_URL . 'assets/css/pds-phenix-ui' . $rtl . '.css', array(), $version);
		wp_enqueue_style('phenix-admin-ui', PHENIX_BLOCKS_URL . 'assets/css/pds-admin' . $rtl . '.css', array('phenix-ui'), $version);
		if (!$with_js) return;
		phenix_core();
		wp_dequeue_style('phenix-utils');
		wp_dequeue_style('phenix');
	}
endif;

//=====> Editor Canvas CSS <=====//
if (!function_exists('phenix_editor_canvas_style')) :
	/**
	 * Editor-only rules for blocks inside the canvas iframe (outlines, empty-area hints, preview fixes): pds-editor-canvas.css.
	 * enqueue_block_assets runs for the shell and for the canvas; this loads only for the canvas, never on the front end.
	 * @since Phenix Blocks 2.0.0
	 * @return void
	*/
	function phenix_editor_canvas_style() {
		if (!is_admin() || phenix_is_editor_shell()) return;
		wp_enqueue_style('phenix-editor-canvas', PHENIX_BLOCKS_URL . 'assets/css/pds-editor-canvas' . (is_rtl() ? '-rtl' : '') . '.css', array('phenix'), PHENIX_BLOCKS_VERSION);
	}

	add_action('enqueue_block_assets', 'phenix_editor_canvas_style', 20);
endif;

//=====> Phenix Admin CSS <=====//
if (!function_exists('phenix_admin_style') && is_admin()) :
    /**
     * Editor shell and plugin admin pages: admin.css, the .pds-ui admin UI (with its SVG icons) and the admin page scripts
     * @since Phenix Blocks 1.0
     * @return void
    */

    function phenix_admin_style($hook = '') {
        $version = PHENIX_BLOCKS_VERSION;
        $url = plugin_dir_url(__DIR__);
        $rtl = is_rtl() ? '-rtl' : '';
        $is_editor = current_filter() === 'enqueue_block_editor_assets';

        //===> Editor shell: the Phenix controls' own styles (phenix.js comes from enqueue_block_assets there) <===//
        if ($is_editor) {
            wp_enqueue_style('phenix-admin', $url.'assets/css/admin'.$rtl.'.css', array(), $version);
        }

        //===> Phenix components scoped to .pds-ui (inspector panels, admin pages) + the plugin UI sheet <===//
        phenix_admin_ui(!$is_editor);

        //===> The UI icons are SVG masks in pds-admin.css (.pxi-*), so no icon font is loaded for the admin UI; <===//
        //===> the editor shell still gets the site's icon font from phenix_optimized_asset() for the icon picker. <===//

        if ($is_editor) return;

        //===> Plugin admin pages (?page=phenix-*): page tabs, modals, notices and fixes next to phenix.js (selects, uploaders, repeater) <===//
        wp_enqueue_script('phenix-admin-pages', $url.'admin/scripts.js', array('phenix'), $version, true);

        $screen = get_current_screen();

        //===> Design System: loading screen preview <===//
        if ($screen && str_ends_with($screen->id, 'phenix-admin')) wp_enqueue_script('phenix-loading-options', $url.'admin/loading-options.js', array('phenix-admin-pages'), $version, true);

        //===> Data Manager <===//
        if ($screen && str_contains($screen->id, 'phenix-data-collection')) {
            wp_enqueue_script('phenix-parts-options', $url.'admin/parts-options.js', array('phenix-admin-pages', 'wp-i18n'), $version, true);
            wp_set_script_translations('phenix-parts-options', 'pds-blocks');
            wp_enqueue_script('phenix-field-builder', $url.'admin/field-builder.js', array('phenix-admin-pages', 'wp-i18n'), $version, true);
            wp_set_script_translations('phenix-field-builder', 'pds-blocks');
            wp_enqueue_script('phenix-data-collection', $url.'admin/data-collection.js', array('phenix-admin-pages', 'wp-i18n', 'phenix-field-builder'), $version, true);
            wp_set_script_translations('phenix-data-collection', 'pds-blocks');
        }
    }

    //===> Editor shell, and the plugin's admin pages (also pages other code builds with phenix_add_admin_page() under a phenix-* slug) <===//
    add_action('enqueue_block_editor_assets', 'phenix_admin_style');
    if (phenix_is_plugin_page()) {
        add_action('admin_enqueue_scripts', 'phenix_admin_style');
    }
endif;

//====> Translations of the Editor and Admin Scripts <====//
if (!function_exists('phenix_script_translations')) :
    /**
     * Give wp.i18n the plugin's own JavaScript translations (languages/pds-blocks-<locale>.json) once, for all its scripts.
     * A language pack from WordPress.org is printed with each script after it and wins; without the file nothing is added.
     * @since Phenix Blocks 1.9.3
     * @return void
    */
    function phenix_script_translations() {
        $file = PHENIX_BLOCKS_PATH . 'languages/pds-blocks-' . sanitize_file_name(determine_locale()) . '.json';
        $texts = file_exists($file) ? wp_json_file_decode($file, array('associative' => true)) : null;
        if (!is_array($texts)) return;
        wp_add_inline_script('wp-i18n', 'wp.i18n.setLocaleData(' . wp_json_encode($texts, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ',"pds-blocks");', 'after');
    }
    add_action('enqueue_block_editor_assets', 'phenix_script_translations');
    if (phenix_is_plugin_page()) {
        add_action('admin_enqueue_scripts', 'phenix_script_translations');
    }
endif;

//====> Data Manager in the Site Editor (PB-547) <====//
if (!function_exists('phenix_data_manager_editor_assets')) :
    /**
     * The Data Manager sidebar: Site Editor only (not the post editor), for users who can manage options
     * @since Phenix Blocks 2.0.0-alpha.2
     * @return void
    */
    function phenix_data_manager_editor_assets() {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || $screen->id !== 'site-editor' || !current_user_can('manage_options')) return;

        $file = plugin_dir_path(__DIR__).'assets/js/editor/data-manager.asset.php';
        if (!file_exists($file)) return;
        $asset = require $file;

        wp_enqueue_script('phenix-data-manager-editor', plugin_dir_url(__DIR__).'assets/js/editor/data-manager.js', $asset['dependencies'], $asset['version'], true);
        wp_set_script_translations('phenix-data-manager-editor', 'pds-blocks');
        wp_localize_script('phenix-data-manager-editor', 'PhenixDataManager', array('url' => esc_url_raw(admin_url('admin.php?page=phenix-data-collection&phenix-embed=1', 'relative'))));
    }
    add_action('enqueue_block_editor_assets', 'phenix_data_manager_editor_assets');
endif;

//====> Choose on Map: the popup of the Google Maps block (PB-183) <====//
if (!function_exists('phenix_map_picker_data')) :
    /**
     * Pass the map images, search and library addresses of the Choose on Map popup to the editor as window.phenixMapPicker.
     * Nothing is requested before the popup is opened. The phenix_map_picker filter changes the services (OpenStreetMap by
     * default), or turns the popup off with an empty tiles address.
     * @since Phenix Blocks 2.0.0-alpha.2
     * @return void
    */
    function phenix_map_picker_data() {
        $services = (array) apply_filters('phenix_map_picker', array(
            'tiles'       => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
            'search'      => 'https://nominatim.openstreetmap.org/search',
        ));
        $data = array(
            'tiles'       => (string) ($services['tiles'] ?? ''),
            'attribution' => wp_kses((string) ($services['attribution'] ?? ''), array('a' => array('href' => true, 'target' => true, 'rel' => true))),
            'search'      => esc_url_raw((string) ($services['search'] ?? '')),
            'library'     => esc_url_raw(plugin_dir_url(__DIR__) . 'assets/lib/leaflet/'),
        );
        wp_add_inline_script('phenix-blocks-logic', 'window.phenixMapPicker = ' . wp_json_encode($data) . ';', 'before');
    }
    add_action('enqueue_block_editor_assets', 'phenix_map_picker_data');
endif;

//====> Data Manager Embed View: the page without the admin menu, bar and footer, inside the Site Editor window <====//
if (!function_exists('phenix_data_manager_embed')) :
    /**
     * Admin chrome hidden on admin.php?page=phenix-data-collection&phenix-embed=1 (the Site Editor's Data Manager window)
     * @since Phenix Blocks 2.0.0-alpha.2
     * @return void
    */
    function phenix_data_manager_embed() {
        wp_register_style('phenix-data-manager-embed', false, array(), PHENIX_BLOCKS_VERSION);
        wp_enqueue_style('phenix-data-manager-embed');
        wp_add_inline_style('phenix-data-manager-embed', 'html.wp-toolbar{padding-top:0}#wpadminbar,#adminmenumain,#wpfooter,#screen-meta-links,.update-nag,.notice:not(.pds-notice){display:none!important}#wpcontent,#wpbody-content{margin-inline-start:0!important;padding-inline-start:0}#wpbody-content{padding-bottom:20px}.pds-admin-page{margin:0;padding:20px}');
        //===> Tell the Site Editor about saves and Escape (no form open), by postMessage to the same origin <===//
        wp_register_script('phenix-data-manager-embed', false, array(), PHENIX_BLOCKS_VERSION, false);
        wp_enqueue_script('phenix-data-manager-embed');
        wp_add_inline_script('phenix-data-manager-embed', "(function(){if(window.parent===window)return;var send=function(type){window.parent.postMessage({source:'phenix-data-manager',type:type},window.location.origin);},original=window.fetch;window.fetch=function(url,options){if(options&&options.method&&String(options.method).toUpperCase()!=='GET')send('saved');return original.apply(this,arguments);};document.addEventListener('keydown',function(event){if(event.key==='Escape'&&!document.querySelector('.px-modal.active'))send('escape');},true);})();");
    }
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reads the admin page slug to load assets; no action is taken
    if (is_admin() && isset($_GET['page'], $_GET['phenix-embed']) && sanitize_key(wp_unslash($_GET['page'])) === 'phenix-data-collection') {
        add_action('admin_enqueue_scripts', 'phenix_data_manager_embed', 20);
        add_filter('admin_body_class', function ($classes) { return $classes.' pds-embed'; });
    }
endif;

//====> Defer Scripts <====//
if (!function_exists('phenix_defer_scripts')) :
	/**
	 * Defer Scripts
	 * @since Phenix Blocks 1.0
	 * @return void
	*/

    function phenix_defer_scripts($tag, $handle, $src) {
        // Array of script handles to defer
        $async_scripts = array('phenix');
        
        //===> Auto-defer any script that depends on phenix <===//
        global $wp_scripts;
        if (isset($wp_scripts->registered[$handle]) && in_array('phenix', (array) $wp_scripts->registered[$handle]->deps)) {
            $async_scripts[] = $handle;
        }
        
        // Check if the script is enqueued and should be deferred
        if (in_array($handle, $async_scripts) && wp_script_is($handle, 'enqueued')) {
            return str_replace('<script ', '<script defer ', $tag);
        }
    
        // Return the original tag if not deferring
        return $tag;
    }
    
    add_filter('script_loader_tag', 'phenix_defer_scripts', 10, 3);
endif;

//====> Custom Body Classes <====//
if (!function_exists('phenix_body_class')) :
	/**
	 * Defer Scripts
	 * @since Phenix Blocks 1.0
	 * @return void
	*/
    add_filter('body_class', 'phenix_body_class');
    
    /**
     * Add pds-loader to the body classes while the page loader is on
     * @since Phenix Blocks 1.0
     * @return array
    */
    function phenix_body_class( $classes ) {
        if (phenix_loader_enabled()) { $classes[] = 'pds-loader'; }
        return $classes;
    }
endif;

//===> Loading Page <===//
if (!function_exists('phenix_loader_enabled')) :
	/**
	 * Whether the page loader should print on this request
	 * @since Phenix Blocks 2.0.0
	 * @return bool
	*/
	function phenix_loader_enabled() {
		if (get_option('phenix_loading_enable') !== 'on') return false;
		if (is_admin() || wp_doing_ajax() || wp_is_json_request() || (defined('REST_REQUEST') && REST_REQUEST)) return false;
		if (is_feed() || is_embed() || is_customize_preview() || phenix_is_editor_context()) return false;
		return true;
	}

endif;

if (!function_exists('phenix_loader_failsafe')) :
	/**
	 * Loader CSS + tiny hide script, shared by the plugin and theme loaders: enqueued for the head, once per page.
	 * The overlay fades out by CSS after 2.5s even if no script runs.
	 * @since Phenix Blocks 2.0.0 (printed by the loader itself before 2.0.0-alpha.2)
	 * @return void
	*/
	function phenix_loader_failsafe() {
		if (wp_style_is('phenix-loader', 'registered')) return;

		wp_register_style('phenix-loader', false, array(), PHENIX_BLOCKS_VERSION);
		wp_enqueue_style('phenix-loader');
		wp_add_inline_style('phenix-loader', '.px-page-loader{animation:pds-loader-out .4s ease 2.5s forwards}
.pds-page-loader{position:fixed;inset:0;z-index:999999999;display:flex;align-items:center;justify-content:center;text-align:center}
.pds-loaded .px-page-loader{opacity:0;visibility:hidden;pointer-events:none;transition:opacity .3s ease,visibility 0s linear .3s}
@keyframes pds-loader-out{to{opacity:0;visibility:hidden;pointer-events:none}}
.px-page-loader-text{margin:0;font-size:1rem;padding:.625rem .313rem}
.px-page-loader-progress{width:12rem;max-width:80vw;height:5px;margin:1rem auto 0;background:rgba(0,0,0,.15);border-radius:5px;overflow:hidden}
.px-page-loader-progress::before{content:"";display:block;height:100%;width:0;background:var(--primary-color,currentColor);animation:pds-loader-progress 2s ease-out forwards}
.pds-loaded .px-page-loader-progress::before{width:100%}
@keyframes pds-loader-progress{to{width:90%}}
@media (prefers-reduced-motion:reduce){.px-page-loader,.px-page-loader *{transition:none!important;animation-duration:0s!important}}');

		wp_register_script('phenix-loader', false, array(), PHENIX_BLOCKS_VERSION, false);
		wp_enqueue_script('phenix-loader');
		wp_add_inline_script('phenix-loader', "(function(){var d=document.documentElement,h=function(){d.classList.add('pds-loaded')};if(document.readyState!=='loading')h();else document.addEventListener('DOMContentLoaded',h);window.addEventListener('pageshow',h)})();");
	}

	add_action('wp_enqueue_scripts', function () { if (phenix_loader_enabled()) phenix_loader_failsafe(); });

	//===> Cloudflare Rocket Loader must not delay the hide script <===//
	add_filter('wp_inline_script_attributes', function ($attributes) {
		if (($attributes['id'] ?? '') === 'phenix-loader-js-after') $attributes['data-cfasync'] = 'false';
		return $attributes;
	});
endif;

if (!function_exists('phenix_loader_template')) :
	/**
	 * Print the page loader (theme template part or the plugin markup) at the start of the body
	 * @since Phenix Blocks 1.0
	 * @return void
	*/
	function phenix_loader_template() {
        if (!phenix_loader_enabled()) return;
        $theme_loading = (array) get_option("phenix_loading");

        if(isset($theme_loading['theme']) && $theme_loading['theme'] == "on") {
            get_template_part('template-parts/loading');
            phenix_loader_failsafe();
        } else {
            require_once(dirname(__FILE__) . '/loading.php');
            phenix_loader_failsafe();
        }
	}

	add_action('wp_body_open', 'phenix_loader_template');
endif;

//===> Lightbox Template <===//
if (!function_exists('phenix_lightbox_template')) :
	/**
	 * Print the shared lightbox markup in the footer
	 * @since Phenix Blocks 1.0
	 * @return void
	*/
	function phenix_lightbox_template() {
		require_once(dirname(__FILE__) . '/lightbox.php');
	}

	add_action('wp_footer', 'phenix_lightbox_template');
endif;

//===> Loading Media Library Scripts: Phenix admin pages, and post and term screens that have Phenix custom fields (every one of them on sites with the output switch on, as before 2.0.1) <===//
add_action('admin_enqueue_scripts', function ($hook) {
    $has_fields = !empty(get_option('phenix_metabox')) || Phenix_Optimizer::is_on('phenix_output_cleaner');
    if (phenix_is_plugin_page() || $has_fields && in_array($hook, array('post.php', 'post-new.php', 'edit-tags.php', 'term.php'), true)) {
        wp_enqueue_media();
    }
});

//===> Allow GLTF/GLB file upload in WordPress <===//
function phenix_add_gltf_mime_types($mime_types) {
    //====> Add .gltf and .glb (binary gltf) file formats <====//
    $mime_types['gltf'] = 'model/gltf+json';
    $mime_types['glb'] = 'model/gltf-binary';
    return $mime_types;
}

add_filter('upload_mimes', 'phenix_add_gltf_mime_types');

//===> Fix MIME type detection for GLTF/GLB files <===//
function phenix_fix_gltf_mime_type_detection($data, $file, $filename, $mimes) {
    //====> If WordPress thinks it's not a valid file, let's check manually <====//
    if (isset($data['ext']) && $data['ext'] === false) {
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        
        if ($ext === 'gltf') {
            $data['ext'] = 'gltf';
            $data['type'] = 'model/gltf+json';
        } elseif ($ext === 'glb') {
            $data['ext'] = 'glb';
            $data['type'] = 'model/gltf-binary';    
        }
    }
    
    return $data;
}

add_filter('wp_check_filetype_and_ext', 'phenix_fix_gltf_mime_type_detection', 10, 4);
//===> Custom field screens (Data Manager meta boxes on post and term screens) <===//
//===> phenix.js (uploader, selects, repeater) + Phenix components scoped to .pds-ui; the fields keep their native look from pds-admin.css <===//
if (!function_exists('phenix_metabox_screen_assets')) :
	/**
	 * Post and term screens with Data Manager custom fields: the .pds-ui admin UI and phenix.js
	 * @since Phenix Blocks 1.0
	 * @return void
	*/
	function phenix_metabox_screen_assets($hook) {
		if (!in_array($hook, array('post.php', 'post-new.php', 'edit-tags.php', 'term.php'), true)) return;
		$metaboxes = get_option('phenix_metabox');
		if (!is_array($metaboxes) || count($metaboxes) === 0) return;

		phenix_admin_ui();
		wp_enqueue_script('phenix-fields', PHENIX_BLOCKS_URL.'admin/fields.js', array(), PHENIX_BLOCKS_VERSION, true);
	}

	add_action('admin_enqueue_scripts', 'phenix_metabox_screen_assets', 20);
endif;

//=====> Asset Versions from the File <=====//
if (!function_exists('phenix_asset_file_version')) :
	/**
	 * Add the file's modified time to the ?ver of the plugin's own CSS and JS, so a pull or an update that changes a file reloads it even when PHENIX_BLOCKS_VERSION is the same
	 * @since Phenix Blocks 2.0.0
	 * @return string
	*/
	function phenix_asset_file_version($src) {
		//====> Only the Plugin's Own Files with the Plugin Version <====//
		if (!is_string($src) || strpos($src, PHENIX_BLOCKS_URL) !== 0) return $src;
		if (strpos($src, 'ver=' . PHENIX_BLOCKS_VERSION) === false) return $src;

		//====> The File on Disk <====//
		$relative = strtok(substr($src, strlen(PHENIX_BLOCKS_URL)), '?');
		$file     = PHENIX_BLOCKS_PATH . $relative;
		if (!$relative || strpos($relative, '..') !== false || !is_file($file)) return $src;

		//====> Version and Modified Time <====//
		return str_replace('ver=' . PHENIX_BLOCKS_VERSION, 'ver=' . PHENIX_BLOCKS_VERSION . '.' . filemtime($file), $src);
	}
endif;

/*====> Hooks <====*/
add_filter('style_loader_src', 'phenix_asset_file_version');
add_filter('script_loader_src', 'phenix_asset_file_version');
