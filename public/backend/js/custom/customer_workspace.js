(() => {
    'use strict';
    const customerId = document.currentScript.dataset.customerId;
    const editor = document.getElementById('customer-workspace-editor');
    const content = document.getElementById('customer-workspace-content');
    const frame = document.getElementById('customer-workspace-frame');
    const loading = document.getElementById('workspace-loading');
    const indexPaths = JSON.parse(document.getElementById('workspace-index-urls').textContent).map(url => new URL(url).pathname);
    let dirty = false;
    document.querySelectorAll('[data-workspace-open]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            dirty = false;
            content.hidden = true;
            editor.hidden = false;
            loading.hidden = false;
            frame.hidden = true;
            frame.src = link.href;
            editor.scrollIntoView({behavior: 'smooth', block: 'start'});
        });
    });
    document.getElementById('workspace-editor-close').addEventListener('click', () => {
        if (dirty && !window.confirm('Leave this form? Unsaved changes will be lost.')) return;
        window.location.reload();
    });
    frame.addEventListener('load', () => {
        loading.hidden = true;
        frame.hidden = false;
        dirty = false;
        let doc;
        try { doc = frame.contentDocument; } catch (_) { return; }
        if (!doc) return;
        // Existing forms retain their own validation, permission checks and workflows.
        doc.addEventListener('input', () => { dirty = true; });
        doc.addEventListener('change', () => { dirty = true; });
        doc.addEventListener('submit', () => { dirty = false; });
        const url = new URL(frame.contentWindow.location.href);
        if (indexPaths.includes(url.pathname)) { window.location.reload(); return; }
        if (url.pathname.endsWith('/create')) {
            const field = doc.querySelector('[name="customer_id"]');
            if (field) {
                field.value = customerId;
                field.dispatchEvent(new Event('change', {bubbles: true}));
                if (frame.contentWindow.jQuery) frame.contentWindow.jQuery(field).trigger('change');
                dirty = false;
            }
        }
    });
    window.addEventListener('beforeunload', event => {
        if (dirty) { event.preventDefault(); event.returnValue = ''; }
    });
})();
