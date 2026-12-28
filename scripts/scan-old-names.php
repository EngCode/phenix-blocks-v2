<?php
/**
 * Finds the old Phenix Blocks names a theme or plugin still uses: functions, classes, constants, options, hooks, AJAX actions,
 * style and script handles, admin pages and JavaScript globals. That is every pds_ name of 2.0.0 and older, and the mixed names
 * before them.
 * It only reads files, and needs no WordPress.
 *
 * Usage: php scripts/scan-old-names.php <theme or plugin folder> [more folders] [--wporg] [--json]
 * --wporg reports what happens with the WordPress.org package, which has no inc/pds-legacy.php and inc/pds-legacy-functions.php.
 * A folder that holds several themes (wp-content/themes) is reported theme by theme.
 *
 * Each result is one of:
 * - CRASH    PHP stops with a fatal error when the line runs
 * - SILENT   no error, but the feature stops working (an option reads as empty, a hook or a style is skipped)
 * - OLD      keeps working: inc/pds-legacy.php still has the name. Use the new one when you next edit the theme
 * Exit code: 0 nothing to fix (OLD does not count), 1 something found, 2 wrong usage.
 *
 * @package WordPress
 * @subpackage pds-blocks
 * @since Phenix Blocks 2.0.0
*/

if (PHP_SAPI !== 'cli') exit;

//====> Old Names with a New One: inc/pds-legacy.php keeps them in the GitHub package <====//
const PHENIX_SCAN_FUNCTIONS = array(
    'pagination'             => 'phenix_pagination',
    'get_post_views'         => 'phenix_get_post_views',
    'get_pds_options_list'   => 'phenix_get_options_list',
    'create_pds_options'     => 'phenix_create_options',
    'get_product_price_data' => 'phenix_get_product_price_data',
    'woo_scripts_optimize'   => 'phenix_woo_scripts_optimize',
    'PxToREM'                => 'phenix_px_to_rem',
    'isObjectVal'            => 'phenix_is_object_val',
    'isBooleanVal'           => 'phenix_is_boolean_val',
    'isNormalValue'          => 'phenix_is_normal_value',
    'colsRender'             => 'phenix_cols_render',
    'px_query_render'        => 'phenix_query_render',
    'px_query_render_legacy' => 'phenix_query_render_legacy',
    'px_navigation_render'   => 'phenix_navigation_render',
    'px_head_render'         => 'phenix_page_head_render',
    'px_theme_part_render'   => 'phenix_theme_part_render',
    'px_logical_block_render'=> 'phenix_logical_block_render',
    'px_users_query_render'  => 'phenix_users_query_render',
    'px_custom_code_render'  => 'phenix_custom_code_render',
);

//====> Functions Removed Earlier (up to 1.9.1), without a new name: only a theme last used with an older version calls them.
//     get_field() and the_field() are left out: themes mean the functions of Advanced Custom Fields <====//
const PHENIX_SCAN_REMOVED = array(
    'add_gltf_mime_types', 'adminbar_disable', 'blocks_optimizer', 'check_other_plugins', 'comments_styles', 'fix_gltf_mime_type_detection',
    'generate_post_content', 'head_optimize', 'pds_add_duplicate_button', 'pds_block_editor_icons', 'pds_blocks_panel',
    'pds_cdn_cookies_style', 'pds_copyrights_backlinks', 'pds_core_blocks_panel', 'pds_custom_meta_field', 'pds_dash_page', 'pds_dash_redirect',
    'pds_duplicate_post', 'pds_limit_login_attempts', 'pds_loader_migrate', 'pds_login_admin', 'pds_menu_items_id_remover', 'pds_patterns_panel',
    'pds_remove_nav_menu_id', 'pds_remove_remote_defaults_cache', 'pds_restore_image_sizes', 'pds_settings_panel', 'pds_taxonomies_block',
    'pds_textdomain', 'pds_var_dump', 'px__', 'px_custom_code_block', 'px_excerpt_length', 'px_head_block', 'px_logical_block',
    'px_navigation_block', 'px_query_block', 'px_theme_part_block', 'px_users_query_block', 'refactor_archive_title', 'remove_adminbar_style',
    'scripts_optimize', 'styles_optimize', 'woo_patterns_remove', 'wpcf7_deregister_scripts', 'wpcf7_deregister_styles',
    'wpdocs_excerpt_more',
);

