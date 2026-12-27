<?php 
    if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;
?>
<!-- Grid -->
<div class="row gpx-md-40 gpx-lg-50">
    <!-- Column -->
    <div class="col-12 col-md-6 col-lg-5 divider-e">
        <h3 class="fs-16 mb-10"><?php echo esc_html__("Core Optimization", "pds-blocks");?></h3>
        <?php
            phenix_toggle_controls(array(
                array(
                    "name"  => 'phenix_jquery_remove',
                    "title" => __('Remove jQuery', 'pds-blocks'),
                ),
                array(
                    "name"  => 'phenix_head_cleaner',
                    "title" => __('Header Optimizer', 'pds-blocks'),
                    "value" => get_option('phenix_head_cleaner') === 'on',
                ),
                array(
                    "name"  => 'phenix_output_cleaner',
                    "title" => __('Excerpts, Archive Titles and Widgets Clean-up', 'pds-blocks'),
                    "value" => Phenix_Optimizer::is_on('phenix_output_cleaner'),
                ),
                array(
                    "name"  => 'phenix_blocks_optimizer',
                    "title" => __('GB Blocks Optimizer', 'pds-blocks'),
                ),
                array(
                    "name"  => 'phenix_remove_layout_support',
                    "title" => __('Remove Core Layout Styles', 'pds-blocks'),
                    "value" => Phenix_Optimizer::is_on('phenix_remove_layout_support'),
                ),
                array(
                    "name"  => 'phenix_full_width_sections',
                    "title" => __('Full-Width Phenix Sections', 'pds-blocks'),
                    "value" => get_option('phenix_full_width_sections', '') === 'on',
                ),
                array(
                    "name"  => 'phenix_remove_adminbar_spacing',
                    "title" => __('Remove Admin Bar Top Spacing', 'pds-blocks'),
                    "value" => Phenix_Optimizer::is_on('phenix_remove_adminbar_spacing'),
                ),
                array(
                    "name"  => 'phenix_remove_menu_ids',
                    "title" => __('Remove Menu IDs', 'pds-blocks'),
                    "value" => Phenix_Optimizer::is_on('phenix_remove_menu_ids'),
                ),
                array(
                    "name"  => 'phenix_image_metadata',
                    "title" => __('Image Title, Alt and Caption from File Name', 'pds-blocks'),
                    "value" => Phenix_Optimizer::is_on('phenix_image_metadata'),
                ),
                array(
                    "name"  => 'phenix_missing_image_alt',
                    "title" => __('Post Title as Missing Image Alt', 'pds-blocks'),
                    "value" => Phenix_Optimizer::is_on('phenix_missing_image_alt'),
                ),
            ));

            if (class_exists('WooCommerce')) {
                echo '<p class="fs-12 color-gray mt-5">' . esc_html__("WooCommerce is active, so Remove jQuery has no effect: WooCommerce needs jQuery.", "pds-blocks") . '</p>';
            }
        ?>
    </div>
    <!-- Column -->
    <div class="col-12 col-md-6 col-lg-5">
        <h3 class="fs-16 mb-10"><?php echo esc_html__("Plugins Optimization", "pds-blocks");?></h3>
        <?php
            phenix_toggle_controls(array(
                array(
                    "name"  => 'phenix_wpc7_cleaner',
                    "title" => __('Contact Form 7', 'pds-blocks'),
                    "value" => get_option('phenix_wpc7_cleaner') === 'on',
                ),
                array(
                    "name"  => 'phenix_newsletter_css',
                    "title" => __('Newsletter CSS', 'pds-blocks'),
                ),
                array(
                    "name"  => 'phenix_woo_status',
                    "title" => __('Enable WooCommerce', 'pds-blocks'),
                ),
                array(
                    "name"  => 'phenix_woo_js',
                    "title" => __('WooCommerce JS', 'pds-blocks'),
                ),
                array(
                    "name"  => 'phenix_woo_css',
                    "title" => __('WooCommerce CSS', 'pds-blocks'),
                ),
            ));

            if (!class_exists('WooCommerce')) {
                echo '<p class="fs-12 color-gray mt-5">' . esc_html__("WooCommerce isn't active, so the WooCommerce options have no effect.", "pds-blocks") . '</p>';
            }
        ?>

        <?php //===> Updates: only in the GitHub package, which ships the updater <===// ?>
        <?php if (class_exists('Phenix_Updater')) : ?>
        <h3 class="fs-16 mb-10 mt-30"><?php echo esc_html__("Updates", "pds-blocks");?></h3>
        <?php
            phenix_toggle_controls(array(
                array(
                    "name"  => 'phenix_update_prerelease',
                    "title" => __('Include pre-releases (alpha, beta)', 'pds-blocks'),
                    "value" => Phenix_Updater::includePrereleases(),
                ),
            ));
            if (current_user_can('update_plugins')) {
                echo '<p class="fs-12 color-gray mt-5">' . esc_html__('Updates come from the plugin\'s GitHub releases.', 'pds-blocks') . ' <a href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=phenix_check_updates'), 'phenix_check_updates')) . '">' . esc_html__('Check for updates now', 'pds-blocks') . '</a></p>';
            }
        ?>
        <?php endif; ?>

        <!-- Other Options -->
        <h3 class="fs-16 mb-10 mt-30"><?php echo esc_html__("Other Options", "pds-blocks");?></h3>
        <label class="flexbox mb-10 weight-medium fs-14" for="phenix_excerpt_length"><?php echo esc_html__("Post Excerpt Length", "pds-blocks"); ?></label>
        <input id="phenix_excerpt_length" type="number" class="form-control radius-sm fs-13 w-max-200" name="phenix_excerpt_length" value="<?php echo get_option("phenix_excerpt_length") ? esc_attr(get_option("phenix_excerpt_length")) : 175; ?>" />
        <p class="fs-12 color-gray mt-5"><?php echo esc_html__("The number of words, used while Excerpts, Archive Titles and Widgets Clean-up is on. When it is off, WordPress and the theme decide.", "pds-blocks"); ?></p>
    </div>
    <!-- // Column -->
</div>
<!-- // Grid -->
