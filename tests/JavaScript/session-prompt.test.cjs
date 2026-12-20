const {test} = require('node:test');
const assert = require('node:assert/strict');
const script = require('node:fs').readFileSync(require.resolve('../../public/js/session-prompt.js'), 'utf8');

function page() {
    const elements = {};
    function element(id) {
        return elements[id] ??= {
            addEventListener(type, fn) { this[type] = fn; },
            querySelector: element, querySelectorAll: () => [],
            showModal() { this.open = true; }, close() { this.open = false; }, focus() {},
        };
    }
    const dialog = element('session-prompt');
    dialog.dataset = {user: '7', role: 'finance', seconds: '300', email: 'test@example.test', login: '/login', status: '/session/status'};
    element('#resume-password').disabled = true;
    element('staff-logout').elements = {_token: {value: 'old'}};
    const document = {...element('document'), getElementById: element,
        querySelectorAll: () => [element('staff-logout').elements._token]};
    class Workflow {
        dataset = {};
        isConnected = true;
        hasAttribute(name) { return name === 'data-workflow'; }
        querySelectorAll() { return []; }
        submit() { this.sent = true; }
    }
    const state = {role: 'finance', now: 0, calls: [], element, dialog};
    require('node:vm').runInNewContext(script, {
        document, HTMLFormElement: Workflow, URLSearchParams, Date: {now: () => state.now},
        setTimeout(fn) { state.tick = fn; }, clearTimeout() {},
        location: {replace(url) { state.redirect = url; }},
        window: {alert() { state.alerted = true; }},
        Livewire: {hook(name, fn) { fn({succeed() {}, fail(cb) { state.fail = cb; }}); }},
        async fetch(url, options) {
            state.calls.push([url, options]);
            return {ok: true, json: async () => ({user: state.user, role: state.role, token: 'fresh', lifetime: 300})};
        },
    });
    document['livewire:init']();
    state.resume = async () => {
        element('form').submit({preventDefault() {}});
        await new Promise(setImmediate);
    };
    state.form = new Workflow();
    state.submit = () => document.submit({target: state.form, preventDefault() {}});
    return state;
}

test('idle warning does not renew until the user chooses to continue', async () => {
    const p = page();
    p.now = 240000;
    p.tick();
    assert.equal(p.dialog.open, true);
    assert.equal(p.calls.length, 0);
    p.user = 7;
    await p.resume();
    assert.equal(p.dialog.open, false);
    assert.equal(p.redirect, undefined);
});

test('419 requires reauthentication after expiry, updates CSRF and never replays the action', async () => {
    const p = page();
    let prevented = false;
    p.fail({status: 419, preventDefault() { prevented = true; }});
    assert.ok(prevented);
    p.user = null;
    await p.resume();
    assert.equal(p.dialog.open, true);
    const field = p.element('#resume-password');
    assert.equal(field.disabled, false);
    field.value = 'test-only';
    p.user = 7;
    await p.resume();
    assert.equal(field.value, '');
    assert.equal(p.dialog.open, false);
    assert.equal(p.redirect, undefined);
    assert.equal(p.alerted, true);
    assert.deepEqual(p.calls.map(([url]) => url), ['/session/status', '/login']);
    assert.equal(p.calls[1][1].body.get('_token'), 'fresh');
    assert.equal(p.element('meta[name="csrf-token"]').content, 'fresh');
});

test('exit after expiry goes directly to login', async () => {
    const p = page();
    p.user = null;
    await p.element('[data-exit]').click();
    assert.equal(p.redirect, '/login');
});

test('expired, switched or changed role prevents workflow submission', async () => {
    for (const [user, role] of [[null, null], [8, 'finance'], [7, 'registration']]) {
        const p = page();
        p.user = user;
        p.role = role;
        await p.submit();
        assert.equal(p.form.sent, undefined);
        assert.equal(p.dialog.open, true);
        assert.equal(p.form.dataset.submitted, undefined);
    }
});

test('active staff submit only once with a fresh token', async () => {
    const p = page();
    p.user = 7;
    await Promise.all([p.submit(), p.submit()]);
    assert.equal(p.calls.length, 1);
    assert.equal(p.form.sent, true);
    assert.equal(p.element('staff-logout').elements._token.value, 'fresh');
});