//====> Style and Script Handles <====//
const PHENIX_SCAN_HANDLES = array(
    'fontawesome'               => 'phenix-icon-font',
    'phenix-admin-pages-script' => 'phenix-admin-pages',
    'pds-phenix-ui'             => 'phenix-ui',
    'pds-icon-font'             => 'phenix-icon-font',
    'pds-primary-font'          => 'phenix-primary-font',
    'pds-secondary-font'        => 'phenix-secondary-font',
    'pds-style-font'            => 'phenix-style-font',
    'pds-admin'                 => 'phenix-admin',
    'pds-admin-ui'              => 'phenix-admin-ui',
    'pds-editor-canvas'         => 'phenix-editor-canvas',
    'pds-admin-pages'           => 'phenix-admin-pages',
    'pds-data-collection'       => 'phenix-data-collection',
    'pds-field-builder'         => 'phenix-field-builder',
    'pds-parts-options'         => 'phenix-parts-options',
    'pds-loading-options'       => 'phenix-loading-options',
    'pds-woocommerce'           => 'phenix-woocommerce',
    'pds-blocks-logic'          => 'phenix-blocks-logic',
    'pds-blocks-data'           => 'phenix-blocks-data',
    'pds-blocks-legacy'         => 'phenix-blocks-legacy',
);

//====> Hooks, AJAX Actions and Admin Pages up to 2.0.0 (the part after pds_ or pds-) <====//
const PHENIX_SCAN_HOOKS = array('abilities_public', 'three_utils_url', 'map_picker', 'page_title', 'breadcrumb_items', 'languages', 'import_unregistered_types', 'blocks_active');
const PHENIX_SCAN_AJAX  = array('import_posts', 'posts_remover', 'posts_exporter', 'update_cart', 'get_product');
const PHENIX_SCAN_PAGES = array('admin', 'data-collection', 'optimization', 'block-migration');

//====> Classes, Constants and JavaScript Globals <====//
const PHENIX_SCAN_NAMES   = array(
    'PDS_Optimizer' => 'Phenix_Optimizer', 'PDS_SVG_Sanitizer' => 'Phenix_SVG_Sanitizer', 'PDS_Spacing_Collector' => 'Phenix_Spacing_Collector', 'PDS_Updater' => 'Phenix_Updater',
    'PDS_BLOCKS_VERSION' => 'PHENIX_BLOCKS_VERSION', 'PDS_BLOCKS_URL' => 'PHENIX_BLOCKS_URL', 'PDS_BLOCKS_PATH' => 'PHENIX_BLOCKS_PATH', 'PDS_BLOCKS_FLAGS_URL' => 'PHENIX_BLOCKS_FLAGS_URL',
);
const PHENIX_SCAN_GLOBALS = array('PDS_WP_KEY' => 'PHENIX_WP_KEY', 'PdsAdmin' => 'PhenixAdmin', 'PdsFieldBuilder' => 'PhenixFieldBuilder');

//====> Functions that Take a Function Name, a Handle or an Option Name <====//
const PHENIX_SCAN_HOOKING   = array('add_action', 'add_filter', 'call_user_func', 'call_user_func_array', 'array_map', 'add_shortcode');
const PHENIX_SCAN_UNHOOKING = array('remove_action', 'remove_filter', 'has_action', 'has_filter');
const PHENIX_SCAN_ENQUEUING = '/^wp_(enqueue|register|dequeue|deregister|add_inline)_(style|script)$|^wp_(style|script)_is$|^wp_(localize|set)_script/';
const PHENIX_SCAN_OPTIONS   = '/^(get|update|add|delete)_option$/';

/**
 * The pds_ functions of 2.0.0 with their new names (inc/pds-legacy-functions.php)
 * @return array
*/
function phenix_scan_old_functions() {
    $code = (string) file_get_contents(dirname(__DIR__) . '/inc/pds-legacy-functions.php');
    if (!preg_match_all("/^if \(!function_exists\('(\w+)'\)\) \{ if \(function_exists\('(\w+)'\)/m", $code, $names)) {
        fwrite(STDERR, "The function list was not found in inc/pds-legacy-functions.php\n");
        exit(2);
    }
    return array_combine($names[1], $names[2]);
}

