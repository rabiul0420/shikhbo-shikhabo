(() => {
    document.querySelectorAll('select[data-chapter-picker]').forEach(select => {
        const picker = document.createElement('details');
        picker.className = 'chapter-picker';
        picker.innerHTML = `
            <summary><span class="chapter-picker-caption">Select chapters</span><span class="chapter-picker-count" hidden></span><span class="chapter-picker-arrow" aria-hidden="true">⌄</span></summary>
            <div class="chapter-picker-panel">
                <input class="chapter-picker-search" type="search" placeholder="Search chapters…" aria-label="Search chapters" autocomplete="off">
                <div class="chapter-picker-toolbar"><button type="button" data-action="all">Select all</button><button type="button" data-action="clear">Clear</button></div>
                <div class="chapter-picker-options"></div>
                <div class="chapter-picker-footer"><span aria-live="polite"></span><button type="button" data-action="done">Done</button></div>
            </div>`;
        select.after(picker);
        select.hidden = true;
        const summary = picker.querySelector('summary');
        const caption = picker.querySelector('.chapter-picker-caption');
        const badge = picker.querySelector('.chapter-picker-count');
        const search = picker.querySelector('input');
        const list = picker.querySelector('.chapter-picker-options');
        const status = picker.querySelector('.chapter-picker-footer span');
        const options = () => Array.from(select.options).filter(option => option.value && !option.disabled);
        const matches = option => option.text.toLocaleLowerCase().includes(search.value.trim().toLocaleLowerCase());

        function render() {
            const available = options();
            const selected = available.filter(option => option.selected);
            caption.textContent = selected.length ? selected.map(option => option.text).join(', ') : (available.length ? 'Select chapters' : (select.options[0]?.text || 'No chapters available'));
            badge.textContent = selected.length;
            badge.hidden = !selected.length;
            summary.setAttribute('aria-label', `Chapters: ${caption.textContent}`);
            summary.setAttribute('aria-disabled', String(select.disabled || !available.length));
            if (select.disabled || !available.length) picker.open = false;
            status.textContent = `${selected.length} of ${available.length} selected`;
            list.replaceChildren();
            const visible = available.filter(matches);
            picker.querySelector('[data-action="all"]').textContent = search.value.trim() ? 'Select results' : 'Select all';
            picker.querySelector('[data-action="all"]').disabled = !visible.length;
            picker.querySelector('[data-action="clear"]').disabled = !selected.length;
            visible.forEach(option => {
                const label = document.createElement('label');
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.checked = option.selected;
                const text = document.createElement('span');
                text.textContent = option.text;
                label.append(checkbox, text);
                checkbox.addEventListener('change', () => {
                    option.selected = checkbox.checked;
                    // Keep focus on this checkbox while updating the summary.
                    commit(option.value);
                });
                checkbox.dataset.value = option.value;
                list.append(label);
            });
            if (!visible.length) {
                const empty = document.createElement('p');
                empty.className = 'chapter-picker-empty';
                empty.textContent = 'No matching chapters';
                list.append(empty);
            }
        }

        function commit(focusValue) {
            select.dispatchEvent(new Event('change', { bubbles: true }));
            render();
            if (focusValue) Array.from(list.querySelectorAll('input')).find(input => input.dataset.value === focusValue)?.focus();
        }
        summary.addEventListener('click', event => {
            if (select.disabled || !options().length) event.preventDefault();
        });
        picker.addEventListener('toggle', () => {
            if (picker.open) {
                document.querySelectorAll('.chapter-picker').forEach(other => { if (other !== picker) other.open = false; });
                search.focus();
            } else {
                search.value = '';
                render();
            }
        });
        search.addEventListener('input', render);
        search.addEventListener('keydown', event => { if (event.key === 'Enter') event.preventDefault(); });
        picker.addEventListener('keydown', event => {
            if (event.key === 'Escape' && picker.open) {
                event.preventDefault();
                event.stopPropagation();
                picker.open = false;
                summary.focus();
            }
        });
        picker.querySelector('[data-action="all"]').addEventListener('click', () => {
            options().filter(matches).forEach(option => { option.selected = true; });
            commit();
        });
        picker.querySelector('[data-action="clear"]').addEventListener('click', () => {
            options().forEach(option => { option.selected = false; });
            commit();
        });
        picker.querySelector('[data-action="done"]').addEventListener('click', () => { picker.open = false; summary.focus(); });
        document.addEventListener('click', event => { if (!picker.contains(event.target)) picker.open = false; });
        select.addEventListener('change', render);
        select.addEventListener('invalid', event => {
            event.preventDefault();
            picker.open = true;
            search.focus();
            status.textContent = 'Select at least one chapter';
        });
        select.form?.addEventListener('reset', () => setTimeout(render));
        new MutationObserver(render).observe(select, { childList: true, subtree: true, attributes: true });
        render();
    });
})();
