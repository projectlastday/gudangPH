import './bootstrap';



window.initRichAutocomplete = function (root = document) {
    const inputs = root.querySelectorAll('[data-rich-autocomplete]');

    inputs.forEach(function (input) {
        if (input.dataset.richAutocompleteReady === 'true' || input.hasAttribute('readonly')) {
            return;
        }

        const listId = input.getAttribute('data-rich-autocomplete');
        const datalist = listId ? document.getElementById(listId) : null;
        const wrapper = input.closest('.relative');
        const hiddenInput = input.closest('label')?.querySelector('input[type="hidden"]');

        if (!datalist || !wrapper) {
            return;
        }

        input.dataset.richAutocompleteReady = 'true';
        input.setAttribute('autocomplete', 'off');
        wrapper.classList.add('rich-autocomplete-host');

        const options = Array.from(datalist.querySelectorAll('option')).map(function (option) {
            const value = option.value || '';
            const label = option.getAttribute('label') || '';
            const prefix = value ? `${value} — ` : '';

            return {
                value,
                meta: label.startsWith(prefix) ? label.slice(prefix.length) : label,
                barangId: option.getAttribute('data-barang-id') || '',
            };
        });

        const panel = document.createElement('div');
        panel.className = 'rich-autocomplete hidden';
        wrapper.appendChild(panel);

        let activeIndex = -1;
        let currentResults = [];

        function syncHiddenValue(selectedValue = '') {
            if (!hiddenInput) {
                return;
            }

            const exact = options.find(function (item) {
                return item.value === selectedValue;
            });

            hiddenInput.value = exact?.barangId || '';
        }

        function closePanel() {
            panel.classList.add('hidden');
            activeIndex = -1;
        }

        function openPanel() {
            if (!currentResults.length) {
                closePanel();
                return;
            }

            panel.classList.remove('hidden');
        }

        function renderResults(results) {
            currentResults = results;
            panel.innerHTML = '';
            panel.scrollTop = 0;

            if (!currentResults.length) {
                const empty = document.createElement('div');
                empty.className = 'rich-autocomplete__empty';
                empty.textContent = 'Barang tidak ditemukan.';
                panel.appendChild(empty);
                panel.classList.remove('hidden');
                activeIndex = -1;
                return;
            }

            currentResults.forEach(function (item, index) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'rich-autocomplete__option';

                if (index === activeIndex) {
                    button.classList.add('rich-autocomplete__option--active');
                }

                const title = document.createElement('span');
                title.className = 'rich-autocomplete__title';
                title.textContent = item.value;

                const meta = document.createElement('span');
                meta.className = 'rich-autocomplete__meta';
                meta.textContent = item.meta;

                button.appendChild(title);
                if (item.meta) {
                    button.appendChild(meta);
                }

                button.addEventListener('mousedown', function (event) {
                    event.preventDefault();
                    input.value = item.value;
                    syncHiddenValue(item.value);
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                    closePanel();
                });

                panel.appendChild(button);
            });

            openPanel();
        }

        function updateResults() {
            const query = input.value.trim().toLocaleLowerCase('id-ID');
            syncHiddenValue(input.value.trim());

            const ranked = options
                .map(function (item, index) {
                    const value = item.value.toLocaleLowerCase('id-ID');
                    const startsAt = value.indexOf(query);
                    const startsWith = startsAt === 0;
                    const contains = startsAt > 0;

                    return {
                        ...item,
                        index,
                        rank: !query ? 0 : (startsWith ? 0 : (contains ? 1 : 2)),
                        startsAt: startsAt === -1 ? Number.MAX_SAFE_INTEGER : startsAt,
                    };
                })
                .filter(function (item) {
                    return !query || item.rank < 2;
                })
                .sort(function (a, b) {
                    if (!query) {
                        return a.value.localeCompare(b.value, 'id-ID');
                    }

                    if (a.rank !== b.rank) {
                        return a.rank - b.rank;
                    }

                    if (a.startsAt !== b.startsAt) {
                        return a.startsAt - b.startsAt;
                    }

                    if (a.value.length !== b.value.length) {
                        return a.value.length - b.value.length;
                    }

                    return a.value.localeCompare(b.value, 'id-ID') || (a.index - b.index);
                })
                .map(function ({ index, rank, startsAt, ...item }) {
                    return item;
                });

            activeIndex = ranked.length ? 0 : -1;
            renderResults(ranked);
        }

        input.addEventListener('focus', updateResults);
        input.addEventListener('click', updateResults);
        input.addEventListener('input', updateResults);
        input.addEventListener('keydown', function (event) {
            if (panel.classList.contains('hidden') || !currentResults.length) {
                return;
            }

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                activeIndex = Math.min(activeIndex + 1, currentResults.length - 1);
                renderResults(currentResults);
                return;
            }

            if (event.key === 'ArrowUp') {
                event.preventDefault();
                activeIndex = Math.max(activeIndex - 1, 0);
                renderResults(currentResults);
                return;
            }

            if (event.key === 'Enter') {
                event.preventDefault();

                if (currentResults[activeIndex]) {
                    input.value = currentResults[activeIndex].value;
                    syncHiddenValue(currentResults[activeIndex].value);
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }

                closePanel();
                return;
            }

            if (event.key === 'Escape') {
                closePanel();
            }
        });

        input.addEventListener('blur', function () {
            window.setTimeout(closePanel, 120);
        });
    });
};

