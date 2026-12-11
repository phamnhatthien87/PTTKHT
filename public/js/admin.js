const adminShell = document.querySelector('[data-admin-shell]');

if (adminShell) {
    const compactViewport = window.matchMedia('(max-width: 760px)');
    const sidebar = document.querySelector('#admin-sidebar');
    const main = adminShell.querySelector('main');
    const scrim = adminShell.querySelector('.admin-scrim');
    const desktopToggle = adminShell.querySelector('[data-sidebar-toggle]');
    const mobileToggle = adminShell.querySelector('[data-sidebar-open]');
    const mobileClose = sidebar.querySelector('[data-sidebar-close]');
    let collapsed = false;
    try {
        collapsed = localStorage.getItem('qlbdt-sidebar-collapsed') === 'true';
    } catch {
        // The menu still works when browser storage is unavailable.
    }

    function setDrawer(open) {
        const visible = compactViewport.matches && open;
        adminShell.toggleAttribute('data-drawer-open', visible);
        mobileToggle.setAttribute('aria-expanded', String(visible));
        sidebar.inert = compactViewport.matches && !visible;
        main.inert = visible;
    }

    function updateSidebar() {
        setDrawer(false);
        const compact = !compactViewport.matches && collapsed;
        adminShell.toggleAttribute('data-sidebar-collapsed', compact);
        desktopToggle.setAttribute('aria-expanded', String(!compact));
        desktopToggle.setAttribute('aria-label', compact ? 'Mở rộng menu' : 'Thu gọn menu');
    }

    function closeDrawer() {
        setDrawer(false);
        mobileToggle.focus();
    }

    for (const control of [scrim, desktopToggle, mobileToggle, mobileClose]) {
        control.hidden = false;
    }
    adminShell.setAttribute('data-admin-ready', '');
    updateSidebar();
    compactViewport.addEventListener('change', updateSidebar);
    desktopToggle.addEventListener('click', () => {
        collapsed = !collapsed;
        try {
            localStorage.setItem('qlbdt-sidebar-collapsed', String(collapsed));
        } catch {
            // Collapsing still applies to the current page.
        }
        updateSidebar();
    });
    mobileToggle.addEventListener('click', () => {
        setDrawer(true);
        mobileClose.focus();
    });
    scrim.addEventListener('click', closeDrawer);
    mobileClose.addEventListener('click', closeDrawer);

    const searchDialog = document.querySelector('#admin-search-dialog');
    const searchTrigger = adminShell.querySelector('[data-search-open]');
    if (typeof searchDialog.showModal === 'function') {
        const searchInput = searchDialog.querySelector('input');
        searchTrigger.hidden = false;
        adminShell.querySelector('[data-search-fallback]').hidden = true;
        searchTrigger.addEventListener('click', () => searchDialog.showModal());
        searchDialog.querySelector('[role="search"]').addEventListener('submit', event => {
            searchInput.name = event.submitter?.hasAttribute('data-imei-search') ? 'lookup' : 'search';
        });
    }

    const invoiceDialog = document.querySelector('[data-invoice-dialog]');
    if (invoiceDialog && typeof invoiceDialog.showModal === 'function') {
        const host = document.querySelector('[data-invoice-form-host]');
        const openInvoice = document.querySelector('[data-invoice-open]');
        invoiceDialog.querySelector('[data-invoice-dialog-content]').append(host.firstElementChild);
        openInvoice.hidden = false;
        openInvoice.addEventListener('click', () => invoiceDialog.showModal());
        if (host.hasAttribute('data-invoice-autostart')) {
            invoiceDialog.showModal();
        }
    }

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && adminShell.hasAttribute('data-drawer-open')) {
            closeDrawer();
        }
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' &&
            !searchTrigger.hidden && !document.querySelector('dialog[open]') &&
            !adminShell.hasAttribute('data-drawer-open')) {
            event.preventDefault();
            searchDialog.showModal();
        }
    });
}
