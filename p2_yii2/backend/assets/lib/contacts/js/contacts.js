/* Host-only inline editing. A scope is locked during each request; nothing is
 * presented as saved until the server confirms the write and returns a revision. */
(() => {
    'use strict';
    document.querySelectorAll('[data-saved-alert]').forEach(alert => {
        alert.querySelector('[data-close-alert]').addEventListener('click', () => alert.remove());
        window.setTimeout(() => alert.remove(), 6000);
    });
    document.querySelectorAll('[data-inline-scope]').forEach(scope => {
        const status = scope.querySelector('[data-inline-status]');
        let busy = false;
        let blocked = false;
        async function save(field, value) {
            if (busy || blocked) return false;
            busy = true;
            const controls = [...scope.querySelectorAll('input, select, button')]
                .filter(el => el.closest('[data-inline-scope]') === scope && !el.disabled);
            controls.forEach(el => { el.disabled = true; });
            scope.setAttribute('aria-busy', 'true');
            status.textContent = 'Saving…';
            status.classList.remove('text-danger');
            const body = new URLSearchParams({field, value, revision: scope.dataset.revision});
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const param = document.querySelector('meta[name="csrf-param"]')?.content;
            if (token && param) body.set(param, token);
            let confirmedResponse = false;
            try {
                const response = await fetch(scope.dataset.url, {
                    method: 'POST', credentials: 'same-origin',
                    headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, body
                });
                const result = await response.json();
                confirmedResponse = true;
                if (!response.ok || !result.revision) {
                    if (response.status === 409) blocked = true;
                    throw new Error(result.error || 'Unable to save. Reload before trying again.');
                }
                scope.dataset.revision = result.revision;
                status.textContent = 'Saved';
                return true;
            } catch (error) {
                // A lost response may follow a committed write. Force reload rather
                // than implying a retry with the old revision is safe.
                if (!confirmedResponse) blocked = true;
                status.textContent = !confirmedResponse
                    ? 'Unable to confirm save. Reload before trying again.'
                    : error.message || 'Unable to save. Reload before trying again.';
                status.classList.add('text-danger');
                return false;
            } finally {
                busy = false;
                scope.removeAttribute('aria-busy');
                if (!blocked) controls.forEach(el => { el.disabled = false; });
            }
        }
        [...scope.querySelectorAll('[data-inline-field]')]
            .filter(el => el.closest('[data-inline-scope]') === scope).forEach(select => {
            let previous = select.value;
            const tones = select.dataset.colourTones ? JSON.parse(select.dataset.colourTones) : null;
            const colour = () => {
                if (!tones) return;
                [...select.classList].filter(name => name.startsWith('sw-tone-'))
                    .forEach(name => select.classList.remove(name));
                select.classList.add(`sw-tone-${tones[select.value] || 'unset'}`);
            };
            colour();
            select.addEventListener('change', async () => {
                colour();
                if (await save(select.dataset.inlineField, select.value)) previous = select.value;
                else select.value = previous;
                colour();
            });
        });
        const picker = scope.querySelector('[data-categories]');
        if (!picker) return;
        const categories = JSON.parse(picker.dataset.categories);
        const selected = new Set(JSON.parse(picker.dataset.selected));
        const input = picker.querySelector('input');
        const pills = picker.querySelector('[data-category-pills]');
        const list = picker.querySelector('[role="listbox"]');
        let matches = [];
        let active = -1;
        function close() {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
        }
        function highlight(index) {
            active = index;
            [...list.children].forEach((el, i) => {
                el.classList.toggle('active', i === active);
                el.setAttribute('aria-selected', String(i === active));
            });
            if (active >= 0) {
                input.setAttribute('aria-activedescendant', list.children[active].id);
                list.children[active].scrollIntoView({block: 'nearest'});
            }
        }
        async function add(category) {
            if (busy || blocked) return;
            close();
            if (await save('category_add', category.id)) {
                selected.add(category.id);
                input.value = '';
                renderPills();
            }
            if (!blocked) input.focus();
        }
        function suggest() {
            if (busy || blocked) return;
            matches = categories.filter(c => c.active && !selected.has(c.id)
                && c.name.toLocaleLowerCase().includes(input.value.trim().toLocaleLowerCase()));
            active = -1;
            input.removeAttribute('aria-activedescendant');
            list.replaceChildren();
            for (const category of matches) {
                const option = document.createElement('div');
                option.className = 'list-group-item list-group-item-action';
                option.id = `sw-category-option-${category.id}`;
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', 'false');
                option.textContent = category.name;
                option.addEventListener('mousedown', event => event.preventDefault());
                option.addEventListener('click', () => add(category));
                list.append(option);
            }
            if (!matches.length) {
                const empty = document.createElement('div');
                empty.className = 'list-group-item text-muted';
                empty.textContent = 'No matching categories';
                list.append(empty);
            }
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }
        function renderPills() {
            pills.replaceChildren();
            for (const category of categories.filter(c => selected.has(c.id))) {
                const pill = document.createElement('span');
                pill.className = 'badge bg-light text-dark border d-inline-flex align-items-center gap-2';
                const label = document.createElement('span');
                label.textContent = category.name;
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'sw-category-remove';
                remove.textContent = '×';
                remove.setAttribute('aria-label', `Remove ${category.name}`);
                remove.addEventListener('click', async () => {
                    close();
                    if (await save('category_remove', category.id)) {
                        selected.delete(category.id);
                        renderPills();
                        input.focus();
                    }
                });
                pill.append(label, remove);
                pills.append(pill);
            }
        }
        input.addEventListener('input', suggest);
        input.addEventListener('focus', suggest);
        input.addEventListener('blur', close);
        input.addEventListener('keydown', event => {
            if (event.key === 'Escape') { event.preventDefault(); close(); }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (list.hidden) suggest();
                if (matches.length) highlight(active < 0
                    ? (event.key === 'ArrowDown' ? 0 : matches.length - 1)
                    : (active + (event.key === 'ArrowDown' ? 1 : -1) + matches.length) % matches.length);
            }
            if (event.key === 'Enter') {
                event.preventDefault();
                if (!list.hidden && matches[active]) add(matches[active]);
            }
        });
        renderPills();
    });
})();
