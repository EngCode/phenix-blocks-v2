<?php
    if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;
    //===> Optimization Panel <===//
    if (!function_exists('phenix_optimization_panel')) {
        function phenix_optimization_panel() {
            include(dirname(__FILE__) . '/panels/optimization.php');
        }
    }

    //===> Image Sizes Panel <===//
    if (!function_exists('phenix_image_sizes_panel')) {
        function phenix_image_sizes_panel() {
            include(dirname(__FILE__) . '/panels/image-sizes.php');
        }
    }

    //====> Create the Page <====//
    if (function_exists('phenix_print_admin_page')) :
        //===> Create New Page <===//
        phenix_print_admin_page(
            //==> Page Title <==//
            __('Optimization', 'pds-blocks'),
            //==> Page Description <==//
            __('front-end optimization, plugin assets, image sizes and updates.', 'pds-blocks'),
            //==> Options Form Slug <==//
            'phenix-optimization',
            //==> Tabs List <==//
            array(
                //==> Tabs Panel <==//
                array(
                    "title" => __('Optimization', 'pds-blocks'),
                    "slug"  => "pds-optimization-options",
                    "icon"  => "pxi-trending-up",
                    "content" => 'phenix_optimization_panel',
                ),
                //==> Tabs Panel <==//
                array(
                    "title" => __('Image Sizes', 'pds-blocks'),
                    "slug"  => "pds-image-sizes",
                    "icon"  => "pxi-image",
                    "content" => 'phenix_image_sizes_panel',
                ),
            ),
            //==> Show Submit Button <==//
            true
        );
    endif;
?>
