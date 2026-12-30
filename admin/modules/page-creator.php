<?php
/**
 * Phenix Blocks Admin Controls
 * @since Phenix WP 1.0
 * @return void
*/

if (!defined('ABSPATH')) : die('You are not allowed to call this page directly.'); endif;

//====> Admin Page: the Start, up to the Panels <====//
if (!function_exists('phenix_admin_page_start')) :
    /**
     * Print the start of an admin page with tabs: title, form and tabs navigation
     * @since Phenix Blocks 2.0.2
     * @return void
    */
    function phenix_admin_page_start($page_title, $form_page, $tabs_list, $has_form) {
?>
<!-- Phenix Admin -->
<div class="wrap pds-ui pds-admin-page" data-tabs="1">
    <h1 class="pds-admin-title"><?php echo esc_html($page_title); ?></h1>

    <?php if ($has_form) : ?><form method="post" action="options.php" id="pds-form" class="pds-form"><?php else : ?><div class="pds-admin-body"><?php endif; ?>
        <?php
            //===> Hidden Inputs Handler for WP Options Register <===//
            settings_fields($form_page);
            do_settings_sections($form_page);
        ?>
        <!-- Tabs Navigation -->
        <nav class="nav-tab-wrapper pds-tabs-nav" role="tablist">
            <?php foreach ($tabs_list as $index => $tab) : ?>
                <a href="#<?php echo esc_attr($tab['slug']); ?>" id="<?php echo esc_attr($tab['slug']); ?>-tab" class="nav-tab<?php echo $index === 0 ? ' nav-tab-active' : ''; ?>" data-tab="<?php echo esc_attr($tab['slug']); ?>" role="tab" aria-controls="<?php echo esc_attr($tab['slug']); ?>" aria-selected="<?php echo $index === 0 ? 'true' : 'false'; ?>">
                    <?php if (!empty($tab['icon'])) : ?><i class="<?php echo esc_attr($tab['icon']); ?>" aria-hidden="true"></i><?php endif; ?>
                    <?php echo esc_html($tab['title']); ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <!-- Panels Group -->
        <div class="pds-tabs-panels">
<?php
    }
endif;

//====> Admin Page: the Start of a Panel <====//
if (!function_exists('phenix_admin_page_panel_start')) :
    /**
     * Print the start of a tab's panel with its description; the caller closes the div
     * @since Phenix Blocks 2.0.2
     * @return void
    */
    function phenix_admin_page_panel_start($tab, $index) {
        //===> Panel Start <===//
        echo '<div class="pds-tab-panel" id="' . esc_attr($tab['slug']) . '" role="tabpanel" aria-labelledby="' . esc_attr($tab['slug']) . '-tab"' . ($index === 0 ? '' : ' hidden') . '>';
        //===> Panel Description <===//
        if (isset($tab['description'])) {
            echo '<p class="pds-tab-description">' . esc_html($tab['description']) . '</p>';
        }
    }
endif;

//====> Admin Page: the End <====//
if (!function_exists('phenix_admin_page_end')) :
    /**
     * Print the end of an admin page, with the Save Changes button when it has a form
     * @since Phenix Blocks 2.0.2
     * @return void
    */
    function phenix_admin_page_end($has_form) {
?>
        </div>
        <!-- // Panels Group -->
        <?php if ($has_form) : ?>
            <?php submit_button(__('Save Changes', 'pds-blocks')); ?>
        </form>
        <?php else : ?>
        </div>
        <?php endif; ?>
</div>
<!-- // Phenix Admin -->
<?php
    }
endif;

//====> Print an Admin Page <====//
if (!function_exists('phenix_print_admin_page')) :
    /**
     * Print an admin page with tabs (WordPress admin markup, styled by pds-admin.css under .pds-admin-page; no Phenix).
     * The content callback of each tab prints its panel. The plugin's own pages use this.
     * Panels may still use the Phenix layout class names: pds-admin.css styles the ones the plugin uses, inside .pds-admin-page only.
     * @since Phenix Blocks 2.0.2
     * @return void
    */
    function phenix_print_admin_page($page_title, $page_description, $form_page, $tabs_list, $submit_button) {
        phenix_admin_page_start($page_title, $form_page, $tabs_list, !empty($submit_button));
        foreach ($tabs_list as $index => $tab) {
            phenix_admin_page_panel_start($tab, $index);
            call_user_func($tab['content']);
            echo '</div>';
        }
        phenix_admin_page_end(!empty($submit_button));
    }
endif;

//====> Admin Page as a String <====//
if (!function_exists('phenix_add_admin_page')) :
    /**
     * The markup of an admin page with tabs, for a menu page callback that echoes it. The content callback of each tab returns its panel (or prints it).
     * @since Phenix Blocks 1.0
     * @return string
    */
    function phenix_add_admin_page($page_title, $page_description, $form_page, $tabs_list, $submit_button) {
        $markup = '';
        ob_start();
        phenix_admin_page_start($page_title, $form_page, $tabs_list, !empty($submit_button));
        foreach ($tabs_list as $index => $tab) {
            phenix_admin_page_panel_start($tab, $index);
            $content = call_user_func($tab['content']);
            //===> What the callback printed, then what it returned <===//
            $markup .= ob_get_clean() . $content;
            ob_start();
            echo '</div>';
        }
        phenix_admin_page_end(!empty($submit_button));
        return $markup . ob_get_clean();
    }
endif;
