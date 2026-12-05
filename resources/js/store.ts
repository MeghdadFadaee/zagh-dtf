const cartMenu = document.querySelector<HTMLDetailsElement>('[data-cart-menu]');
const cartFallback = document.querySelector<HTMLAnchorElement>('[data-cart-fallback]');
const cartContent = cartMenu?.querySelector<HTMLElement>('[data-cart-preview-content]');
const cartStatus = cartMenu?.querySelector<HTMLElement>('[data-cart-preview-status]');
const cartPage = document.querySelector<HTMLElement>('[data-cart-page-content]');
const cartPageStatus = document.querySelector<HTMLElement>('[data-cart-page-status]');

if (cartMenu && cartFallback && cartContent && cartStatus) {
    let activePreview: AbortController | undefined;
    let updatingCart = false;
    cartMenu.hidden = false;
    cartFallback.hidden = true;
    document.documentElement.dataset.cartStepperReady = '';

    const showCartStatus = (status: HTMLElement, message: string, isError = false) => {
        status.hidden = !message;
        status.textContent = message;
        status.toggleAttribute('data-error', isError);
    };

    const closeRemoval = (disclosure: HTMLDetailsElement) => {
        disclosure.open = false;
        disclosure.querySelector('summary')?.focus({ preventScroll: true });
    };

    cartMenu.querySelector('[data-cart-close]')?.addEventListener('click', () => {
        cartMenu.open = false;
        cartMenu.querySelector('summary')?.focus();
    });

    cartMenu.addEventListener('toggle', async () => {
        activePreview?.abort();
        if (!cartMenu.open) return;
        if (updatingCart) {
            showCartStatus(cartStatus, cartMenu.dataset.cartSaving ?? '');
            return;
        }

        const preview = new AbortController();
        activePreview = preview;
        cartContent.replaceChildren();
        showCartStatus(cartStatus, cartMenu.dataset.cartPreviewLoading ?? '');

        try {
            const response = await fetch(cartMenu.dataset.cartPreviewUrl ?? '', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: preview.signal,
            });
            if (!response.ok || response.redirected) throw new Error('Cart preview unavailable');

            const html = await response.text();
            if (!cartMenu.open || preview.signal.aborted) return;
            cartContent.innerHTML = html;
            showCartStatus(cartStatus, '');
        } catch {
            if (!preview.signal.aborted && cartMenu.open) {
                showCartStatus(cartStatus, cartMenu.dataset.cartPreviewError ?? '', true);
            }
        }
    });

    document.addEventListener('toggle', (event) => {
        const disclosure = event.target;
        if (disclosure instanceof HTMLDetailsElement && disclosure.matches('.cart-removal[open]')) {
            disclosure.querySelector<HTMLButtonElement>('[data-cart-keep]')?.focus();
        }
    }, true);

    document.addEventListener('click', (event) => {
        const keep = event.target instanceof Element ? event.target.closest('[data-cart-keep]') : null;
        const disclosure = keep?.closest<HTMLDetailsElement>('.cart-removal');
        if (disclosure) closeRemoval(disclosure);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !(event.target instanceof Element)) return;
        const disclosure = event.target.closest<HTMLDetailsElement>('.cart-removal[open]');
        if (!disclosure) return;
        event.preventDefault();
        event.stopPropagation();
        closeRemoval(disclosure);
    }, true);

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-cart-item-form]')) return;

        event.preventDefault();
        if (updatingCart) return;

        const origin = cartPage?.contains(form) ? cartPage : cartContent;
        const status = origin === cartPage && cartPageStatus ? cartPageStatus : cartStatus;
        const formData = new FormData(form, event.submitter);
        const headers = { Accept: 'application/json', ...(cartPage ? { 'X-Cart-Page': '1' } : {}) };
        const change = formData.get('step') === 'increase' ? 'increase' : 'decrease';
        updatingCart = true;
        origin.setAttribute('aria-busy', 'true');
        showCartStatus(status, cartMenu.dataset.cartSaving ?? '');

        try {
            const response = await fetch(form.action, { method: 'POST', headers, body: formData, redirect: 'error' });
            const result = await response.json();

            if (response.status === 422 && typeof result.message === 'string') {
                showCartStatus(status, result.message, true);
                return;
            }
            if (!response.ok || typeof result.preview !== 'string' || typeof result.message !== 'string') {
                throw new Error('Cart update unavailable');
            }

            const restoreFocus = form.contains(document.activeElement);
            const formIndex = Array.from(origin.querySelectorAll('[data-cart-item-form]')).indexOf(form);
            const scrollTop = cartContent.querySelector('.cart-preview-items')?.scrollTop ?? 0;
            cartContent.innerHTML = result.preview;
            cartContent.querySelector('.cart-preview-items')?.scrollTo(0, scrollTop);
            showCartStatus(cartStatus, result.message);

            if (cartPage && typeof result.page === 'string') {
                cartPage.innerHTML = result.page;
                const continueLink = document.querySelector<HTMLElement>('[data-cart-page-continue]');
                if (continueLink) continueLink.hidden = !cartPage.querySelector('form');
                if (cartPageStatus) showCartStatus(cartPageStatus, result.message);
            }

            if (restoreFocus) {
                const forms = origin.querySelectorAll('[data-cart-item-form]');
                const nextForm = forms[Math.min(formIndex, forms.length - 1)];
                const target = nextForm?.querySelector<HTMLElement>(`[data-cart-change="${change}"]:not(:disabled)`)
                    ?? nextForm?.querySelector<HTMLElement>('[data-cart-change]:not(:disabled)')
                    ?? origin.querySelector<HTMLElement>('[data-cart-browse]');
                target?.focus({ preventScroll: true });
            }
        } catch {
            showCartStatus(status, cartMenu.dataset.cartSaveError ?? '', true);
        } finally {
            updatingCart = false;
            origin.removeAttribute('aria-busy');
        }
    });
}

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
