const header = document.querySelector<HTMLElement>('[data-site-navigation]');
const menuButton = header?.querySelector<HTMLButtonElement>('[data-navigation-toggle]');
const navigation = header?.querySelector<HTMLElement>('#studio-navigation');

if (header && menuButton && navigation) {
    const compactLayout = window.matchMedia('(max-width: 860px)');
    const customerMenu = header.querySelector<HTMLDetailsElement>('[data-customer-menu]');
    const sections = Array.from(header.querySelectorAll<HTMLDetailsElement>('.navigation-section, [data-customer-menu]'));

    function closeSections() {
        for (const section of sections) {
            section.open = false;
        }
    }

    const collapseMobileNavigation = () => {
        header.removeAttribute('data-menu-open');
        menuButton.setAttribute('aria-expanded', 'false');
    };

    const closeMenu = () => {
        collapseMobileNavigation();
        closeSections();
    };

    header.setAttribute('data-navigation-ready', '');
    menuButton.hidden = false;
    compactLayout.addEventListener('change', () => {
        const focusWasInNavigation = navigation.contains(document.activeElement);
        const focusWasOnButton = document.activeElement === menuButton;
        const focusWasInCustomerPanel = customerMenu?.querySelector('.customer-menu-panel')?.contains(document.activeElement);
        closeMenu();

        if (focusWasInCustomerPanel) {
            customerMenu?.querySelector('summary')?.focus();
        } else if (compactLayout.matches && focusWasInNavigation) {
            menuButton.focus();
        } else if (focusWasOnButton || focusWasInNavigation) {
            navigation.querySelector('summary')?.focus();
        }
    });

    menuButton.addEventListener('click', () => {
        if (header.hasAttribute('data-menu-open')) {
            closeMenu();
            return;
        }

        if (customerMenu) customerMenu.open = false;
        header.setAttribute('data-menu-open', '');
        menuButton.setAttribute('aria-expanded', 'true');
    });

    customerMenu?.addEventListener('toggle', () => {
        if (customerMenu.open) collapseMobileNavigation();
    });

    document.addEventListener('pointerdown', (event) => {
        if (event.target instanceof Node && !header.contains(event.target)) {
            closeMenu();
        }
    });

    document.addEventListener('focusin', (event) => {
        if (event.target instanceof Node && event.target !== menuButton
            && !navigation.contains(event.target) && !customerMenu?.contains(event.target)) {
            closeMenu();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        const openSection = sections.find((section) => section.open);
        if (openSection) {
            event.preventDefault();
            openSection.open = false;
            openSection.querySelector('summary')?.focus();
        } else if (header.hasAttribute('data-menu-open')) {
            event.preventDefault();
            closeMenu();
            menuButton.focus();
        }
    });

    navigation.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.altKey || event.shiftKey) {
            return;
        }

        const link = event.target instanceof Element ? event.target.closest('a') : null;
        if (link?.hash && link.pathname === location.pathname && link.origin === location.origin) {
            closeMenu();
        }
    });
}
