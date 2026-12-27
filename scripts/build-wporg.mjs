/**
 * Builds the WordPress.org package: dist/phenix-blocks-<version>-wporg.zip with a phenix-blocks/ root folder.
 * Its folder, main file, text domain, plugin name and author differ from the GitHub build on purpose. WordPress.org
 * matches an installed plugin by its folder, or by its Plugin Name (whatever the author is, when only one published
 * plugin has that name), and releases before 1.5.9 have no "Update URI" header: with the pds-blocks folder or a name
 * an old release had ("Phenix Blocks" up to 1.1.1), WordPress would replace those sites with this package.
 * Everything saved or called by other code keeps its name (blocks, options, REST routes, patterns, script handles).
 * Takes the committed files (git ls-files, with their working-tree content), leaves out the dev files the
 * GitHub release also leaves out, plus the GitHub updater, the "Update URI" header and source maps
 * (WordPress.org updates the plugin itself and does not allow a plugin updater of its own), and the
 * PHENIX_BLOCKS_FLAGS_URL line, so the WordPress.org package loads no flag images from jsDelivr.
 * Also left out: the Custom Code block (WordPress.org does not allow saving arbitrary code), the old names in
 * inc/pds-legacy.php and inc/pds-legacy-functions.php, the import of posts of unregistered types, the bundled translations (translate.wordpress.org delivers them), the sample post template
 * of the default options, and Google Fonts as a default (off until chosen).
 * Usage: npm run dist:wporg
 */
import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import AdmZip from 'adm-zip';

//===> Names of the WordPress.org package: never the GitHub ones (see above) <===//
const slug = 'phenix-blocks';
const pluginName = 'Phenix Blocks: Design System';
const author = 'Abdullah Ramadan';

//===> Dev-only paths (same list as the release workflow) + the updater <===//
const excluded = [
    '.github/', '.gitignore', '.gitattributes', '.npmrc', '.vscode/', '.distignore', 'dev.code-workspace',
    'docs/', 'scripts/', 'skills/', 'wiki/', 'tests/', 'info-private/', 'node_modules/',
    'package.json', 'wrangler.jsonc', 'package-lock.json', 'webpack.config.js', 'typescript.webpack.js', 'typescript.webpack.ext.js',
    'AGENTS.md', 'README.md', 'src/scripts/', 'src/sass/', 'src/animations/',
    'inc/pds-updater.php', 'inc/pds-legacy.php', 'inc/pds-legacy-functions.php', 'languages/',
    'src/blocks/custom-code/', 'assets/js/blocks/custom-code/',
];

//===> Version from the plugin header, and readme.txt must agree <===//
const header = fs.readFileSync('pds-blocks.php', 'utf8');
const version = header.match(/^\s*\*?\s*Version:\s*(\S+)/m)?.[1];
const stable = fs.readFileSync('readme.txt', 'utf8').match(/^Stable tag:\s*(\S+)/m)?.[1];
if (!version) { console.error('No Version in the pds-blocks.php header'); process.exit(1); }
if (stable !== version) { console.error(`readme.txt Stable tag is ${stable}, the plugin header says ${version}`); process.exit(1); }

//===> Committed files that ship <===//
const files = execFileSync('git', ['ls-files', '-z'], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 })
    .split('\0')
    .filter(file => file && fs.existsSync(file))
    .filter(file => !excluded.some(item => item.endsWith('/') ? file.startsWith(item) : file === item))
    .filter(file => !file.endsWith('.map'));

//===> Remove a Part of a File; stop when it is not there, so a renamed line never ships by accident <===//
const strip = (text, pattern, what) => {
    if (!pattern.test(text)) { console.error(`${what} was not found: update scripts/build-wporg.mjs`); process.exit(1); }
    return text.replace(pattern, '');
};

//===> Replace a Part of a File; stop when it is not there <===//
const swap = (text, pattern, replacement, what) => {
    if (!pattern.test(text)) { console.error(`${what} was not found: update scripts/build-wporg.mjs`); process.exit(1); }
    return text.replace(pattern, replacement);
};

