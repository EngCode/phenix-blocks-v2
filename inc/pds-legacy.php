<?php
/**
 * Old names for themes and small plugins made for older versions of Phenix Blocks: options, functions, classes, constants,
 * hooks, AJAX actions, style and script handles, admin page addresses and the JavaScript globals keep working under the names
 * they had, pds_ up to 2.0.0 and mixed names before that. Only stand-ins: each one hands over to the phenix_ name, and the
 * plugin itself never uses an old name. The pds_ functions are in inc/pds-legacy-functions.php.
 * What cannot work under an old name: remove_action(), remove_filter() and has_filter() with a pds_ function of the plugin,
 * dequeuing a pds- handle, and add_submenu_page() under a pds- page. scripts/scan-old-names.php finds them in a theme.
 * GitHub package only: npm run dist:wporg leaves this file out.
 *
 * @package WordPress
 * @subpackage pds-blocks
 * @since Phenix Blocks 2.0.0-alpha.2
*/

if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;

//====> Constants, Classes and Functions up to 2.0.0 <====//
foreach (array('VERSION', 'URL', 'PATH', 'FLAGS_URL') as $phenix_name) {
    if (defined("PHENIX_BLOCKS_{$phenix_name}") && !defined("PDS_BLOCKS_{$phenix_name}")) define("PDS_BLOCKS_{$phenix_name}", constant("PHENIX_BLOCKS_{$phenix_name}"));
}
foreach (array('Optimizer', 'SVG_Sanitizer', 'Spacing_Collector', 'Updater') as $phenix_name) {
    if (class_exists("Phenix_{$phenix_name}", false) && !class_exists("PDS_{$phenix_name}", false)) class_alias("Phenix_{$phenix_name}", "PDS_{$phenix_name}");
}
unset($phenix_name);

//===> The functions, once all plugin files are loaded <===//
if (!function_exists('phenix_legacy_functions')) :
    /**
     * Give the phenix_ functions loaded so far their pds_ names
     * @since Phenix Blocks 2.0.1
     * @return void
    */
    function phenix_legacy_functions() {
        require PHENIX_BLOCKS_PATH . 'inc/pds-legacy-functions.php';
    }
endif;

//====> Old Option Names: read and write the phenix_ option <====//
foreach (phenix_option_renames() as $phenix_old_option => $phenix_new_option) {
    add_filter("pre_option_{$phenix_old_option}", function ($pre) use ($phenix_new_option) {
        $value = get_option($phenix_new_option, null);
        return $value === null ? $pre : $value;
    });
    //===> A theme that saves the old name saves the phenix_ option <===//
    add_filter("pre_update_option_{$phenix_old_option}", function ($value, $old_value) use ($phenix_new_option) {
        update_option($phenix_new_option, $value);
        return $old_value;
    }, 10, 2);
    add_action("add_option_{$phenix_old_option}", function ($option, $value) use ($phenix_new_option) { update_option($phenix_new_option, $value); }, 10, 2);
}
unset($phenix_old_option, $phenix_new_option);

//====> Old Hooks: what a theme added to the pds_ filters and actions still runs <====//
foreach (array('abilities_public', 'three_utils_url', 'map_picker', 'page_title', 'breadcrumb_items', 'languages', 'import_unregistered_types') as $phenix_hook) {
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- the plugin's own old names
    add_filter("phenix_{$phenix_hook}", function (...$args) use ($phenix_hook) { return apply_filters("pds_{$phenix_hook}", ...$args); }, 10, 9);
}
unset($phenix_hook);
add_action('phenix_blocks_active', function () { do_action('pds_blocks_active'); });

//====> Old AJAX Actions <====//
add_action('wp_ajax_pds_import_posts', 'phenix_import_posts');
add_action('wp_ajax_pds_posts_remover', 'phenix_posts_remover');
add_action('wp_ajax_pds_posts_exporter', 'phenix_posts_exporter');

