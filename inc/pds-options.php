<?php
/**
 * Plugin options: the phenix_ names of options saved under an older name (pds_ up to 2.0.0), and the cleaning of every saved value.
 * Loaded first, before anything reads an option.
 *
 * @package WordPress
 * @subpackage pds-blocks
 * @since Phenix Blocks 2.0.0-alpha.2
*/

if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;

//====> Old Option Names <====//
if (!function_exists('phenix_option_renames')) :
    /**
     * Every option saved under an older name, as old name => new name. Up to 2.0.0 the options started with pds_, and 13 of
     * them had no prefix up to 1.9.0. When a site has both, the pds_ one is newer: it comes first.
     * @since Phenix Blocks 2.0.0-alpha.2
     * @param bool $unprefixed also the 13 names without a prefix
     * @return array
    */
    function phenix_option_renames($unprefixed = true) {
        static $renames = null;
        if ($renames === null) {
            $renames = array();
            //===> The names saved up to 2.0.0; an option added later never had an old name <===//
            foreach (array(
                'types', 'metabox', 'taxonomies', 'menu_locations', 'block_patterns', 'users_roles', 'theme_parts',
                'countries_list', 'theme_templates', 'templates_meta', 'parts_meta', 'custom_pallete', 'custom_fonts',
                'gfonts', 'template_parts', 'fonts', 'icon_font', 'icon_font_key', 'gfonts_api_key', 'reset', 'loading',
                'loading_enable', 'head_cleaner', 'wpc7_cleaner', 'newsletter_css', 'jquery_remove', 'blocks_optimizer',
                'remove_layout_support', 'full_width_sections', 'excerpt_length', 'woo_css', 'woo_js', 'woo_status',
                'enable_thumbnails_sizes', 'image_sizes', 'keep_original_images', 'remove_adminbar_spacing',
                'image_metadata', 'remove_menu_ids', 'missing_image_alt', 'output_cleaner', 'update_prerelease',
                'patterns_map', 'patterns_pending', 'flush_rewrite', 'demo_content', 'defaults_version',
            ) as $name) { $renames["pds_{$name}"] = "phenix_{$name}"; }
        }
        if (!$unprefixed) return $renames;

        $older = array();
        foreach (array(
            'menu_locations', 'block_patterns', 'users_roles', 'theme_parts', 'countries_list', 'theme_templates', 'templates_meta',
            'head_cleaner', 'wpc7_cleaner', 'newsletter_css', 'jquery_remove', 'blocks_optimizer', 'excerpt_length',
        ) as $name) { $older[$name] = "phenix_{$name}"; }
        return $renames + $older;
    }
endif;

//====> New or Existing Site <====//
if (!function_exists('phenix_site_ran_before')) :
    /**
     * Whether this site already ran Phenix Blocks: any version stored some of these options, under their pds_ names up to 2.0.0
     * @since Phenix Blocks 2.0.0-alpha.2
     * @return bool
    */
    function phenix_site_ran_before() {
        foreach (array('phenix_', 'pds_') as $prefix) {
            foreach (array('defaults_version', 'types', 'fonts', 'icon_font') as $option) {
                if (get_option($prefix . $option, null) !== null) return true;
            }
        }
        return false;
    }
endif;

