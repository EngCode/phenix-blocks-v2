<?php 
    if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;
?>
<!-- Image Sizes -->
<h3 class="fs-16 mb-10"><?php echo esc_html__("Image Sizes", "pds-blocks");?></h3>
<p class="fs-13 color-gray mb-15"><?php echo esc_html__("Only the checked sizes are generated when an image is uploaded, so unused copies don't fill the disk. Images uploaded earlier keep the files they already have.", "pds-blocks"); ?></p>
<?php
    phenix_toggle_controls(array(
        array("name" => 'phenix_enable_thumbnails_sizes', "title" => __('Generate all image sizes', 'pds-blocks')),
        array("name" => 'phenix_keep_original_images', "title" => __('Keep large originals as uploaded (no "-scaled" copy)', 'pds-blocks')),
    ));

    $phenix_allowed_sizes = class_exists('Phenix_Optimizer') ? Phenix_Optimizer::allowed_image_sizes() : array();
?>
<!-- Marker: lets an empty list be saved -->
<input type="hidden" name="phenix_image_sizes[]" value="" />
<div class="row gpx-15 gpy-10 mt-10">
    <?php foreach (wp_get_registered_image_subsizes() as $phenix_size_name => $phenix_size_data) : ?>
    <div class="col-6 col-md-4 col-lg-3">
        <label class="small option-control flexbox align-center-y fs-14" data-type="checkbox">
            <input type="checkbox" name="phenix_image_sizes[]" value="<?php echo esc_attr($phenix_size_name); ?>" <?php checked(in_array($phenix_size_name, $phenix_allowed_sizes, true)); ?> />
            <span class="pxi-check"></span>
            <span><?php echo esc_html($phenix_size_name); ?> <small class="color-gray">(<?php echo esc_html((int) $phenix_size_data['width'] . '×' . (int) $phenix_size_data['height']); ?>)</small></span>
        </label>
    </div>
    <?php endforeach; ?>
</div>
