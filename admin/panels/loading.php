<?php 
    if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;
    $phenix_loading_options = (array) get_option('phenix_loading');
    if (empty($phenix_loading_options["image"])) { $phenix_loading_options["image"] = PHENIX_BLOCKS_URL . 'assets/img/loading.svg'; }
    //===> Printed as CSS in the preview: one safe value each, or the default <===//
    $phenix_loading_options["size"]       = phenix_css_value($phenix_loading_options["size"] ?? '', 'size') ?: "3.5rem";
    $phenix_loading_options["background"] = phenix_css_value($phenix_loading_options["background"] ?? '');
?>
<!-- Loading Screen -->
<h3 class="fs-16 mb-10"><?php echo esc_html__("Loading Screen", "pds-blocks");?></h3>
<?php phenix_toggle_controls(array(array("name" => 'phenix_loading_enable', "title" => __('Enable Loading Screen', 'pds-blocks')))); ?>
<p class="fs-12 color-gray mb-15"><?php echo esc_html__("Shows a full-screen overlay until the page is ready. It always disappears after 2.5 seconds, and never shows in the editor.", "pds-blocks"); ?></p>
<div class="row gpy-30">
    <!-- Preview -->
    <div class="col-12 col-md-5 col-xl-6">
        <div class="loading-preview mb-5 position-rv tx-align-center border-1 border-solid border-alpha-15" style="padding-bottom: 60%; background: <?php echo esc_attr($phenix_loading_options["background"]); ?>;">
            <div class="loading-content position-ab pos-center">
                <!-- Image -->
                <img class="loading-image <?php if ($phenix_loading_options["type"] == "code") { echo esc_attr("hidden"); } ?>" width="50" src="<?php echo esc_attr($phenix_loading_options["image"]); ?>" alt="<?php echo esc_html__('Loading', "pds-blocks");?>" />
                <!-- Code -->
                <div class="loading-code <?php if ($phenix_loading_options["type"] == "image") { echo esc_attr("hidden"); } ?>">
                    <?php echo wp_kses_post($phenix_loading_options["code"]); ?>
                </div>
                <!-- Paragraph -->
                <p class="loading-text <?php if(isset($phenix_loading_options["showText"]) && $phenix_loading_options["showText"] !== "on") { echo esc_attr("hidden"); } ?>" style="margin-bottom: 0; font-size: 13px; padding: 10px 5px;"><?php echo esc_html($phenix_loading_options["text"]); ?></p>
            </div>
        </div>
        <!-- Note -->
        <p class="fs-12 color-gray"><?php echo esc_html__("Loading Screen Live Preview." ,"pds-blocks"); ?></p>
    </div>
    <!-- Controls -->
    <div class="col-12 col-md-7 col-xl-6">
        <div class="pd-25 radius-sm bg-alpha-05">
            <!-- Type and Image -->
            <label class="fs-14 weight-strong mb-5"><?php echo esc_html__("Type", "pds-blocks"); ?></label>
            <div class="row gpx-10 flow-nowrap">
                <!-- Loading Type -->
                <div class="col">
                    <select id="phenix_loading_type" name="phenix_loading[type]" value="<?php echo esc_attr( $phenix_loading_options["type"] ); ?>" class="mb-20 px-select form-control small radius-sm">
                        <option value="image" <?php selected(isset($phenix_loading_options["type"]) ? $phenix_loading_options["type"] : 'image', 'image'); ?>>Image</option>
                        <option value="code" <?php selected(isset($phenix_loading_options["type"]) ? $phenix_loading_options["type"] : 'image', 'code'); ?>>Custom HTML</option>
                    </select>
                </div>
                <!-- Image Uploader -->
                <div class="col-auto px-custom-uploader">
                    <button type="button" class="uploader-btn btn <?php if ($phenix_loading_options["type"] == "image") {echo esc_attr( "primary");} else {echo esc_attr( "gray");} ?> small radius-sm"><?php echo esc_html__("Change Image", "pds-blocks"); ?></button>
                    <input id="phenix_loading_image" type="hidden" name="phenix_loading[image]" class="uploader-input" value="<?php echo esc_attr($phenix_loading_options["image"]); ?>" />
                </div>
            </div>

            <!-- Text and Background -->
            <div class="row gpx-10">
                <!-- Loading Text -->
                <div class="col-4">
                    <label class="fs-14 weight-strong mb-5"><?php echo esc_html__("Text", "pds-blocks"); ?></label>
                    <input id="phenix_loading_text" name="phenix_loading[text]" value="<?php echo esc_attr($phenix_loading_options["text"]); ?>" type="text" class="form-control small radius-sm mb-10" />
                </div>
                <!-- Loading Text -->
                <div class="col-4">
                    <label class="fs-14 weight-strong mb-5"><?php echo esc_html__("Size", "pds-blocks"); ?></label>
                    <input id="phenix_loading_size" name="phenix_loading[size]" value="<?php echo esc_attr($phenix_loading_options["size"]); ?>" type="text" class="form-control small radius-sm mb-10" />
                </div>
                <!-- Loading Background -->
                <div class="col-4" id="phenix_loading_background">
                    <label class="fs-14 weight-strong mb-5"><?php echo esc_html__("Background", "pds-blocks"); ?></label>
                    <div class="px-group flexbox flow-nowrap mb-10">
                        <span class="btn square small border-1 border-solid border-alpha-15" style="background: <?php echo esc_attr($phenix_loading_options["background"]); ?>"></span>
                        <input name="phenix_loading[background]" value="<?php echo esc_attr($phenix_loading_options["background"]); ?>" type="text" class="form-control small radius-sm col-8 col" />
                    </div>
                </div>
            </div>

            <!-- Group -->
            <div class="flexbox align-between">
                <!-- Switch Button -->
                <label class="mb-0 small fs-14 option-control flexbox align-center-y weight-medium pds-5" data-type="switch">
                    <input id="phenix_loading_showText" type="checkbox" name="phenix_loading[showText]" <?php if (isset($phenix_loading_options["showText"]) && $phenix_loading_options["showText"] === "on") {echo 'checked';} ?> />
                    <span class="switch"></span>
                    <span class="me-5"><?php echo esc_html__("Show Loading Text", "pds-blocks"); ?></span>
                </label>
                <!-- Switch Button -->
                <label class="mb-0 small fs-14 option-control flexbox align-center-y weight-medium pds-5" data-type="switch">
                    <input id="phenix_loading_theme" type="checkbox" name="phenix_loading[theme]" <?php if (isset($phenix_loading_options["theme"]) && $phenix_loading_options["theme"] === "on") {echo 'checked';} ?> />
                    <span class="switch"></span>
                    <span class="me-5"><?php echo esc_html__("Custom Loading", "pds-blocks"); ?></span>
                </label>
                <!-- Switch Button -->
                <label class="mb-0 small fs-14 option-control flexbox align-center-y weight-medium pds-5" data-type="switch">
                    <input id="phenix_loading_progressBar" type="checkbox" name="phenix_loading[progressBar]" <?php if (isset($phenix_loading_options["progressBar"]) && $phenix_loading_options["progressBar"] === "on") {echo 'checked';} ?> />
                    <span class="switch"></span>
                    <span class="me-5"><?php echo esc_html__("Show Progress Bar", "pds-blocks"); ?></span>
                </label>
            </div>
            <!-- // Group -->

            <!-- Loading Code -->
            <div id="phenix_loading_code" class="<?php if ($phenix_loading_options["type"] == "image") : ?>hidden<?php endif; ?>">
                <label class="fs-14 weight-strong mb-5"><?php echo esc_html__("Custom HTML", "pds-blocks"); ?></label>
                <textarea name="phenix_loading[code]" class="form-control radius-sm">
                    <?php echo wp_kses_post($phenix_loading_options["code"]); ?>
                </textarea>
            </div>
            <!-- Loading Code -->
        </div>
    </div>
    <!-- // Controls -->
</div>