/**
 * The plugin's old option names, as old => new: phenix_option_renames() in inc/pds-options.php, which needs no WordPress
 * @return array
*/
function phenix_scan_option_names() {
    $code = (string) file_get_contents(dirname(__DIR__) . '/inc/pds-options.php');
    if (!preg_match("/function phenix_option_renames\(.*?foreach \(array\((.*?)\n            \) as.*?foreach \(array\((.*?)\n        \) as/s", $code, $lists)) {
        fwrite(STDERR, "phenix_option_renames() was not found in inc/pds-options.php\n");
        exit(2);
    }
    $options = array();
    foreach (array(1 => 'pds_', 2 => '') as $list => $prefix) {
        preg_match_all("/'(\w+)'/", $lists[$list], $names);
        foreach ($names[1] as $name) $options[$prefix . $name] = "phenix_{$name}";
    }
    return $options;
}

/**
 * The files of a folder with these extensions, without dependencies and version control
 * @return array paths
*/
function phenix_scan_files($folder, $extensions) {
    $skip  = array('node_modules', 'vendor', '.git', '.svn');
    $files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS),
        function ($file) use ($skip) { return !($file->isDir() && in_array($file->getFilename(), $skip, true)); }
    ));
    $found = array();
    foreach ($files as $file) {
        if ($file->isFile() && in_array(strtolower($file->getExtension()), $extensions, true)) $found[] = str_replace('\\', '/', $file->getPathname());
    }
    sort($found);
    return $found;
}

/**
 * The tokens of a PHP file without spaces and comments, each as array(id or null, text, line)
 * @return array
*/
function phenix_scan_tokens($file) {
    $tokens = array();
    $line   = 1;
    foreach (token_get_all((string) file_get_contents($file)) as $token) {
        if (is_array($token)) {
            $line = $token[2] + substr_count($token[1], "\n");
            if (in_array($token[0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), true)) continue;
            //===> \pagination() is the same global function <===//
            if ($token[0] === T_NAME_FULLY_QUALIFIED) $token = array(T_STRING, ltrim($token[1], '\\'), $token[2]);
            $tokens[] = $token;
        } else {
            $tokens[] = array(null, $token, $line);
        }
    }
    return $tokens;
}

/**
 * The quoted texts inside the call whose name is at $index, each as array(text, line, argument number)
 * @return array
*/
function phenix_scan_call_strings($tokens, $index) {
    $strings = array();
    $depth   = 0;
    $argument = 1;
    for ($i = $index + 1; isset($tokens[$i]); $i++) {
        list($id, $text, $line) = $tokens[$i];
        if ($id === null && ($text === '(' || $text === '[' || $text === '{')) $depth++;
        if ($id === null && ($text === ')' || $text === ']' || $text === '}') && --$depth === 0) break;
        if ($text === ',' && $depth === 1) $argument++;
        if ($id === T_CONSTANT_ENCAPSED_STRING) $strings[] = array(stripslashes(substr($text, 1, -1)), $line, $argument);
    }
    return $strings;
}

/**
 * The functions a list of files defines at the top level or behind function_exists(), as lower-case name => array(file, line, guarded)
 * @return array
*/
function phenix_scan_definitions($files, $plugin = array()) {
    $defined = array();
    foreach ($files as $file) {
        $tokens  = phenix_scan_tokens($file);
        $guards  = array();
        $skipped = phenix_scan_skipped($tokens, $plugin);
        $class   = 0;
        $depth   = 0;
        foreach ($tokens as $i => $token) {
            $text = $token[1];
            if ($token[0] === T_STRING && strtolower($text) === 'function_exists') {
                foreach (phenix_scan_call_strings($tokens, $i) as $string) $guards[strtolower($string[0])] = true;
            }
            if (in_array($token[0], array(T_CLASS, T_TRAIT, T_INTERFACE), true) && !$class && ($tokens[$i - 1][0] ?? null) !== T_DOUBLE_COLON) $class = -1;
            if ($text === '{' || in_array($token[0], array(T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES), true)) { $depth++; if ($class === -1) $class = $depth; }
            if ($text === '}' && $token[0] === null) { if ($class === $depth) $class = 0; $depth--; }
            //===> Methods and Closures Are Not Global Functions <===//
            if ($token[0] !== T_FUNCTION || $class) continue;
            $name = ($tokens[$i + 1][1] ?? '') === '&' ? $tokens[$i + 2] : ($tokens[$i + 1] ?? array(null, ''));
            foreach ($skipped as $part) { if ($i > $part[0] && $i < $part[1]) continue 2; }
            if ($name[0] === T_STRING) $defined[strtolower($name[1])] = array($file, $name[2], isset($guards[strtolower($name[1])]));
        }
    }
    return $defined;
}

