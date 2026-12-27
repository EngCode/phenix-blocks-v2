<?php
    if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;

    //===> Theme Part Options (PB-545): the theme's JSON options (read-only) and the options added here, for every part <===//
    $phenix_json_meta = function_exists('phenix_templates_meta_files') ? phenix_templates_meta_files() : array();
    $phenix_site_meta = (array) get_option('phenix_parts_meta', array());

    //===> Part Names: the theme's parts (folder/file, as the Theme Part block names them), then any name with options <===//
    $phenix_part_names = array();
    foreach ((array) get_option('phenix_theme_parts', array()) as $phenix_key => $phenix_value) {
        if (is_string($phenix_value)) $phenix_part_names[] = str_replace('.php', '', $phenix_value);
        else if (is_array($phenix_value)) foreach ($phenix_value as $phenix_sub) if (is_string($phenix_sub)) $phenix_part_names[] = $phenix_key.'/'.str_replace('.php', '', $phenix_sub);
    }
    $phenix_part_names = array_values(array_unique(array_merge($phenix_part_names, array_keys($phenix_json_meta), array_keys($phenix_site_meta))));
    sort($phenix_part_names);

    //===> Data for admin/parts-options.js <===//
    $phenix_parts_data = array();
    foreach ($phenix_part_names as $phenix_name) {
        $phenix_json = (array) ($phenix_json_meta[$phenix_name] ?? array());
        $phenix_parts_data[$phenix_name] = array(
            'theme'    => is_array($phenix_json['options'] ?? null) ? $phenix_json['options'] : (object) array(),
            'features' => is_array($phenix_json['features'] ?? null) ? $phenix_json['features'] : array(),
            'site'     => (object) (function_exists('phenix_parts_meta_clean') ? phenix_parts_meta_clean(((array) ($phenix_site_meta[$phenix_name] ?? array()))['options'] ?? array()) : array()),
        );
    }
?>
<!-- Head -->
<div class="pds-dm-head">
    <div class="pds-dm-head-text">
        <h3 class="fs-16 mb-5 weight-medium"><?php echo esc_html__('Theme Part Options', 'pds-blocks'); ?></h3>
        <p class="fs-13 mb-0 color-gray"><?php
            /* translators: %s: the template-parts folder */
            printf(esc_html__('Options of the Theme Part and Card blocks. The theme declares its own in a JSON file next to the part in its %s folder; add more here, to any part, without a JSON file. Options added here complete the theme\'s and never replace them.', 'pds-blocks'), '<code>template-parts</code>');
        ?></p>
    </div>
    <div class="pds-dm-toolbar">
        <input type="search" class="pds-parts-search form-control small radius-sm fs-13" placeholder="<?php echo esc_attr__('Search', 'pds-blocks'); ?>" aria-label="<?php echo esc_attr__('Search theme parts', 'pds-blocks'); ?>" />
    </div>
</div>

<?php if (empty($phenix_part_names)) : ?>
    <p class="pds-dm-empty"><?php echo esc_html__('The active theme has no template parts.', 'pds-blocks'); ?></p>
<?php else : ?>
    <!-- Parts List: rendered by admin/parts-options.js -->
    <ul class="reset-list pds-dm-list pds-parts-list"></ul>
    <?php wp_print_inline_script_tag((string) wp_json_encode((object) $phenix_parts_data, JSON_HEX_TAG | JSON_HEX_AMP), array('type' => 'application/json', 'id' => 'pds-parts-data')); ?>
<?php endif; ?>

<!-- Part Options Form -->
<div class="px-modal hidden align-center" id="phenix_parts_form" role="dialog" aria-modal="true" aria-labelledby="phenix_parts_form_title">
    <div class="modal-content pds-dm-form is-wide bg-white radius-md">
        <div class="pds-dm-form-head">
            <h4 id="phenix_parts_form_title" class="fs-15 mb-0 weight-medium"><?php echo esc_html__('Part Options', 'pds-blocks'); ?></h4>
            <button type="button" class="modal-close pxi-close btn small square bg-transparent" aria-label="<?php echo esc_attr__('Close', 'pds-blocks'); ?>"></button>
        </div>
        <div class="pds-dm-form-body pds-parts-form-body"></div>
        <div class="pds-dm-form-foot">
            <button type="button" class="modal-close btn small light radius-sm"><?php echo esc_html__('Cancel', 'pds-blocks'); ?></button>
            <button type="button" class="pds-parts-save btn small primary radius-sm"><?php echo esc_html__('Save', 'pds-blocks'); ?></button>
        </div>
    </div>
</div>
