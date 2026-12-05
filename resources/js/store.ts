document.addEventListener('click', async (event) => {
    if (!(event.target instanceof Element) || event.defaultPrevented || event.button !== 0
        || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    const link = event.target.closest<HTMLAnchorElement>('[data-cart-action]');
    if (!link || link.origin !== window.location.origin) return;

    event.preventDefault();
    if (link.getAttribute('aria-busy') === 'true') return;
    link.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(link.href, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Cart action unavailable');
        const { token } = await response.json();
        if (typeof token !== 'string' || token === '') throw new Error('Missing cart token');

        const form = document.createElement('form');
        form.method = 'post';
        form.action = link.href;
        form.hidden = true;

        const field = document.createElement('input');
        field.type = 'hidden';
        field.name = '_token';
        field.value = token;
        form.append(field);
        document.body.append(form);
        form.submit();
    } catch {
        window.location.assign(link.href);
    } finally {
        link.removeAttribute('aria-busy');
    }
});

if (navigator.clipboard) {
    document.querySelectorAll<HTMLButtonElement>('[data-copy-value]').forEach((button) => {
        button.hidden = false;
        button.addEventListener('click', async () => {
            const status = button.parentElement?.querySelector('[role="status"]');

            try {
                await navigator.clipboard.writeText(button.dataset.copyValue ?? '');
                if (status) status.textContent = button.dataset.copied ?? '';
            } catch {
                const value = button.parentElement?.querySelector('bdi');
                const selection = window.getSelection();
                if (value && selection) {
                    const range = document.createRange();
                    range.selectNodeContents(value);
                    selection.removeAllRanges();
                    selection.addRange(range);
                }
            }
        });
    });
}

document.querySelectorAll<HTMLInputElement>('[data-support-files]').forEach((input) => {
    input.addEventListener('change', () => {
        const files = Array.from(input.files ?? []);
        const total = files.reduce((bytes, file) => bytes + file.size, 0);
        const invalid = files.length > Number(input.dataset.maxFiles)
            || files.some((file) => file.size > Number(input.dataset.maxFileBytes))
            || total > Number(input.dataset.maxTotalBytes);

        input.setCustomValidity(invalid ? input.dataset.limitMessage ?? '' : '');
        if (invalid) input.reportValidity();
    });
});
