<?php
/**
 * Finds the old Phenix Blocks names a theme or plugin still uses: functions, options, the cart action and style handles.
 * It only reads files, and needs no WordPress.
 *
 * Usage: php scripts/scan-old-names.php <theme or plugin folder> [more folders] [--wporg] [--json]
 * --wporg reports what happens with the WordPress.org package, which has no inc/pds-legacy.php.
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
const PDS_SCAN_FUNCTIONS = array(
    'pagination'             => 'pds_pagination',
    'get_post_views'         => 'pds_get_post_views',
    'get_pds_options_list'   => 'pds_get_options_list',
    'create_pds_options'     => 'pds_create_options',
    'get_product_price_data' => 'pds_get_product_price_data',
    'woo_scripts_optimize'   => 'pds_woo_scripts_optimize',
    'PxToREM'                => 'pds_px_to_rem',
    'isObjectVal'            => 'pds_is_object_val',
    'isBooleanVal'           => 'pds_is_boolean_val',
    'isNormalValue'          => 'pds_is_normal_value',
    'colsRender'             => 'pds_cols_render',
    'px_query_render'        => 'pds_query_render',
    'px_query_render_legacy' => 'pds_query_render_legacy',
    'px_navigation_render'   => 'pds_navigation_render',
    'px_head_render'         => 'pds_page_head_render',
    'px_theme_part_render'   => 'pds_theme_part_render',
    'px_logical_block_render'=> 'pds_logical_block_render',
    'px_users_query_render'  => 'pds_users_query_render',
    'px_custom_code_render'  => 'pds_custom_code_render',
    'phenix_core'            => 'pds_core',
    'phenix_assets'          => 'pds_assets',
    'phenix_blocks'          => 'pds_blocks',
);

//====> Functions Removed Earlier (up to 1.9.1), without a new name: only a theme last used with an older version calls them.
//     get_field() and the_field() are left out: themes mean the functions of Advanced Custom Fields <====//
const PDS_SCAN_REMOVED = array(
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
const PDS_SCAN_HANDLES = array(
    'fontawesome'               => 'pds-icon-font',
    'phenix-admin-pages-script' => 'pds-admin-pages',
    'phenix-data-collection'    => 'pds-data-collection',
);

//====> Functions that Take a Function Name, a Handle or an Option Name <====//
const PDS_SCAN_HOOKING   = array('add_action', 'add_filter', 'call_user_func', 'call_user_func_array', 'array_map', 'add_shortcode');
const PDS_SCAN_UNHOOKING = array('remove_action', 'remove_filter', 'has_action', 'has_filter');
const PDS_SCAN_ENQUEUING = '/^wp_(enqueue|register|dequeue|deregister|add_inline)_(style|script)$|^wp_(style|script)_is$|^wp_(localize|set)_script/';
const PDS_SCAN_OPTIONS   = '/^(get|update|add|delete)_option$/';

/**
 * The plugin's old option names, as old => new (pds_option_renames() in inc/pds-options.php)
 * @return array
*/
function pds_scan_option_names() {
    $code = (string) file_get_contents(dirname(__DIR__) . '/inc/pds-options.php');
    if (!preg_match('/function pds_option_renames\(\) \{(.*?)\n    \}/s', $code, $body) || !preg_match_all("/'(\w+)'\s*=>\s*'(pds_\w+)'/", $body[1], $names)) {
        fwrite(STDERR, "pds_option_renames() was not found in inc/pds-options.php\n");
        exit(2);
    }
    return array_combine($names[1], $names[2]);
}