/**
 * The parts of a file that never run with the plugin: the body of if (!function_exists('a function of the plugin'))
 * @return array of array(first token, last token)
*/
function phenix_scan_skipped($tokens, $plugin) {
    $skipped = array();
    foreach ($tokens as $i => $token) {
        if ($token[0] !== T_IF) continue;

        //===> The Condition: skipped when one of its && parts is !function_exists('...') of a plugin function <===//
        $depth = 0;
        $dead  = false;
        for ($end = $i + 1; isset($tokens[$end]); $end++) {
            $text = $tokens[$end][1];
            if ($text === '(') $depth++;
            if ($text === ')' && --$depth === 0) break;
            if ($tokens[$end][0] === T_BOOLEAN_OR || $tokens[$end][0] === T_LOGICAL_OR) { $dead = false; $depth = -1; break; }
            if ($depth !== 1 || $text !== '!' || strtolower($tokens[$end + 1][1] ?? '') !== 'function_exists') continue;
            $names = phenix_scan_call_strings($tokens, $end + 1);
            if ($names && isset($plugin[strtolower($names[0][0])])) $dead = true;
        }
        if (!$dead || $depth !== 0) continue;

        //===> The Body: { … } or : … endif, up to its else <===//
        $open  = $tokens[$end + 1][1] ?? '';
        $level = 0;
        $braces = 0;
        if ($open !== '{' && $open !== ':') continue;
        for ($last = $end + 1; isset($tokens[$last]); $last++) {
            $id = $tokens[$last][0];
            if ($open === '{') {
                if ($tokens[$last][1] === '{' || $id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) $level++;
                if ($id === null && $tokens[$last][1] === '}' && --$level === 0) break;
            } else {
                //===> An else inside { } belongs to an if in there <===//
                if ($tokens[$last][1] === '{' || $id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) $braces++;
                if ($id === null && $tokens[$last][1] === '}') $braces--;
                if ($id === T_ENDIF && $level-- === 0) break;
                if ($level === 0 && $braces === 0 && ($id === T_ELSE || $id === T_ELSEIF)) break;
                if ($id === T_IF && phenix_scan_is_colon_if($tokens, $last)) $level++;
            }
        }
        $skipped[] = array($end + 1, $last);
    }
    return $skipped;
}

/**
 * Whether the if at $index uses the if: … endif; form
 * @return bool
*/
function phenix_scan_is_colon_if($tokens, $index) {
    $depth = 0;
    for ($i = $index + 1; isset($tokens[$i]); $i++) {
        if ($tokens[$i][1] === '(') $depth++;
        if ($tokens[$i][1] === ')' && --$depth === 0) return ($tokens[$i + 1][1] ?? '') === ':';
    }
    return false;
}