window.initSmartDatalist = function (root = document) {
    const inputs = root.querySelectorAll('input[list]');

    inputs.forEach(function (input) {
        if (input.dataset.smartDatalistReady === 'true') {
            return;
        }

        const listId = input.getAttribute('list');
        const datalist = listId ? document.getElementById(listId) : null;

        if (!datalist) {
            return;
        }

        input.dataset.smartDatalistReady = 'true';

        const originalOptions = Array.from(datalist.querySelectorAll('option')).map(function (option) {
            return {
                value: option.value,
                label: option.getAttribute('label') || '',
                text: option.textContent || '',
            };
        });

        function renderOptions(options) {
            datalist.innerHTML = '';

            options.forEach(function (item) {
                const option = document.createElement('option');
                option.value = item.value;

                if (item.label) {
                    option.setAttribute('label', item.label);
                }

                if (item.text) {
                    option.textContent = item.text;
                }

                datalist.appendChild(option);
            });
        }

        input.addEventListener('input', function () {
            const query = input.value.trim().toLocaleLowerCase('id-ID');

            if (!query) {
                renderOptions(originalOptions);
                return;
            }

            const ranked = originalOptions
                .map(function (item, index) {
                    const value = item.value.toLocaleLowerCase('id-ID');
                    const startsAt = value.indexOf(query);
                    const startsWith = startsAt === 0;
                    const contains = startsAt > 0;

                    return {
                        ...item,
                        index,
                        rank: startsWith ? 0 : (contains ? 1 : 2),
                        startsAt: startsAt === -1 ? Number.MAX_SAFE_INTEGER : startsAt,
                    };
                })
                .sort(function (a, b) {
                    if (!query) {
                        return a.value.localeCompare(b.value, 'id-ID');
                    }

                    if (a.rank !== b.rank) {
                        return a.rank - b.rank;
                    }

                    if (a.startsAt !== b.startsAt) {
                        return a.startsAt - b.startsAt;
                    }

                    if (a.value.length !== b.value.length) {
                        return a.value.length - b.value.length;
                    }

                    return a.value.localeCompare(b.value, 'id-ID') || (a.index - b.index);
                })
                .map(function ({ index, rank, startsAt, ...item }) {
                    return item;
                });

            renderOptions(ranked);
        });
    });
};

