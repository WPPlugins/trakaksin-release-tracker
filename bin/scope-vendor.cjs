#!/usr/bin/env node
/* Builds assets/vendor/datatables/scoped.css and scoped.min.css from the bundled
 * upstream DataTables CSS. The upstream files are not changed.
 * Setup: npm install --prefix /tmp/trakaksin-tools postcss postcss-prefix-selector cssnano
 * Run:   NODE_PATH=/tmp/trakaksin-tools/node_modules node bin/scope-vendor.cjs
 */
const fs = require('node:fs');
const path = require('node:path');
const postcss = require('postcss');
const prefix = require('postcss-prefix-selector');
const cssnano = require('cssnano');
const root = path.resolve(__dirname, '../assets/vendor/datatables');
const inputs = ['datatables.net-dt/css/dataTables.dataTables.css', 'datatables.net-responsive-dt/css/responsive.dataTables.css'];
(async function () {
    const css = inputs.map(file => fs.readFileSync(path.join(root, file), 'utf8')).join('\n');
    const scoped = await postcss([prefix({
        prefix: '.trakaksin-portfolio',
        transform: function (prefix, selector) {
            if (selector === ':root') return prefix;
            if (/^(html|:root)/.test(selector)) return selector.replace(/^(html|:root)(\.dark)?/, function (_, root, dark) { return dark ? 'html.dark ' + prefix : prefix; });
            return prefix + ' ' + selector;
        }
    })]).process(css, { from: undefined });
    fs.writeFileSync(path.join(root, 'scoped.css'), '/* Scoped locally from the bundled MIT sources. See bin/scope-vendor.cjs. */\n' + scoped.css);
    const min = await postcss([cssnano()]).process(scoped.css, { from: undefined });
    fs.writeFileSync(path.join(root, 'scoped.min.css'), min.css);
}()).catch(error => { console.error(error); process.exitCode = 1; });