//====> Copy the Old Options Once <====//
if (!function_exists('phenix_options_migrate')) :
    /**
     * Bring a site from an older version up to date, once per site and only on sites that already ran Phenix Blocks: copy the
     * values saved under the old names to the phenix_ names (the old rows stay but are no longer autoloaded). A site from
     * 1.9.0 or older also keeps the page loader on where 1.x printed it, and gets back the core image sizes 1.x set to 0.
     * @since Phenix Blocks 2.0.0-alpha.2
     * @return void
    */
    function phenix_options_migrate() {
        if (get_option('phenix_options_moved')) return;

        //===> The names without a prefix are generic: on a site that never ran Phenix Blocks they belong to other code <===//
        if (phenix_site_ran_before()) {
            //===> 1.9.1 to 2.0.0 already copied the names without a prefix; since then only the pds_ ones count <===//
            $from_1x = !get_option('pds_options_prefixed');

            //===> Requests can arrive together: look in the database again, so add_option() sees what another one saved <===//
            wp_cache_delete('notoptions', 'options');
            wp_cache_delete('alloptions', 'options');

            $moved = array('pds_options_prefixed' => false);
            foreach (phenix_option_renames($from_1x) as $old => $new) {
                $value = get_option($old, null);
                if ($value === null) continue;
                //===> add_option() leaves a value already saved under the new name alone <===//
                add_option($new, $value, '', in_array($new, array('phenix_block_patterns', 'phenix_demo_content'), true) ? false : null);
                $moved[$old] = false;
            }
            wp_set_option_autoload_values($moved);

            if ($from_1x) {
                //===> Page Loader: 1.x printed it everywhere and had no switch <===//
                if (is_array(get_option('phenix_loading'))) add_option('phenix_loading_enable', 'on');

                //===> Core Image Sizes: 1.x (before 1.7.0) zeroed all four together; anything else is the site's own choice <===//
                $core_sizes = array('thumbnail' => array(150, 150), 'medium' => array(300, 300), 'medium_large' => array(768, 0), 'large' => array(1024, 1024));
                $zeroed = true;
                foreach ($core_sizes as $size => $dimensions) {
                    if ((int) get_option("{$size}_size_w") > 0 || (int) get_option("{$size}_size_h") > 0) $zeroed = false;
                }
                if ($zeroed) {
                    foreach ($core_sizes as $size => $dimensions) {
                        update_option("{$size}_size_w", $dimensions[0]);
                        update_option("{$size}_size_h", $dimensions[1]);
                    }
                    add_option('phenix_keep_original_images', 'on');
                }
            }

            //===> When another request saved a new name first, add_option() writes nothing and this request still remembers the
            //     option as missing. Forget that, so it reads the saved value, and the default options
            //     (phenix_blocks_default_values) do not overwrite it. <===//
            wp_cache_delete('notoptions', 'options');
            wp_cache_delete('alloptions', 'options');
        }

        update_option('phenix_options_moved', '1', true);
    }

    phenix_options_migrate();
endif;

//====> Defaults Only Existing Sites Keep <====//
if (!function_exists('phenix_options_keep_defaults')) :
    /**
     * New sites start without the old sample data (pds-defaults.json). A site that already ran Phenix Blocks and
     * never stored one of these options was using its old default: store that value (pds-defaults-existing.json) for it, on the
     * first load of a new version. A stored value is never changed.
     * In pds-defaults.json these options come before the ones phenix_site_ran_before() reads, so a new site being set up by
     * another request at the same moment is never taken for an existing one.
     * Activation adds the defaults again on the same version, so it runs this first ($force).
     * @since Phenix Blocks 2.0.0-alpha.2
     * @return void
    */
    function phenix_options_keep_defaults($force = false) {
        if ((!$force && get_option('phenix_defaults_version') === PHENIX_BLOCKS_VERSION) || !phenix_site_ran_before()) return;

        //===> Requests can arrive together: look in the database again before adding and after <===//
        wp_cache_delete('notoptions', 'options');
        wp_cache_delete('alloptions', 'options');
        $added = false;
        foreach ((array) json_decode((string) file_get_contents(PHENIX_BLOCKS_PATH . 'assets/json/pds-defaults-existing.json')) as $option => $value) {
            if (get_option($option, null) !== null) continue;
            add_option($option, $value, '', $option === 'phenix_block_patterns' ? false : null);
            $added = true;
        }
        if (!$added) return;
        wp_cache_delete('notoptions', 'options');
        wp_cache_delete('alloptions', 'options');
    }

    phenix_options_keep_defaults();
endif;

//====> Clean a Saved Value <====//
if (!function_exists('phenix_clean_value')) :
    /**
     * Clean a value of any shape: text is stripped of tags, numbers and switches keep their type, lists are cleaned item by item
     * @since Phenix Blocks 2.0.0-alpha.2
     * @return mixed
    */
    function phenix_clean_value($value) {
        if ($value === null || is_bool($value) || is_int($value) || is_float($value)) return $value;
        if (is_object($value)) $value = get_object_vars($value);
        if (is_array($value)) {
            $clean = array();
            foreach ($value as $key => $item) { $clean[is_int($key) ? $key : sanitize_text_field($key)] = phenix_clean_value($item); }
            return $clean;
        }
        //===> sanitize_textarea_field() drops %XX, which encoded (Arabic) slugs and URLs need <===//
        if (preg_match('/%[a-f0-9]{2}/i', (string) $value)) return trim(wp_strip_all_tags(wp_check_invalid_utf8((string) $value)));
        return sanitize_textarea_field((string) $value);
    }
endif;

