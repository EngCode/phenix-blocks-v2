/**
 * PHP checks: the plugin's own functions inside WordPress, on sites made for them in memory (WordPress Playground, WP_DEBUG on).
 * No server and no browser: each site is a separate Playground run, and they run side by side.
 *
 *   npm run test:php [-- --old <folder of an older version of the plugin>] [--plugin <folder>] [--only <site>]
 *
 * new       a site that never ran Phenix Blocks: WordPress's own output stays as it is, from the first request
 * existing  a site that ran it and never saved the switches keeps them; its own choices stay
 * features  Posts Query URLs, custom fields, import and export, settings
 * updated   (with --old) a site with saved settings moves from the older version to this one
 * The PHP side is scripts/tests/php-checks.php. Exit code 1 when a check fails, or PHP logs anything.
 */
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { spawn } from 'node:child_process';

const args = process.argv.slice(2);
const option = name => args.includes(name) ? args[args.indexOf(name) + 1] : null;
const plugin = path.resolve(option('--plugin') || '.'), old = option('--old') && path.resolve(option('--old'));
const main = fs.existsSync(path.join(plugin, 'phenix-blocks.php')) ? 'pds-blocks/phenix-blocks.php' : 'pds-blocks/pds-blocks.php';
const results = fs.mkdtempSync(path.join(os.tmpdir(), 'pds-php-checks-'));

//===> Blueprint Steps <===//
const php = code => ({ step: 'runPHP', code: `<?php ${code}` });
const load = "require '/wordpress/wp-load.php';";
const activate = file => php(`${load} update_option('active_plugins', array('${file}'));`);
const check = (name, site) => php(`$check = '${name}'; $results = '/results/${site}.txt'; ${load} require '/checks/php-checks.php';`);
const store = options => php(`${load} foreach (json_decode('${JSON.stringify(options)}', true) as $name => $value) update_option($name, $value);`);

const sites = {
    new: [activate(main), check('new site, first request', 'new'), check('new site, next request', 'new')],
    existing: [store({ pds_defaults_version: '2.0.0', pds_types: [], pds_options_prefixed: '1' }), activate(main), check('existing site', 'existing')],
    choices: [store({ pds_defaults_version: '2.0.0', pds_types: [], pds_options_prefixed: '1', pds_remove_menu_ids: '', pds_image_sizes: ['', 'medium'] }), activate(main), check('existing site with choices', 'choices')],
    features: [activate(main), ...['posts query', 'custom fields', 'import and export', 'settings'].map(name => check(name, 'features'))],
    ...(old ? { updated: [activate('pds-old/pds-blocks.php'), check('old version, settings', 'updated'), check('old version, output', 'updated'), activate(main), check('updated version', 'updated')] } : {}),
};

//===> One Playground per Site <===//
const run = ([site, steps]) => new Promise(resolve => {
    const blueprint = path.join(results, `${site}.json`);
    fs.writeFileSync(path.join(results, `${site}.txt`), '');
    const consts = { WP_DEBUG: true, WP_DEBUG_DISPLAY: false, WP_DEBUG_LOG: `/results/${site}.log` };
    fs.writeFileSync(blueprint, JSON.stringify({ steps: [{ step: 'defineWpConfigConsts', consts }, ...steps] }));
    const mounts = [[plugin, '/wordpress/wp-content/plugins/pds-blocks'], [results, '/results'], [path.resolve('scripts/tests'), '/checks'], ...(old ? [[old, '/wordpress/wp-content/plugins/pds-old']] : [])];
    const quote = text => `"${text}"`;
    const child = spawn(['npx', '--yes', '@wp-playground/cli@3.1.67', 'run-blueprint', '--blueprint', quote(blueprint), ...mounts.flatMap(([host, inside]) => ['--mount-dir', quote(host), inside])].join(' '), { shell: true });
    let output = '';
    child.stdout.on('data', data => output += data);
    child.stderr.on('data', data => output += data);
    child.on('close', code => {
        const lines = fs.readFileSync(path.join(results, `${site}.txt`), 'utf8').trim();
        const log = path.join(results, `${site}.log`);
        const logged = fs.existsSync(log) ? fs.readFileSync(log, 'utf8').trim() : '';
        const done = steps.filter(step => step.code.includes('$check =') && !step.code.includes('old version')).every(step => lines.includes(step.code.match(/\$check = '([^']+)'/)[1]));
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
