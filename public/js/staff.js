window.addEventListener('pageshow', () => {
    for (const form of document.querySelectorAll('form[data-workflow][data-submitted]')) {
        delete form.dataset.submitted;
        for (const button of form.querySelectorAll('button[type="submit"]')) button.disabled = false;
    }
});