//====> Old Admin Pages: pages a theme built under a pds- slug keep the plugin's styles, and old links open the new page <====//
add_filter('phenix_admin_page_prefixes', function ($prefixes) { return array_merge((array) $prefixes, array('pds-')); });
add_action('admin_page_access_denied', function () {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reads the page slug of an old link; no action is taken
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
    if (!in_array($page, array('pds-admin', 'pds-data-collection', 'pds-optimization', 'pds-block-migration'), true) || !current_user_can('manage_options')) return;
    wp_safe_redirect(admin_url('admin.php?page=' . str_replace('pds-', 'phenix-', $page)));
    exit;
});

//====> Old Function Names <====//
if (!function_exists('pagination')) :
    /** @deprecated 2.0.0-alpha.2 Use phenix_pagination() */
    function pagination($query, $options = array()) { return phenix_pagination($query, $options); }
endif;

if (!function_exists('get_post_views')) :
    /** @deprecated 2.0.0-alpha.2 Use phenix_get_post_views() */
    function get_post_views($post_id) {
        //===> As before: a post without the counter gets 0, so themes can order posts by it <===//
        if (get_post_meta($post_id, 'post_views_count', true) == '') update_post_meta($post_id, 'post_views_count', '0');
        return phenix_get_post_views($post_id);
    }
endif;

if (!function_exists('get_pds_options_list')) :
    /** @deprecated 2.0.0-alpha.2 Use phenix_get_options_list() */
    function get_pds_options_list() { return phenix_get_options_list(); }
endif;

if (!function_exists('create_pds_options')) :
    /** @deprecated 1.9.1 Use phenix_create_options() */
    function create_pds_options() { phenix_create_options(); }
endif;

//====> Old Renderer Helpers <====//
if (!function_exists('PxToREM')) :
    /** @deprecated 1.9.1 Use phenix_px_to_rem() */
    function PxToREM($size, $base = 16) { return phenix_px_to_rem($size, $base); }
endif;

if (!function_exists('isObjectVal')) :
    /** @deprecated 1.9.1 Use phenix_is_object_val() */
    function isObjectVal($option_value) { return phenix_is_object_val($option_value); }
endif;

if (!function_exists('isBooleanVal')) :
    /** @deprecated 1.9.1 Use phenix_is_boolean_val() */
    function isBooleanVal($option_value) { return phenix_is_boolean_val($option_value); }
endif;

if (!function_exists('isNormalValue')) :
    /** @deprecated 1.9.1 Use phenix_is_normal_value() */
    function isNormalValue($option_value) { return phenix_is_normal_value($option_value); }
endif;

if (!function_exists('colsRender')) :
    /** @deprecated 1.9.1 Use phenix_cols_render() */
    function colsRender($size) { return phenix_cols_render($size); }
endif;

//====> Old Block Render Functions <====//
if (!function_exists('px_query_render')) :
    /** @deprecated 1.9.1 Use phenix_query_render() */
    function px_query_render($block_attributes, $content = '', $block = null) { return phenix_query_render($block_attributes, $content, $block); }

    /** @deprecated 1.9.1 Use phenix_query_render_legacy() */
    function px_query_render_legacy($block_attributes) { return phenix_query_render_legacy($block_attributes); }

    /** @deprecated 1.9.1 Use phenix_navigation_render() */
    function px_navigation_render($block_attributes, $content = '') { return phenix_navigation_render($block_attributes, $content); }

    /** @deprecated 1.9.1 Use phenix_page_head_render() */
    function px_head_render($block_attributes, $content = '') { return phenix_page_head_render($block_attributes, $content); }

    /** @deprecated 1.9.1 Use phenix_theme_part_render() */
    function px_theme_part_render($block_attributes, $content = '') { return phenix_theme_part_render($block_attributes, $content); }

    /** @deprecated 1.9.1 Use phenix_logical_block_render() */
    function px_logical_block_render($block_attributes, $content = '') { return phenix_logical_block_render($block_attributes, $content); }

    /** @deprecated 1.9.1 Use phenix_users_query_render() */
    function px_users_query_render($block_attributes, $content = '') { return phenix_users_query_render($block_attributes, $content); }

    /** @deprecated 1.9.1 Use phenix_custom_code_render() */
    function px_custom_code_render($block_attributes, $content = '') { return phenix_custom_code_render($block_attributes, $content); }
