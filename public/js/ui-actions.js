// Delegated, explicit UI actions. Never evaluate strings from HTML attributes.
document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    if (!target) return;
    const confirmation = target.closest('[data-confirm-click]');
    if (confirmation && !window.confirm(confirmation.dataset.confirmClick)) {
        event.preventDefault();
        event.stopImmediatePropagation();
        return;
    }
    const status = target.closest('[data-status-id][data-new-status]');
    if (status) {
        event.preventDefault();
        const id = Number(status.dataset.statusId);
        const value = status.dataset.newStatus;
        if (Number.isSafeInteger(id) && id > 0 && ['active', 'inactive'].includes(value)
            && typeof window.confirmStatusChange === 'function') {
            window.confirmStatusChange(id, value);
        }
    }
    if (target.closest('[data-confirm-delete]') && typeof window.confirmDelete === 'function') {
        event.preventDefault();
        window.confirmDelete();
    }
    const openImage = target.closest('[data-open-image]');
    if (openImage) {
        event.preventDefault();
        // Only same-origin files under the public storage path are valid previews.
        try {
            const url = new URL(openImage.dataset.openImage, window.location.origin);
            if (url.origin === window.location.origin && url.pathname.startsWith('/storage/')) {
                const link = document.createElement('a');
                link.href = url.pathname + url.search;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.click();
            }
        } catch {
            // Ignore malformed preview URLs.
        }
    }
    const removeImage = target.closest('[data-remove-image]');
    if (removeImage) {
        const input = document.getElementById('remove_image');
        if (input) input.value = '1';
        const image = removeImage.parentElement?.querySelector('img');
        if (image) image.style.opacity = '0.5';
    }
    const dropdownTrigger = target.closest('[data-dropdown-trigger]');
    document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
        const panel = dropdown.querySelector('[data-dropdown-panel]');
        if (!panel) return;
        const trigger = dropdown.querySelector('[data-dropdown-trigger] button');
        if (dropdownTrigger && dropdown.contains(dropdownTrigger)) {
            panel.hidden = !panel.hidden;
        } else if (!dropdown.contains(target)) {
            panel.hidden = true;
        }
        if (trigger) trigger.setAttribute('aria-expanded', String(!panel.hidden));
    });
    const mobileToggle = target.closest('[data-mobile-toggle]');
    if (mobileToggle) {
        const menu = document.getElementById(mobileToggle.getAttribute('aria-controls'));
        if (menu) {
            const hidden = menu.classList.toggle('hidden');
            mobileToggle.setAttribute('aria-expanded', String(!hidden));
        }
    }
    const openDialog = target.closest('[data-open-dialog]');
    if (openDialog) {
        const dialog = document.getElementById(openDialog.dataset.openDialog);
        if (dialog instanceof HTMLDialogElement && !dialog.open) dialog.showModal();
    }
    const closeDialog = target.closest('[data-close-dialog]');
    if (closeDialog) closeDialog.closest('dialog')?.close();
});
document.addEventListener('submit', (event) => {
    if (event.target instanceof HTMLFormElement && event.target.dataset.confirmSubmit
        && !window.confirm(event.target.dataset.confirmSubmit)) event.preventDefault();
});
document.addEventListener('change', (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement)) return;
    if (input.dataset.imagePreview === 'new' && typeof window.previewImage === 'function') window.previewImage(input);
    if (input.dataset.imagePreview === 'replacement' && typeof window.previewNewImage === 'function') window.previewNewImage(input);
});
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('dialog[data-initial-open]').forEach(dialog => dialog.showModal());
    document.querySelectorAll('[data-auto-dismiss]').forEach(element => setTimeout(() => { element.hidden = true; }, 2000));
    document.querySelectorAll('[data-dropdown-trigger] button').forEach(button => button.setAttribute('aria-expanded', 'false'));
});
