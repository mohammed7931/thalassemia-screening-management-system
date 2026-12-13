// Prevent accidental repeated clicks on ordinary web forms; server still checks state.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-workflow')) return;
    if (form.dataset.submitted === '1') { event.preventDefault(); return; }
    const confirmation = form.dataset.confirm;
    if (confirmation && !window.confirm(confirmation)) { event.preventDefault(); return; }
    form.dataset.submitted = '1';
    for (const button of form.querySelectorAll('button[type="submit"]')) button.disabled = true;
});
window.addEventListener('pageshow', () => {
    for (const form of document.querySelectorAll('form[data-workflow][data-submitted]')) {
        delete form.dataset.submitted;
        for (const button of form.querySelectorAll('button[type="submit"]')) button.disabled = false;
    }
});

/* DOB_PICKER_V1_START */
(() => {
    'use strict';
    const states = new WeakMap();
    const months = ['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
    const pad = n => String(n).padStart(2, '0');
    const dateString = (y,m,d) => `${String(y).padStart(4,'0')}-${pad(m)}-${pad(d)}`;
    const daysInMonth = (y,m) => m === 2 ? (y % 4 === 0 && (y % 100 !== 0 || y % 400 === 0) ? 29 : 28) : ([4,6,9,11].includes(m) ? 30 : 31);
    const get = (root, selector) => root.querySelector(selector);
    function close(root, focus = false) {
        get(root,'[data-dob-panel]').hidden = true;
        get(root,'[data-dob-open]').setAttribute('aria-expanded','false');
        states.delete(root);
        if (focus) get(root,'[data-dob-open]').focus();
    }
    function render(root, focus = false) {
        const s = states.get(root);
        if (!s) return;
        const grid = get(root,'[data-dob-grid]');
        const decadeRow = get(root,'[data-dob-decade-row]');
        const select = get(root,'[data-dob-decade]');
        get(root,'[data-dob-title]').textContent = s.step === 'year' ? 'اختر السنة' : s.step === 'month' ? `اختر الشهر — ${s.year}` : `اختر اليوم — ${months[s.month-1]} ${s.year}`;
        get(root,'[data-dob-back]').hidden = s.step === 'year';
        decadeRow.hidden = s.step !== 'year';
        grid.dataset.step = s.step;
        grid.replaceChildren();
        const add = (value, label, disabled = false) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'dob-option';
            button.dataset.dobChoice = String(value);
            button.textContent = label;
            button.disabled = disabled;
            grid.append(button);
        };
        if (s.step === 'year') {
            select.value = String(s.decade);
            for (let y = s.decade; y <= Math.min(s.decade+9,s.maxYear); y++) add(y,String(y));
        } else if (s.step === 'month') {
            months.forEach((m,i) => add(i+1,m,s.year === s.maxYear && i+1 > s.maxMonth));
        } else {
            for (let d=1; d<=daysInMonth(s.year,s.month); d++) add(d,String(d),dateString(s.year,s.month,d)>s.max);
        }
        if (focus) grid.querySelector('button:not(:disabled)')?.focus();
    }
    function open(root) {
        const panel = get(root,'[data-dob-panel]');
        if (!panel.hidden) return;
        const max = root.dataset.dobMax;
        if (!/^\d{4}-\d{2}-\d{2}$/.test(max)) return;
        const [maxYear,maxMonth] = max.split('-').map(Number);
        const oldYear = Number(get(root,'[data-dob-value]').value.slice(0,4));
        const firstYear = 1900;
        const maxDecade = Math.floor(maxYear/10)*10;
        const decade = oldYear >= firstYear && oldYear <= maxYear ? Math.floor(oldYear/10)*10 : Math.min(Math.floor(Number(root.dataset.dobDefaultYear || new Date().getFullYear()) / 10) * 10, maxDecade);
        states.set(root,{step:'year',year:null,month:null,decade,max,maxYear,maxMonth});
        const select = get(root,'[data-dob-decade]');
        select.replaceChildren();
        for (let d=maxDecade; d>=firstYear; d-=10) {
            const option = document.createElement('option');
            option.value = String(d);
            option.textContent = `${d} – ${Math.min(d+9,maxYear)}`;
            select.append(option);
        }
        panel.hidden = false;
        get(root,'[data-dob-open]').setAttribute('aria-expanded','true');
        render(root,true);
    }
    document.addEventListener('click', event => {
        if (!(event.target instanceof Element)) return;
        const root = event.target.closest('[data-dob-picker]');
        document.querySelectorAll('[data-dob-picker]').forEach(other => {
            if (other !== root && states.has(other)) close(other);
        });
        if (!root) return;
        const action = event.target.closest('[data-dob-open],[data-dob-value],[data-dob-close],[data-dob-back],[data-dob-choice],[data-dob-clear]');
        if (!action) return;
        if (action.matches('[data-dob-open],[data-dob-value]')) { open(root); return; }
        if (action.matches('[data-dob-close]')) { close(root,true); return; }
        if (action.matches('[data-dob-clear]')) {
            const input = get(root,'[data-dob-value]');
            input.value = '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            close(root);
            return;
        }
        const s = states.get(root);
        if (!s) return;
        if (action.matches('[data-dob-back]')) {
            s.step = s.step === 'day' ? 'month' : 'year';
            render(root,true); return;
        }
        if (action.disabled) return;
        const n = Number(action.dataset.dobChoice);
        if (s.step === 'year') { s.year=n; s.month=null; s.step='month'; render(root,true); }
        else if (s.step === 'month') { s.month=n; s.step='day'; render(root,true); }
        else {
            const value = dateString(s.year,s.month,n);
            if (value > s.max) return;
            const input = get(root,'[data-dob-value]');
            input.value = value;
            // Livewire's wire:model on a text input listens to the input event.
            input.dispatchEvent(new Event('input', { bubbles: true }));
input.dispatchEvent(new Event('change', { bubbles: true }));

const componentRoot = input.closest('[wire\\:id]');

if (componentRoot && window.Livewire) {
    const component = window.Livewire.find(
        componentRoot.getAttribute('wire:id')
    );

    if (component) {
        const model = input.getAttribute('wire:model');
        if (model) component.$set(model, value, false);
    }
}
            close(root,true);
        }
    });
    document.addEventListener('change', event => {
        if (!(event.target instanceof Element) || !event.target.matches('[data-dob-decade]')) return;
        const root = event.target.closest('[data-dob-picker]');
        const s = states.get(root);
        if (!s) return;
        s.decade = Number(event.target.value);
        render(root);
    });
    document.addEventListener('keydown', event => {
        if (!(event.target instanceof Element)) return;
        const root = event.target.closest('[data-dob-picker]');
        if (!root) return;
        if (event.key === 'Escape' && states.has(root)) { event.preventDefault(); close(root,true); }
        if (event.target.matches('[data-dob-value]') && ['Enter',' '].includes(event.key)) { event.preventDefault(); open(root); }
    });
})();
/* DOB_PICKER_V1_END */