window.initAutoFilterForms = function (root = document) {
    const forms = root.querySelectorAll('form.filter-panel[method="GET"], form.filter-panel[method="get"]');

    function escapeSelectorValue(value) {
        if (window.CSS && typeof window.CSS.escape === 'function') {
            return window.CSS.escape(value);
        }

        return String(value).replace(/(["\\])/g, '\\$1');
    }

    forms.forEach(function (form) {
        if (form.dataset.autoFilterReady === 'true') {
            return;
        }

        form.dataset.autoFilterReady = 'true';

        let timeoutId = null;
        let requestId = 0;
        let activeController = null;

        function buildUrl() {
            const action = form.getAttribute('action') || window.location.pathname;
            const params = new URLSearchParams();
            const formData = new FormData(form);

            formData.forEach(function (value, key) {
                const normalized = typeof value === 'string' ? value.trim() : value;

                if (normalized === '' || normalized === null || normalized === undefined) {
                    return;
                }

                params.append(key, normalized);
            });

            const query = params.toString();
            return query ? `${action}?${query}` : action;
        }

        async function refreshSection(activeField = null) {
            const section = form.closest('section');
            const targetSelector = form.getAttribute('data-auto-filter-target') || '';
            const updateTarget = targetSelector
                ? section?.querySelector(targetSelector) || document.querySelector(targetSelector)
                : section;

            if (!section || !updateTarget || !window.fetch || !window.DOMParser) {
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                    return;
                }

                form.submit();
                return;
            }

            const currentRequestId = ++requestId;
            const url = buildUrl();
            const focusState = activeField
                ? {
                    id: activeField.id || '',
                    name: activeField.getAttribute('name') || '',
                    selectionStart: typeof activeField.selectionStart === 'number' ? activeField.selectionStart : null,
                    selectionEnd: typeof activeField.selectionEnd === 'number' ? activeField.selectionEnd : null,
                }
                : null;

            if (activeController) {
                activeController.abort();
            }

            activeController = new AbortController();
            updateTarget.classList.add('pointer-events-none', 'opacity-80');

            try {
                const response = await window.fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: activeController.signal,
                });

                if (!response.ok) {
                    throw new Error('Auto filter request failed.');
                }

                const html = await response.text();

                if (currentRequestId !== requestId) {
                    return;
                }

                const parsed = new window.DOMParser().parseFromString(html, 'text/html');
                const action = form.getAttribute('action') || '';
                const incomingForm = action
                    ? parsed.querySelector(`form.filter-panel[action="${escapeSelectorValue(action)}"]`)
                    : parsed.querySelector('form.filter-panel');
                const incomingSection = incomingForm ? incomingForm.closest('section') : null;
                const incomingTarget = targetSelector
                    ? parsed.querySelector(targetSelector)
                    : incomingSection;

                if (!incomingTarget) {
                    throw new Error('Filtered section not found.');
                }

                updateTarget.innerHTML = incomingTarget.innerHTML;
                window.history.replaceState({}, '', url);
                window.initPageEnhancements?.(updateTarget);

                if (focusState) {
                    let nextField = null;

                    if (focusState.id) {
                        nextField = document.querySelector(`#${escapeSelectorValue(focusState.id)}`);
                    }

                    if (!nextField && focusState.name) {
                        nextField = form.querySelector(`[name="${escapeSelectorValue(focusState.name)}"]`) || document.querySelector(`[name="${escapeSelectorValue(focusState.name)}"]`);
                    }

                    if (nextField && typeof nextField.focus === 'function') {
                        nextField.focus({ preventScroll: true });

                        if (typeof nextField.setSelectionRange === 'function' && focusState.selectionStart !== null && focusState.selectionEnd !== null) {
                            nextField.setSelectionRange(focusState.selectionStart, focusState.selectionEnd);
                        }
                    }
                }
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                window.location.assign(url);
            } finally {
                if (currentRequestId === requestId) {
                    updateTarget.classList.remove('pointer-events-none', 'opacity-80');
                }
            }
        }

        function scheduleSubmit(delay = 350, activeField = null) {
            window.clearTimeout(timeoutId);
            timeoutId = window.setTimeout(function () {
                refreshSection(activeField);
            }, delay);
        }

        form.querySelectorAll('input, select, textarea').forEach(function (field) {
            const type = (field.getAttribute('type') || '').toLowerCase();

            if (['hidden', 'submit', 'button', 'reset', 'file'].includes(type)) {
                return;
            }

            if (field.hasAttribute('readonly') || field.hasAttribute('disabled')) {
                return;
            }

            field.addEventListener('change', function () {
                const isInstantField = ['checkbox', 'radio', 'date'].includes(type) || field.tagName === 'SELECT';
                scheduleSubmit(isInstantField ? 0 : 250, field);
            });

            if (['checkbox', 'radio', 'date'].includes(type) || field.tagName === 'SELECT') {
                return;
            }

            field.addEventListener('input', function () {
                scheduleSubmit(900, field);
            });

            field.addEventListener('keydown', function (event) {
                if (event.key !== 'Enter') {
                    return;
                }

                event.preventDefault();
                scheduleSubmit(0, field);
            });
        });
    });
};

