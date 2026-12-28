<?php
    /**
     * Page loader overlay (printed on wp_body_open by phenix_loader_template()).
     * CSS-first: the overlay fades out by itself after a short time even if no script runs,
     * and a tiny script in the head (phenix_loader_failsafe()) removes it as soon as the DOM is ready.
     * @since Phenix Blocks 2.0.0
    */
    if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;

    //===> Define Elements <===//
    $phenix_loading_opts = (array) get_option('phenix_loading');
    $phenix_background   = phenix_css_value($phenix_loading_opts['background'] ?? '') ?: 'var(--body-bg, #fff)';
    $phenix_size         = phenix_css_value($phenix_loading_opts['size'] ?? '', 'size') ?: '3.5rem';
    $phenix_image        = !empty($phenix_loading_opts['image']) ? $phenix_loading_opts['image'] : PHENIX_BLOCKS_URL . 'assets/img/loading.svg';
    $phenix_type         = isset($phenix_loading_opts['type']) ? $phenix_loading_opts['type'] : 'image';
    $phenix_show_text    = isset($phenix_loading_opts['showText']) && $phenix_loading_opts['showText'] === 'on';
    $phenix_progress     = isset($phenix_loading_opts['progressBar']) && $phenix_loading_opts['progressBar'] === 'on';
?>
<div class="px-page-loader pds-page-loader" aria-hidden="true" style="background: <?php echo esc_attr($phenix_background); ?>;">
    <div class="px-page-loader-content">
        <?php if ($phenix_type === 'code') : ?>
            <?php echo wp_kses_post($phenix_loading_opts['code'] ?? ''); ?>
        <?php else : ?>
            <img class="spinner" src="<?php echo esc_url($phenix_image); ?>" alt="" style="width: <?php echo esc_attr($phenix_size); ?>; height: auto;" />
        <?php endif; ?>

        <?php if ($phenix_show_text && !empty($phenix_loading_opts['text'])) : ?>
            <p class="px-page-loader-text"><?php echo esc_html($phenix_loading_opts['text']); ?></p>
        <?php endif; ?>

        <?php if ($phenix_progress) : ?>
            <div class="px-page-loader-progress"></div>
        <?php endif; ?>
    </div>
</div>
