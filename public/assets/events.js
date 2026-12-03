'use strict';

for (const control of document.querySelectorAll('[data-password]')) {
    const input = control.querySelector('input');
    const toggle = control.querySelector('[data-password-toggle]');
    toggle.hidden = false;
    toggle.setAttribute('aria-label', 'Show password');
    toggle.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        toggle.textContent = visible ? 'Hide' : 'Show';
        toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
        toggle.setAttribute('aria-pressed', String(visible));
    });
}

for (const control of document.querySelectorAll('[data-copy]')) {
    const input = control.querySelector('[data-copy-value]');
    const button = control.querySelector('[data-copy-button]');
    const status = control.querySelector('[data-copy-status]');
    const label = button.textContent;
    let resetLabel;

    input.addEventListener('focus', () => input.select());
    button.hidden = false;
    button.addEventListener('click', async () => {
        clearTimeout(resetLabel);

        try {
            await navigator.clipboard.writeText(input.value);
            button.textContent = 'Copied';
            status.textContent = 'Copied to clipboard.';
        } catch {
            input.focus();
            input.select();
            status.textContent = 'Selected. Use your device’s copy command.';
        }

        resetLabel = setTimeout(() => { button.textContent = label; }, 2200);
    });
}

for (const button of document.querySelectorAll('[data-print]')) {
    button.hidden = false;
    button.addEventListener('click', () => window.print());
}

const builder = document.querySelector('[data-event-builder]');

for (const cover of document.querySelectorAll('[data-cover-form]')) {
    const preview = cover.closest('.cover-editor').querySelector('[data-cover-image]');
    const status = cover.querySelector('[data-cover-status]');
    const remove = cover.querySelector('[name="remove"]');
    const save = cover.querySelector('button:not([name])');
    const input = cover.elements.cover;
    cover.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (save.disabled) return;
        const body = new FormData(cover, event.submitter);
        if (body.has('remove')) body.delete('cover');
        save.disabled = remove.disabled = input.disabled = true;
        status.hidden = false;
        status.textContent = 'Saving cover…';
        try {
            const response = await fetch(cover.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (!response.ok) throw new Error(result.errors?.cover?.[0] || result.message || 'Could not save cover.');
            for (const image of [preview, ...document.querySelectorAll('[data-current-cover]')]) {
                if (result.url) image.src = result.url;
                else image.removeAttribute('src');
                image.hidden = !result.url;
            }
            remove.hidden = !result.url;
            input.value = '';
            status.textContent = result.message;
        } catch (error) {
            status.textContent = error.message;
        } finally {
            save.disabled = remove.disabled = input.disabled = false;
        }
    });
}

const faviconSettings = document.querySelector('[data-favicon-default]');
if (faviconSettings) {
    const preview = faviconSettings.querySelector('[data-favicon-preview]');
    const label = faviconSettings.querySelector('[data-favicon-label]');
    const status = faviconSettings.querySelector('[data-favicon-status]');
    const save = faviconSettings.querySelector('[form="favicon-save"]');
    const reset = faviconSettings.querySelector('[form="favicon-reset"]');
    const input = faviconSettings.querySelector('[name="favicon"]');

    for (const form of faviconSettings.querySelectorAll('[data-favicon-form]')) {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (save.disabled) return;

            const body = new FormData(form);
            save.disabled = reset.disabled = input.disabled = true;
            status.hidden = false;
            status.textContent = 'Saving icon…';

            try {
                const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
                const result = await response.json();
                if (!response.ok) throw new Error(result.errors?.favicon?.[0] || result.message);

                const image = result.image ?? faviconSettings.dataset.faviconDefault;
                document.querySelector('link[rel="icon"]').href = image;
                preview.src = image;
                label.textContent = result.image ? 'Custom icon' : 'Default icon';
                reset.hidden = !result.image;
                input.value = '';
                status.textContent = result.message;
            } catch (error) {
                status.textContent = error instanceof SyntaxError ? 'Could not save the icon. Refresh the page and try again.' : error.message;
            } finally {
                save.disabled = reset.disabled = input.disabled = false;
            }
        });
    }
}

for (const link of document.querySelectorAll('[data-registration-popup]')) {
    link.addEventListener('click', (event) => {
        if (event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const width = Math.min(740, window.screen.availWidth);
        const height = Math.min(820, window.screen.availHeight);
        const left = Math.max(0, Math.round((window.screen.availWidth - width) / 2));
        const top = Math.max(0, Math.round((window.screen.availHeight - height) / 2));
        const popup = window.open(link.href, 'eventsRegistration', `popup=yes,width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`);
        if (popup) popup.focus();
        else window.location.assign(link.href);
    });
}

const search = document.querySelector('[data-event-search]');
if (search) {
    const results = document.querySelector('[data-event-results]');
    const field = search.querySelector('input[name="q"]');
    let timer;
    let pending;

    const load = async () => {
        pending?.abort();
        pending = new AbortController();
        const url = new URL(search.action);
        if (field.value.trim()) url.searchParams.set('q', field.value.trim());
        results.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                headers: { 'X-Workspace-Search': '1' },
                credentials: 'same-origin',
                signal: pending.signal,
            });
            if (!response.ok) throw new Error('Search unavailable');
            results.innerHTML = await response.text();
        } catch (error) {
            if (error.name !== 'AbortError') results.textContent = 'Search is temporarily unavailable. Use the Search button to reload.';
        } finally {
            results.removeAttribute('aria-busy');
        }
    };

    field.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(load, 230);
    });
    search.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(timer);
        load();
    });
}

