/**
 * PHP checks: the plugin's own functions inside WordPress, on sites made for them in memory (WordPress Playground, WP_DEBUG on).
 * No server and no browser: each site is a separate Playground run, and they run side by side.
 *
 *   npm run test:php [-- --old <folder of an older version of the plugin>] [--woo <WooCommerce folder>] [--plugin <folder>] [--only <site>]
 *
 * new       a site that never ran Phenix Blocks: WordPress's own output stays as it is, from the first request
 * existing  a site that ran it and never saved the switches keeps them; its own choices stay
 * from-1.9.0  a site with option names without a prefix gets all its settings under the phenix_ names, once
 * features  Posts Query URLs, the query arguments of blocks, custom fields, import and export, what an import cleans, the texts of patterns, settings, CSS values and fonts, and every name starts with phenix_
 * old-names a theme made for 2.0.0 or older: its pds_ functions, options, hooks, AJAX actions and handles (GitHub package)
 * updated   (with --old) a site with saved settings moves from the older version to this one
 * woocommerce  (with --woo) cart, quick view and their old AJAX actions
 * The PHP side is scripts/tests/php-checks.php. Exit code 1 when a check fails, or PHP logs anything.
 */
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { spawn } from 'node:child_process';

const args = process.argv.slice(2);
const option = name => args.includes(name) ? args[args.indexOf(name) + 1] : null;
const plugin = path.resolve(option('--plugin') || '.'), old = option('--old') && path.resolve(option('--old')), woo = option('--woo') && path.resolve(option('--woo'));
const main = fs.existsSync(path.join(plugin, 'phenix-blocks.php')) ? 'pds-blocks/phenix-blocks.php' : 'pds-blocks/pds-blocks.php';
const results = fs.mkdtempSync(path.join(os.tmpdir(), 'pds-php-checks-'));

//===> Blueprint Steps <===//
const php = code => ({ step: 'runPHP', code: `<?php ${code}` });
const load = "require '/wordpress/wp-load.php';";
const activate = file => php(`${load} update_option('active_plugins', array('${file}'));`);
const check = (name, site) => php(`$check = '${name}'; $results = '/results/${site}.txt'; ${load} require '/checks/php-checks.php';`);
const store = options => php(`${load} foreach (json_decode('${JSON.stringify(options)}', true) as $name => $value) { delete_option($name); add_option($name, $value, '', true); }`);

//===> Code that Runs before the Plugin (a must-use plugin), and the Functions of a Theme Made for an Older Version <===//
const write = (file, code) => ({ step: 'writeFile', path: `/wordpress/wp-content/${file}`, data: `<?php ${code}` });
const mkdir = { step: 'mkdir', path: '/wordpress/wp-content/mu-plugins/px' };
const oldTheme = `
    add_filter('pds_page_title', function ($title) { return "old hook: {$title}"; });
    add_filter('pds_languages', function ($languages, $settings, $plugin) { return array(count(func_get_args())); }, 10, 3);
    add_action('pds_blocks_active', function () { $GLOBALS['px_active'] = true; });
    if (!function_exists('pds_pagination')) { function pds_pagination() { return 'theme'; } }
    $GLOBALS['px_read'] = array(get_option('pds_types'), get_option('excerpt_length'), PDS_BLOCKS_VERSION, class_exists('PDS_Optimizer'));
    add_action('wp_enqueue_scripts', function () { wp_enqueue_style('px-old', 'https://example.test/old.css', array('pds-icon-font', 'fontawesome'), '1'); });`;
const legacy = fs.existsSync(path.join(plugin, 'inc/pds-legacy.php'));

//===> The Stored Options of Older Sites: 2.0.0, and 1.9.0 with Names without a Prefix <===//
const site200 = { pds_defaults_version: '2.0.0', pds_types: [], pds_options_prefixed: '1' };
const site190 = { pds_types: [{ enable: true, name: 'px_book', label: 'Books', singular: 'book' }], pds_fonts: { primary: 'somar-sans' }, pds_loading: { type: 'image', text: 'Wait' }, menu_locations: [{ title: 'Old', name: 'px-old' }], excerpt_length: '22', head_cleaner: '', thumbnail_size_w: 0, thumbnail_size_h: 0, medium_size_w: 0, medium_size_h: 0, medium_large_size_w: 0, medium_large_size_h: 0, large_size_w: 0, large_size_h: 0 };