//====> On/Off Options <====//
if (!function_exists('phenix_switch_options')) :
    /**
     * The options that are a switch: saved as "on", or empty for off
     * @since Phenix Blocks 2.0.1
     * @return array
    */
    function phenix_switch_options() {
        return array(
            'phenix_gfonts', 'phenix_loading_enable', 'phenix_head_cleaner', 'phenix_output_cleaner', 'phenix_wpc7_cleaner', 'phenix_newsletter_css',
            'phenix_jquery_remove', 'phenix_blocks_optimizer', 'phenix_remove_layout_support', 'phenix_full_width_sections', 'phenix_woo_css',
            'phenix_woo_js', 'phenix_woo_status', 'phenix_enable_thumbnails_sizes', 'phenix_keep_original_images', 'phenix_remove_adminbar_spacing',
            'phenix_image_metadata', 'phenix_remove_menu_ids', 'phenix_missing_image_alt', 'phenix_update_prerelease',
        );
    }
endif;

//====> Clean a Setting from a Settings Form <====//
if (!function_exists('phenix_sanitize_setting')) :
    /**
     * The sanitize_callback of every register_setting(): the option being saved is the one its sanitize_option_{name} filter
     * runs for, and phenix_sanitize_option_value() cleans the value for that option
     * @since Phenix Blocks 2.0.1
     * @return mixed
    */
    function phenix_sanitize_setting($value) {
        return phenix_sanitize_option_value(preg_replace('/^sanitize_option_/', '', (string) current_filter()), $value);
    }
endif;

if (!function_exists('phenix_sanitize_option_value')) :
    /**
     * Clean the value of a plugin option before it is saved: the settings forms (register_setting) and the /options endpoint use it
     * @since Phenix Blocks 2.0.0-alpha.2
     * @return mixed
    */
    function phenix_sanitize_option_value($option, $value) {
        //===> Switches: "on" or empty; never saved (an export has false) stays that way <===//
        if (in_array($option, phenix_switch_options(), true)) return $value === 'on' || $value === true ? 'on' : ($value === false ? false : '');

        switch ($option) {
            case 'phenix_custom_fonts':
                return phenix_sanitize_custom_fonts($value);

            //===> A number of words, or empty for the default <===//
            case 'phenix_excerpt_length':
                return $value === null || $value === '' ? '' : absint($value);

            //===> A font file name, and the name of an option to reset (or "off") <===//
            case 'phenix_icon_font':
            case 'phenix_reset':
                return is_string($value) ? sanitize_key($value) : '';

            //===> A Google API key: letters, numbers, hyphens and underscores <===//
            case 'phenix_gfonts_api_key':
                return is_scalar($value) ? (string) preg_replace('/[^A-Za-z0-9_-]/', '', (string) $value) : '';

            //===> Font names are printed in the font CSS <===//
            case 'phenix_fonts':
                $fonts = array();
                foreach ((array) $value as $key => $font) { $fonts[sanitize_key($key)] = phenix_css_font_name($font); }
                return $fonts;

            //===> Loading screen: its Custom HTML keeps the tags a post may have <===//
            case 'phenix_loading':
                $value = (array) $value;
                $clean = phenix_clean_value($value);
                if (isset($value['code'])) $clean['code'] = trim(wp_kses_post(is_scalar($value['code']) ? (string) $value['code'] : ''));
                if (isset($value['image'])) $clean['image'] = is_scalar($value['image']) ? esc_url_raw((string) $value['image']) : '';
                return $clean;

            //===> Old Data Manager patterns: block markup, filtered unless the user may post any HTML <===//
            case 'phenix_block_patterns':
                if (!is_array($value)) return array();
                $patterns = array();
                foreach ($value as $index => $pattern) {
                    $pattern = (array) $pattern;
                    $patterns[$index] = phenix_clean_value($pattern);
                    if (isset($pattern['content'])) {
                        $content = (string) $pattern['content'];
                        $patterns[$index]['content'] = current_user_can('unfiltered_html') ? $content : wp_kses_post($content);
                    }
                }
                return $patterns;
        }

        return phenix_clean_value($value);
    }
endif;

//====> Font Name for CSS <====//
if (!function_exists('phenix_css_font_name')) :
    /**
     * A font name that is safe inside a style tag: letters, numbers, spaces, hyphens and underscores only
     * @since Phenix Blocks 2.0.0-alpha.2
     * @return string
    */
    function phenix_css_font_name($name) {
        return trim((string) preg_replace('/[^\p{L}\p{M}\p{N} _-]/u', '', is_scalar($name) ? (string) $name : ''));
    }
endif;
