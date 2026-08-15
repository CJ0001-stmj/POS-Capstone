// ============ Shared sidebar behavior (all pages) ============

// Mobile menu toggle
document.getElementById('menuToggle')?.addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('open');
});

// Desktop sidebar collapse — icon-only rail to free up screen width.
// State lives in localStorage since this is a multi-page PHP app, not
// an SPA: every navigation is a full reload, so without persisting the
// choice the sidebar would pop back open on the very next page.
(() => {
    const appShell = document.querySelector('.app-shell');
    const collapseBtn = document.getElementById('sidebarCollapseBtn');
    if (!appShell || !collapseBtn) return;

    const icon = collapseBtn.querySelector('i');
    const STORAGE_KEY = 'ramyum_sidebar_collapsed';

    function applyCollapsed(collapsed) {
        appShell.classList.toggle('sidebar-collapsed', collapsed);
        if (icon) {
            icon.classList.toggle('fa-angles-left', !collapsed);
            icon.classList.toggle('fa-angles-right', collapsed);
        }
        collapseBtn.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
    }

    // Restore whatever the user last chose, no transition flash.
    applyCollapsed(localStorage.getItem(STORAGE_KEY) === '1');

    collapseBtn.addEventListener('click', () => {
        const collapsed = !appShell.classList.contains('sidebar-collapsed');
        applyCollapsed(collapsed);
        localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
    });
})();

// Submenu expand/collapse (e.g. Point of Sale > Stock Monitoring / Receipt History)
document.querySelectorAll('.has-submenu > .submenu-toggle').forEach((toggle) => {
    toggle.addEventListener('click', (e) => {
        e.preventDefault();
        const parentLi = toggle.closest('.has-submenu');
        const isOpen = parentLi.classList.contains('submenu-open');

        // Close any other open submenus so only one is expanded at a time.
        document.querySelectorAll('.has-submenu.submenu-open').forEach((li) => {
            if (li !== parentLi) li.classList.remove('submenu-open');
        });

        parentLi.classList.toggle('submenu-open', !isOpen);
    });
});