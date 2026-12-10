// Navigation persistence checks using the real layout initializer and theme JS.
// No browser profile, local storage or application data is modified.
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '../..');
const layout = fs.readFileSync(path.join(root, 'backend/views/layouts/main.php'), 'utf8');
const match = layout.match(/registerJs\(<<<'JS'\r?\n([\s\S]*?)\r?\nJS, View::POS_BEGIN, 'sw-sidebar-state'\)/);
assert.ok(match, 'Sidebar state must be restored at POS_BEGIN');
const theme = fs.readFileSync(path.join(root, 'vendor/p2made/p2y2-admin/assets/lib/sb-admin/js/sb-admin.min.js'), 'utf8');
const saved = new Map();
function page({ blocked = false } = {}) {
    const classes = new Set(['sb-nav-fixed']);
    const callbacks = [];
    let click;
    const classList = {
        contains: name => classes.has(name),
        toggle(name, force) {
            const on = arguments.length > 1 ? force : !classes.has(name);
            if (on) classes.add(name); else classes.delete(name);
            return on;
        },
    };
    const toggle = { addEventListener: (event, callback) => { if (event === 'click') click = callback; } };
    const storage = {
        getItem(key) { if (blocked) throw new Error('Storage blocked'); return saved.get(key) ?? null; },
        setItem(key, value) { saved.set(key, String(value)); },
    };
    const sandbox = {
        window: { localStorage: storage, addEventListener: (event, callback) => callbacks.push(callback) },
        localStorage: storage,
        document: { body: { classList, querySelector: () => toggle } },
    };
    vm.runInNewContext(match[1], sandbox);
    const earlyState = classes.has('sb-sidenav-toggled');
    vm.runInNewContext(theme, sandbox);
    callbacks.forEach(callback => callback({}));
    return {
        collapsed: () => classes.has('sb-sidenav-toggled'),
        earlyState,
        toggle: () => click({ preventDefault() {} }),
    };
}
const first = page();
assert.equal(first.collapsed(), false, 'First visit should retain normal expanded state');
first.toggle();
assert.equal(saved.get('sb|sidebar-toggle'), 'true');
const second = page();
assert.equal(second.earlyState, true, 'Collapsed state should apply before theme initialization');
assert.equal(second.collapsed(), true, 'Navigation must not reopen the sidebar');
assert.equal(page().collapsed(), true, 'Further navigation must remain collapsed');
second.toggle();
assert.equal(saved.get('sb|sidebar-toggle'), 'false');
assert.equal(page().collapsed(), false, 'Explicit reopening should persist');
saved.set('sb|sidebar-toggle', 'invalid');
assert.equal(page().collapsed(), false, 'Invalid preference must be ignored');
assert.doesNotThrow(() => page({ blocked: true }), 'Blocked storage must not break rendering');
console.log('PASS: first visit, collapse, repeated navigation, reopen, early restoration and unavailable storage; real theme script used.');
