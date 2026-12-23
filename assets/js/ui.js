export function toast(message, type = 'info', durationMs = 3600) {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        container.setAttribute('aria-live', 'polite');
        document.body.appendChild(container);
    }

    const item = document.createElement('div');
    item.className = `toast ${type}`;
    item.setAttribute('role', 'status');

    const text = document.createElement('span');
    text.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'btn btn-secondary btn-sm';
    closeBtn.textContent = '×';
    closeBtn.setAttribute('aria-label', 'Dismiss notification');
    closeBtn.addEventListener('click', () => item.remove());

    item.append(text, closeBtn);
    container.appendChild(item);

    if (durationMs > 0) {
        window.setTimeout(() => {
            item.remove();
        }, durationMs);
    }
}

export function confirmModal({
    title = 'Confirm action',
    message = 'Are you sure?',
    confirmText = 'Confirm',
    cancelText = 'Cancel',
    danger = false,
} = {}) {
    return new Promise((resolve) => {
        const backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop open';
        backdrop.setAttribute('role', 'dialog');
        backdrop.setAttribute('aria-modal', 'true');

        const dialog = document.createElement('div');
        dialog.className = 'modal-dialog';

        const header = document.createElement('div');
        header.className = 'modal-header';
        const h3 = document.createElement('h3');
        h3.textContent = title;
        header.appendChild(h3);

        const body = document.createElement('div');
        body.className = 'modal-body';
        body.textContent = message;

        const actions = document.createElement('div');
        actions.className = 'modal-actions';

        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'btn btn-secondary';
        cancelBtn.textContent = cancelText;

        const confirmBtn = document.createElement('button');
        confirmBtn.type = 'button';
        confirmBtn.className = `btn ${danger ? 'btn-danger' : 'btn-primary'}`;
        confirmBtn.textContent = confirmText;

        const cleanup = (result) => {
            document.removeEventListener('keydown', onKey);
            backdrop.remove();
            resolve(result);
        };

        const onKey = (ev) => {
            if (ev.key === 'Escape') {
                cleanup(false);
            }
        };

        cancelBtn.addEventListener('click', () => cleanup(false));
        confirmBtn.addEventListener('click', () => cleanup(true));
        backdrop.addEventListener('click', (ev) => {
            if (ev.target === backdrop) {
                cleanup(false);
            }
        });
        document.addEventListener('keydown', onKey);

        actions.append(cancelBtn, confirmBtn);
        dialog.append(header, body, actions);
        backdrop.appendChild(dialog);
        document.body.appendChild(backdrop);

        confirmBtn.focus();
    });
}

export function initLayout() {
    // Staggered card entrance indices
    document.querySelectorAll('.stagger').forEach((container) => {
        Array.from(container.children).forEach((child, idx) => {
            child.style.setProperty('--stagger-i', String(idx));
        });
    });

    // Mobile sidebar drawer
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('mobileMenuBtn');

    if (sidebar && backdrop && toggleBtn) {
        const setOpen = (open) => {
            sidebar.classList.toggle('open', open);
            backdrop.classList.toggle('open', open);
            toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        };

        toggleBtn.addEventListener('click', () => {
            setOpen(!sidebar.classList.contains('open'));
        });
        backdrop.addEventListener('click', () => setOpen(false));
        document.addEventListener('keydown', (ev) => {
            if (ev.key === 'Escape' && sidebar.classList.contains('open')) {
                setOpen(false);
            }
        });
    }
}