/**
 * Scan one theme or plugin folder
 * @return array of array(level, file, line, old, new, note)
*/
function phenix_scan_folder($folder, $options, $plugin, $legacy = true) {
    $results   = array();
    $php_files = phenix_scan_files($folder, array('php'));
    $own       = phenix_scan_definitions($php_files, $plugin);
    $names     = array_change_key_case(PHENIX_SCAN_FUNCTIONS) + phenix_scan_old_functions() + array_fill_keys(PHENIX_SCAN_REMOVED, '');
    $add       = function ($level, $file, $line, $old, $new, $note = '') use (&$results, $folder) {
        $file = ltrim(substr($file, strlen(rtrim(str_replace('\\', '/', $folder), '/'))), '/');
        $results["{$file}:{$line}:{$old}:{$level}"] = array('level' => $level, 'file' => $file, 'line' => $line, 'old' => $old, 'new' => $new, 'note' => $note);
    };

    //===> A theme with its own handler for the update_cart action keeps it <===//
    $kept     = function ($level) use ($legacy) { return $legacy ? 'OLD' : $level; };
    $own_cart = false;
    foreach ($php_files as $file) {
        if (preg_match('/add_action\(\s*[\'"]wp_ajax_(nopriv_)?update_cart[\'"]/', (string) file_get_contents($file))) $own_cart = true;
    }

    //====> A Function the Plugin Defines Too: the plugin loads first, so the second definition is a fatal error <====//
    foreach ($own as $name => $function) {
        if (isset($plugin[$name]) && !$function[2]) $add('CRASH', $function[0], $function[1], $name, '', 'the plugin defines this function too: wrap it in function_exists() or rename it');
    }

    foreach ($php_files as $file) {
        $tokens  = phenix_scan_tokens($file);
        $skipped = phenix_scan_skipped($tokens, $plugin);

        //===> Names this File Checks before Use <===//
        $checked = array();
        foreach ($tokens as $i => $token) {
            if ($token[0] !== T_STRING || !in_array(strtolower($token[1]), array('function_exists', 'is_callable'), true)) continue;
            foreach (phenix_scan_call_strings($tokens, $i) as $string) $checked[strtolower($string[0])] = true;
        }

        foreach ($tokens as $i => $token) {
            foreach ($skipped as $part) { if ($i > $part[0] && $i < $part[1]) continue 2; }

            //====> Classes and Constants, also as text: defined('PDS_BLOCKS_VERSION') <====//
            $text = $token[0] === T_CONSTANT_ENCAPSED_STRING ? substr($token[1], 1, -1) : $token[1];
            if (in_array($token[0], array(T_STRING, T_CONSTANT_ENCAPSED_STRING), true) && isset(PHENIX_SCAN_NAMES[$text])) $add($kept($token[0] === T_STRING ? 'CRASH' : 'SILENT'), $file, $token[2], $text, PHENIX_SCAN_NAMES[$text]);

            if ($token[0] !== T_STRING || ($tokens[$i + 1][1] ?? '') !== '(') continue;
            //===> $object->pagination(), Class::pagination() and "function pagination(" are not calls of the old function <===//
            $before = $tokens[$i - 1][0] ?? null;
            if ($before === T_NEW || $before === T_FUNCTION || $before === T_OBJECT_OPERATOR || $before === T_NULLSAFE_OBJECT_OPERATOR || $before === T_DOUBLE_COLON) continue;
            $call = strtolower($token[1]);

            //====> Function Calls <====//
            if (isset($names[$call]) && !isset($own[$call])) {
                $has_new = $names[$call] !== '';
                if (isset($checked[$call])) $add($has_new ? $kept('SILENT') : 'SILENT', $file, $token[2], $token[1], $names[$call], $has_new && $legacy ? '' : 'behind function_exists(): it is skipped');
                else $add($has_new ? $kept('CRASH') : 'CRASH', $file, $token[2], $token[1], $names[$call]);
            }

            //====> Function Names Passed as Text <====//
            $hooking = in_array($call, PHENIX_SCAN_HOOKING, true);
            if ($hooking || in_array($call, PHENIX_SCAN_UNHOOKING, true)) {
                foreach (phenix_scan_call_strings($tokens, $i) as $string) {
                    $name = strtolower($string[0]);
                    //===> The first argument of a hook function is the hook <===//
                    if (isset($names[$name]) && !isset($own[$name]) && ($string[2] > 1 || strpos($call, 'c') === 0 || $call === 'array_map')) {
                        $add($hooking ? ($names[$name] !== '' ? $kept('CRASH') : 'CRASH') : 'SILENT', $file, $string[1], $string[0], $names[$name], $hooking ? 'called by name' : 'the hook is no longer removed or found');
                    }
                    //===> Hooks and AJAX Actions of 2.0.0 <===//
                    if ($string[2] === 1 && preg_match('/^(wp_ajax_(?:nopriv_)?|)pds_(\w+)$/', $string[0], $hook) && in_array($hook[2], $hook[1] ? PHENIX_SCAN_AJAX : PHENIX_SCAN_HOOKS, true) && !($hook[1] && $hooking)) {
                        $add($hooking ? $kept('SILENT') : 'SILENT', $file, $string[1], $string[0], "{$hook[1]}phenix_{$hook[2]}");
                    }
                    if (!$hooking && $string[2] === 1 && preg_match('/^wp_ajax_(nopriv_)?update_cart$/', $name)) $add('SILENT', $file, $string[1], $string[0], str_replace('update_cart', 'phenix_update_cart', $string[0]));
                    //===> Filters on an Old Option <===//
                    if ($string[2] === 1 && preg_match('/^(pre_option|option|default_option|pre_update_option|update_option|add_option)_(\w+)$/', $string[0], $hook) && isset($options[$hook[2]])) {
                        $add('SILENT', $file, $string[1], $string[0], $hook[1] . '_' . $options[$hook[2]]);
                    }
                }
            }

            //====> Options: the first argument <====//
            if (preg_match(PHENIX_SCAN_OPTIONS, $call)) {
                foreach (phenix_scan_call_strings($tokens, $i) as $string) {
                    if ($string[2] === 1 && isset($options[$string[0]])) {
                        $old_works = $legacy && $call !== 'delete_option';
                        $add($old_works ? 'OLD' : 'SILENT', $file, $string[1], $string[0], $options[$string[0]], $old_works ? '' : ($call === 'get_option' ? 'reads as empty' : 'the plugin no longer sees it'));
                    }
                }
            }

            //====> Style and Script Handles: the handle, or a dependency (WordPress then skips the whole file) <====//
            if (preg_match(PHENIX_SCAN_ENQUEUING, $call)) {
                $strings  = phenix_scan_call_strings($tokens, $i);
                //===> A theme that registers "fontawesome" with its own file keeps it <===//
                foreach ($strings as $string) {
                    if (!isset(PHENIX_SCAN_HANDLES[$string[0]])) continue;
                    $own_file = $string[2] === 1 && preg_match('/^wp_(enqueue|register)_/', $call) && ($tokens[$i + 3][1] ?? ')') === ',';
                    //===> inc/pds-legacy.php registers the old handles, so one can be loaded or listed as a dependency, not taken away <===//
                    $old_works = $legacy && $string[0] !== 'phenix-admin-pages-script' && !preg_match('/^wp_(dequeue|deregister|add_inline)_/', $call);
                    if (!$own_file) $add($old_works ? 'OLD' : 'SILENT', $file, $string[1], $string[0], PHENIX_SCAN_HANDLES[$string[0]], $string[2] > 1 && !$old_works ? 'a dependency: the file that needs it is not loaded' : '');
                }
            }
        }
    }

    //====> Scripts, and the scripts printed inside PHP files <====//
    foreach (array_merge($php_files, phenix_scan_files($folder, array('js', 'ts', 'jsx', 'tsx', 'mjs', 'html'))) as $file) {
        $lines    = (array) preg_split('/\r\n|\r|\n/', (string) file_get_contents($file));
        $endpoint = strpos(implode("\n", $lines), 'pds-blocks/v2/options') !== false;
        foreach ($lines as $number => $line) {
            //===> The action in an object, in append() or in an address (not WooCommerce's button, which has it as its name) <===//
            if (!$own_cart && preg_match('/\baction[\'"]?\s*[:=,]\s*(>\s*)?[\'"`]?update_cart\b/', $line)) $add($kept('SILENT'), $file, $number + 1, 'update_cart', 'phenix_update_cart', $legacy ? '' : 'the AJAX action answers 0');
            //===> AJAX Actions, JavaScript Globals and Links to the Admin Pages of 2.0.0 <===//
            if (preg_match('/\baction[\'"]?\s*[:=,]\s*(?:>\s*)?[\'"`]?pds_(' . implode('|', PHENIX_SCAN_AJAX) . ')\b/', $line, $found)) $add($kept('SILENT'), $file, $number + 1, "pds_{$found[1]}", "phenix_{$found[1]}", $legacy ? '' : 'the AJAX action answers 0');
            if (preg_match_all('/\b(' . implode('|', array_keys(PHENIX_SCAN_GLOBALS)) . ')\b/', $line, $found)) foreach (array_unique($found[1]) as $global) $add($kept('CRASH'), $file, $number + 1, $global, PHENIX_SCAN_GLOBALS[$global]);
            if (preg_match('/[?&]page=pds-(' . implode('|', PHENIX_SCAN_PAGES) . ')\b/', $line, $found)) $add($kept('SILENT'), $file, $number + 1, "page=pds-{$found[1]}", "page=phenix-{$found[1]}", $legacy ? '' : 'the page does not exist');
            //===> Old Keys of the Options Endpoint <===//
            if (!$endpoint || substr($file, -4) === '.php') continue;
            foreach ($options as $old => $new) {
                if (preg_match('/(\.|[\'"])' . $old . '\b/', $line)) $add('SILENT', $file, $number + 1, $old, $new, 'a key of /pds-blocks/v2/options (it answers with the new names only)');
            }
        }
    }

    return array_values($results);
}

