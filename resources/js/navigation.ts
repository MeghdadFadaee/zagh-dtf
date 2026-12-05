const header = document.querySelector<HTMLElement>('[data-site-navigation]');
const menuButton = header?.querySelector<HTMLButtonElement>('[data-navigation-toggle]');
const navigation = header?.querySelector<HTMLElement>('#studio-navigation');

if (header && menuButton && navigation) {
    const compactLayout = window.matchMedia('(max-width: 860px)');
    const toolbarMenus = Array.from(header.querySelectorAll<HTMLDetailsElement>('[data-customer-menu], [data-cart-menu]'));
    const sections = [...navigation.querySelectorAll<HTMLDetailsElement>('.navigation-section'), ...toolbarMenus];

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
        const focusedTool = toolbarMenus.find((menu) => menu.open && menu.contains(document.activeElement));
        closeMenu();

        if (focusedTool) {
            focusedTool.querySelector('summary')?.focus();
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

        closeSections();
        header.setAttribute('data-menu-open', '');
        menuButton.setAttribute('aria-expanded', 'true');
    });

    toolbarMenus.forEach((menu) => {
        menu.addEventListener('toggle', () => {
            if (menu.open) collapseMobileNavigation();
        });
    });

    document.addEventListener('pointerdown', (event) => {
        if (event.target instanceof Node && !header.contains(event.target)) {
            closeMenu();
        }
    });

    document.addEventListener('focusin', (event) => {
        const target = event.target;
        if (target instanceof Node && target !== menuButton
            && !navigation.contains(target) && !toolbarMenus.some((menu) => menu.contains(target))) {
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
