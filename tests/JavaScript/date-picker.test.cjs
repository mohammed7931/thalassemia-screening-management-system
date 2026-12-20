const {test} = require('node:test');
const assert = require('node:assert/strict');
const script = require('node:fs').readFileSync(require.resolve('../../public/js/date-picker.js'), 'utf8');
const picker = require('node:vm').runInNewContext(script + '\nstaffDatePicker', {Event});

function setup(pastOnly) {
    const p = picker('2026-04-09', pastOnly ? '2026-04-09' : null, pastOnly ? 1990 : null);
    const field = new EventTarget();
    field.value = '';
    field.focus = () => {};
    p.$refs = {field, panel: {showModal() {}, close() {}}};
    p.$nextTick = () => {};
    p.open();
    return p;
}

test('birth dates stop at today and send a padded ISO date', () => {
    const p = setup(true);
    const events = [];
    p.$refs.field.addEventListener('input', e => events.push(e.target.value));
    assert.equal(p.decade, 1990);
    assert.equal(p.decades.at(-1), 1900);
    p.decade = 2020;
    assert.equal(p.options.at(-1).value, 2026);
    p.choose(2026);
    assert.equal(p.options[4].disabled, true);
    p.choose(4);
    assert.equal(p.options.length, 30);
    assert.equal(p.options[9].disabled, true);
    p.choose(10);
    p.choose(9);
    assert.deepEqual(events, ['2026-04-09']);
});

test('filters support leap days, back, reopening and clearing', () => {
    const p = setup(false);
    p.choose(2028);
    p.choose(2);
    assert.equal(p.options.length, 29);
    p.choose(29);
    p.open();
    assert.equal(p.options.find(i => i.selected).value, 2028);
    p.choose(2027);
    p.choose(2);
    assert.equal(p.options.length, 28);
    p.back();
    p.back();
    assert.equal(p.step, 'year');
    assert.equal(p.$refs.field.value, '2028-02-29');
    p.commit('');
    assert.equal(p.$refs.field.value, '');
});