//====> Arguments <====//
$phenix_scan_arguments = array_slice($argv, 1);
$phenix_scan_json      = in_array('--json', $phenix_scan_arguments, true);
$phenix_scan_legacy    = !in_array('--wporg', $phenix_scan_arguments, true);
$phenix_scan_folders   = array();
foreach (array_diff($phenix_scan_arguments, array('--json', '--wporg')) as $phenix_scan_argument) {
    if (!is_dir($phenix_scan_argument)) { fwrite(STDERR, "Not a folder: {$phenix_scan_argument}\n"); exit(2); }
    //===> A folder of themes: each folder with a style.css is its own theme <===//
    $phenix_scan_themes  = is_file("{$phenix_scan_argument}/style.css") ? array() : array_map('dirname', (array) glob(rtrim($phenix_scan_argument, '/\\') . '/*/style.css'));
    $phenix_scan_folders = array_merge($phenix_scan_folders, $phenix_scan_themes ?: array($phenix_scan_argument));
}
if (!$phenix_scan_folders) { fwrite(STDERR, "Usage: php scripts/scan-old-names.php <theme or plugin folder> [more folders] [--wporg] [--json]\n"); exit(2); }

//====> Scan and Report <====//
$phenix_scan_root    = dirname(__DIR__);
$phenix_scan_plugin  = phenix_scan_definitions(array_merge(phenix_scan_files("{$phenix_scan_root}/inc", array('php')), phenix_scan_files("{$phenix_scan_root}/admin", array('php')), phenix_scan_files("{$phenix_scan_root}/src/blocks", array('php')), array("{$phenix_scan_root}/pds-blocks.php")));
//===> The WordPress.org package has no inc/pds-legacy.php <===//
if (!$phenix_scan_legacy) $phenix_scan_plugin = array_filter($phenix_scan_plugin, function ($function) { return !str_starts_with(basename($function[0]), 'pds-legacy'); });
$phenix_scan_options = phenix_scan_option_names();
$phenix_scan_report  = array();
foreach ($phenix_scan_folders as $phenix_scan_folder) {
    $phenix_scan_self = realpath($phenix_scan_folder) === realpath($phenix_scan_root);
    $phenix_scan_report[$phenix_scan_folder] = phenix_scan_folder($phenix_scan_folder, $phenix_scan_options, $phenix_scan_self ? array() : $phenix_scan_plugin, $phenix_scan_legacy);
}

