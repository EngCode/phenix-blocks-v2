<?php
    if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;
    //===> Settings Panel <===//
    if (!function_exists('phenix_fonts_panel')) {
        function phenix_fonts_panel() {
            include(dirname(__FILE__) . '/panels/fonts-settings.php');
        }
    }

    //===> Loading Screen Panel <===//
    if (!function_exists('phenix_loading_panel')) {
        function phenix_loading_panel() {
            include(dirname(__FILE__) . '/panels/loading.php');
        }
    }

    //====> Create the Page <====//
    if (function_exists('phenix_print_admin_page')) :
        //===> Create New Page <===//
        phenix_print_admin_page(
            //==> Page Title <==//
            __('Phenix Blocks Settings', 'pds-blocks'),
            //==> Page Description <==//
            __('here you can enable or disable phenix blocks plugin features and options.', 'pds-blocks'),
            //==> Options Form Slug <==//
            'phenix-admin',
            //==> Tabs List <==//
            array(
                //==> Tabs Panel <==//
                array(
                    "title" => __('Design Fonts', 'pds-blocks'),
                    "slug"  => "pds-settings",
                    "icon"  => "pxi-typography",
                    "content" => 'phenix_fonts_panel',
                ),
                //==> Tabs Panel <==//
                array(
                    "title" => __('Loading Screen', 'pds-blocks'),
                    "slug"  => "pds-loading",
                    "icon"  => "pxi-reset",
                    "content" => 'phenix_loading_panel',
                ),
            ),
            //==> Show Submit Button <==//
            true
        );
    endif;

    //====> Load Media Uploader <====//
    wp_enqueue_media();
?>