/**
 * The files of a folder with these extensions, without dependencies and version control
 * @return array paths
*/
function pds_scan_files($folder, $extensions) {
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
function pds_scan_tokens($file) {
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
function pds_scan_call_strings($tokens, $index) {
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
function pds_scan_definitions($files, $plugin = array()) {
    $defined = array();
    foreach ($files as $file) {
        $tokens  = pds_scan_tokens($file);
        $guards  = array();
        $skipped = pds_scan_skipped($tokens, $plugin);
        $class   = 0;
        $depth   = 0;
        foreach ($tokens as $i => $token) {
            $text = $token[1];
            if ($token[0] === T_STRING && strtolower($text) === 'function_exists') {
                foreach (pds_scan_call_strings($tokens, $i) as $string) $guards[strtolower($string[0])] = true;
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
function pds_scan_skipped($tokens, $plugin) {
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
            $names = pds_scan_call_strings($tokens, $end + 1);
            if ($names && isset($plugin[strtolower($names[0][0])])) $dead = true;
        }
        if (!$dead || $depth !== 0) continue;

        //===> The Body: { … } or : … endif, up to its else <===//
        $open  = $tokens[$end + 1][1] ?? '';
        $level = 0;
        if ($open !== '{' && $open !== ':') continue;
        for ($last = $end + 1; isset($tokens[$last]); $last++) {
            $id = $tokens[$last][0];
            if ($open === '{') {
                if ($tokens[$last][1] === '{' || $id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) $level++;
                if ($id === null && $tokens[$last][1] === '}' && --$level === 0) break;
            } else {
                if ($id === T_ENDIF && $level-- === 0) break;
                if ($level === 0 && ($id === T_ELSE || $id === T_ELSEIF)) break;
                if ($id === T_IF && pds_scan_is_colon_if($tokens, $last)) $level++;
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
function pds_scan_is_colon_if($tokens, $index) {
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
function pds_scan_folder($folder, $options, $plugin, $legacy = true) {
    $results   = array();
    $php_files = pds_scan_files($folder, array('php'));
    $own       = pds_scan_definitions($php_files, $plugin);
    $names     = array_change_key_case(PDS_SCAN_FUNCTIONS) + array_fill_keys(PDS_SCAN_REMOVED, '');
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
        $tokens  = pds_scan_tokens($file);
        $skipped = pds_scan_skipped($tokens, $plugin);

        //===> Names this File Checks before Use <===//
        $checked = array();
        foreach ($tokens as $i => $token) {
            if ($token[0] !== T_STRING || !in_array(strtolower($token[1]), array('function_exists', 'is_callable'), true)) continue;
            foreach (pds_scan_call_strings($tokens, $i) as $string) $checked[strtolower($string[0])] = true;
        }

        foreach ($tokens as $i => $token) {
            if ($token[0] !== T_STRING || ($tokens[$i + 1][1] ?? '') !== '(') continue;
            foreach ($skipped as $part) { if ($i > $part[0] && $i < $part[1]) continue 2; }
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
            $hooking = in_array($call, PDS_SCAN_HOOKING, true);
            if ($hooking || in_array($call, PDS_SCAN_UNHOOKING, true)) {
                foreach (pds_scan_call_strings($tokens, $i) as $string) {
                    $name = strtolower($string[0]);
                    //===> The first argument of a hook function is the hook <===//
                    if (isset($names[$name]) && !isset($own[$name]) && ($string[2] > 1 || strpos($call, 'c') === 0 || $call === 'array_map')) {
                        $add($hooking ? ($names[$name] !== '' ? $kept('CRASH') : 'CRASH') : 'SILENT', $file, $string[1], $string[0], $names[$name], $hooking ? 'called by name' : 'the hook is no longer removed or found');
                    }
                    if (!$hooking && $string[2] === 1 && preg_match('/^wp_ajax_(nopriv_)?update_cart$/', $name)) $add('SILENT', $file, $string[1], $string[0], str_replace('update_cart', 'pds_update_cart', $string[0]));
                    //===> Filters on an Old Option <===//
                    if ($string[2] === 1 && preg_match('/^(pre_option|option|default_option|pre_update_option|update_option|add_option)_(\w+)$/', $string[0], $hook) && isset($options[$hook[2]])) {
                        $add('SILENT', $file, $string[1], $string[0], $hook[1] . '_' . $options[$hook[2]]);
                    }
                }
            }

            //====> Options: the first argument <====//
            if (preg_match(PDS_SCAN_OPTIONS, $call)) {
                foreach (pds_scan_call_strings($tokens, $i) as $string) {
                    if ($string[2] === 1 && isset($options[$string[0]])) {
                        $old_works = $legacy && $call !== 'delete_option';
                        $add($old_works ? 'OLD' : 'SILENT', $file, $string[1], $string[0], $options[$string[0]], $old_works ? '' : ($call === 'get_option' ? 'reads as empty' : 'the plugin no longer sees it'));
                    }
                }
            }

            //====> Style and Script Handles: the handle, or a dependency (WordPress then skips the whole file) <====//
            if (preg_match(PDS_SCAN_ENQUEUING, $call)) {
                $strings  = pds_scan_call_strings($tokens, $i);
                //===> A theme that registers "fontawesome" with its own file keeps it <===//
                foreach ($strings as $string) {
                    if (!isset(PDS_SCAN_HANDLES[$string[0]])) continue;
                    $own_file = $string[2] === 1 && preg_match('/^wp_(enqueue|register)_/', $call) && ($tokens[$i + 3][1] ?? ')') === ',';
                    //===> inc/pds-legacy.php registers "fontawesome", so it can be loaded or listed as a dependency, not taken away <===//
                    $old_works = $legacy && $string[0] === 'fontawesome' && !preg_match('/^wp_(dequeue|deregister|add_inline)_/', $call);
                    if (!$own_file) $add($old_works ? 'OLD' : 'SILENT', $file, $string[1], $string[0], PDS_SCAN_HANDLES[$string[0]], $string[2] > 1 && !$old_works ? 'a dependency: the file that needs it is not loaded' : '');
                }
            }
        }
    }

    //====> Scripts, and the scripts printed inside PHP files <====//
    foreach (array_merge($php_files, pds_scan_files($folder, array('js', 'ts', 'jsx', 'tsx', 'mjs', 'html'))) as $file) {
        $lines    = (array) preg_split('/\r\n|\r|\n/', (string) file_get_contents($file));
        $endpoint = strpos(implode("\n", $lines), 'pds-blocks/v2/options') !== false;
        foreach ($lines as $number => $line) {
            //===> The action in an object, in append() or in an address (not WooCommerce's button, which has it as its name) <===//
            if (!$own_cart && preg_match('/\baction[\'"]?\s*[:=,]\s*(>\s*)?[\'"`]?update_cart\b/', $line)) $add($kept('SILENT'), $file, $number + 1, 'update_cart', 'pds_update_cart', $legacy ? '' : 'the AJAX action answers 0');
            //===> Old Keys of the Options Endpoint <===//
            if (!$endpoint || substr($file, -4) === '.php') continue;
            foreach ($options as $old => $new) {
                if (preg_match('/(\.|[\'"])' . $old . '\b/', $line)) $add('SILENT', $file, $number + 1, $old, $new, 'a key of /pds-blocks/v2/options (new names only since 1.9.1)');
            }
        }
    }

    return array_values($results);
}

//====> Arguments <====//
$pds_scan_arguments = array_slice($argv, 1);
$pds_scan_json      = in_array('--json', $pds_scan_arguments, true);
$pds_scan_legacy    = !in_array('--wporg', $pds_scan_arguments, true);
$pds_scan_folders   = array();
foreach (array_diff($pds_scan_arguments, array('--json', '--wporg')) as $pds_scan_argument) {
    if (!is_dir($pds_scan_argument)) { fwrite(STDERR, "Not a folder: {$pds_scan_argument}\n"); exit(2); }
    //===> A folder of themes: each folder with a style.css is its own theme <===//
    $pds_scan_themes  = is_file("{$pds_scan_argument}/style.css") ? array() : array_map('dirname', (array) glob(rtrim($pds_scan_argument, '/\\') . '/*/style.css'));
    $pds_scan_folders = array_merge($pds_scan_folders, $pds_scan_themes ?: array($pds_scan_argument));
}
if (!$pds_scan_folders) { fwrite(STDERR, "Usage: php scripts/scan-old-names.php <theme or plugin folder> [more folders] [--wporg] [--json]\n"); exit(2); }

//====> Scan and Report <====//
$pds_scan_root    = dirname(__DIR__);
$pds_scan_plugin  = pds_scan_definitions(array_merge(pds_scan_files("{$pds_scan_root}/inc", array('php')), pds_scan_files("{$pds_scan_root}/admin", array('php')), pds_scan_files("{$pds_scan_root}/src/blocks", array('php')), array("{$pds_scan_root}/pds-blocks.php")));
//===> The WordPress.org package has no inc/pds-legacy.php <===//
if (!$pds_scan_legacy) $pds_scan_plugin = array_filter($pds_scan_plugin, function ($function) { return basename($function[0]) !== 'pds-legacy.php'; });
$pds_scan_options = pds_scan_option_names();
$pds_scan_report  = array();
foreach ($pds_scan_folders as $pds_scan_folder) {
    $pds_scan_self = realpath($pds_scan_folder) === realpath($pds_scan_root);
    $pds_scan_report[$pds_scan_folder] = pds_scan_folder($pds_scan_folder, $pds_scan_options, $pds_scan_self ? array() : $pds_scan_plugin, $pds_scan_legacy);
}

if ($pds_scan_json) {
    echo json_encode($pds_scan_report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
} else {
    foreach ($pds_scan_report as $pds_scan_folder => $pds_scan_results) {
        $pds_scan_levels = array_count_values(array_column($pds_scan_results, 'level')) + array('CRASH' => 0, 'SILENT' => 0, 'OLD' => 0);
        echo "\n", basename($pds_scan_folder), ': ', $pds_scan_results ? "{$pds_scan_levels['CRASH']} crash, {$pds_scan_levels['SILENT']} silent, {$pds_scan_levels['OLD']} old but working" : 'nothing to change', "\n";
        foreach ($pds_scan_results as $pds_scan_result) {
            echo '  ', str_pad($pds_scan_result['level'], 7), "{$pds_scan_result['file']}:{$pds_scan_result['line']}  {$pds_scan_result['old']}",
                $pds_scan_result['new'] !== '' ? " -> {$pds_scan_result['new']}" : ($pds_scan_result['note'] === '' ? ' (removed, no new name)' : ''),
                $pds_scan_result['note'] !== '' ? "  ({$pds_scan_result['note']})" : '', "\n";
        }
    }
}
foreach ($pds_scan_report as $pds_scan_results) {
    if (array_diff(array_column($pds_scan_results, 'level'), array('OLD'))) exit(1);
}
exit(0);