if (builder) {
    const eventType = builder.querySelector('[data-event-type]');
    const customType = builder.querySelector('[data-custom-type]');
    const list = builder.querySelector('[data-field-list]');
    const template = builder.querySelector('[data-field-template]');
    const message = builder.querySelector('[data-field-message]');
    const suggestButton = builder.querySelector('[data-suggest-fields]');
    const addButton = builder.querySelector('[data-add-field]');
    const data = JSON.parse(builder.querySelector('[data-field-data]').textContent);
    let nextIndex = 0;

    function updateMoveControls() {
        const rows = [...list.children];
        rows.forEach((row, index) => {
            row.querySelector('[data-field-up]').disabled = index === 0;
            row.querySelector('[data-field-down]').disabled = index === rows.length - 1;
            const name = row.querySelector('[data-field-label]').value.trim() || 'field';
            row.querySelector('[data-field-up]').setAttribute('aria-label', `Move ${name} up`);
            row.querySelector('[data-field-down]').setAttribute('aria-label', `Move ${name} down`);
        });
        addButton.disabled = rows.length >= 30;
        suggestButton.disabled = rows.length >= 30 || !eventType.value;
    }

    function addField(field = {}) {
        if (list.children.length >= 30) return;

        const row = template.content.firstElementChild.cloneNode(true);
        const index = nextIndex++;
        const label = row.querySelector('[data-field-label]');
        const type = row.querySelector('[data-field-type]');
        const options = row.querySelector('[data-field-options]');
        const optionsWrapper = row.querySelector('[data-field-option-wrap]');
        const isRequired = row.querySelector('[data-field-required]');

        label.name = `fields[${index}][label]`;
        label.value = typeof field?.label === 'string' ? field.label : '';
        type.name = `fields[${index}][type]`;
        type.value = [...type.options].some((option) => option.value === field?.type) ? field.type : 'text';
        options.name = `fields[${index}][options]`;
        options.value = typeof field?.options === 'string' ? field.options : '';
        isRequired.name = `fields[${index}][required]`;
        isRequired.checked = field?.required === true || field?.required === '1' || field?.required === 1;

        function showOptions() {
            const hasChoices = data.choices.includes(type.value);
            optionsWrapper.hidden = !hasChoices;
            options.disabled = !hasChoices;
            options.required = hasChoices;
        }

        type.addEventListener('change', showOptions);
        label.addEventListener('change', updateMoveControls);
        row.querySelector('[data-field-up]').addEventListener('click', () => {
            if (row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
            updateMoveControls();
            (row.querySelector('[data-field-up]:not(:disabled)') || label).focus();
        });
        row.querySelector('[data-field-down]').addEventListener('click', () => {
            if (row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
            updateMoveControls();
            (row.querySelector('[data-field-down]:not(:disabled)') || label).focus();
        });
        row.querySelector('[data-field-remove]').addEventListener('click', () => {
            const nextRow = row.nextElementSibling || row.previousElementSibling;
            row.remove();
            updateMoveControls();
            (nextRow?.querySelector('[data-field-label]') || addButton).focus();
        });
        list.append(row);
        showOptions();
        updateMoveControls();
        return label;
    }

    function addSuggestions() {
        const existing = new Set([...list.querySelectorAll('[data-field-label]')].map((label) => label.value.trim().toLowerCase()));
        let added = 0;

        for (const suggestion of data.suggestions[eventType.value] || []) {
            if (!existing.has(suggestion.label.toLowerCase()) && addField(suggestion)) added++;
        }

        message.textContent = added
            ? `${added} suggested ${added === 1 ? 'field' : 'fields'} added. You can edit or remove any of them.`
            : 'All suggested fields are already on this form.';
    }

    function updateEventType() {
        const custom = eventType.value === 'other';
        customType.hidden = !custom;
        customType.querySelector('input').required = custom;
        updateMoveControls();
    }

    data.fields.forEach(addField);
    eventType.addEventListener('change', () => {
        updateEventType();
        if (!list.children.length && eventType.value) addSuggestions();
    });
    addButton.addEventListener('click', () => addField()?.focus());
    suggestButton.addEventListener('click', addSuggestions);
    updateEventType();
    builder.querySelector('[data-builder-save]').disabled = false;
}