window.initInlineTogglePanels = function (root = document) {
    const buttons = root.querySelectorAll('[data-toggle-target]');

    buttons.forEach(function (button) {
        if (button.dataset.toggleReady === 'true') {
            return;
        }

        const targetSelector = button.getAttribute('data-toggle-target');
        const panel = targetSelector ? root.querySelector(targetSelector) || document.querySelector(targetSelector) : null;

        if (!panel) {
            return;
        }

        button.dataset.toggleReady = 'true';

        function setOpen(isOpen, options = {}) {
            panel.classList.toggle('hidden', !isOpen);
            button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

            const openText = button.getAttribute('data-toggle-open-text') || 'Tutup';
            const closedText = button.getAttribute('data-toggle-closed-text') || 'Tambah';
            button.textContent = isOpen ? openText : closedText;

            if (isOpen && options.focus !== false) {
                const firstField = panel.querySelector('input:not([type="hidden"]):not([disabled]), textarea:not([disabled]), select:not([disabled])');

                window.requestAnimationFrame(function () {
                    firstField?.focus({ preventScroll: true });
                });
            }
        }

        button.addEventListener('click', function () {
            const isOpen = !panel.classList.contains('hidden');
            setOpen(!isOpen);
        });

        panel.querySelectorAll('[data-kategori-toggle-close], [data-toggle-close]').forEach(function (closeButton) {
            closeButton.addEventListener('click', function () {
                setOpen(false, { focus: false });
            });
        });

        setOpen(!panel.classList.contains('hidden'), { focus: false });
    });
};

