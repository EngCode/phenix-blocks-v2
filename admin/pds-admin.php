<?php
    /**
     * Main Admin Page for Phenix Blocks
     * @since Phenix WP 1.0
     * @return void
    */

    if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;
    
    //=====> Phenix Blocks Admin <=====//
    if (!function_exists('phenix_admin_menu')) :
        /**
         * Add the Design System, Data Manager and Optimization admin pages; with phenix_output_cleaner on, also copy Comments and Core Updates in the admin menu
         * @since Phenix Blocks 1.0
         * @return void
        */

        function phenix_admin_menu() {
            
            //===> General Settings <===//
            add_menu_page(
                __('Phenix Settings', "pds-blocks"),
                __('Design System', "pds-blocks"),
                'manage_options',
                'phenix-admin',
                'phenix_admin_page',
                plugin_dir_url(__DIR__).'assets/img/px-logo/px-dashicon.svg', 60
            );
            
            //===> Data Collection <===//
            add_submenu_page('phenix-admin',
                __('Phenix Data Manager', "pds-blocks"),
                __('Data Manager', "pds-blocks"),
                'manage_options',
                'phenix-data-collection',
                'phenix_data_collection'
            );

            //===> Optimization <===//
            add_submenu_page('phenix-admin',
                __('Phenix Optimization', "pds-blocks"),
                __('Optimization', "pds-blocks"),
                'manage_options',
                'phenix-optimization',
                'phenix_optimization_page'
            );

            //===> Changes to Other Menus: only with the output switch on, so a new site keeps its menus as they are <===//
            if (!Phenix_Optimizer::is_on('phenix_output_cleaner')) return;

            //===> Remove Menu Items <===//
            // $removable = ['edit-comments.php'];
            // foreach ($removable as $item) { remove_menu_page($item); }

            //===> Remove Sub Menu Items <===//
            $removable_sub = [
                ['blocks-product-editor-for-woocommerce', 'wp-support-forum']
            ];

            foreach ($removable_sub as $item) { remove_submenu_page(...$item); }

            //===> Organize Menu Items <===//
            $movable = [
                ['users.php', null, __('Comments', "pds-blocks"), 'manage_options', 'edit-comments.php'],
                ['options-general.php', null, __('Core Updates', "pds-blocks"), 'manage_options', 'update-core.php'],
            ];

            foreach ($movable as $item) { add_submenu_page(...$item); }
        }

        add_action('admin_menu', 'phenix_admin_menu', 99);
    endif;

    //====> Include Admin Components <====//
    include(dirname(__FILE__) . '/modules/toggle-controls.php');
    //====> Include Tools Modules <====//
    include(dirname(__FILE__) . '/modules/api-creator.php');
    include(dirname(__FILE__) . '/modules/cpt-creator.php');
    include(dirname(__FILE__) . '/modules/tax-creator.php');
    include(dirname(__FILE__) . '/modules/page-creator.php');
    include(dirname(__FILE__) . '/modules/metabox-creator.php');
    include(dirname(__FILE__) . '/modules/pattern-creator.php');
    include(dirname(__FILE__) . '/modules/patterns-migration.php');
    include(dirname(__FILE__) . '/modules/block-migration.php');

    /**===> Options List { properties by order }
     *** option_name,
     *** option_page,
     *** show_in_rest,
     *** type (register_setting)
    <===*/
    /**
     * The plugin options: array(name, settings group, readable/writable through the /options endpoint, value type)
     * @since Phenix Blocks 1.0
     * @return array
    */
    function phenix_get_options_list() {
        //===> .... <===//
        $phenix_options = array(
            //===> Data Collection <===//
            array('phenix_types', 'phenix-data-collection', true, 'array'),
            array('phenix_metabox', 'phenix-data-collection', true, 'array'),
            array('phenix_taxonomies', 'phenix-data-collection', true, 'array'),
            array('phenix_menu_locations', 'phenix-data-collection', true, 'array'),
            //===> Old Data Manager patterns: no screen since PB-315; kept so imports of older data are copied to editor patterns <===//
            array('phenix_block_patterns', 'phenix-data-collection', true, 'array'),
            array('phenix_users_roles', 'phenix-data-collection', true, 'array'),
            array('phenix_theme_parts', 'phenix-data-collection', true, 'array'),
            array('phenix_countries_list', 'phenix-data-collection', true, 'array'),
            array('phenix_theme_templates', 'phenix-data-collection', true, 'string'),
            array('phenix_templates_meta', 'phenix-data-collection', true, 'array'),
            array('phenix_parts_meta', 'phenix-data-collection', true, 'array'),
            array('phenix_custom_pallete', 'phenix-data-collection', true, 'string'),
    
            //===> General Settings <===//
            array('phenix_gfonts', 'phenix-admin', true, 'string'),
            array('phenix_template_parts', 'phenix-general', true, 'string'),
            array('phenix_fonts', 'phenix-admin', true, 'array'),
            array('phenix_custom_fonts', 'phenix-admin', true, 'array'),
            array('phenix_icon_font', 'phenix-admin', true, 'string'),
            array('phenix_icon_font_key', 'phenix-admin', true, 'string'),
            array('phenix_gfonts_api_key', 'phenix-admin', true, 'string'),
            array('phenix_reset', 'phenix-data-collection', true, 'string'),

            //===> Loading Screen (Design System page) <===//
            array('phenix_loading', 'phenix-admin', true, 'array'),
            array('phenix_loading_enable', 'phenix-admin', true, 'string'),
    
            //===> Optimization (Optimization page, its own form: a save on one page leaves the other page's options alone) <===//
            array('phenix_head_cleaner', 'phenix-optimization', true, 'string'),
            array('phenix_output_cleaner', 'phenix-optimization', true, 'string'),
            array('phenix_wpc7_cleaner', 'phenix-optimization', true, 'string'),
            array('phenix_newsletter_css', 'phenix-optimization', true, 'string'),
            array('phenix_jquery_remove', 'phenix-optimization', true, 'string'),
            array('phenix_blocks_optimizer', 'phenix-optimization', true, 'string'),
            array('phenix_remove_layout_support', 'phenix-optimization', true, 'string'),
            array('phenix_full_width_sections', 'phenix-optimization', true, 'string'),
            array('phenix_excerpt_length', 'phenix-optimization', true, 'integer'),
            array('phenix_woo_css', 'phenix-optimization', true, 'string'),
            array('phenix_woo_js', 'phenix-optimization', true, 'string'),
            array('phenix_woo_status', 'phenix-optimization', true, 'string'),
            array('phenix_enable_thumbnails_sizes', 'phenix-optimization', true, 'string'),
            array('phenix_image_sizes', 'phenix-optimization', true, 'array'),
            array('phenix_keep_original_images', 'phenix-optimization', true, 'string'),
            array('phenix_remove_adminbar_spacing', 'phenix-optimization', true, 'string'),
            array('phenix_image_metadata', 'phenix-optimization', true, 'string'),
            array('phenix_remove_menu_ids', 'phenix-optimization', true, 'string'),
            array('phenix_missing_image_alt', 'phenix-optimization', true, 'string'),
            array('phenix_update_prerelease', 'phenix-optimization', true, 'string'),
        );

        //===> Return Options <===//
        return $phenix_options;
    }

    //====> Create Options <====//
    /**
     * Register every plugin option with register_setting(), only on options.php (where the plugin's settings forms are saved)
     * @since Phenix Blocks 1.0
     * @return void
    */
    function phenix_create_options() {
        //===> The settings are only needed to save the forms; the /options endpoint and get_option() don't use them <===//
        global $pagenow;
        if ($pagenow !== 'options.php') return;

        //===> Grape Options List <===//
        $phenix_options_list = phenix_get_options_list();

        //===> Register Options <===//
        foreach ($phenix_options_list as $option) {
            //===> Register the Option: every value is cleaned before it is saved (inc/pds-options.php) <===//
            register_setting($option[1], $option[0], array('type' => $option[3], 'sanitize_callback' => 'phenix_sanitize_setting'));
        }
    }

    add_action('admin_init', 'phenix_create_options');

    //====> Phenix Admin [General Settings] <====//
    if (!function_exists('phenix_admin_page')) :
        /**
         * Design System screen (admin/main.php)
         * @since Phenix Blocks 1.0
         * @return void
        */

        function phenix_admin_page () {
            include(dirname(__FILE__) . '/main.php');
        };
    endif;

    //====> Phenix Admin [Optimization] <====//
    if (!function_exists('phenix_optimization_page')) :
        /**
         * Optimization screen (admin/optimization.php)
         * @since Phenix Blocks 1.8.1
         * @return void
        */
        function phenix_optimization_page () {
            include(dirname(__FILE__) . '/optimization.php');
        };
    endif;

    //====> Phenix Admin [Data Collection] <====//
    if (!function_exists('phenix_data_collection')) :
        /**
         * Create Admin Pages for Phenix Blocks
         * @since Phenix Blocks 1.0
         * @return void
        */

        //===> Data Collection <===//
        /**
         * Data Manager screen (admin/data-collection.php)
         * @since Phenix Blocks 1.0
         * @return void
        */
        function phenix_data_collection () {
            include(dirname(__FILE__) . '/data-collection.php');
        };
    endif;

    //====> API Endpoint for [All Options] <====//
    add_action('rest_api_init', function() {
        //====> Create PDS Endpoint ====//
        phenix_add_api(array(
            "api_slug"   => '/options',
            //===> Data Parameters <===//
            "api_props"  => array('options' => [
				'validate_callback' => function( $param, $request, $key ) {
					return is_array($param);
				},
			]),
            //===> Reading Permission (the block editor reads it) <===//
            "read_prem"  => function () {
                return current_user_can('edit_posts');
            },
            //===> Editing Permission <===//
            "write_prem" => function () {
                $nonce = isset($_SERVER['HTTP_X_WP_NONCE']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_X_WP_NONCE'])) : '';
                if (!wp_verify_nonce($nonce, 'wp_rest')) return false;
                return current_user_can('manage_options');
            },
            //===> Get Option Method <===//
            "get_method" => function($request) {
                $phenix_options_list = phenix_get_options_list();
                //===> Define Options List <===//
                $current_options = array();

                //===> Get Option Value <===//
                foreach ($phenix_options_list as $option) {
                    //===> Define Data <===//
                    $option_name = $option[0];
                    $option_api  = false;
                    if (isset($option[2])) { $option_api = $option[2]; }

                    //===> The Google Fonts key is for admins only <===//
                    if ($option_name === 'phenix_gfonts_api_key' && !current_user_can('manage_options')) { continue; }

                    //===> Options with API Enabled <===// 
                    if ($option_api) {
                        $current_options[$option_name] = get_option($option_name);
                    }
                }

                //===> Return Options <===//
                return $current_options;
            },
            //===> Set Option Method <===//
            "set_method" => function($request) {
                //===> Get Request Data <===//
                $params = $request->get_params();

                //===> Set Response Data <===//
                $response = array();
                $response['response'] = 'Success Data has been Set.';

                //===> Only the Plugin's Own Options (with API enabled) can be Saved <===//
                $allowed = array();
                foreach (phenix_get_options_list() as $option) {
                    if (!empty($option[2])) { $allowed[] = $option[0]; }
                }

                //===> Update Options <===//
                $response['data'] = array();
                $response['skipped'] = array();
                $renamed = phenix_option_renames();
                foreach ($params as $option => $value) {
                    //===> Exports of older versions use the old names; a value under the new name in the same file wins <===//
                    if (isset($renamed[$option])) {
                        if (array_key_exists($renamed[$option], $params)) continue;
                        $option = $renamed[$option];
                    }
                    if (in_array($option, $allowed, true)) {
                        $value = phenix_sanitize_option_value($option, $value);
                        //===> Patterns Hold Full Markup: Never Autoloaded (PB-199) <===//
                        update_option($option, $value, $option === 'phenix_block_patterns' ? false : null);
                        $response['data'][$option] = $value;
                    } else {
                        $response['skipped'][] = $option;
                    }
                }

                //===> Return Success <===//
                return $response;
            },
        ));
    });

    //====> Set Menu Locations <====//
    if (get_option("phenix_menu_locations")) {
        //===> Get Current Locations
        $phenix_current_locations = get_option("phenix_menu_locations");

        //===> Menu Locations Fallback <===//
        if (!$phenix_current_locations[0]) {
            //===> Create new Menu Format <====//
            $phenix_menu_locations = array();
            //===> Add the Previous Menu Data <===//
            foreach ($phenix_current_locations as $phenix_key => $phenix_value) {
                array_push($phenix_menu_locations, array('title' => $phenix_value, 'name'  => $phenix_key));
            }
            //===> Update the Menu Locations <===//
            update_option("phenix_menu_locations", $phenix_menu_locations);
        } else {
            //====> Set Menu Locations <====//
            foreach ($phenix_current_locations as $phenix_location) {
                $phenix_location = (array) $phenix_location;
                register_nav_menu($phenix_location['name'], $phenix_location['title']);
            }
        }
    }

    //===> Set Post-Types <===//
    if (get_option('phenix_types')) :
        //===> Define GB Types <===//
        $phenix_gb_cpt = array();
        global $phenix_gb_cpt;

        //===> Get Post-Types <===//
        foreach(get_option('phenix_types') as $phenix_post_type) {
            $phenix_post_type = (array) $phenix_post_type;
            //===> if is Posts Disable Core <===//
            if ($phenix_post_type["name"] == "post") {
                add_action('admin_menu', function() {
                    remove_menu_page('edit.php'); 
                });
            }

            //===> if the Post-Type is Enabled <===//
            if(isset($phenix_post_type['enable']) && $phenix_post_type['enable'] == true) {
                phenix_cpt_create($phenix_post_type);
            }

            //===> Disable Gutenberg for the Post-Type <===//
            if (isset($phenix_post_type['disable-editor']) && $phenix_post_type['disable-editor'] === true) {
                $phenix_gb_cpt[$phenix_post_type["name"]] = $phenix_post_type['disable-editor'];
            }

            //===> Register Strings for Translation <===//
            if (function_exists('pll_register_string')) {
                pll_register_string("phenix-blocks", $phenix_post_type["label"]);
                if (phenix_data_label_singular($phenix_post_type)) pll_register_string("phenix-blocks", phenix_data_label_singular($phenix_post_type));

                if (isset($phenix_post_type["rewrite"])) {
                    pll_register_string("phenix-blocks", $phenix_post_type["rewrite"]);
                }
            }
        }

        //====> Disable Editor for Specific Types <====//
        add_filter('use_block_editor_for_post_type', function ($status, $type) use ($phenix_gb_cpt) {
            //===> if the Post-Type has Editor Disabled <===//
            if (isset($phenix_gb_cpt[$type]) && $phenix_gb_cpt[$type] === true) return false;
            //===> Else Return the Status <===//
            return $status;
        }, 10, 2);
    endif;

    //===> Set Taxonomies <===//
    if (get_option('phenix_taxonomies')) :
        foreach(get_option('phenix_taxonomies') as $phenix_taxonomy) {
            $phenix_taxonomy = (array) $phenix_taxonomy;
            //===> if the Taxonomy is Enabled <===//
            if(isset($phenix_taxonomy['enable']) && $phenix_taxonomy['enable'] == true) { phenix_tax_create($phenix_taxonomy); }
            //===> Register String for Translation <===//
            if (function_exists('pll_register_string')) {
                pll_register_string("phenix-blocks", $phenix_taxonomy["label"]);
                if (phenix_data_label_singular($phenix_taxonomy)) pll_register_string("phenix-blocks", phenix_data_label_singular($phenix_taxonomy));
            }
        }
    endif;

    //===> Rewrite Rules (PB-543): a change to the post types or taxonomies flushes them once, on the next request, after the new registrations <===//
    if (!function_exists('phenix_data_rewrite_flag')) :
        /**
         * Mark the rewrite rules for a flush when a Data Manager post type or taxonomy list changes
         * @since Phenix Blocks 2.0.0-alpha.2
         * @return void
        */
        function phenix_data_rewrite_flag() { update_option('phenix_flush_rewrite', 1, false); }

        /**
         * Flush the rewrite rules once after a Data Manager change (slugs, archives and feeds apply without visiting Permalinks)
         * @since Phenix Blocks 2.0.0-alpha.2
         * @return void
        */
        function phenix_data_rewrite_flush() {
            if (!get_option('phenix_flush_rewrite')) return;
            delete_option('phenix_flush_rewrite');
            flush_rewrite_rules(false);
        }

        foreach (array('phenix_types', 'phenix_taxonomies') as $phenix_data_option) {
            add_action("add_option_{$phenix_data_option}", 'phenix_data_rewrite_flag');
            add_action("update_option_{$phenix_data_option}", 'phenix_data_rewrite_flag');
        }
        add_action('init', 'phenix_data_rewrite_flush', 99);
    endif;

    //===> Patterns (PB-199, PB-315): registered by admin/modules/patterns-migration.php <===//

    //====> Setup Users Roles <====//
    if (!function_exists('phenix_users_roles_register')) :
        /**
         * Copy the site roles into the phenix_users_roles option (WordPress writes it only when they changed)
         * @since Phenix Blocks 1.0
         * @return void
        */
        function phenix_users_roles_register() {
            //===> Get Current Roles <===//
            global $wp_roles;
            $users_roles = $wp_roles->roles;

            //===> Set Rules <===//
            update_option("phenix_users_roles", $users_roles);
        };

        add_action('init', 'phenix_users_roles_register');
    endif;

    //====> Setup Countries <====//
    if (!function_exists('phenix_countries_register')) :
        /**
         * Build the phenix_countries_list option from the bundled countries JSON files (with the default options, when it is empty)
         * @since Phenix Blocks 1.0
         * @return void
        */
        function phenix_countries_register() {
            //===> Bundled JSON + Flags Location <===//
            $json_path = PHENIX_BLOCKS_PATH.'assets/json/';
            //===> Flag images are not bundled; the GitHub package points to the pdb-assets repo (PHENIX_BLOCKS_FLAGS_URL), the WordPress.org package has no flags <===//
            $flags_url = defined('PHENIX_BLOCKS_FLAGS_URL') ? (string) PHENIX_BLOCKS_FLAGS_URL : '';

            if (!get_option("phenix_countries_list") && !get_transient('phenix_countries_fetching')) {
                //====> Set Transient to Prevent Concurrent Requests <====//
                set_transient('phenix_countries_fetching', true, 30);
                //====> Read the Bundled Countries JSON <====//
                $phones_json = json_decode((string) file_get_contents($json_path.'countries-phones.json'));
                $countries_json = json_decode((string) file_get_contents($json_path.'countries.json'));

                //====> Continue only when both files decoded <====//
                if (is_array($countries_json) && is_array($phones_json)) {

                    //====> Create new List <====//
                    $countries = array();
        
                    //====> Loop through the JSON Object <====//
                    foreach ($countries_json as $country) {
                        //===> Get Phone Number <===//
                        $country_phone = "";
                        foreach ($phones_json as $phone) {
                            if (strtolower($country->code) == strtolower($phone->code)) { $country_phone = $phone->dial_code; }
                        }
        
                        //===> add the Country to the List <===//
                        $countries[strtolower($country->code)] = array(
                            "iso" => $country->iso,
                            "name" => $country->name,
                            "code" => $country->code,
                            "dial_code" => $country_phone,
                            "capital" => isset($country->capital) ? $country->capital : $country->name,
                            "flag" => $flags_url !== '' ? $flags_url."/img/countries/".$country->flag_4x3 : '',
                            "flag_1x1" => $flags_url !== '' ? $flags_url."/img/countries/".$country->flag_1x1 : '',
                        );
                    }
        
                    //===> Set Countries <===//
                    update_option("phenix_countries_list", $countries);
                    //===> Clear Fetching Lock <===//
                    delete_transient('phenix_countries_fetching');
                } else {
                    //===> Clear Fetching Lock on Error <===//
                    delete_transient('phenix_countries_fetching');
                }
            }
        }
    endif;

    //====> Set Custom Metaboxes <====//
    $phenix_metaboxes = get_option('phenix_metabox');
    if ($phenix_metaboxes && is_array($phenix_metaboxes) && count($phenix_metaboxes) > 0): 
        phenix_metabox_create($phenix_metaboxes); 
    endif;
?>