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

    //===> Query Arguments of Block Attributes: only the listed ones, and only public content (visitor and Contributor) <===//
    case 'block arguments':
        register_post_type('px_secret', array('public' => false, 'label' => 'Secret'));
        register_post_type('px_listed', array('public' => false, 'show_in_rest' => true, 'label' => 'Listed'));
        register_taxonomy('px_hidden', 'post', array('public' => false));
        wp_mkdir_p(get_stylesheet_directory() . '/template-parts');
        file_put_contents(get_stylesheet_directory() . '/template-parts/px-args.php', '<?php if (isset($args->user_login)) echo "[user {$args->display_name}]"; elseif (isset($args->term_id)) echo "[term {$args->name}]"; else { echo "[" . get_the_title() . "]"; the_content(); the_excerpt(); }');

        //===> Posts of Every Kind, by an Administrator <===//
        wp_set_current_user(1);
        $add = function ($title, $more = array()) { return wp_insert_post(array_merge(array('post_title' => $title, 'post_content' => "body of {$title}", 'post_status' => 'publish', 'post_type' => 'post'), $more)); };
        $public = $add('px open');
        update_post_meta($public, 'px_number', 5);
        $draft = $add('px draft', array('post_status' => 'draft'));
        foreach (array('private', 'pending') as $status) $add("px {$status}", array('post_status' => $status));
        $add('px future', array('post_status' => 'future', 'post_date' => gmdate('Y-m-d H:i:s', time() + WEEK_IN_SECONDS), 'post_date_gmt' => gmdate('Y-m-d H:i:s', time() + WEEK_IN_SECONDS)));
        $add('px locked', array('post_password' => 'open sesame'));
        foreach (array('px_secret', 'px_listed') as $type) { $add("px of {$type}", array('post_type' => $type)); $add("px draft of {$type}", array('post_type' => $type, 'post_status' => 'draft')); }
        $hidden_term = wp_insert_term('px hidden term', 'px_hidden')['term_id'];
        wp_set_object_terms($public, array($hidden_term), 'px_hidden');
        $contributor = wp_insert_user(array('user_login' => 'px-contributor', 'user_pass' => wp_generate_password(), 'user_email' => 'a@example.test', 'display_name' => 'Px Contributor', 'role' => 'contributor'));
        wp_insert_user(array('user_login' => 'px-author', 'user_pass' => wp_generate_password(), 'user_email' => 'z@example.test', 'display_name' => 'Px Author', 'role' => 'author'));

        //===> The Same Attributes Three Ways: saved now, saved before PB-504, and the editor's preview over REST <===//
        $ways = array(
            'now' => function ($query) { return do_blocks('<!-- wp:phenix/query ' . wp_json_encode(array('query' => $query, 'template_part' => 'px-args')) . ' --><!-- wp:phenix/card /--><!-- /wp:phenix/query -->'); },
            'before' => function ($query) { return do_blocks('<!-- wp:phenix/query ' . wp_json_encode(array('query' => $query, 'template_part' => 'px-args')) . ' /-->'); },
            'preview' => function ($query) {
                $request = new WP_REST_Request('GET', '/wp/v2/block-renderer/phenix/query');
                $request->set_query_params(array('context' => 'edit', 'attributes' => array('query' => $query, 'template_part' => 'px-args')));
                $answer = rest_do_request($request)->get_data();
                return $answer['rendered'] ?? 'no answer: ' . wp_json_encode($answer);
            },
        );
        $base = array('post_type' => array('post'), 'per_page' => 50);
        $tries = array(
            'post_status' => array('post_status' => array('draft', 'private', 'pending', 'future', 'publish')), 'post_status any' => array('post_status' => 'any'), 'perm' => array('perm' => 'editable', 'post_status' => 'private'),
            'suppress_filters' => array('suppress_filters' => true, 'post_status' => 'draft'), 'p' => array('p' => $draft, 'post_status' => 'draft'), 'post__in' => array('post__in' => array($draft)), 'author' => array('author' => 1, 'post_status' => 'any'),
            'post_password' => array('post_password' => 'open sesame', 'has_password' => true), 'meta_query' => array('meta_query' => array(array('key' => 'px_none', 'compare' => 'EXISTS'))), 'fields' => array('fields' => 'ids'), 'tax_query' => array('tax_query' => array(array('taxonomy' => 'px_hidden', 'terms' => 0))),
        );
        foreach (array('a visitor' => 0, 'a contributor' => $contributor) as $who => $user) {
            wp_set_current_user($user);
            foreach ($ways as $way => $render) {
                if ($way === 'preview' && !$user) continue;
                foreach ($tries as $name => $try) {
                    $html = $render($base + $try);
                    $same(array(true, false, false), array(str_contains($html, '[px open]'), (bool) preg_match('/\[(Private: )?px (draft|private|pending|future|of)/', $html), str_contains($html, 'body of px locked')), "{$who}, {$way}: {$name} changes nothing");
                }
                foreach (array('px_secret', 'revision', 'wp_block', 'nope') as $type) $same(false, (bool) preg_match('/\[px (of|draft)/', $render(array('post_type' => array($type), 'post_status' => 'any', 'per_page' => 50))), "{$who}, {$way}: no posts of {$type}");
                $html = $render(array('post_type' => array('px_secret', 'px_listed'), 'per_page' => 50));
                $same(array(true, false, false), array(str_contains($html, '[px of px_listed]'), str_contains($html, 'px_secret'), str_contains($html, 'draft')), "{$who}, {$way}: a type the editor offers, published posts only");
            }
        }
        $request = new WP_REST_Request('GET', '/wp/v2/block-renderer/phenix/query');
        $request->set_query_params(array('context' => 'edit', 'attributes' => array('query' => $base)));
        wp_set_current_user(0);
        $same(401, rest_do_request($request)->get_status(), 'a visitor has no editor preview');

        //===> The Arguments that Are Used, Each by its Type <===//
        $clean = function ($query) { $args = phenix_posts_query_clean($query); unset($args['post_status']); return $args; };
        $same(array('publish'), array_values(array_intersect(phenix_query_statuses(), array('publish', 'draft', 'pending', 'private', 'future', 'trash', 'inherit', 'auto-draft'))), 'only public statuses');
        $same(array('post_type' => array('post', 'page'), 'order' => 'ASC', 'orderby' => 'title'), $clean(array('post_type' => array('post', 'page'), 'order' => 'asc', 'orderby' => 'title')), 'types and order');
        $same(array('post_type' => 'post', 'orderby' => 'meta_value_num', 'meta_key' => 'px_number'), $clean(array('post_type' => 'post', 'orderby' => 'meta_value_num', 'meta_key' => 'px_number')), 'sort by a custom field');
        $same(array('post_type' => ''), $clean(array('post_type' => array(), 'meta_key' => 'px_number', 'orderby' => array('x' => 'y'), 'order' => array('ASC'))), 'an empty type stays empty, a meta key alone and lists are left out');
        $same(array('relation' => 'AND', array('terms' => array(1, 0), 'operator' => 'IN', 'field' => 'term_id', 'taxonomy' => 'category', 'include_children' => true)), $clean(array('taxonomies-types' => array('none', 'category', array()), 'category-terms' => array('1', 'none', array())))['tax_query'], 'terms are IDs');
        $same(array(0), $clean(array('taxonomies-types' => array('px_hidden'), 'px_hidden-terms' => array($hidden_term)))['post__in'] ?? null, 'a private taxonomy gives no posts');
        $same(array(), phenix_posts_query_args('text')[1], 'a query that is not a list');

        //===> A Site Owner Can Allow a Type <===//
        add_filter('phenix_query_type_allowed', $allow = function ($allowed, $type) { return $allowed || $type === 'px_secret'; }, 10, 2);
        $same(array(true, false), array(str_contains($html = $ways['now'](array('post_type' => array('px_secret'), 'per_page' => 49)), '[px of px_secret]'), str_contains($html, 'draft')), 'a type allowed with the filter, published posts only');
        remove_filter('phenix_query_type_allowed', $allow);

        //===> Taxonomies <===//
        $terms = function ($query) { return array(do_blocks('<!-- wp:phenix/taxonomies ' . wp_json_encode(array('query' => $query, 'template_part' => 'px-args')) . ' /-->'), do_blocks('<!-- wp:phenix/taxonomies ' . wp_json_encode(array('query' => $query, 'template_part' => 'px-args')) . ' --><!-- wp:phenix/card /--><!-- /wp:phenix/taxonomies -->')); };
        foreach (array('px_hidden', 'nav_menu', 'wp_theme', 'nope', array('category', 'px_hidden')) as $taxonomy) $same(array('', ''), $terms(array('taxonomy' => $taxonomy)), 'no terms of ' . wp_json_encode($taxonomy));
        $same(array('[term Uncategorized]', '[term Uncategorized]'), $terms(array('taxonomy' => 'category', 'fields' => 'ids', 'include' => array(999), 'object_ids' => array(999), 'meta_query' => array(array('key' => 'x')))), 'terms: other arguments change nothing');

        //===> Users <===//
        $same(array('count_total' => false, 'order' => 'DESC'), phenix_users_query_args(array('orderby' => 'email', 'order' => 'desc', 'search' => '*@example.test', 'meta_key' => 'session_tokens', 'include' => array(1), 'fields' => 'all_with_meta', 'number' => array(1), 'capability' => 'edit_posts')), 'users: no order by email, search, meta or fields');
        $same(array('phenix-no-role'), phenix_users_query_args(array('role' => array(array('author'), 'nope')))['role__in'], 'users: an unknown role shows nobody');
        $same(array('author'), phenix_users_query_args(array('role' => 'Author'))['role__in'], 'users: a role by its name');
        $html = do_blocks('<!-- wp:phenix/users-query {"query":{"orderby":"email"},"template_part":"px-args"} /-->');
        $same(array(true, false), array(str_contains($html, '[user Px Author]'), str_contains($html, '@example.test')), 'users: names, no email addresses');
        $value = function ($key) use ($contributor) { return phenix_user_data_binding(array('key' => $key), (object) array('context' => array('phenix/userId' => $contributor)), 'content'); };
        $same(array('Px Contributor', null, null, null, null), array($value('name'), $value('user_email'), $value('user_login'), $value('roles'), $value('user_pass')), 'users: dynamic values give no private data');

        //===> Navigation: posts and terms as a menu <===//
        $menu = function ($type, $id) { return do_blocks('<!-- wp:phenix/navigation ' . wp_json_encode(array('menu_type' => $type, 'menu_id' => $id)) . ' /-->'); };
        $same(array(true, false), array(str_contains($html = $menu('posts', 'post'), 'px open'), (bool) preg_match('/px (draft|private|pending|future)/', $html)), 'menu of posts: published ones');
        $same(array(false, false), array(str_contains($menu('posts', 'px_secret'), '<li'), str_contains($menu('taxonomies', 'px_hidden'), '<li')), 'menu of a private type or taxonomy: empty');
        wp_set_current_user($contributor);
        $same(false, (bool) preg_match('/px (draft|private|pending|future)/', $menu('posts', 'post')), 'menu of posts for a contributor: published ones');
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

    //===> Import Cleaning: an administrator's file is cleaned too, and plain text comes back as it was <===//
    case 'import cleaning':
        wp_set_current_user(1);
        $same(true, current_user_can('unfiltered_html'), 'the user may post any HTML');
        $import = function ($fields, $content = '') use ($ajax) {
            $answer = $ajax('phenix_import_posts', array('posts_data' => wp_json_encode(array(array('post_type' => 'post', 'post_title' => 'Clean', 'post_content' => $content, 'post_meta' => array_map(function ($value) { return array($value); }, $fields))))));
            if (($answer['data']['imported'] ?? 0) !== 1) return array('not imported' => $answer);
            $id = get_posts(array('numberposts' => 1, 'orderby' => 'ID', 'order' => 'DESC'))[0]->ID;
            $saved = array();
            foreach (array_keys($fields) as $key) $saved[$key] = get_post_meta($id, $key, true);
            return $saved;
        };

        //===> Kept as It Was <===//
        $keep = array(
            'quotes'      => 'say "hi" and \'bye\'',
            'backslash'   => 'C:\\new\\table \\\\ end\\',
            'ampersand'   => 'https://example.test/a?b=1&c=2#x',
            'percent'     => 'https://example.test/%D8%B9?q=a%20b%2Fc',
            'percent text' => '100% of %20 and 50%, a%0Ab',
            'mail'        => 'mailto:a@example.test?subject=a%20b&body=c',
            'app'         => 'whatsapp://send?text=a%20b',
            'lines'       => "one\ntwo\r\n\r\n\tthree  four",
            'edges'       => "  spaces \n",
            'arabic'      => 'نص عربي، مع "اقتباس" ٪',
            'emoji'       => '👋🏽 ok',
            'less'        => '1 < 2 && 3 > 2, <3, a<=b',
            'entities'    => 'a &amp; b &lt;b&gt;',
            'number'      => '007.50',
            'big number'  => '12345678901234567890',
            'title'       => 'JavaScript: The Good Parts',
            'image'       => 'data:image/png;base64,iVBORw0KGgo=',
            'html'        => '<p class="a" style="color:red">نص <a href="https://example.test/?a=1&amp;b=2">x</a></p>' . "\n<ul><li>1</li></ul>",
            'shortcode'   => '[gallery ids="1,2"]',
            'json list'   => '[1,2.0,"a\\/b","\\u0639",12345678901234567890,true,null]',
            'json object' => '{"a":{},"b":[],"c":"q \\"x\\" \\\\ ع","url":"https://example.test/?a=1&b=%20"}',
            'json spaces' => "{\n  \"a\" : 1,\n  \"b\": [ ]\n}",
            'json html'   => wp_json_encode(array(array('html' => '<b class="x">ع</b>', 'link' => 'https://example.test/a'))),
        );
        $saved = $import($keep);
        foreach ($keep as $key => $value) $same($value, $saved[$key] ?? null, "kept: {$key}");
        $list = array('n' => 5, 'f' => 1.5, 'yes' => true, 'text' => 'a\\b & "c"', 'deep' => array('x %41', ''));
        $same($list, $import(array('list' => $list, 'serialized' => serialize($list)))['serialized'], 'kept: a serialized list');

        //===> Cleaned <===//
        $bad = array(
            'script'      => 'a<script>alert(1)</script>',
            'onerror'     => '<img src="x" onerror="alert(1)">',
            'iframe'      => '<iframe src="https://example.test/"></iframe>',
            'open tag'    => 'text <img src=x onerror=alert(1) ',
            'svg'         => '<svg/onload=alert(1)>',
            'null byte'   => "<scr\0ipt>alert(1)</scr\0ipt>",
            'null start'  => "<\0script>alert(1)</script>",
            'link'        => '<a href="javascript:alert(1)">x</a>',
            'address'     => 'javascript:alert(1)',
            'split address' => "java\nscript:alert(1)",
            'data address' => 'data:text/html;base64,PHNjcmlwdD4=',
            'slashes'     => 'javascript://example.test/%0aalert(1)',
            'json'        => '{"a":"<script>alert(1)<\\/script>","b":["<img src=x onerror=alert(1)>"],"c":"javascript:alert(1)"}',
            'json hidden' => '{"a":"\\u003cscript\\u003ealert(1)\\u003c\\/script\\u003e"}',
            'json twice'  => '{"a":"<script>alert(1)</script>","a":"ok"}',
            'json key'    => '{"<iframe src=x>":1}',
            'json in json' => wp_json_encode(array('x' => wp_json_encode(array('y' => '<iframe src="x"></iframe><script>1</script>')))),
            'list'        => array('<script>1</script>' => array('<iframe src="x"></iframe>', '<b onclick="x()">b</b>')),
        );
        $saved = $import($bad);
        foreach ($bad as $key => $value) {
            $text = is_string($saved[$key] ?? null) ? $saved[$key] : serialize($saved[$key] ?? 'missing');
            $decoded = json_decode($text, true);
            $all = $text . (is_array($decoded) ? print_r($decoded, true) . print_r(json_decode((string) ($decoded['x'] ?? ''), true), true) : '');
            $same(0, preg_match('/<\s*(?:script|iframe|svg)|onerror=|onload=|onclick=|javascript:|data:text|missing/i', $all), "cleaned: {$key}");
        }
        $same(array('a' => wp_kses_post('<script>alert(1)</script>')), json_decode($saved['json hidden'], true), 'cleaned JSON is still JSON');

        //===> Without unfiltered_html, the Content is Filtered Too <===//
        $content = '<!-- wp:html --><iframe src="https://example.test/"></iframe><!-- /wp:html -->';
        $post = function ($content) { return phenix_import_clean_posts(array(array('post_type' => 'post', 'post_content' => $content)))[0]['post_content']; };
        $same($content, $post($content), 'content of an administrator is saved as written');
        wp_set_current_user(wp_insert_user(array('user_login' => 'px_import_author', 'user_pass' => wp_generate_password(), 'role' => 'author')));
        $same(false, str_contains($post($content), '<iframe'), 'content of an author is filtered');
        break;

    //===> Patterns: static markup, with each text and URL escaped where it is printed <===//
    case 'patterns':
        $files = array_diff(array_map('basename', glob(PHENIX_BLOCKS_PATH . 'patterns/*.php')), array('list.php'));
        $print = function ($file) { ob_start(); include PHENIX_BLOCKS_PATH . 'patterns/' . $file; return ob_get_clean(); };
        $flat = function ($blocks) use (&$flat) { $list = array(); foreach ($blocks as $block) { $list[] = $block; $list = array_merge($list, $flat($block['innerBlocks'])); } return $list; };
        $english = array_map($print, array_combine($files, $files));
        $same(true, count($files) >= 20, count($files) . ' pattern files');
        $same(array(), array_keys(array_filter($english, function ($markup) { return !str_starts_with($markup, '<!-- wp:') || !str_ends_with($markup, '-->') || preg_match('/<\?|\?>|\.invalid/', $markup); })), 'each file prints block markup only');
        foreach (array('Arabic' => 'مرحبا بكم', 'special characters' => 'a "b" \'c\' &amp; d &lt;e&gt; -- f \\ g\\n $1 --> h') as $name => $translation) {
            $texts = array();
            $translate = function ($text, $source, $context) use ($translation, &$texts) { if ($context !== 'pattern text') return $text; $texts[$source] = true; return $translation; };
            add_filter('gettext_with_context', $translate, 10, 3);
            $wrong = array();
            foreach ($files as $file) {
                $texts = array();
                $before = $flat(parse_blocks($english[$file]));
                $after = $flat(parse_blocks($print($file)));
                if (count($before) !== count($after)) { $wrong[] = $file; continue; }
                foreach ($before as $index => $block) {
                    foreach (array('content', 'label') as $key) if (isset($texts[$block['attrs'][$key] ?? ''])) {
                        $source = $block['attrs'][$key];
                        $block['attrs'][$key] = $translation;
                        $block['innerHTML'] = str_replace('>' . $source . '<', '>' . esc_html($translation) . '<', $block['innerHTML']);
                    }
                    if ($block['attrs'] !== $after[$index]['attrs'] || $block['innerHTML'] !== $after[$index]['innerHTML']) $wrong[] = "{$file} block {$index}";
                }
            }
            remove_filter('gettext_with_context', $translate, 10);
            $same(array(), $wrong, "a translation with {$name} changes its texts only");
        }
        break;

    //===> Settings: each option has a type and a cleaner that keeps what the screens save <===//
    case 'css and fonts':
        wp_set_current_user(1);
        $GLOBALS['pagenow'] = 'options.php';
        phenix_create_options();
        $wporg = !file_exists(PHENIX_BLOCKS_PATH . 'inc/pds-legacy.php');

        //===> One CSS Value: what the loading screen panel can save, and what must not pass <===//
        foreach (array('#fff', '#0C97F980', 'red', 'transparent', 'var(--body-bg, #fff)', 'var(--wp--preset--color--primary)', 'rgba(0,0,0,.5)', 'rgb(0 0 0 / 50%)', 'hsl(200 50% 50%)', 'linear-gradient(135deg, #0C97F9 0%, rgba(26,105,244,.8) 100%)', 'radial-gradient(circle at 50% 50%, #fff, #000)', 'color-mix(in srgb, var(--primary-color) 50%, white)') as $value) $same($value, phenix_css_value($value), "CSS value kept: {$value}");
        foreach (array('red;position:fixed', 'red}body{display:none', 'url(https://example.test/x.png)', 'URL (x)', 'expression(alert(1))', 'image-set(x)', 'var(--a', 'a)b(', '</style><script>', '"red"', "red\\3b x", 'red/*x*/', "red\nblue:1", array('red'), 'attr(x)', str_repeat('a', 501)) as $value) $same('', phenix_css_value($value), 'CSS value refused: ' . substr(wp_json_encode($value), 0, 40));
        foreach (array('3.5rem', '80px', '50%', '.5em', '0', 'auto', 'var(--size)', 'clamp(2rem, 5vw, 4rem)', 'calc(1rem + 2vw)') as $value) $same($value, phenix_css_value($value, 'size'), "size kept: {$value}");
        foreach (array('3.5rem;color:red', 'red', '10px 20px', 'rgb(0,0,0)', 'calc(1px)}', '10') as $value) $same('', phenix_css_value($value, 'size'), "size refused: {$value}");

        //===> The Loading Screen: cleaned on save, and an old bad value is not printed <===//
        $loading = sanitize_option('phenix_loading', array('type' => 'code', 'background' => 'red;position:fixed', 'size' => '80px', 'code' => '<b style="color:red;position:expression(1)" onclick="x()">Hi</b><style>body{display:none}</style><script>x()</script><iframe src="x"></iframe>'));
        $same(array('', '80px'), array($loading['background'], $loading['size']), 'loading screen CSS is cleaned on save');
        $same(false, (bool) preg_match('/<style|<script|<iframe|onclick|expression/i', $loading['code']), 'its Custom HTML has no style, script or event code');
        $GLOBALS['wpdb']->update($GLOBALS['wpdb']->options, array('option_value' => serialize(array('type' => 'image', 'background' => 'red;position:fixed', 'size' => '1px;color:red'))), array('option_name' => 'phenix_loading'));
        wp_cache_flush();
        ob_start(); include PHENIX_BLOCKS_PATH . 'inc/loading.php'; $loader = ob_get_clean();
        $same(array(true, true, false), array(str_contains($loader, 'background: var(--body-bg, #fff);'), str_contains($loader, 'width: 3.5rem;'), str_contains($loader, 'position:fixed')), 'an old bad value is not printed');

        //===> Navigation Block: colors from its attributes stay one variable <===//
        $nav = render_block(array('blockName' => 'phenix/navigation', 'attrs' => array('menu_id' => 'x', 'typography' => array('color' => 'color-primary'), 'style' => array('background' => array('type' => 'color', 'value' => 'bg-dark);position:fixed;inset:0;x:('))), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array()));
        $same(array(true, false), array(str_contains($nav, '--color:var(--wp--preset--color--primary);'), str_contains($nav, 'position:fixed')), 'navigation colors cannot add a declaration');

        //===> Custom Fonts: font files, and stylesheets only in the GitHub package <===//
        $uploads = wp_get_upload_dir()['baseurl'];
        $rows = sanitize_option('phenix_custom_fonts', array(
            array('name' => 'Px File', 'url' => 'https://example.test/f.woff2?v=1'), array('name' => 'Px Local', 'url' => $uploads . '/px-variable.ttf'),
            array('name' => 'Px Http', 'url' => 'http://example.test/f.woff2'), array('name' => 'Px Css', 'url' => 'https://example.test/f.css'), array('name' => 'Px Js', 'url' => 'javascript:alert(1)//.woff2'),
        ));
        $same($wporg ? array('Px File', 'Px Local') : array('Px File', 'Px Local', 'Px Http', 'Px Css'), array_column($rows, 'name'), 'custom font addresses');
        $same(array('woff2', 'truetype', '', '', ''), array_map('phenix_font_file_format', array('https://example.test/a.WOFF2', $uploads . '/a.ttf', 'https://example.test/a.css', 'https://example.test/a").woff2', 'http://example.test/a.woff2')), 'font file formats');
        //===> Stored before the check: another stylesheet is not loaded in the WordPress.org package <===//
        $GLOBALS['wpdb']->replace($GLOBALS['wpdb']->options, array('option_name' => 'phenix_custom_fonts', 'option_value' => serialize(array(array('name' => 'Px File', 'url' => 'https://example.test/f.woff2'), array('name' => 'Px Css', 'url' => 'https://example.test/f.css'))), 'autoload' => 'on'));
        wp_cache_flush();
        update_option('phenix_gfonts', '');
        update_option('phenix_fonts', array('primary' => 'px-file', 'secondary' => 'px-css', 'style' => 'px-file', 'primary_rtl' => 'px-file', 'secondary_rtl' => 'px-css', 'style_rtl' => 'px-file'));
        set_current_screen('front');
        do_action('wp_enqueue_scripts');
        ob_start(); wp_print_styles(array('phenix-primary-font', 'phenix-secondary-font')); $printed = ob_get_clean();
        $same(1, preg_match_all('/@font-face\{font-family:"Px File";src:url\("https:\/\/example\.test\/f\.woff2"\) format\("woff2"\);font-display:swap\}/', $printed), 'the font face is written by the plugin, once');
        $same(!$wporg, str_contains($printed, 'example.test/f.css'), 'a stylesheet address loads only in the GitHub package');
        $same(true, str_contains($printed, '--primary-font: Px File'), 'the font variables');

        //===> Google Fonts List: only a good answer is stored, and the cached list is cleaned <===//
        update_option('phenix_gfonts_api_key', 'key');
        $answer = array(500, '{"items":[{"family":"Bad"}]}');
        add_filter('pre_http_request', function () use (&$answer) { return array('headers' => array(), 'body' => $answer[1], 'response' => array('code' => $answer[0], 'message' => ''), 'cookies' => array(), 'filename' => null); });
        $same(array(), phenix_google_fonts_live(), 'an error answer gives no fonts');
        $answer = array(200, '{"items":[{"family":"Cairo"},{"family":"<script>x"},{"family":["a"]},"x",{"family":"' . str_repeat('a', 61) . '"},{"family":"Noto Sans Arabic"}]}');
        delete_transient('phenix_google_fonts_list');
        $same(array('Cairo', 'Noto Sans Arabic'), array_values(phenix_google_fonts_live()), 'only font names are kept');
        $same(array('Cairo', 'Noto Sans Arabic'), array_values(get_transient('phenix_google_fonts_list')), 'and stored');
        set_transient('phenix_google_fonts_list', array('Cairo' => 'Cairo', 'x' => '"><img src=x>'));
        $same(array('Cairo'), array_values(phenix_google_fonts_live()), 'an old cached list is cleaned');
        update_option('phenix_gfonts_api_key', 'key2');
        $same(false, get_transient('phenix_google_fonts_list'), 'a new key asks again');

        //===> A Route without Permissions Is for Administrators <===//
        $server = rest_get_server();
        phenix_add_api(array('api_slug' => '/px-open', 'api_props' => array(), 'get_method' => '__return_true', 'set_method' => '__return_true'));
        wp_set_current_user(0);
        $same(array(401, 401), array(rest_do_request(new WP_REST_Request('GET', '/pds-blocks/v2/px-open'))->get_status(), rest_do_request(new WP_REST_Request('POST', '/pds-blocks/v2/px-open'))->get_status()), 'a route without permissions is closed to visitors');

        //===> GitHub Updater: only this repository's own files <===//
        if (class_exists('Phenix_Updater')) {
            $release = function ($version, $file) { return array('tag_name' => $version, 'assets' => array(array('name' => 'pds-blocks-2.9.0.zip', 'browser_download_url' => $file))); };
            $repo = 'https://github.com/' . Phenix_Updater::REPO . '/releases/download/v2.9.0/pds-blocks-2.9.0.zip';
            $same(array('2.9.0', null, null), array(Phenix_Updater::pickRelease(array($release('v2.9.0', $repo)))['version'] ?? null, Phenix_Updater::pickRelease(array($release('v2.9.0', 'https://example.test/pds-blocks-2.9.0.zip'))), Phenix_Updater::pickRelease(array($release('2.9"><b>', $repo)))), 'updater package address');
        }
        break;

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
        //===> Icon fonts: every saved value loads a file that is there; removed fonts (Font Awesome 5, UI Icons) load Font Awesome 6 <===//
        $before = get_option('phenix_icon_font');
        $six = 'fontawesome-6-free';
        foreach (array('fontawesome-6-free' => $six, 'fontawesome-7-free' => 'fontawesome-7-free', 'fontawesome-5' => $six, 'ui-icons' => $six, 'ui-icons-straight' => $six, 'ui-icons-rounded' => $six, 'none' => '') as $saved => $file) {
            update_option('phenix_icon_font', $saved);
            $assets = phenix_assets();
            $same($file ? plugins_url("assets/webfonts/{$file}.css", WP_PLUGIN_DIR . '/pds-blocks/x.php') : false, $assets['icons_font'], "icon font file for {$saved}");
            $same(true, !$file || file_exists(WP_PLUGIN_DIR . "/pds-blocks/assets/webfonts/{$file}.css"), "icon font file for {$saved} is there");
            $same($file ? ($file === $six ? 'Font Awesome 6 Free' : 'Font Awesome 7 Free') : 'none', $assets['icons_name'], "icon font family for {$saved}");
            ob_start(); include WP_PLUGIN_DIR . '/pds-blocks/admin/panels/fonts-settings.php'; $panel = ob_get_clean();
            $same(1, preg_match('/<option value="' . ($file ?: 'none') . '"\s+selected/', $panel), "Design Fonts shows the icon font for {$saved}");
            $same(0, substr_count($panel, '<option value="ui-icons'), "no UI Icons choice for {$saved}");
        }
        update_option('phenix_icon_font', $before);
        $html = do_blocks('<!-- wp:phenix/icon-element --><i class="wp-block-phenix-icon-element fi-rounded fi-bold fi-add fs-24"></i><!-- /wp:phenix/icon-element -->');
        $same(1, substr_count($html, 'fi-rounded fi-bold fi-add'), 'a saved UI icon keeps its classes');
        $same(array(array('name' => 'خط Name', 'url' => 'https://example.test/f.woff2')), sanitize_option('phenix_custom_fonts', array(array('name' => 'خط Name', 'url' => 'https://example.test/f.woff2'), array('name' => 'Bad', 'url' => 'javascript:1'), array('name' => array('x'), 'url' => 'x'), 'text')), 'custom fonts');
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