//===> Text domain: only the last argument of a call and the block "textdomain" <===//
const textDomain = text => text
    .replace(/(,\s*)(['"])pds-blocks\2(\s*\))/g, `$1$2${slug}$2$3`)
    .replace(/((['"])textdomain\2\s*(?::|=>)\s*)(['"])pds-blocks\3/g, `$1$3${slug}$3`);

//===> Stay off while the GitHub copy is active: both have the same functions and blocks, and loading both is a fatal error <===//
const standDown = `//===> The GitHub copy of Phenix Blocks (pds-blocks.php) is active: this copy stays off <===//
if (defined('PHENIX_BLOCKS_PATH') || defined('PDS_BLOCKS_PATH') || array_filter(
	array_merge((array) get_option('active_plugins', array()), is_multisite() ? array_keys((array) get_site_option('active_sitewide_plugins', array())) : array()),
	function ($file) { return basename($file) === 'pds-blocks.php' && file_exists(WP_PLUGIN_DIR . '/' . $file); }
)) {
	add_action('pre_current_active_plugins', function () {
		echo '<div class="notice notice-warning"><p>' . esc_html__('Phenix Blocks from WordPress.org is off, because the GitHub version of Phenix Blocks is active on this site. Keep one of the two and deactivate the other.', '${slug}') . '</p></div>';
	});
	return;
}

`;

//===> Files that Change for WordPress.org <===//
const changes = {
    'pds-blocks.php': text => {
        text = strip(text, /^[ \t]*\*?[ \t]*Update URI:.*\r?\n/m, 'The Update URI header');
        text = strip(text, /^[ \t]*\*?[ \t]*Domain Path:.*\r?\n/m, 'The Domain Path header');
        text = strip(text, /^\/\/===> Import: .*\r?\nadd_filter\('phenix_import_unregistered_types'.*\r?\n/m, 'The import filter line');
        text = strip(text, /^if \(!defined\('PHENIX_BLOCKS_FLAGS_URL'\)\).*\r?\n/m, 'The flags URL line');
        text = swap(text, /^([ \t]*\*?[ \t]*Plugin Name:[ \t]*).*$/m, `$1${pluginName}`, 'The Plugin Name header');
        text = swap(text, /^([ \t]*\*?[ \t]*Author:[ \t]*).*$/m, `$1${author}`, 'The Author header');
        text = swap(text, /^([ \t]*\*?[ \t]*Text Domain:[ \t]*)pds-blocks/m, `$1${slug}`, 'The Text Domain header');
        text = swap(text, /^(?=\/\/====> Define Constants <====\/\/)/m, () => standDown, 'The constants heading');
        //===> PHP declares a top-level function before the check above runs, so it must be conditional <===//
        text = swap(text, /^function phenix_blocks_activate\(\) \{[\s\S]*?^\}/m, code => `if (!function_exists('phenix_blocks_activate')) {\n${code}\n}`, 'phenix_blocks_activate()');
        return text.replace(/\r?\n/g, text.includes('\r\n') ? '\r\n' : '\n');
    },
    'readme.txt': text => swap(text, /^=== .* ===/, `=== ${pluginName} ===`, 'The readme title'),
    //===> Custom fonts are font files only: no stylesheet from a saved address <===//
    'inc/pds-assets.php': text => {
        text = strip(text, /^[ \t]*\/\/===> GitHub package only: the URL of a stylesheet.*\r?\n[ \t]*if \(!\$url\) \$url = \$address;\r?\n/m, 'The stylesheet address of a custom font');
        return strip(text, /^[ \t]*\} else if \(\$format === 'css'\) \{\r?\n.*\r?\n/m, 'The stylesheet of a custom font');
    },
    'admin/panels/fonts-settings.php': text => {
        text = strip(text, /^.*"The address of a CSS file with @font-face rules works too.*\r?\n/m, 'The help text about stylesheets');
        return swap(text, /placeholder="https:\/\/example\.com\/fonts\/tajawal\.woff2"/, '$& pattern="https?://.+\\.(woff2|woff|ttf|otf)(\\?.*)?"', 'The font address field');
    },
    'src/blocks/blocks.php': text => strip(text, /^[ \t]*'custom-code'\s*=>.*\r?\n/m, 'The Custom Code block entry'),
    'assets/js/blocks/blocks-manifest.php': text => strip(text, /^\t'custom-code' => array\([\s\S]*?^\t\),?\r?\n/m, 'The Custom Code block metadata'),
    'assets/json/block-schemas.json': text => {
        const schemas = JSON.parse(text);
        if (!schemas.blocks?.['phenix/custom-code']) { console.error('The Custom Code schema was not found: update scripts/build-wporg.mjs'); process.exit(1); }
        delete schemas.blocks['phenix/custom-code'];
        return JSON.stringify(schemas, null, 2) + '\n';
    },
    'assets/json/pds-defaults-existing.json': text => {
        const existing = JSON.parse(text);
        existing.phenix_block_patterns = [];
        for (const type of existing.phenix_types) delete type.template;
        return JSON.stringify(existing);
    },
    'assets/json/pds-defaults.json': text => {
        const defaults = JSON.parse(text);
        //===> No request to Google before the site owner chooses a Google font <===//
        defaults.phenix_gfonts = '';
        Object.assign(defaults.phenix_fonts, { style: 'somar-sans', style_rtl: 'somar-sans' });
        return JSON.stringify(defaults);
    },
};

//===> Check a Finished File: the package's own text domain in every call, no name with the old prefix, no stylesheet from a setting <===//
const problems = [];
let calls = 0;
const gettext = /\b(?:__|_e|_x|_ex|_n|_nx|_n_noop|_nx_noop|esc_html__|esc_html_e|esc_html_x|esc_attr__|esc_attr_e|esc_attr_x|translate|load_plugin_textdomain|wp_set_script_translations)\)?\s*\(/;
const inspect = (file, text) => {
    const add = (what, index) => problems.push(`${file}:${text.slice(0, index).split('\n').length} ${what}`);
    //===> "pds-blocks" as the last argument or as a "textdomain" <===//
    for (const found of text.matchAll(file.endsWith('.php') ? /,\s*(['"])pds-blocks\1\s*[,)]/g : /,\s*(['"])pds-blocks\1\s*\)/g)) if (gettext.test(text.slice(Math.max(0, found.index - 1000), found.index).split(';').pop())) add('text domain pds-blocks', found.index);
    for (const found of text.matchAll(/textdomain['"]?\s*(?::|=>)\s*(['"])(?!phenix-blocks\1)[^'"]*\1/g)) add('block text domain', found.index);
    calls += [...text.matchAll(/,\s*(['"])phenix-blocks\1\s*\)/g)].length;
    if (!file.endsWith('.php')) return;
    //===> A gettext call in PHP whose text domain is missing or another one <===//
    for (const found of text.matchAll(/(?<![\w>:$])(?:__|_e|_x|_ex|_n|_nx|esc_html__|esc_html_e|esc_html_x|esc_attr__|esc_attr_e|esc_attr_x)\(/g)) {
        let depth = 0, quote = '', end = found.index + found[0].length - 1;
        for (; end < text.length; end++) {
            const char = text[end];
            if (quote) { if (char === '\\') end++; else if (char === quote) quote = ''; continue; }
            if (char === '"' || char === "'") quote = char;
            else if (char === '(') depth++;
            else if (char === ')' && --depth === 0) break;
        }
        if (!/,\s*(['"])phenix-blocks\1\s*$/.test(text.slice(found.index, end))) add('gettext call without the text domain', found.index);
    }
    for (const found of text.matchAll(/\b(?:function\s+&?|class\s+|define\(\s*['"]|add_option\(\s*['"]|update_option\(\s*['"]|register_setting\([^)]*['"]|wp_ajax_(?:nopriv_)?|(?:do_action|apply_filters)\(\s*['"])pds_\w*/gi)) add('a name with the old prefix', found.index);
};

//===> Zip them under the slug, with the main file named after it <===//
const zip = new AdmZip();
for (const file of files) {
    let content = fs.readFileSync(file);
    if (changes[file]) content = Buffer.from(changes[file](content.toString('utf8')));
    if (/\.(php|js|json)$/.test(file)) content = Buffer.from(textDomain(content.toString('utf8')));
    if (/\.(php|js|json)$/.test(file)) inspect(file === 'pds-blocks.php' ? `${slug}.php` : file, content.toString('utf8'));
    zip.addFile(`${slug}/${file === 'pds-blocks.php' ? `${slug}.php` : file}`, content);
}

//===> The header, the folder and the main file agree with the text domain <===//
const main = zip.getEntry(`${slug}/${slug}.php`)?.getData().toString('utf8') || '';
if (!new RegExp(`^[ \\t]*\\*?[ \\t]*Text Domain:[ \\t]*${slug}[ \\t]*\\r?$`, 'm').test(main)) problems.push(`${slug}.php: the Text Domain header is not ${slug}`);
if (problems.length) { console.error(`The package has ${problems.length} problem(s):\n  ${problems.slice(0, 30).join('\n  ')}`); process.exit(1); }

const output = path.join('dist', `${slug}-${version}-wporg.zip`);
fs.mkdirSync('dist', { recursive: true });
zip.writeZip(output);
console.log(`${output}: ${files.length} files, ${(fs.statSync(output).size / 1048576).toFixed(1)} MB; text domain ${slug} in all ${calls} calls`);