endif;

//====> WooCommerce: loaded later, so its old functions and AJAX actions come later too <====//
add_action('plugins_loaded', function () {
    if (!function_exists('phenix_woo_enabled') || !phenix_woo_enabled()) return;
    phenix_legacy_functions();

    if (!function_exists('get_product_price_data')) :
        /** @deprecated 2.0.0-alpha.2 Use phenix_get_product_price_data() */
        function get_product_price_data($product) { return phenix_get_product_price_data($product); }
    endif;

    if (!function_exists('woo_scripts_optimize')) :
        /** @deprecated 1.9.1 Use phenix_woo_scripts_optimize() */
        function woo_scripts_optimize() { phenix_woo_scripts_optimize(); }
    endif;

    add_action('wp_ajax_update_cart', 'phenix_woocommerce_update_cart');
    add_action('wp_ajax_nopriv_update_cart', 'phenix_woocommerce_update_cart');
    add_action('wp_ajax_pds_update_cart', 'phenix_woocommerce_update_cart');
    add_action('wp_ajax_nopriv_pds_update_cart', 'phenix_woocommerce_update_cart');
    add_action('wp_ajax_pds_get_product', 'phenix_get_product_callback');
    add_action('wp_ajax_nopriv_pds_get_product', 'phenix_get_product_callback');
}, 21);

//====> Old Style and Script Handles, and the Old JavaScript Globals <====//
if (!function_exists('phenix_legacy_handles')) :
    /**
     * Keep the old handles for styles and scripts that depend on them: each one is empty and brings the new handle.
     * window.PDS_WP_KEY, PdsAdmin and PdsFieldBuilder are the same objects as the new globals.
     * @since Phenix Blocks 2.0.1
     * @return void
    */
    function phenix_legacy_handles() {
        $styles = array('fontawesome' => 'phenix-icon-font', 'pds-phenix-ui' => 'phenix-ui');
        foreach (array('icon-font', 'primary-font', 'secondary-font', 'style-font', 'admin', 'admin-ui', 'editor-canvas') as $name) $styles["pds-{$name}"] = "phenix-{$name}";
        foreach ($styles as $old => $new) {
            if (wp_style_is($new, 'registered') && !wp_style_is($old, 'registered')) wp_register_style($old, false, array($new), PHENIX_BLOCKS_VERSION);
        }

        foreach (array('admin-pages', 'data-collection', 'field-builder', 'parts-options', 'loading-options', 'woocommerce', 'blocks-logic', 'blocks-data', 'blocks-legacy') as $name) {
            if (wp_script_is("phenix-{$name}", 'registered') && !wp_script_is("pds-{$name}", 'registered')) wp_register_script("pds-{$name}", false, array("phenix-{$name}"), PHENIX_BLOCKS_VERSION, true);
        }

        //===> Once for each script <===//
        static $globals = array();
        foreach (array('phenix' => array('window.PDS_WP_KEY=window.PHENIX_WP_KEY;', 'before'), 'phenix-admin-pages' => array('window.PdsAdmin=window.PhenixAdmin;', 'after'), 'phenix-field-builder' => array('window.PdsFieldBuilder=window.PhenixFieldBuilder;', 'after')) as $handle => $code) {
            if (isset($globals[$handle]) || !wp_script_is($handle, 'registered')) continue;
            $globals[$handle] = wp_add_inline_script($handle, ...$code);
        }
    }

    foreach (array('wp_enqueue_scripts', 'admin_enqueue_scripts', 'enqueue_block_assets') as $phenix_hook) { add_action($phenix_hook, 'phenix_legacy_handles', 11); }
    unset($phenix_hook);
endif;