window.initTableTruncateControls = function (root = document) {
    const tableWraps = Array.from(root.querySelectorAll('.brand-table-wrap'));

    if (!tableWraps.length) {
        return;
    }

    const storageKey = 'gudangph-table-rows-per-page';
    const instances = [];

    function getSavedRowsPerPage() {
        const raw = window.localStorage.getItem(storageKey) || '';
        const parsed = Number.parseInt(raw, 10);

        return Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
    }

    function updateAllInputs(value) {
        root.querySelectorAll('.table-truncate-toolbar__input').forEach(function (input) {
            input.value = value > 0 ? String(value) : '0';
        });
    }

    function renderInstance(instance) {
        const { rows, input, prevButton, nextButton, pageLabel } = instance;
        const rowsPerPage = instance.rowsPerPage;
        const totalRows = rows.length;

        if (rowsPerPage === 0 || totalRows === 0) {
            rows.forEach(function (row) {
                row.style.removeProperty('display');
            });

            instance.currentPage = 1;
            prevButton.disabled = true;
            nextButton.disabled = true;
            pageLabel.textContent = totalRows === 0 ? '0 / 0' : '1 / 1';
            input.value = '0';
            return;
        }

        const totalPages = Math.max(1, Math.ceil(totalRows / rowsPerPage));
        instance.currentPage = Math.min(Math.max(instance.currentPage, 1), totalPages);

        const startIndex = (instance.currentPage - 1) * rowsPerPage;
        const endIndex = startIndex + rowsPerPage;

        rows.forEach(function (row, index) {
            if (index >= startIndex && index < endIndex) {
                row.style.removeProperty('display');
            } else {
                row.style.display = 'none';
            }
        });

        prevButton.disabled = instance.currentPage <= 1;
        nextButton.disabled = instance.currentPage >= totalPages;
        pageLabel.textContent = totalPages > 0 ? `${instance.currentPage} / ${totalPages}` : '0 / 0';
        input.value = String(rowsPerPage);
    }

    function applyRowsPerPage(rowsPerPage) {
        instances.forEach(function (instance) {
            instance.rowsPerPage = rowsPerPage;
            instance.currentPage = 1;
            renderInstance(instance);
        });

        updateAllInputs(rowsPerPage);
    }

    function saveAndApply(rawValue) {
        const parsed = Number.parseInt(rawValue || '0', 10);
        const safeValue = Number.isFinite(parsed) && parsed > 0 ? parsed : 0;

        if (safeValue > 0) {
            window.localStorage.setItem(storageKey, String(safeValue));
        } else {
            window.localStorage.removeItem(storageKey);
        }

        applyRowsPerPage(safeValue);
    }

    tableWraps.forEach(function (wrap) {
        const table = wrap.querySelector('.brand-table');
        const rows = table ? Array.from(table.querySelectorAll('tbody tr')) : [];

        if (!table || wrap.nextElementSibling?.matches('[data-table-truncate-toolbar]')) {
            return;
        }

        const toolbar = document.createElement('div');
        toolbar.className = 'table-truncate-toolbar';
        toolbar.setAttribute('data-table-truncate-toolbar', 'true');
        toolbar.innerHTML = `
            <div class="table-truncate-toolbar__field">
                <button type="button" class="table-truncate-toolbar__button" data-page-prev>Sebelumnya</button>
                <input type="number" min="0" step="1" inputmode="numeric" class="table-truncate-toolbar__input" value="0" aria-label="Jumlah baris per halaman">
                <span class="table-truncate-toolbar__page" data-page-label>1 / 1</span>
                <button type="button" class="table-truncate-toolbar__button" data-page-next>Berikutnya</button>
            </div>
        `;

        wrap.insertAdjacentElement('afterend', toolbar);

        const instance = {
            rows,
            input: toolbar.querySelector('.table-truncate-toolbar__input'),
            prevButton: toolbar.querySelector('[data-page-prev]'),
            nextButton: toolbar.querySelector('[data-page-next]'),
            pageLabel: toolbar.querySelector('[data-page-label]'),
            rowsPerPage: getSavedRowsPerPage(),
            currentPage: 1,
        };

        instance.input.value = instance.rowsPerPage > 0 ? String(instance.rowsPerPage) : '0';

        instance.input.addEventListener('input', function () {
            saveAndApply(instance.input.value);
        });

        instance.prevButton.addEventListener('click', function () {
            if (instance.currentPage <= 1) {
                return;
            }

            instance.currentPage -= 1;
            renderInstance(instance);
        });

        instance.nextButton.addEventListener('click', function () {
            if (instance.rowsPerPage === 0) {
                return;
            }

            const totalPages = Math.max(1, Math.ceil(instance.rows.length / instance.rowsPerPage));

            if (instance.currentPage >= totalPages) {
                return;
            }

            instance.currentPage += 1;
            renderInstance(instance);
        });

        instances.push(instance);
    });

    applyRowsPerPage(getSavedRowsPerPage());
};

window.initPageEnhancements = function (root = document) {

    window.initRichAutocomplete?.(root);
    window.initSmartDatalist?.(root);
    window.initInlineTogglePanels?.(root);
    window.initAutoFilterForms?.(root);
    window.initTableTruncateControls?.(root);
};

