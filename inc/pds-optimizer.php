<?php
/**
 * Phenix WP Optimizer Class
 *
 * Groups all optimization features into a single class with
 * option-based conditional hooks.
 *
 * @package WordPress
 * @subpackage pds-blocks
 * @since Phenix Blocks 2.0.0
 */

if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;

if (!class_exists('Phenix_Optimizer')) :
    class Phenix_Optimizer {
        /**
         * Initialize all optimization hooks
         * @since Phenix Blocks 2.0.0
         * @return void
        */
        public static function init() {
            //====> Front-End Only <====//
            if (!is_admin()) {
                self::head_optimizer();
                self::scripts_optimizer();
                self::styles_optimizer();
                self::comments_optimizer();
                self::adminbar_optimizer();
                self::cf7_optimizer();
                self::navigation_optimizer();
            }

            //====> Front + Admin <====//
            self::gutenberg_optimizer();
            self::layout_optimizer();
            self::full_width_sections();
            self::image_metadata_optimizer();
            self::thumbnail_optimizer();
            self::cdn_optimizer();
            self::image_alt_optimizer();
            self::archive_optimizer();
            self::excerpt_optimizer();
            self::svg_optimizer();
        }

        //=====> Head Optimizer <=====//
        private static function head_optimizer() {
            //====> Check if Head Optimizing is Enable <====//
            if (get_option('phenix_head_cleaner') !== "on") return;

            //====> Cleanup the <head> <====//
            add_action('init', function() {
                //====> Removing (RSD) Link [Remove it if integrate services like flicker exists]
                remove_action('wp_head', 'rsd_link');

                //====> Removing "Windows Live Writer" link for Editing Shortcut
                remove_action('wp_head', 'wlwmanifest_link');

                //====> Remove RSS Feed for Comments
                add_filter('feed_links_show_comments_feed', '__return_false');

                //====== Remove Emoji Scripts and Styles ======//
                remove_action('wp_head', 'print_emoji_detection_script', 7);
                remove_filter('the_content_feed', 'wp_staticize_emoji');
                remove_filter('comment_text_rss', 'wp_staticize_emoji');
                remove_filter('wp_mail', 'wp_staticize_emoji_for_email');

                //====> Remove from TinyMCE <====//
                add_filter('tiny_mce_plugins', [__CLASS__, 'disable_emojis_tinymce']);

                //====== Remove WP Embed Scripts ======//
                remove_action('wp_head', 'wp_oembed_add_discovery_links');
                
                //===> Remove WP Embed <===//
                wp_deregister_script('wp-embed');
                
                //===> Remove Duotone SVG <===//
                remove_action('wp_body_open', 'wp_global_styles_render_svg_filters');
            });
        }

        //=====> Scripts Optimizer <=====//
        private static function scripts_optimizer() {
            add_action('wp_enqueue_scripts', function() {
                //===> WooCommerce needs jQuery, so it stays while WooCommerce is active <===//
                if (get_option('phenix_jquery_remove') === "on" && !class_exists('WooCommerce')) {
                    wp_deregister_script('jquery');
                    wp_deregister_script('jquery-core');
                    wp_deregister_script('jquery-migrate');
                }
                if (get_option('phenix_wpc7_cleaner') === "on") {
                    wp_deregister_script('contact-form-7');
                }
            }, 999);
        }

        //=====> Styles Optimizer <=====//
        private static function styles_optimizer() {
            add_action('wp_print_styles', function() {
                if (get_option('phenix_newsletter_css') && get_option('phenix_newsletter_css') === "on") {
                    wp_dequeue_style('newsletter');
                }
                if (get_option('phenix_wpc7_cleaner') === "on") {
                    wp_deregister_style('contact-form-7');
                }
                if (self::is_on('phenix_output_cleaner')) {
                    wp_dequeue_style('wp-reset-editor-styles');
                    wp_dequeue_style('wp-reset-editor-styles-rtl');
                }
            }, 999);
        }

        /**
         * Whether a switch is on. A new site starts with every switch that changes the output of WordPress, the theme or other
         * plugins off (pds-defaults.json). A site that already ran Phenix Blocks keeps the ones it never stored on:
         * phenix_options_keep_defaults() stores them on the first load of a new version, before this file reads them.
         * Use a new option name for a new switch: options registered earlier but missing from the form were saved as ''.
         * @since Phenix Blocks 2.0.0 (off on new sites since 2.0.1)
         * @return bool
        */
        public static function is_on($option) {
            return get_option($option, phenix_site_ran_before() ? 'on' : '') === 'on';
        }

        //=====> Comments CSS Optimizer: the inline Recent Comments widget style <=====//
        private static function comments_optimizer() {
            if (!self::is_on('phenix_output_cleaner')) return;

            add_action('widgets_init', function() {
                global $wp_widget_factory;
                if (isset($wp_widget_factory->widgets['WP_Widget_Recent_Comments'])) remove_action('wp_head', array($wp_widget_factory->widgets['WP_Widget_Recent_Comments'], 'recent_comments_style'));
            });
        }

        //=====> Admin Bar CSS Optimizer <=====//
        private static function adminbar_optimizer() {
            if (!self::is_on('phenix_remove_adminbar_spacing')) return;

            add_action('get_header', function() {
                remove_action('wp_head', '_admin_bar_bump_cb');
            });
        }

        //=====> Contact Form 7 Optimizer <=====//
        private static function cf7_optimizer() {
            if (get_option('phenix_wpc7_cleaner') !== "on") return;

            //===> Only when Contact Form 7 is active (its constant is defined once all plugins are loaded) <===//
            add_action('plugins_loaded', function() {
                if (!defined('WPCF7_VERSION')) return;

                add_filter('wpcf7_form_elements', function($content) {
                    return preg_replace('/<(span).*?class="\s*(?:.*\s)?wpcf7-form-control-wrap(?:\s[^"]+)?\s*"[^\>]*>(.*)<\/\1>/i', '\2', $content);
                });

                add_filter('wpcf7_autop_or_not', '__return_false');
                remove_action('wpcf7_swv_create_schema', 'wpcf7_swv_add_select_enum_rules', 20, 2);
                remove_action('wpcf7_swv_create_schema', 'wpcf7_swv_add_checkbox_enum_rules', 20, 2);
            });
        }

        //=====> Navigation Menu Optimizer <=====//
        private static function navigation_optimizer() {
            //===> Menus repeated on a page would print the same IDs <===//
            if (!self::is_on('phenix_remove_menu_ids')) return;

            add_filter('nav_menu_item_id', function() { return ""; }, 10, 3);
            add_filter('wp_nav_menu', function($menu) {
                return preg_replace('/id="(.*)"/U', '', $menu);
            });
        }

        //=====> Gutenberg Block Optimizer <=====//
        private static function gutenberg_optimizer() {
            if (get_option('phenix_blocks_optimizer') !== "on") return;

            add_action('wp_enqueue_scripts', function() {
                wp_dequeue_style('wp-block-list');
                wp_dequeue_style('wp-block-image');
                wp_dequeue_style('wp-block-library');
                wp_dequeue_style('wp-block-heading');
                wp_dequeue_style('wp-block-paragraph');
                wp_dequeue_style('wp-block-template-part');
                wp_dequeue_style('wp-block-library-theme');
                wp_deregister_style('wp-reset-editor-styles');
            }, 100);
        }

        //=====> Themes Built on the Core Layouts <=====//
        /**
         * True for a theme that declares add_theme_support('phenix-core-layout'), or its name up to 2.0.0, pds-core-layout
         * @since Phenix Blocks 2.0.1
         * @return bool
        */
        private static function keeps_core_layout() {
            return current_theme_supports('phenix-core-layout') || current_theme_supports('pds-core-layout');
        }

        //=====> Layout Support Optimizer <=====//
        private static function layout_optimizer() {
            if (!self::is_on('phenix_remove_layout_support')) return;

            //===> After the theme loads: a theme built on core layouts (Phenix Starter) keeps them with add_theme_support('phenix-core-layout') <===//
            add_action('after_setup_theme', function() {
                if (self::keeps_core_layout()) return;

                remove_filter('render_block', 'wp_render_layout_support_flag', 10, 2);
                remove_filter('render_block', 'gutenberg_render_layout_support_flag', 10, 2);
                remove_filter('render_block', 'wp_render_elements_support', 10, 2);
                remove_filter('render_block', 'gutenberg_render_elements_support', 10, 2);
            }, 99);
        }

        //=====> Full-Width Phenix Sections <=====//
        /**
         * A theme's constrained layout limits its children to the content width. Phenix sections (Containers) placed directly in
         * one span its full width, and the theme's root padding, like today where the core layouts are removed. Alignments,
         * container sizes and margin utilities set on the block win. Not for themes without layout styles (Phenix themes),
         * or built on the core layouts (Phenix Starter).
         * @since Phenix Blocks 2.0.0-alpha.2
         * @return void
        */
        private static function full_width_sections() {
            //===> Only where it is stored: existing sites keep it off until they turn it on <===//
            if (get_option('phenix_full_width_sections', '') !== 'on') return;

            add_action('wp_enqueue_scripts', function() {
                if (current_theme_supports('disable-layout-styles') || self::keeps_core_layout()) return;

                $section = '.wp-block-phenix-container:not(.alignwide,.alignleft,.alignright,.container,.container-xl,.container-lg,.container-md,.container-sm)';
                wp_add_inline_style('phenix-utils',
                    ".is-layout-constrained>{$section}{max-width:none;margin-inline:0!important}"
                    .".has-global-padding.is-layout-constrained>{$section}{margin-left:calc(var(--wp--style--root--padding-left,0px)*-1)!important;margin-right:calc(var(--wp--style--root--padding-right,0px)*-1)!important}"
                    .":is(.is-layout-constrained,.is-layout-flow)>{$section}:not([class*='mt-'],[class*='mb-'],[class*='my-']){margin-block:0}"
                );
            }, 50);
        }

        //=====> Image Metadata Optimizer <=====//
        private static function image_metadata_optimizer() {
            if (!self::is_on('phenix_image_metadata')) return;

            add_action('add_attachment', function($post_ID) {
                if (!wp_attachment_is_image($post_ID)) return;

                $image_title = get_post($post_ID)->post_title;
                $image_title = preg_replace('%\s*[-_\s]+\s*%', ' ', $image_title);
                $image_title = ucwords(strtolower($image_title));

                update_post_meta($post_ID, '_wp_attachment_image_alt', $image_title);
                wp_update_post(array(
                    'ID'           => $post_ID,
                    'post_title'   => $image_title,
                    'post_excerpt' => $image_title,
                    'post_content' => $image_title,
                ));
            });
        }

        //=====> Thumbnail Optimizer <=====//
        private static function thumbnail_optimizer() {
            //===> Keep uploaded originals as they are (no extra "-scaled" copy) <===//
            if (get_option('phenix_keep_original_images') === 'on') {
                add_filter('big_image_size_threshold', '__return_false');
            }

            //===> "Generate all image sizes" turns the size filter off: on for a new site, also on its first request <===//
            if (get_option('phenix_enable_thumbnails_sizes', phenix_site_ran_before() ? '' : 'on') === 'on') return;
            add_filter('intermediate_image_sizes_advanced', [__CLASS__, 'filter_image_sizes']);
        }

        //=====> Sizes generated when the size list has never been saved <=====//
        public static function default_image_sizes() {
            //===> Theme/plugin sizes, without the two large sizes core itself adds <===//
            $extra_sizes = array_diff(array_keys(wp_get_additional_image_sizes()), array('1536x1536', '2048x2048'));
            return array_merge(array('medium', 'large'), array_values($extra_sizes));
        }

        //=====> Sizes the site has chosen to generate <=====//
        public static function allowed_image_sizes() {
            $saved = get_option('phenix_image_sizes');
            if (!is_array($saved)) return self::default_image_sizes();
            return array_values(array_filter($saved, function($size) { return is_string($size) && $size !== ''; }));
        }

        //=====> Generate Only the Allowed Sizes on Upload <=====//
        public static function filter_image_sizes($sizes) {
            return array_intersect_key($sizes, array_flip(self::allowed_image_sizes()));
        }

        //=====> CDN Cookie Optimizer <=====//
        private static function cdn_optimizer() {
            add_filter('style_loader_tag', [__CLASS__, 'cdn_cookies_style'], 10, 3);
            add_filter('script_loader_tag', [__CLASS__, 'cdn_cookies_style'], 10, 3);
        }

        /**
         * style_loader_tag / script_loader_tag: crossorigin and referrerpolicy for assets from CDN and font hosts.
         * Other code's assets only with the output switch on; the plugin's own fonts always.
         * @since Phenix Blocks 1.0
         * @return string
        */
        public static function cdn_cookies_style($tag, $handle, $src) {
            if (strpos((string) $handle, 'phenix-') !== 0 && !self::is_on('phenix_output_cleaner')) return $tag;

            // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- detects host names in other code's asset URLs; loads nothing
            if (strpos($src, 'cdn.') !== false || strpos($src, 'fonts.') !== false || strpos($src, 'cloudflare.com')) {
                if (strpos($tag, ' media=') === false) {
                    $tag = str_replace('>', ' crossorigin="anonymous" referrerpolicy="strict-origin-when-cross-origin">', $tag);
                } else {
                    $tag = str_replace('>', ' referrerpolicy="strict-origin-when-cross-origin">', $tag);
                }
            }
            return $tag;
        }

        //=====> Image Alt Optimizer <=====//
        private static function image_alt_optimizer() {
            if (!self::is_on('phenix_missing_image_alt')) return;

            add_filter('the_content', function($content) {
                preg_match_all('/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $content, $matches);
                if (empty($matches[0])) return $content;

                foreach ($matches[0] as $img_tag) {
                    if (strpos($img_tag, 'alt=') === false) {
                        $post_title = get_the_title();
                        $new_img_tag = str_replace('>', ' alt="' . esc_attr($post_title) . '">', $img_tag);
                        $content = str_replace($img_tag, $new_img_tag, $content);
                    }
                }
                return $content;
            });
        }

        //=====> Archive Title Optimizer <=====//
        private static function archive_optimizer() {
            if (!self::is_on('phenix_output_cleaner')) return;
            add_filter('get_the_archive_title_prefix', [__CLASS__, 'archive_title_prefix']);
        }

        /**
         * No "Category:" / "Archives:" prefix on term and post type archives (other titles are left to WordPress and other filters)
         * @since Phenix Blocks 2.0.1
         * @return string
        */
        public static function archive_title_prefix($prefix) {
            return (is_category() || is_tag() || is_post_type_archive() || is_tax()) ? '' : $prefix;
        }

        /**
         * The archive title for the plugin's own blocks (Page Head, Breadcrumb, Page Title): without the prefix on every site
         * @since Phenix Blocks 2.0.1
         * @return string
        */
        public static function archive_title() {
            $filter = [__CLASS__, 'archive_title_prefix'];
            $is_own = has_filter('get_the_archive_title_prefix', $filter) === false;
            if ($is_own) add_filter('get_the_archive_title_prefix', $filter);
            $title = get_the_archive_title();
            if ($is_own) remove_filter('get_the_archive_title_prefix', $filter);
            return $title;
        }

        //=====> Excerpt Optimizer <=====//
        private static function excerpt_optimizer() {
            if (!self::is_on('phenix_output_cleaner')) return;

            remove_filter('the_excerpt', 'wpautop');
            add_filter('excerpt_length', function($length) {
                $option_length = absint(get_option('phenix_excerpt_length'));
                return $option_length > 0 ? $option_length : 175;
            }, 999);
            add_filter('excerpt_more', function() { return '...'; });
        }

        //=====> SVG Upload Optimizer <=====//
        private static function svg_optimizer() {
            //===> Admins only; files are sanitised before WordPress stores them <===//
            if (!class_exists('Phenix_SVG_Sanitizer')) return;
            add_filter('upload_mimes', array('Phenix_SVG_Sanitizer', 'mimes'));
            add_filter('wp_handle_upload_prefilter', array('Phenix_SVG_Sanitizer', 'prefilter'));
            add_filter('wp_handle_sideload_prefilter', array('Phenix_SVG_Sanitizer', 'prefilter'));
        }

        //=====> Emoji TinyMCE Helper <=====//
        public static function disable_emojis_tinymce($plugins) {
            if (is_array($plugins)) {
                return array_diff($plugins, array('wpemoji'));
            }
            return array();
        }
    }

    //====> Initialize <====//
    Phenix_Optimizer::init();
endif;
