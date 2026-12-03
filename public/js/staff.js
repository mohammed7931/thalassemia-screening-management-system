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
