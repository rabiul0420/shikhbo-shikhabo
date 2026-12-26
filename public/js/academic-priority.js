document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!form.matches('.inline-priority')) return;
    event.preventDefault();
    if (form.dataset.saving === 'true' || !form.reportValidity()) return;

    const input = form.elements.priority;
    const button = form.querySelector('button');
    const status = form.querySelector('[role="status"]');
    const body = new FormData(form);
    form.dataset.saving = 'true';
    button.disabled = true;
    input.disabled = true;
    status.textContent = 'Saving…';

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body,
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        const data = await response.json();
        if (!response.ok) {
            throw new Error(data.errors?.priority?.[0] || data.message || 'Could not save. Please try again.');
        }
        input.value = data.priority;
        input.setAttribute('value', data.priority);
        status.textContent = 'Saved';

        // Keep the edit dialog in sync so a later edit cannot restore the old order.
        const [, type, id] = new URL(form.action).pathname.match(/\/academic\/(classes|subjects|chapters)\/(\d+)\/priority$/) || [];
        const singular = { classes: 'class', subjects: 'subject', chapters: 'chapter' }[type];
        const modalInput = document.querySelector(`#edit-${singular}-${id} input[name="priority"]`);
        if (modalInput) modalInput.value = data.priority;

        const cell = form.closest('td');
        cell.setAttribute('data-order', data.priority);
        const table = cell.closest('table');
        if (window.jQuery?.fn?.dataTable?.isDataTable(table)) {
            window.jQuery(table).DataTable().cell(cell).invalidate('dom').draw(false);
        }
    } catch (error) {
        status.textContent = error instanceof SyntaxError
            ? 'Session expired or server unavailable. Reload and try again.'
            : error.message;
    } finally {
        form.dataset.saving = 'false';
        button.disabled = false;
        input.disabled = false;
    }
});
