<?php
/**
  * Plugin Name: Phenix Design System - Blocks
  * Plugin URI: https://github.com/EngCode/phenix-blocks-v2
  * Update URI: https://github.com/EngCode/phenix-blocks-v2
  * Description: Phenix Design System - Blocks Ecosystem for WordPress v7.0+ and block based themes designed for phenix themes.
  * Version: 2.0.1
  * Requires at least: 7.0
  * Requires PHP: 8.0
  * Author: Abdullah.Ramadan
  * Author URI: https://phenixthemes.com
  * License: GPLv2 or later
  * License URI: https://www.gnu.org/licenses/gpl-2.0.html
  * Text Domain: pds-blocks
  * Domain Path: /languages
**/

//=====> Exit if accessed directly <=====//
if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;

//====> Define Constants <====//
if (!defined('PHENIX_BLOCKS_VERSION')) define('PHENIX_BLOCKS_VERSION', '2.0.1');
if (!defined('PHENIX_BLOCKS_URL')) define('PHENIX_BLOCKS_URL', plugin_dir_url(__FILE__));
if (!defined('PHENIX_BLOCKS_PATH')) define('PHENIX_BLOCKS_PATH', plugin_dir_path(__FILE__));
if (!defined('PHENIX_BLOCKS_FLAGS_URL')) define('PHENIX_BLOCKS_FLAGS_URL', 'https://cdn.jsdelivr.net/gh/EngCode/pdb-assets@5ff5564e94cb5940f4bf9e3658d25f8ab252e5bd'); // GitHub package only: npm run dist:wporg removes this line

//===> Activation <===//
/**
 * Activation: runs the phenix_blocks_active action (defaults, countries)
 * @since Phenix Blocks 1.0
 * @return void
*/
function phenix_blocks_activate() {
	if (!current_user_can('activate_plugins')) return;
	do_action('phenix_blocks_active');
}

register_activation_hook(__FILE__, 'phenix_blocks_activate');

//===> Functions other code already defined under a pds_ name still replace the plugin's: left out of the WordPress.org package <===//
if (file_exists(PHENIX_BLOCKS_PATH . 'inc/pds-legacy-functions.php')) require PHENIX_BLOCKS_PATH . 'inc/pds-legacy-functions.php';
//=====> Plugin Options: old names and value cleaning (first: the admin files read options) <=====//
require_once(PHENIX_BLOCKS_PATH . 'inc/pds-options.php');
//=====> Admin Pages <=====//
require_once(PHENIX_BLOCKS_PATH . 'admin/pds-admin.php');
require_once(PHENIX_BLOCKS_PATH . 'admin/pds-default.php');
//=====> Phenix Functions <=====//
require_once(PHENIX_BLOCKS_PATH . 'inc/pds-functions.php');
require_once(PHENIX_BLOCKS_PATH . 'inc/pds-svg-sanitizer.php');
require_once(PHENIX_BLOCKS_PATH . 'inc/pds-optimizer.php');
require_once(PHENIX_BLOCKS_PATH . 'inc/pds-spacing-collector.php');
//===> GitHub updater: left out of the WordPress.org package <===//
if (file_exists(PHENIX_BLOCKS_PATH . 'inc/pds-updater.php')) require_once(PHENIX_BLOCKS_PATH . 'inc/pds-updater.php');
//===> Old names for themes made for older versions: left out of the WordPress.org package <===//
if (file_exists(PHENIX_BLOCKS_PATH . 'inc/pds-legacy.php')) require_once(PHENIX_BLOCKS_PATH . 'inc/pds-legacy.php');
//===> Import: site admins may import posts of a type that is not registered yet <===//
add_filter('phenix_import_unregistered_types', '__return_true'); // GitHub package only: npm run dist:wporg removes this line
//====> Assets and Blocks <====//
require_once(PHENIX_BLOCKS_PATH . 'inc/pds-assets.php');
require_once(PHENIX_BLOCKS_PATH . 'inc/pds-theme-json.php');
require_once(PHENIX_BLOCKS_PATH . 'src/blocks/blocks.php');
require_once(PHENIX_BLOCKS_PATH . 'inc/pds-block-bindings.php');
require_once(PHENIX_BLOCKS_PATH . 'inc/pds-patterns.php');
require_once(PHENIX_BLOCKS_PATH . 'inc/pds-demo.php');
require_once(PHENIX_BLOCKS_PATH . 'inc/pds-abilities.php');
//====> Other Features <====//
require_once(PHENIX_BLOCKS_PATH . 'inc/import-export.php');

//===> WooCommerce Integration (opt-in) <===//
if (!function_exists('phenix_woo_enabled')) :
	/**
	 * True only when the "Enable WooCommerce" option is on and WooCommerce is active
	 * @since Phenix Blocks 2.0.0
	 * @return bool
	*/
	function phenix_woo_enabled() {
		return get_option('phenix_woo_status') === 'on' && class_exists('WooCommerce');
	}

	//===> Load after all plugins, so the WooCommerce check is reliable <===//
	function phenix_woo_load() {
		if (!phenix_woo_enabled()) return;
		require_once(PHENIX_BLOCKS_PATH . 'inc/woo-functions.php');
		require_once(PHENIX_BLOCKS_PATH . 'inc/pds-woocommerce.php');
	}

	add_action('plugins_loaded', 'phenix_woo_load', 20);
endif;

//===> Blocks Patterns Categories <===//
if (!function_exists('phenix_patterns_cats')) :
	/**
	 * Register the Phenix block pattern categories
	 * @since Phenix Blocks 1.0
	 * @return void
	*/
	function phenix_patterns_cats () {
		//===> Blocks Patterns Categories <===//
		$pattern_categories = array(
			'sections' => 'Sections',
			'slides' => 'Hero Slides',
			'cards' => 'Cards',
			'elements' => 'Elements',
			'headers' => 'Headers',
			'pages' => 'General Pages',
			'single' => 'Single Pages',
			'footers' => 'Footers',
			'phenix' => 'Phenix'
		);

		//===> Register Blocks Categories <===//
		foreach ($pattern_categories as $slug => $label) {
			register_block_pattern_category($slug, array('label' => $label));
		}
	}

	add_action('init', 'phenix_patterns_cats');
endif;

//===> Is Editor Context <===//
if (!function_exists('phenix_is_editor_context')) :
	/**
	 * True for block-renderer and template REST requests and iframe previews (the editor), false on the front end
	 * @since Phenix Blocks 1.0
	 * @return bool
	*/
	function phenix_is_editor_context() {
		//====> Inside REST request (covers Gutenberg and Site Editor) <====//
		if (defined('REST_REQUEST') && REST_REQUEST) {
			//===> Get Route <====//
			$route = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '';

			//===> Block editor rendering (Gutenberg) <===//
			if (strpos($route, '/wp/v2/block-renderer/') !== false) { return true; }

			//===> Site editor (FSE) <===//
			if (strpos($route, '/wp/v2/templates/') !== false || strpos($route, '/wp/v2/template-parts/') !== false) { return true; }

			//===> Other REST calls — possibly preview or autosave <===//
			return false;
		}

		//===> Iframe preview (used inside block editors) <===//
		if (function_exists('wp_is_serving_iframe_request') && wp_is_serving_iframe_request()) { return true; }

		//====> Admin dashboard (not REST-based, classic editor or block settings pages) <====//
		// if (is_admin()) { return true; }

		//====> Normal frontend context <====//
		return false;
	}
endif;

//===> The pds_ names of the functions above: left out of the WordPress.org package <===//
if (function_exists('phenix_legacy_functions')) phenix_legacy_functions();