if ($phenix_scan_json) {
    echo json_encode($phenix_scan_report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
} else {
    foreach ($phenix_scan_report as $phenix_scan_folder => $phenix_scan_results) {
        $phenix_scan_levels = array_count_values(array_column($phenix_scan_results, 'level')) + array('CRASH' => 0, 'SILENT' => 0, 'OLD' => 0);
        echo "\n", basename($phenix_scan_folder), ': ', $phenix_scan_results ? "{$phenix_scan_levels['CRASH']} crash, {$phenix_scan_levels['SILENT']} silent, {$phenix_scan_levels['OLD']} old but working" : 'nothing to change', "\n";
        foreach ($phenix_scan_results as $phenix_scan_result) {
            echo '  ', str_pad($phenix_scan_result['level'], 7), "{$phenix_scan_result['file']}:{$phenix_scan_result['line']}  {$phenix_scan_result['old']}",
                $phenix_scan_result['new'] !== '' ? " -> {$phenix_scan_result['new']}" : ($phenix_scan_result['note'] === '' ? ' (removed, no new name)' : ''),
                $phenix_scan_result['note'] !== '' ? "  ({$phenix_scan_result['note']})" : '', "\n";
        }
    }
}
foreach ($phenix_scan_report as $phenix_scan_results) {
    if (array_diff(array_column($phenix_scan_results, 'level'), array('OLD'))) exit(1);
}
exit(0);
