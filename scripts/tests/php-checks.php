<?php
/**
 * The checks of scripts/tests/php-checks.mjs (npm run test:php), run inside WordPress Playground.
 * $check names the part to run, $results the file its "ok" and "FAIL" lines are added to.
 */
if (!defined('ABSPATH') || !isset($check, $results)) exit;
require_once ABSPATH . 'wp-admin/includes/admin.php';

$report = function ($ok, $text, $detail = null) use ($results, $check) {
    file_put_contents($results, ($ok ? 'ok    ' : 'FAIL  ') . "{$check}: {$text}" . ($ok || $detail === null ? '' : ' => ' . wp_json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . "\n", FILE_APPEND);
};
$same = function ($expected, $actual, $text) use ($report) { $report($expected === $actual, $text, array('expected' => $expected, 'got' => $actual)); };

//===> The Switches a New Site Starts Without, and an Existing Site Keeps <===//
$switches = array('phenix_head_cleaner', 'phenix_wpc7_cleaner', 'phenix_remove_adminbar_spacing', 'phenix_remove_menu_ids', 'phenix_image_metadata', 'phenix_missing_image_alt', 'phenix_output_cleaner');

//===> What this Request Changes in WordPress: the hooks the optimizer added when the plugin loaded <===//
$changes = function () {
    return array(
        'excerpt words'        => (int) apply_filters('excerpt_length', 55),
        'excerpt more'         => (string) apply_filters('excerpt_more', ' [&hellip;]') === '...',
        'excerpt paragraphs'   => has_filter('the_excerpt', 'wpautop') !== false,
        'archive title prefix' => has_filter('get_the_archive_title_prefix') !== false,
        'menu IDs'             => apply_filters('wp_nav_menu', '<ul id="menu">', (object) array()) !== '<ul id="menu">',
        'image details'        => has_action('add_attachment') !== false,
        'emoji script'         => has_action('wp_head', 'print_emoji_detection_script') !== false,
        'image sizes'          => count(apply_filters('intermediate_image_sizes_advanced', wp_get_registered_image_subsizes(), array(), 0)) === count(wp_get_registered_image_subsizes()),
        'core layout'          => has_filter('render_block', 'wp_render_layout_support_flag') !== false,
        'other assets'         => str_contains((class_exists('Phenix_Optimizer') ? 'Phenix_Optimizer' : 'PDS_Optimizer')::cdn_cookies_style('<script src="https://cdn.example.test/a.js"></script>', 'other', 'https://cdn.example.test/a.js'), 'crossorigin'),
        'missing alt'          => str_contains(apply_filters('the_content', '<img src="a.jpg">'), 'alt='),
    );
};
$untouched = array('excerpt words' => 55, 'excerpt more' => false, 'excerpt paragraphs' => true, 'archive title prefix' => false, 'menu IDs' => false, 'image details' => false, 'emoji script' => true, 'image sizes' => true, 'core layout' => true, 'other assets' => false, 'missing alt' => false);
$optimized = array('excerpt words' => 175, 'excerpt more' => true, 'excerpt paragraphs' => false, 'archive title prefix' => true, 'menu IDs' => true, 'image details' => true, 'emoji script' => false, 'image sizes' => false, 'core layout' => false, 'other assets' => true, 'missing alt' => true);

//===> Call an AJAX Handler as the Current User and Return its Answer <===//
$ajax = function ($action, $post, $raw = false) {
    $_POST = wp_slash($post);
    $_REQUEST = array('_ajax_nonce' => wp_create_nonce('wp_rest'));
    add_filter('wp_doing_ajax', '__return_true');
    $stop = function () { return function () { throw new Exception('done'); }; };
    add_filter('wp_die_ajax_handler', $stop);
    ob_start();
    ob_start();
    try { do_action("wp_ajax_{$action}"); } catch (Exception $error) { unset($error); }
    $answer = ob_get_clean() ?: ob_get_contents();
    while (ob_get_level() > 1) ob_end_clean();
    ob_end_clean();
    remove_filter('wp_die_ajax_handler', $stop);
    remove_filter('wp_doing_ajax', '__return_true');
    $_POST = $_REQUEST = array();
    return $raw ? $answer : json_decode((string) $answer, true);
};

switch ($check) {
    //===> New Site: nothing of WordPress, the theme or other plugins changes, on the first request and later <===//
    case 'new site, first request':
    case 'new site, next request':
        $same($untouched, $changes(), 'WordPress output is left alone');
        $same(array_fill_keys($switches, ''), array_combine($switches, array_map('get_option', $switches)), 'the switches are stored as off');
        $same('on', get_option('phenix_enable_thumbnails_sizes'), 'all image sizes are generated');
        $same('of another plugin', $GLOBALS['wpdb']->get_var("SELECT option_value FROM {$GLOBALS['wpdb']->options} WHERE option_name = 'excerpt_length'"), 'an option of another plugin is left alone');
        $same('175', (string) get_option('phenix_excerpt_length'), 'and is not taken for a Phenix option');
        break;

    //===> Existing Site: keeps every switch it never stored, and its own choices <===//
    case 'existing site':
        $same($optimized, $changes(), 'the clean-up it had stays');
        $same(array_fill_keys($switches, 'on'), array_combine($switches, array_map('get_option', $switches)), 'the switches it never stored are stored as on');
        break;
    case 'existing site with choices':
        $same('', get_option('phenix_remove_menu_ids'), 'a switch it turned off stays off');
        $same('44', (string) get_option('phenix_excerpt_length'), 'a value already saved under the new name wins');
        $same(false, $changes()['menu IDs'], 'menu IDs stay');
        $same('on', get_option('phenix_image_metadata'), 'another one stays on');
        $same(array('medium'), array_values(array_intersect(array_keys(apply_filters('intermediate_image_sizes_advanced', wp_get_registered_image_subsizes(), array(), 0)), array('medium', 'large', 'thumbnail'))), 'its own image sizes stay');
        break;

    //===> Site from 1.9.0: names without a prefix, core image sizes set to 0, a loader without a switch <===//
    case 'site from 1.9.0':
        $same(array('22', '', array('px-old'), 'Wait'), array(get_option('phenix_excerpt_length'), get_option('phenix_head_cleaner'), array_column((array) get_option('phenix_menu_locations'), 'name'), ((array) get_option('phenix_loading'))['text'] ?? ''), 'its settings are under the new names');
        $same(true, post_type_exists('px_book') && isset(get_registered_nav_menus()['px-old']), 'its post type and menu location are registered');
        $same(array('on', '1024', '150', 'on'), array(get_option('phenix_loading_enable'), (string) get_option('large_size_w'), (string) get_option('thumbnail_size_w'), get_option('phenix_keep_original_images')), 'the page loader and the core image sizes are back');
        $same('on', get_option('phenix_remove_menu_ids'), 'a switch it never saved stays on');
        global $wpdb;
        $rows = $wpdb->get_results("SELECT option_name, autoload FROM {$wpdb->options} WHERE option_name IN ('pds_types', 'pds_fonts', 'menu_locations', 'excerpt_length')", OBJECT_K);
        $same(array(4, array('off')), array(count($rows), array_values(array_unique(wp_list_pluck($rows, 'autoload')))), 'the old rows stay, not autoloaded');
        update_option('phenix_excerpt_length', 60);
        break;
    case 'site from 1.9.0, next request':
        $same('60', (string) get_option('phenix_excerpt_length'), 'a later change is not overwritten');
        break;

    //===> Names: every function, class and constant of the plugin starts with phenix; pds_ ones only in the legacy files <===//
    case 'names':
        $of_plugin = function ($file) { $file = str_replace('\\', '/', (string) $file); return str_contains($file, '/pds-blocks/') && !str_contains($file, 'inc/pds-legacy') && !str_contains($file, 'inc/pds-updater'); };
        $functions = array_filter(get_defined_functions()['user'], function ($name) use ($of_plugin) { return !str_contains($name, '{closure') && $of_plugin((new ReflectionFunction($name))->getFileName()); });
        $same(true, count($functions) > 200, count($functions) . ' functions found');
        $same(array(), array_values(array_filter($functions, function ($name) { return !str_starts_with($name, 'phenix_'); })), 'every function starts with phenix_');
        $classes = array_filter(get_declared_classes(), function ($name) use ($of_plugin) { return $of_plugin((new ReflectionClass($name))->getFileName()) && !str_contains($name, '@anonymous'); });
        $same(array(), array_values(array_filter($classes, function ($name) { return !preg_match('/^(phenix|pds)_/i', $name); })), 'every class starts with Phenix_ (pds_ ones are the aliases of the GitHub package)');
        if (!file_exists(PHENIX_BLOCKS_PATH . 'inc/pds-legacy.php')) {
            $left = array_merge(preg_grep('/^pds_/i', get_defined_functions()['user']), preg_grep('/^pds_/i', get_declared_classes()), preg_grep('/^pds_/i', array_keys(get_defined_constants(true)['user'])), preg_grep('/^_?pds_/i', array_keys($GLOBALS)), preg_grep('/(^|_)pds_/', array_keys($GLOBALS['wp_filter'])));
            $same(array(), array_values($left), 'no pds_ function, class, constant, global or hook is left');
            global $wpdb;
            $same(array(), $wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '%pds\_%'"), 'no pds_ option is saved');
        }
        $same(array(), array_values(preg_grep('/^pds_/', array_keys($GLOBALS['wpdb']->get_results("SELECT meta_key FROM {$GLOBALS['wpdb']->postmeta}", OBJECT_K)))), 'no pds_ meta is saved');
        break;

    //===> Old Names: what a theme or plugin made for 2.0.0 does <===//
    case 'old names':
        wp_set_current_user(1);
        $same(array('px_book', '33', PHENIX_BLOCKS_VERSION, true), array(((array) $GLOBALS['px_read'][0][0])['name'], (string) $GLOBALS['px_read'][1], $GLOBALS['px_read'][2], $GLOBALS['px_read'][3]), 'functions.php reads options, constants and classes');
        preg_match_all("/^if \(!function_exists\('(\w+)'\)\) \{ if \(function_exists\('(\w+)'\)/m", (string) file_get_contents(PHENIX_BLOCKS_PATH . 'inc/pds-legacy-functions.php'), $names);
        $missing = array(); $broken = array();
        foreach ($names[1] as $index => $old) {
            if (!function_exists($names[2][$index])) $missing[] = $old;
            elseif (!function_exists($old)) $broken[] = $old;
        }
        $same(array(), $broken, count($names[1]) . ' old functions answer (' . count($missing) . ' are for WooCommerce or the admin: ' . implode(', ', $missing) . ')');
        $same(true, str_contains((string) pds_pagination(new WP_Query(array('posts_per_page' => 1))), 'theme') === false, 'a guarded function of the theme does not replace the plugin\'s, as before');
        $same(array('mine', 'mine'), array(pds_px_to_rem(5), phenix_px_to_rem(5)), 'a function defined before the plugin still replaces the plugin\'s');
        update_option('pds_excerpt_length', 41);
        $same(array(41, 41, 41), array(get_option('phenix_excerpt_length'), get_option('pds_excerpt_length'), get_option('excerpt_length')), 'an option saved under its old name');
        add_option('pds_custom_pallete_x', 1);
        $same(true, str_starts_with(phenix_page_title(), 'old hook: '), 'a filter on an old hook');
        $same(array(3), phenix_languages_list(array()), 'an old filter with three arguments');
        do_action('phenix_blocks_active');
        $same(true, !empty($GLOBALS['px_active']), 'an old action');
        $same(true, $ajax('pds_posts_exporter', array('data' => '{"post_type":"page"}'))['success'] ?? false, 'an old AJAX action');
        $same(true, is_a('PDS_Optimizer', 'Phenix_Optimizer', true) && (new ReflectionClass('PDS_Optimizer'))->getName() === 'Phenix_Optimizer', 'an old class');
        ob_start(); wp_head(); wp_footer(); $page = ob_get_clean();
        $same(true, str_contains($page, 'old.css') && str_contains($page, "id='phenix-icon-font-css'") || str_contains($page, 'old.css') && str_contains($page, 'id="phenix-icon-font-css"'), 'a style that depends on old handles is loaded, after the new one');
        $same(true, strpos($page, 'var PHENIX_WP_KEY') !== false && strpos($page, 'window.PDS_WP_KEY=window.PHENIX_WP_KEY') > strpos($page, 'var PHENIX_WP_KEY'), 'window.PDS_WP_KEY');
        break;

    //===> WooCommerce: cart and quick view, under the new and the old action names <===//
    case 'woocommerce':
        wp_set_current_user(1);
        $product = new WC_Product_Simple(); $product->set_name('Px Product'); $product->set_regular_price('10'); $product->set_status('publish'); $product->save();
        $hidden = new WC_Product_Simple(); $hidden->set_name('Px Hidden'); $hidden->set_regular_price('10'); $hidden->set_catalog_visibility('hidden'); $hidden->save();
        wp_mkdir_p(get_stylesheet_directory() . '/template-parts/woo');
        file_put_contents(get_stylesheet_directory() . '/template-parts/woo/quick-view.php', '<?php echo esc_html($args->post_title);');
        foreach (array('phenix', 'pds') as $prefix) {
            if ($prefix === 'pds' && !file_exists(PHENIX_BLOCKS_PATH . 'inc/pds-legacy.php')) continue;
            foreach (array('update_cart', 'get_product') as $action) $same(true, has_action("wp_ajax_{$prefix}_{$action}") && has_action("wp_ajax_nopriv_{$prefix}_{$action}"), "{$prefix}_{$action} is registered");
            $answer = $ajax("{$prefix}_get_product", array('product_id' => $product->get_id()), true);
            $same('Px Product', $answer, "{$prefix}_get_product answers with the product");
            $same(false, str_contains((string) $ajax("{$prefix}_get_product", array('product_id' => $hidden->get_id()), true), 'Px Hidden'), "{$prefix}_get_product hides a hidden product");
            wc_load_cart(); WC()->cart->empty_cart(); WC()->cart->add_to_cart($product->get_id(), 2);
            $same(true, is_array($ajax("{$prefix}_update_cart", array())), "{$prefix}_update_cart answers");
        }
        if (file_exists(PHENIX_BLOCKS_PATH . 'inc/pds-legacy.php')) $same(true, function_exists('pds_woo_attributes_select') && function_exists('pds_is_in_wishlist') && function_exists('get_product_price_data'), 'the old WooCommerce functions');
        break;

    //===> Posts Query: the post type and taxonomies of the URL <===//
    case 'posts query':
        register_post_type('px_secret', array('public' => false, 'exclude_from_search' => false, 'label' => 'Secret'));
        register_post_type('px_book', array('public' => true, 'label' => 'Books'));
        register_taxonomy('px_shelf', array('px_book', 'post'), array('public' => true));
        register_taxonomy('px_internal', array('px_book', 'post'), array('public' => false));
        foreach (array('px_secret', 'px_book', 'post') as $type) wp_insert_post(array('post_type' => $type, 'post_status' => 'publish', 'post_title' => "needle {$type}"));
        $shelf = wp_insert_term('Top Shelf', 'px_shelf');
        wp_set_object_terms(get_posts(array('post_type' => 'px_book'))[0]->ID, array($shelf['term_id']), 'px_shelf');

        $type = function ($value) { $_GET = wp_slash(array('s' => 'needle', 'post_type' => $value)); return phenix_query_url_post_type(); };
        foreach (array('px_secret', 'revision', 'nav_menu_item', 'wp_block', 'nope', '', array('px_secret'), array(array('post')), "post'--") as $value) $same('', $type($value), 'refused: ' . wp_json_encode($value));
        $same('px_book', $type('px_book'), 'a public type');
        $same(array('px_book', 'post'), $type(array('px_book', 'px_secret', 'post')), 'the public types of a list');
        $same(false, in_array('px_secret', (array) $type('any'), true), '"any" leaves the private type out');

        //===> The Block, Saved Now and Before PB-504 (the Card Template is a file of a test theme) <===//
        $block = array(
            'now'    => '<!-- wp:phenix/query {"query":{"s":true,"per_page":10}} --><div class="wp-block-phenix-query"><!-- wp:phenix/card --><!-- wp:post-title /--><!-- /wp:phenix/card --></div><!-- /wp:phenix/query -->',
            'before' => '<!-- wp:phenix/query {"query":{"s":true,"per_page":10},"template_part":"px-card"} /-->',
        );
        wp_mkdir_p(get_stylesheet_directory() . '/template-parts');
        file_put_contents(get_stylesheet_directory() . '/template-parts/px-card.php', '<?php the_title();');
        foreach ($block as $when => $markup) {
            foreach (array('px_secret' => 'post', 'px_book' => 'px_book') as $asked => $shown) {
                $_GET = array('s' => 'needle', 'post_type' => $asked);
                $html = wp_strip_all_tags(do_blocks($markup));
                $same(true, str_contains($html, "needle {$shown}") && !str_contains($html, 'px_secret'), "block saved {$when}, ?post_type={$asked} shows {$shown}");
            }
        }

        //===> Taxonomies <===//
        $terms = function ($get) { $_GET = wp_slash($get); return array_map(function ($clause) { return array($clause['taxonomy'], $clause['terms']); }, phenix_query_url_taxonomies('px_book')); };
        $same(array(array('px_shelf', array('top-shelf', 'low'))), $terms(array('px_shelf' => 'top-shelf, low,', 'px_internal' => 'x')), 'comma list of a public taxonomy, a private one ignored');
        $same(array(array('px_shelf', array('top-shelf'))), $terms(array('px_shelf' => array('top-shelf', array('x'), ''))), 'only text items of a list');
        $same(array(), $terms(array('px_shelf' => '')), 'an empty value adds nothing');
        $_GET = array();
        break;

    //===> Custom Fields: posted values, cleaned and saved as typed <===//
    case 'custom fields':
        wp_set_current_user(1);
        $post = wp_insert_post(array('post_title' => 'Fields', 'post_status' => 'publish'));
        $save = function ($field, $value) use ($post) {
            $_POST = wp_slash(array($field['name'] => $value));
            phenix_metabox_save_field('post', $post, $field);
            $_POST = array();
            return get_post_meta($post, $field['name'], true);
        };
        $text = 'C:\\new\\table "quoted" \'single\' نص عربي \\\\ end';
        foreach (array('plain', '_private') as $name) {
            $same($text, $save(array('name' => "{$name}_text", 'type' => 'text'), $text), "{$name} text keeps backslashes, quotes and Arabic");
            $same("one\ntwo \\ three", $save(array('name' => "{$name}_area", 'type' => 'textarea'), "one\ntwo \\ three<script>x</script>"), "{$name} textarea keeps lines, loses tags");
            $same(array('a\\b', 'ب', '2'), $save(array('name' => "{$name}_multi", 'type' => 'multi-select'), array('x"<b>' => 'a\\b<b></b>', 5 => 'ب', 'nested' => array('deep' => 'no'), 9 => '2')), "{$name} multi-select is a plain list");
            $same(array(array('q' => $text, 'tags' => array('x'), 'inner' => array(array('z' => 'O\'Neil \\ ع')))), $save(array('name' => "{$name}_rows", 'type' => 'repeater', 'sub_fields' => array(array('name' => 'q', 'type' => 'text'), array('name' => 'tags', 'type' => 'multi-select'), array('name' => 'inner', 'type' => 'repeater', 'sub_fields' => array(array('name' => 'z', 'type' => 'text'))))), array(4 => array('q' => $text, 'tags' => array('k' => 'x', 'l' => array('y')), 'other' => 'dropped', 'inner' => array('a' => array('z' => 'O\'Neil \\ ع'))), 7 => array('q' => ''))), "{$name} repeater keeps its rows and known fields only");
        }
        $same('https://example.test/a?b=1&c=2', $save(array('name' => 'link', 'type' => 'url'), 'https://example.test/a?b=1&c=2'), 'url');
        $same('', $save(array('name' => 'link', 'type' => 'url'), 'javascript:alert(1)'), 'a script address is refused');
        break;

    //===> Import and Export: a round trip, and requests with other keys <===//
    case 'import and export':
        wp_set_current_user(1);
        $content = '<!-- wp:phenix/text {"content":"\\u003cb\\u003eعنوان\\u003c/b\\u003e \\"quoted\\" back\\\\slash"} -->' . "\n<p class=\"wp-block-phenix-text\"><b>عنوان</b></p>\n<!-- /wp:phenix/text -->";
        $source = wp_insert_post(wp_slash(array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Round "trip" \\ رحلة', 'post_content' => $content)));
        $meta = array('text' => 'a\\b "c" ع', 'list' => array('x' => array('y\\z', 2)), '_private' => 'kept');
        foreach ($meta as $key => $value) add_post_meta($source, $key, wp_slash($value));
        add_post_meta($source, 'twice', 'one'); add_post_meta($source, 'twice', 'two');

        $export = $ajax('phenix_posts_exporter', array('data' => '{"post_type":"page","other":{"x":1}}'));
        $file = array_values(array_filter($export['data'] ?? array(), function ($item) use ($source) { return $item['ID'] === $source; }));
        $same(1, count($file), 'the page is exported');
        $file[0]['post_status'] = 'draft'; $file[0]['post_author'] = 99; $file[0]['ID'] = 1;
        $file[] = array('post_type' => array('page'), 'post_title' => 'no type');
        $file[] = 'not a post';
        $answer = $ajax('phenix_import_posts', array('posts_data' => wp_json_encode($file)));
        $same(array(1, 2), array($answer['data']['imported'] ?? null, $answer['data']['skipped'] ?? null), 'one post imported, two entries skipped');
        $copy = get_posts(array('post_type' => 'page', 'numberposts' => 1, 'orderby' => 'ID', 'order' => 'DESC'))[0];
        $same(true, $copy->ID > $source, 'the copy is a new page');
        $same(array($content, 'Round "trip" \\ رحلة', 'publish'), array($copy->post_content, $copy->post_title, $copy->post_status), 'content and title are the same');
        $same($meta, array('text' => get_post_meta($copy->ID, 'text', true), 'list' => get_post_meta($copy->ID, 'list', true), '_private' => get_post_meta($copy->ID, '_private', true)), 'custom fields are the same');
        $same(array('one', 'two'), get_post_meta($copy->ID, 'twice'), 'a field with two values keeps both');
        $same(array('post_type' => '', 'permanent' => false), phenix_posts_clean_request(array('post_type' => array('page'), 'permanent' => array('yes'))), 'a request with lists is refused');
        $same(array('post_type' => 'page', 'permanent' => false), phenix_posts_clean_request(array('post_type' => 'PAGE', 'permanent' => 'false', 'x' => 1)), '"false" is not permanent');

        $answer = $ajax('phenix_posts_remover', array('data' => '{"post_type":"page","permanent":"false"}'));
        $same(true, ($answer['success'] ?? false) && get_post_status($copy->ID) === 'trash', 'the remover uses the trash');
        break;

    //===> Settings: each option has a type and a cleaner that keeps what the screens save <===//
    case 'settings':
        wp_set_current_user(1);
        $GLOBALS['pagenow'] = 'options.php';
        phenix_create_options();
        $registered = get_registered_settings();
        $names = array_column(phenix_get_options_list(), 0);
        $same(array(), array_values(array_filter($names, function ($name) use ($registered) { return empty($registered[$name]['type']) || !is_callable($registered[$name]['sanitize_callback']); })), 'every option has a type and a cleaner');
        foreach (phenix_switch_options() as $name) {
            $got = array_map(function ($value) use ($name) { return sanitize_option($name, $value); }, array('on', '', null, '<b>on', array('on')));
            if ($got !== array('on', '', '', '', '')) $report(false, "switch {$name}", $got);
        }
        $same(array(), array_diff(phenix_switch_options(), $names), 'every switch is in the options list');
        $same('AIza_x-1', sanitize_option('phenix_gfonts_api_key', ' AIza_x-1"><'), 'API key');
        $same('ui-icons-rounded', sanitize_option('phenix_icon_font', 'ui-icons-rounded'), 'icon font');
        $same(array(array('name' => 'خط Name', 'url' => 'https://example.test/f.css')), sanitize_option('phenix_custom_fonts', array(array('name' => 'خط Name', 'url' => 'https://example.test/f.css'), array('name' => 'Bad', 'url' => 'javascript:1'), array('name' => array('x'), 'url' => 'x'), 'text')), 'custom fonts');
        $same(array('', 'medium', '1536x1536'), sanitize_option('phenix_image_sizes', array('', 'medium', '1536x1536')), 'image sizes');

        //===> Export, then Import into the Same Site: nothing changes <===//
        $_SERVER['HTTP_X_WP_NONCE'] = wp_create_nonce('wp_rest');
        update_option('phenix_output_cleaner', 'on'); update_option('phenix_excerpt_length', 30); update_option('phenix_image_sizes', array('', 'medium'));
        $export = json_decode(wp_json_encode(rest_do_request(new WP_REST_Request('GET', '/pds-blocks/v2/options'))->get_data()), true);
        $same(array('on', 30, ''), array($export['phenix_output_cleaner'], $export['phenix_excerpt_length'], $export['phenix_head_cleaner']), 'the export has the new switch and the choices');
        $before = array_map('get_option', array_combine($names, $names));
        foreach (array('phenix_output_cleaner', 'phenix_excerpt_length', 'phenix_image_sizes') as $name) update_option($name, '');
        $request = new WP_REST_Request('POST', '/pds-blocks/v2/options');
        $request->set_header('Content-Type', 'application/json');
        $request->set_body(wp_json_encode($export));
        rest_do_request($request);
        $after = array_map('get_option', array_combine($names, $names));
        $changed = array_keys(array_filter($names, function ($name) use ($before, $after) { return wp_json_encode($before[$name] ?: '') !== wp_json_encode($after[$name] ?: ''); }));
        //===> A File Exported by 2.0.0, and One with Both Names <===//
        $import = function ($body) { $request = new WP_REST_Request('POST', '/pds-blocks/v2/options'); $request->set_header('Content-Type', 'application/json'); $request->set_body(wp_json_encode($body)); return rest_do_request($request)->get_data(); };
        $import(array('pds_excerpt_length' => 51, 'head_cleaner' => 'on', 'pds_unknown' => 1));
        $same(array(51, 'on'), array(get_option('phenix_excerpt_length'), get_option('phenix_head_cleaner')), 'an import with old option names');
        $import(array('phenix_excerpt_length' => 52, 'pds_excerpt_length' => 53));
        $same(52, get_option('phenix_excerpt_length'), 'the new name wins when a file has both');
        $same(array(), array_map(function ($index) use ($names, $before, $after) { return array($names[$index], $before[$names[$index]], $after[$names[$index]]); }, $changed), 'an import of the export brings every option back');
        break;

    //===> Update from Another Version (--old): every saved setting stays <===//
    case 'old version, settings':
        foreach (array('pds_remove_menu_ids' => '', 'pds_excerpt_length' => 22, 'pds_loading_enable' => 'on', 'pds_icon_font' => 'ui-icons-rounded', 'pds_menu_locations' => array(array('title' => 'قائمة', 'name' => 'px-menu')), 'pds_types' => array(array('enable' => true, 'name' => 'px_book', 'label' => 'Books', 'singular' => 'book')), 'pds_metabox' => array(array('name' => 'px_box', 'label' => 'Box', 'post_types' => array('page'), 'fields' => array(array('name' => 'px_field', 'type' => 'text'))))) as $name => $value) update_option($name, $value);
        update_option('px_before', array_map('get_option', array_combine(array_column(pds_get_options_list(), 0), array_column(pds_get_options_list(), 0))), false);
        break;
    case 'old version, output':
        update_option('px_changes', $changes(), false);
        break;
    case 'updated version':
        $before = get_option('px_before');
        $lost = array();
        foreach ($before as $old => $value) {
            $name = preg_replace('/^pds_/', 'phenix_', $old);
            if ($value !== false && wp_json_encode($value) !== wp_json_encode(get_option($name)) && (!is_scalar($value) || (string) $value !== (string) get_option($name))) $lost[$name] = array($value, get_option($name));
        }
        $same(array(), $lost, 'all ' . count($before) . ' settings of the old version are the same');
        $same(get_option('px_changes'), $changes(), 'its output is optimized as before');
        $same(true, post_type_exists('px_book') && isset(get_registered_nav_menus()['px-menu']), 'its post type and menu location are registered');
        break;
}