const sites = {
    new: [store({ excerpt_length: 'of another plugin' }), activate(main), check('new site, first request', 'new'), check('new site, next request', 'new')],
    existing: [store(site200), activate(main), check('existing site', 'existing')],
    choices: [store({ ...site200, pds_remove_menu_ids: '', pds_image_sizes: ['', 'medium'], phenix_excerpt_length: 44, pds_excerpt_length: 33 }), activate(main), check('existing site with choices', 'choices')],
    'from-1.9.0': [store(site190), activate(main), check('site from 1.9.0', 'from-1.9.0'), check('site from 1.9.0, next request', 'from-1.9.0')],
    features: [activate(main), ...['posts query', 'block arguments', 'custom fields', 'import and export', 'import cleaning', 'patterns', 'settings', 'css and fonts', 'names'].map(name => check(name, 'features'))],
    ...(legacy ? { 'old-names': [store({ ...site200, pds_types: site190.pds_types, pds_excerpt_length: 33 }), mkdir, write('mu-plugins/px-first.php', "function pds_px_to_rem($size, $base = 16) { return 'mine'; }"),
        activate(main), php(`${load} file_put_contents(get_stylesheet_directory() . '/functions.php', ${JSON.stringify(oldTheme).replace(/\$/g, '\\$')}, FILE_APPEND);`), check('old names', 'old-names')] } : {}),
    ...(old ? { updated: [activate('pds-old/pds-blocks.php'), check('old version, settings', 'updated'), check('old version, output', 'updated'), activate(main), check('updated version', 'updated')] } : {}),
    ...(woo ? { woocommerce: [php(`${load} update_option('active_plugins', array('woocommerce/woocommerce.php', '${main}')); update_option('phenix_woo_status', 'on'); update_option('phenix_types', array());`), php(`${load} WC_Install::install();`), php("file_put_contents('/results/woocommerce.log', '');"), check('woocommerce', 'woocommerce')] } : {}),
};

//===> One Playground per Site <===//
const run = ([site, steps]) => new Promise(resolve => {
    const blueprint = path.join(results, `${site}.json`);
    fs.writeFileSync(path.join(results, `${site}.txt`), '');
    const consts = { WP_DEBUG: true, WP_DEBUG_DISPLAY: false, WP_DEBUG_LOG: `/results/${site}.log` };
    fs.writeFileSync(blueprint, JSON.stringify({ steps: [{ step: 'defineWpConfigConsts', consts }, ...steps] }));
    const mounts = [[plugin, '/wordpress/wp-content/plugins/pds-blocks'], [results, '/results'], [path.resolve('scripts/tests'), '/checks'], ...(old && site === 'updated' ? [[old, '/wordpress/wp-content/plugins/pds-old']] : []), ...(woo && site === 'woocommerce' ? [[woo, '/wordpress/wp-content/plugins/woocommerce']] : [])];
    const quote = text => `"${text}"`;
    const child = spawn(['npx', '--yes', '@wp-playground/cli@3.1.67', 'run-blueprint', '--blueprint', quote(blueprint), ...mounts.flatMap(([host, inside]) => ['--mount-dir', quote(host), inside])].join(' '), { shell: true });
    let output = '';
    child.stdout.on('data', data => output += data);
    child.stderr.on('data', data => output += data);
    child.on('close', code => {
        const lines = fs.readFileSync(path.join(results, `${site}.txt`), 'utf8').trim();
        const log = path.join(results, `${site}.log`);
        const logged = fs.existsSync(log) ? fs.readFileSync(log, 'utf8').trim() : '';
        const done = steps.filter(step => step.code?.includes('$check =') && !step.code.includes('old version')).every(step => lines.includes(step.code.match(/\$check = '([^']+)'/)[1]));
        resolve([lines, logged && `FAIL  ${site}: PHP logged ${logged.slice(0, 1500)}`, (code || !done) && `FAIL  ${site}: Playground stopped (${code}) ${output.slice(-1500)}`].filter(Boolean).join('\n'));
    });
});

const only = option('--only');
const reports = (await Promise.all(Object.entries(sites).filter(([site]) => !only || only === site).map(run))).join('\n').trim();
fs.rmSync(results, { recursive: true, force: true });
console.log(reports);
const failures = reports.split('\n').filter(line => line.startsWith('FAIL')).length;
console.log(`\n${reports.split('\n').filter(line => line.startsWith('ok')).length} passed, ${failures} failed`);
process.exit(failures ? 1 : 0);