document.addEventListener('DOMContentLoaded', function () {
    function runHeavyPageInit() {
        window.initPageEnhancements?.();
    }

    if ('requestIdleCallback' in window) {
        window.requestIdleCallback(runHeavyPageInit, { timeout: 250 });
    } else {
        window.requestAnimationFrame(function () {
            window.setTimeout(runHeavyPageInit, 0);
        });
    }

    const accountRoot = document.querySelector('[data-account-dropdown]');
    const accountTrigger = document.querySelector('[data-account-trigger]');
    const accountMenu = document.querySelector('[data-account-menu]');
    const root = document.getElementById('ai-chat-root');
    const openButton = document.getElementById('ai-chat-open');
    const closeButton = document.getElementById('ai-chat-close');
    const backdrop = document.getElementById('ai-chat-backdrop');
    const form = document.getElementById('ai-chat-form');
    const input = document.getElementById('ai-chat-input');
    const messages = document.getElementById('ai-chat-messages');
    const sendButton = document.getElementById('ai-chat-send');
    const status = document.getElementById('ai-chat-status');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    if (accountRoot && accountTrigger && accountMenu) {
        function tutupDropdownAkun() {
            accountMenu.classList.add('hidden');
            accountTrigger.setAttribute('aria-expanded', 'false');
        }

        accountTrigger.addEventListener('click', function () {
            const isHidden = accountMenu.classList.contains('hidden');
            accountMenu.classList.toggle('hidden');
            accountTrigger.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        });

        document.addEventListener('click', function (event) {
            if (!accountRoot.contains(event.target)) {
                tutupDropdownAkun();
            }
        });
    }

    if (!root || !openButton || !closeButton || !backdrop || !form || !input || !messages || !sendButton) {
        return;
    }

    function bukaChat() {
        root.hidden = false;
        root.classList.remove('hidden');
        root.setAttribute('aria-hidden', 'false');
        setTimeout(() => input.focus(), 50);
    }

    function tutupChat() {
        root.hidden = true;
        root.classList.add('hidden');
        root.setAttribute('aria-hidden', 'true');
    }

    function tambahPesan(role, text, isTyping = false) {
        const row = document.createElement('div');
        row.className = 'ai-chat__message ' + (role === 'user' ? 'ai-chat__message--user' : 'ai-chat__message--ai');

        const bubble = document.createElement('div');
        bubble.className = 'ai-chat__bubble ' + (role === 'user' ? 'ai-chat__bubble--user' : 'ai-chat__bubble--ai');

        if (isTyping) {
            bubble.innerHTML = '<div class="ai-chat__typing"><span></span><span></span><span></span></div>';
        } else {
            bubble.textContent = text;
        }

        row.appendChild(bubble);
        messages.appendChild(row);
        messages.scrollTop = messages.scrollHeight;

        return row;
    }

    async function kirimPesan(pesan) {
        const typing = tambahPesan('ai', '', true);
        sendButton.disabled = true;
        status.textContent = 'Sedang memproses...';

        try {
            const response = await fetch('/ai-chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf || '',
                },
                body: JSON.stringify({ pesan }),
            });

            const data = await response.json();
            typing.remove();
            tambahPesan('ai', data.jawaban || 'Maaf, jawaban belum tersedia.');
            status.textContent = 'Online · Gemini 2.5 Flash';
        } catch (error) {
            typing.remove();
            tambahPesan('ai', 'Chat AI belum bisa menjawab sekarang. Coba lagi.');
            status.textContent = 'Koneksi chat bermasalah';
        } finally {
            sendButton.disabled = false;
        }
    }

    openButton.addEventListener('click', bukaChat);
    closeButton.addEventListener('click', tutupChat);
    backdrop.addEventListener('click', tutupChat);

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        const pesan = input.value.trim();

        if (!pesan) {
            return;
        }

        tambahPesan('user', pesan);
        input.value = '';
        kirimPesan(pesan);
    });

    input.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });
});
