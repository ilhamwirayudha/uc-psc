/**
 * UC PSC Global Native Control Enhancer
 * ---------------------------------------------------------------------------
 * Otomatis meningkatkan tampilan kontrol bawaan browser agar 100% senada
 * dengan tema Modern Crisp UC PSC di seluruh halaman (internal & publik),
 * tanpa merusak DOM asli, Alpine.js x-model, @change, validasi, maupun guard:
 *   1. Single Date Picker  (<input type="date">) — kalender ungu + lompat tahun cepat
 *   2. 24-Hour Time Picker (<input type="time">) — jam & menit 24-jam
 *   3. Custom Select Popup (<select>)            — popover rounded-xl + pencarian otomatis
 *   4. Modern Dark Tooltip ([title])             — menggantikan tooltip bawaan browser
 */

(() => {
    if (typeof window === 'undefined' || window.__ucpscUiControlsInit) return;
    window.__ucpscUiControlsInit = true;

    const MONTH_NAMES = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    const SHORT_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const WEEKDAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    let activePopover = null; // { type, anchor, el, cleanup }
    let cachedZoomScale = null;

    /**
     * Kalibrasi rasio koordinat `position: fixed` terhadap `getBoundingClientRect()`
     * agar presisi 100% baik saat `html { zoom: 0.765 }` aktif maupun `zoom: 1`.
     */
    function getFixedCoordScale() {
        if (cachedZoomScale !== null) return cachedZoomScale;
        const probe = document.createElement('div');
        probe.style.cssText = 'position:fixed;left:100px;top:0;width:1px;height:1px;pointer-events:none;visibility:hidden;';
        document.body.appendChild(probe);
        const left = probe.getBoundingClientRect().left;
        probe.remove();
        cachedZoomScale = (left > 20 && left < 300) ? (left / 100) : 1;
        return cachedZoomScale;
    }

    window.addEventListener('resize', () => {
        cachedZoomScale = null;
        if (activePopover) positionPopover(activePopover.anchor, activePopover.el, activePopover.minWidth || 0);
    }, { passive: true });

    function positionPopover(anchor, popoverEl, minWidthCssPx = 0) {
        if (!anchor || !popoverEl || !anchor.isConnected) return;
        const scale = getFixedCoordScale();
        const rect = anchor.getBoundingClientRect();
        const vw = window.innerWidth;
        const vh = window.innerHeight;
        const gap = 6 * scale;
        const margin = 12 * scale;

        if (minWidthCssPx > 0) {
            const anchorCssW = rect.width / scale;
            popoverEl.style.minWidth = `${Math.max(anchorCssW, minWidthCssPx)}px`;
        }

        // Ukur dimensi aktual popover dalam visual px
        popoverEl.style.visibility = 'hidden';
        popoverEl.style.left = '0px';
        popoverEl.style.top = '0px';
        const popRect = popoverEl.getBoundingClientRect();

        let topVis = rect.bottom + gap;
        if (topVis + popRect.height > vh - margin && rect.top - gap - popRect.height >= margin) {
            topVis = rect.top - gap - popRect.height;
        } else if (topVis + popRect.height > vh - margin) {
            topVis = Math.max(margin, vh - margin - popRect.height);
        }

        let leftVis = rect.left;
        if (leftVis + popRect.width > vw - margin) {
            leftVis = Math.max(margin, rect.right - popRect.width);
        }
        if (leftVis < margin) {
            leftVis = margin;
        }

        popoverEl.style.left = `${Math.round(leftVis / scale)}px`;
        popoverEl.style.top = `${Math.round(topVis / scale)}px`;
        popoverEl.style.visibility = 'visible';
    }

    function dispatchControlEvents(el) {
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function closeActivePopover() {
        if (!activePopover) return;
        const { anchor, el, cleanup } = activePopover;
        activePopover = null;
        if (anchor) anchor.classList.remove('uc-control-open');
        if (cleanup) cleanup();
        if (el && el.parentNode) el.parentNode.removeChild(el);
    }

    // Tutup popover saat klik di luar, tekan Escape, atau scroll kontainer
    document.addEventListener('mousedown', (e) => {
        if (!activePopover) return;
        if (activePopover.el.contains(e.target) || activePopover.anchor === e.target || activePopover.anchor.contains(e.target)) {
            return;
        }
        closeActivePopover();
    }, true);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && activePopover) {
            e.preventDefault();
            e.stopPropagation();
            const anchor = activePopover.anchor;
            closeActivePopover();
            if (anchor && typeof anchor.focus === 'function') anchor.focus();
        }
    }, true);

    document.addEventListener('scroll', (e) => {
        if (!activePopover) return;
        if (activePopover.el.contains(e.target)) return;
        positionPopover(activePopover.anchor, activePopover.el, activePopover.minWidth || 0);
    }, true);

    /* =========================================================================
       1. UC PSC SINGLE DATE PICKER (<input type="date">)
       ========================================================================= */
    function parseIsoDate(str) {
        if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
        const [y, m, d] = str.split('-').map(Number);
        const dt = new Date(y, m - 1, d);
        return Number.isNaN(dt.getTime()) ? null : dt;
    }

    function toIsoDate(dt) {
        return `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
    }

    function openDatePicker(input) {
        if (input.disabled || input.readOnly || input.dataset.nativeDate === '1') return;
        if (activePopover && activePopover.anchor === input) {
            closeActivePopover();
            return;
        }
        closeActivePopover();

        const today = new Date();
        const todayIso = toIsoDate(today);
        const current = parseIsoDate(input.value);
        let viewYear = current ? current.getFullYear() : today.getFullYear();
        let viewMonth = current ? current.getMonth() : today.getMonth();
        let viewMode = 'days'; // 'days' | 'months' | 'years'
        let yearPageStart = Math.floor(viewYear / 12) * 12;

        const minIso = input.getAttribute('min') || '';
        const maxIso = input.getAttribute('max') || '';

        const pop = document.createElement('div');
        pop.className = 'uc-popover uc-datepicker-popover';
        pop.setAttribute('role', 'dialog');
        pop.setAttribute('aria-label', 'Pilih Tanggal');

        function isDisabledIso(iso) {
            if (minIso && iso < minIso) return true;
            if (maxIso && iso > maxIso) return true;
            return false;
        }

        function render() {
            const selectedIso = input.value || '';
            pop.innerHTML = '';

            // Header Navigasi
            const header = document.createElement('div');
            header.className = 'uc-dp-header';

            const prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.className = 'uc-dp-nav-btn';
            prevBtn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>';
            prevBtn.addEventListener('click', () => {
                if (viewMode === 'days') {
                    if (viewMonth === 0) { viewMonth = 11; viewYear--; } else { viewMonth--; }
                } else if (viewMode === 'months') {
                    viewYear--;
                } else {
                    yearPageStart -= 12;
                }
                render();
            });

            const titleBtn = document.createElement('button');
            titleBtn.type = 'button';
            titleBtn.className = 'uc-dp-title-btn';
            if (viewMode === 'days') {
                titleBtn.innerHTML = `<span>${MONTH_NAMES[viewMonth]} ${viewYear}</span><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="6 9 12 15 18 9"/></svg>`;
                titleBtn.addEventListener('click', () => {
                    viewMode = 'months';
                    render();
                });
            } else if (viewMode === 'months') {
                titleBtn.innerHTML = `<span>${viewYear}</span><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="6 9 12 15 18 9"/></svg>`;
                titleBtn.addEventListener('click', () => {
                    yearPageStart = Math.floor(viewYear / 12) * 12;
                    viewMode = 'years';
                    render();
                });
            } else {
                titleBtn.innerHTML = `<span>${yearPageStart} – ${yearPageStart + 11}</span>`;
                titleBtn.addEventListener('click', () => {
                    viewMode = 'days';
                    render();
                });
            }

            const nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = 'uc-dp-nav-btn';
            nextBtn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>';
            nextBtn.addEventListener('click', () => {
                if (viewMode === 'days') {
                    if (viewMonth === 11) { viewMonth = 0; viewYear++; } else { viewMonth++; }
                } else if (viewMode === 'months') {
                    viewYear++;
                } else {
                    yearPageStart += 12;
                }
                render();
            });

            header.append(prevBtn, titleBtn, nextBtn);
            pop.appendChild(header);

            // Body
            const body = document.createElement('div');
            body.className = 'uc-dp-body';

            if (viewMode === 'days') {
                const weekRow = document.createElement('div');
                weekRow.className = 'uc-dp-weekdays';
                WEEKDAYS.forEach((wd) => {
                    const span = document.createElement('span');
                    span.textContent = wd;
                    weekRow.appendChild(span);
                });
                body.appendChild(weekRow);

                const grid = document.createElement('div');
                grid.className = 'uc-dp-days';

                const firstOfMonth = new Date(viewYear, viewMonth, 1);
                const lastOfMonth = new Date(viewYear, viewMonth + 1, 0);
                const startWeekday = firstOfMonth.getDay();

                const cells = [];
                for (let i = startWeekday - 1; i >= 0; i--) {
                    const d = new Date(viewYear, viewMonth, -i);
                    cells.push({ iso: toIsoDate(d), day: d.getDate(), inMonth: false });
                }
                for (let day = 1; day <= lastOfMonth.getDate(); day++) {
                    const d = new Date(viewYear, viewMonth, day);
                    cells.push({ iso: toIsoDate(d), day, inMonth: true });
                }
                const trailing = (7 - (cells.length % 7)) % 7;
                for (let i = 1; i <= trailing; i++) {
                    const d = new Date(viewYear, viewMonth + 1, i);
                    cells.push({ iso: toIsoDate(d), day: d.getDate(), inMonth: false });
                }

                cells.forEach((cell) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.textContent = String(cell.day);
                    btn.className = 'uc-dp-day';
                    if (!cell.inMonth) btn.classList.add('is-outside');
                    if (cell.iso === todayIso) btn.classList.add('is-today');
                    if (cell.iso === selectedIso) btn.classList.add('is-selected');
                    if (isDisabledIso(cell.iso)) {
                        btn.disabled = true;
                        btn.classList.add('is-disabled');
                    } else {
                        btn.addEventListener('click', () => {
                            input.value = cell.iso;
                            dispatchControlEvents(input);
                            closeActivePopover();
                        });
                    }
                    grid.appendChild(btn);
                });
                body.appendChild(grid);
            } else if (viewMode === 'months') {
                const grid = document.createElement('div');
                grid.className = 'uc-dp-grid-3';
                SHORT_MONTHS.forEach((label, idx) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.textContent = label;
                    btn.className = 'uc-dp-pill-btn';
                    if (current && current.getFullYear() === viewYear && current.getMonth() === idx) {
                        btn.classList.add('is-selected');
                    } else if (today.getFullYear() === viewYear && today.getMonth() === idx) {
                        btn.classList.add('is-today');
                    }
                    btn.addEventListener('click', () => {
                        viewMonth = idx;
                        viewMode = 'days';
                        render();
                    });
                    grid.appendChild(btn);
                });
                body.appendChild(grid);
            } else {
                const grid = document.createElement('div');
                grid.className = 'uc-dp-grid-3';
                for (let y = yearPageStart; y < yearPageStart + 12; y++) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.textContent = String(y);
                    btn.className = 'uc-dp-pill-btn';
                    if (current && current.getFullYear() === y) {
                        btn.classList.add('is-selected');
                    } else if (today.getFullYear() === y) {
                        btn.classList.add('is-today');
                    }
                    btn.addEventListener('click', () => {
                        viewYear = y;
                        viewMode = 'months';
                        render();
                    });
                    grid.appendChild(btn);
                }
                body.appendChild(grid);
            }

            pop.appendChild(body);

            // Footer
            const footer = document.createElement('div');
            footer.className = 'uc-dp-footer';

            const clearBtn = document.createElement('button');
            clearBtn.type = 'button';
            clearBtn.className = 'uc-dp-clear-btn';
            clearBtn.textContent = 'Bersihkan';
            clearBtn.addEventListener('click', () => {
                input.value = '';
                dispatchControlEvents(input);
                closeActivePopover();
            });

            const todayBtn = document.createElement('button');
            todayBtn.type = 'button';
            todayBtn.className = 'uc-dp-today-btn';
            todayBtn.textContent = 'Hari Ini';
            if (isDisabledIso(todayIso)) {
                todayBtn.disabled = true;
            } else {
                todayBtn.addEventListener('click', () => {
                    input.value = todayIso;
                    dispatchControlEvents(input);
                    closeActivePopover();
                });
            }

            footer.append(clearBtn, todayBtn);
            pop.appendChild(footer);
        }

        render();
        document.body.appendChild(pop);
        input.classList.add('uc-control-open');
        positionPopover(input, pop, 286);
        activePopover = { type: 'date', anchor: input, el: pop, minWidth: 286 };
    }

    /* =========================================================================
       2. UC PSC 24-HOUR TIME PICKER (<input type="time">)
       ========================================================================= */
    function openTimePicker(input) {
        if (input.disabled || input.readOnly || input.dataset.nativeTime === '1') return;
        if (activePopover && activePopover.anchor === input) {
            closeActivePopover();
            return;
        }
        closeActivePopover();

        const raw = (input.value || '').trim();
        const match = raw.match(/^(\d{2}):(\d{2})/);
        let selHour = match ? match[1] : '09';
        let selMin = match ? match[2] : '00';

        const pop = document.createElement('div');
        pop.className = 'uc-popover uc-timepicker-popover';
        pop.setAttribute('role', 'dialog');
        pop.setAttribute('aria-label', 'Pilih Waktu');

        let isInternalCommit = false;
        function commitTime(hh, mm, closeAfter = false) {
            selHour = hh;
            selMin = mm;
            isInternalCommit = true;
            input.value = `${hh}:${mm}`;
            dispatchControlEvents(input);
            isInternalCommit = false;
            if (closeAfter) {
                closeActivePopover();
            } else {
                updateHighlights();
            }
        }

        // Header
        const header = document.createElement('div');
        header.className = 'uc-tp-header';
        header.innerHTML = '<span class="uc-tp-title">Pilih Waktu</span>';
        pop.appendChild(header);

        // 2-Column Scrollable Hour & Minute Selector
        const cols = document.createElement('div');
        cols.className = 'uc-tp-columns';

        const hourColWrap = document.createElement('div');
        hourColWrap.className = 'uc-tp-col-wrap';
        hourColWrap.innerHTML = '<div class="uc-tp-col-label">Jam</div>';
        const hourList = document.createElement('div');
        hourList.className = 'uc-tp-list custom-scrollbar';
        for (let h = 0; h < 24; h++) {
            const hh = String(h).padStart(2, '0');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'uc-tp-item';
            btn.dataset.hour = hh;
            btn.textContent = hh;
            btn.addEventListener('click', () => commitTime(hh, selMin, false));
            hourList.appendChild(btn);
        }
        hourColWrap.appendChild(hourList);

        const minColWrap = document.createElement('div');
        minColWrap.className = 'uc-tp-col-wrap';
        minColWrap.innerHTML = '<div class="uc-tp-col-label">Menit</div>';
        const minList = document.createElement('div');
        minList.className = 'uc-tp-list custom-scrollbar';
        for (let m = 0; m < 60; m++) {
            const mm = String(m).padStart(2, '0');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'uc-tp-item';
            btn.dataset.min = mm;
            btn.textContent = mm;
            btn.addEventListener('click', () => commitTime(selHour, mm, false));
            minList.appendChild(btn);
        }
        minColWrap.appendChild(minList);

        cols.append(hourColWrap, minColWrap);
        pop.appendChild(cols);

        // Footer
        const footer = document.createElement('div');
        footer.className = 'uc-dp-footer';

        const clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'uc-dp-clear-btn';
        clearBtn.textContent = 'Bersihkan';
        clearBtn.addEventListener('click', () => {
            input.value = '';
            dispatchControlEvents(input);
            closeActivePopover();
        });

        const doneBtn = document.createElement('button');
        doneBtn.type = 'button';
        doneBtn.className = 'uc-tp-done-btn';
        doneBtn.textContent = 'Terapkan';
        doneBtn.addEventListener('click', () => {
            syncFromInput();
            commitTime(selHour, selMin, true);
        });

        footer.append(clearBtn, doneBtn);
        pop.appendChild(footer);

        function updateHighlights() {
            hourList.querySelectorAll('.uc-tp-item').forEach((b) => {
                b.classList.toggle('is-selected', b.dataset.hour === selHour);
            });
            minList.querySelectorAll('.uc-tp-item').forEach((b) => {
                b.classList.toggle('is-selected', b.dataset.min === selMin);
            });
        }

        function scrollSelectedIntoView() {
            const selH = hourList.querySelector('.is-selected');
            if (selH) {
                hourList.scrollTop = Math.max(0, selH.offsetTop - (hourList.clientHeight - selH.offsetHeight) / 2);
            }
            const selM = minList.querySelector('.is-selected');
            if (selM) {
                minList.scrollTop = Math.max(0, selM.offsetTop - (minList.clientHeight - selM.offsetHeight) / 2);
            }
        }

        function syncFromInput() {
            if (isInternalCommit) return;
            const cur = (input.value || '').trim();
            const m = cur.match(/^(\d{2}):(\d{2})/);
            if (!m) return;
            if (m[1] !== selHour || m[2] !== selMin) {
                selHour = m[1];
                selMin = m[2];
                updateHighlights();
                scrollSelectedIntoView();
            }
        }

        function applyAndClose() {
            if (typeof input.blur === 'function') {
                input.blur();
            }
            syncFromInput();
            commitTime(selHour, selMin, true);
        }

        input.addEventListener('input', syncFromInput);
        input.addEventListener('change', syncFromInput);
        input.addEventListener('keyup', syncFromInput);

        updateHighlights();
        document.body.appendChild(pop);
        input.classList.add('uc-control-open');
        positionPopover(input, pop, 256);

        // Scroll jam & menit aktif ke tengah daftar
        requestAnimationFrame(scrollSelectedIntoView);

        activePopover = {
            type: 'time',
            anchor: input,
            el: pop,
            minWidth: 256,
            applyAndClose,
            cleanup: () => {
                input.removeEventListener('input', syncFromInput);
                input.removeEventListener('change', syncFromInput);
                input.removeEventListener('keyup', syncFromInput);
            },
        };
    }

    /* =========================================================================
       3. UC PSC CUSTOM SELECT DROPDOWN POPOVER (<select>)
       ========================================================================= */
    function isEnhanceableSelect(el) {
        if (!el || el.tagName !== 'SELECT') return false;
        if (el.multiple || (el.size && el.size > 1)) return false;
        if (el.disabled || el.dataset.nativeSelect === '1') return false;
        return true;
    }

    function openSelectPopover(select) {
        if (!isEnhanceableSelect(select)) return;
        if (activePopover && activePopover.anchor === select) {
            closeActivePopover();
            return;
        }
        closeActivePopover();

        const pop = document.createElement('div');
        pop.className = 'uc-popover uc-select-popover';
        pop.setAttribute('role', 'listbox');

        const allOptions = Array.from(select.options);
        const showSearch = allOptions.length >= 10;
        let query = '';
        let highlightedIdx = Math.max(0, select.selectedIndex);

        let searchInput = null;
        if (showSearch) {
            const searchWrap = document.createElement('div');
            searchWrap.className = 'uc-sel-search-wrap';
            searchInput = document.createElement('input');
            searchInput.type = 'text';
            searchInput.className = 'uc-sel-search-input';
            searchInput.placeholder = 'Cari pilihan...';
            searchInput.addEventListener('input', () => {
                query = searchInput.value.trim().toLowerCase();
                renderOptions();
            });
            searchWrap.appendChild(searchInput);
            pop.appendChild(searchWrap);
        }

        const listEl = document.createElement('div');
        listEl.className = 'uc-sel-list custom-scrollbar';
        pop.appendChild(listEl);

        function chooseOption(opt) {
            if (!opt || opt.disabled) return;
            const changed = select.selectedIndex !== opt.index || select.value !== opt.value;
            select.selectedIndex = opt.index;
            select.value = opt.value;
            closeActivePopover();
            if (changed) {
                dispatchControlEvents(select);
            }
            select.focus();
        }

        function renderOptions() {
            listEl.innerHTML = '';
            let visibleCount = 0;

            // Dukung <optgroup> maupun flat <option>
            const children = Array.from(select.children);
            const appendOptionItem = (opt) => {
                if (opt.hidden) return;
                const label = (opt.textContent || '').trim();
                if (query && !label.toLowerCase().includes(query)) return;
                visibleCount++;

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.role = 'option';
                btn.className = 'uc-sel-option';
                btn.dataset.optIndex = String(opt.index);
                const isSelected = opt.index === select.selectedIndex;
                btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                if (isSelected) btn.classList.add('is-selected');
                if (opt.disabled) {
                    btn.disabled = true;
                    btn.classList.add('is-disabled');
                }

                const textSpan = document.createElement('span');
                textSpan.className = 'uc-sel-option-label';
                textSpan.textContent = label || '—';
                btn.appendChild(textSpan);

                if (isSelected) {
                    const check = document.createElement('span');
                    check.className = 'uc-sel-check';
                    check.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
                    btn.appendChild(check);
                }

                btn.addEventListener('click', () => chooseOption(opt));
                listEl.appendChild(btn);
            };

            children.forEach((child) => {
                if (child.tagName === 'OPTGROUP') {
                    const groupOpts = Array.from(child.children).filter((o) => {
                        if (o.tagName !== 'OPTION' || o.hidden) return false;
                        return !query || (o.textContent || '').toLowerCase().includes(query);
                    });
                    if (groupOpts.length === 0) return;
                    const gLabel = document.createElement('div');
                    gLabel.className = 'uc-sel-group-label';
                    gLabel.textContent = child.label || '';
                    listEl.appendChild(gLabel);
                    groupOpts.forEach(appendOptionItem);
                } else if (child.tagName === 'OPTION') {
                    appendOptionItem(child);
                }
            });

            if (visibleCount === 0) {
                const empty = document.createElement('div');
                empty.className = 'uc-sel-empty';
                empty.textContent = 'Pilihan tidak ditemukan.';
                listEl.appendChild(empty);
            }
        }

        function onPopKeyDown(e) {
            if (!activePopover || activePopover.anchor !== select) return;
            const visibleBtns = Array.from(listEl.querySelectorAll('.uc-sel-option:not(:disabled)'));
            if (visibleBtns.length === 0) return;

            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                const currentPos = visibleBtns.findIndex((b) => Number(b.dataset.optIndex) === highlightedIdx);
                const nextPos = e.key === 'ArrowDown'
                    ? (currentPos + 1) % visibleBtns.length
                    : (currentPos <= 0 ? visibleBtns.length - 1 : currentPos - 1);
                highlightedIdx = Number(visibleBtns[nextPos].dataset.optIndex);
                visibleBtns.forEach((b) => b.classList.toggle('is-highlighted', Number(b.dataset.optIndex) === highlightedIdx));
                visibleBtns[nextPos].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const currentVisible = visibleBtns.find((b) => Number(b.dataset.optIndex) === highlightedIdx) || visibleBtns[0];
                const chosen = currentVisible ? select.options[Number(currentVisible.dataset.optIndex)] : null;
                if (chosen && !chosen.disabled) chooseOption(chosen);
            }
        }

        const selectMinWidth = showSearch ? 220 : 104;
        renderOptions();
        document.body.appendChild(pop);
        select.classList.add('uc-control-open');
        positionPopover(select, pop, selectMinWidth);

        document.addEventListener('keydown', onPopKeyDown, true);

        requestAnimationFrame(() => {
            const selectedBtn = listEl.querySelector('.uc-sel-option.is-selected');
            if (selectedBtn) selectedBtn.scrollIntoView({ block: 'nearest' });
            if (searchInput) searchInput.focus();
        });

        activePopover = {
            type: 'select',
            anchor: select,
            el: pop,
            minWidth: selectMinWidth,
            cleanup: () => document.removeEventListener('keydown', onPopKeyDown, true),
        };
    }

    // Delegasi event untuk <input type="date">, <input type="time">, dan <select>
    document.addEventListener('mousedown', (e) => {
        if (e.button !== 0) return;
        const target = e.target;
        if (!target || !(target instanceof HTMLElement)) return;

        if (target.tagName === 'SELECT' && isEnhanceableSelect(target)) {
            e.preventDefault();
            target.focus();
            openSelectPopover(target);
            return;
        }

        if (target.tagName === 'INPUT' && target.type === 'date' && !target.disabled && !target.readOnly && target.dataset.nativeDate !== '1') {
            e.preventDefault();
            target.focus();
            openDatePicker(target);
            return;
        }

        if (target.tagName === 'INPUT' && target.type === 'time' && !target.disabled && !target.readOnly && target.dataset.nativeTime !== '1') {
            // Jika klik pada area ikon jam kanan (40px terakhir) atau input kosong, langsung buka custom time picker
            const rect = target.getBoundingClientRect();
            const scale = getFixedCoordScale();
            const clickFromRight = (rect.right - e.clientX) / scale;
            if (clickFromRight <= 42 || !target.value) {
                e.preventDefault();
                target.focus();
                openTimePicker(target);
            } else {
                // Buka popover pendamping tanpa memblokir pengetikan langsung
                setTimeout(() => {
                    if (document.activeElement === target && (!activePopover || activePopover.anchor !== target)) {
                        openTimePicker(target);
                    }
                }, 0);
            }
        }
    }, true);

    function shouldBlockEnterFormSubmit(target) {
        if (!target || target.tagName !== 'INPUT') return false;
        const type = (target.type || 'text').toLowerCase();
        if (['submit', 'button', 'reset', 'search', 'checkbox', 'radio'].includes(type)) {
            return false;
        }
        if (type === 'time' || type === 'date') {
            return true;
        }
        const form = target.closest('form');
        if (!form) return false;
        if (form.dataset.enterSubmit === '1') return false;
        const method = (form.getAttribute('method') || 'get').toLowerCase();
        if (method !== 'post') return false;
        const action = (form.getAttribute('action') || '').toLowerCase();
        if (window.location.pathname === '/login' || action.endsWith('/login')) {
            return false;
        }
        return true;
    }

    document.addEventListener('keydown', (e) => {
        const target = e.target;
        if (!target || !(target instanceof HTMLElement)) return;

        if (target.tagName === 'SELECT' && isEnhanceableSelect(target)) {
            if (e.key === ' ' || e.key === 'Enter' || e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                if (!activePopover || activePopover.anchor !== target) {
                    e.preventDefault();
                    openSelectPopover(target);
                }
            }
            return;
        }

        if (target.tagName === 'INPUT' && target.type === 'time' && !target.disabled && !target.readOnly) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                if (activePopover && activePopover.type === 'time' && activePopover.anchor === target && typeof activePopover.applyAndClose === 'function') {
                    activePopover.applyAndClose();
                } else {
                    dispatchControlEvents(target);
                    target.blur();
                }
                return;
            }
            if (target.dataset.nativeTime !== '1' && (e.key === ' ' || e.key === 'ArrowDown')) {
                e.preventDefault();
                openTimePicker(target);
            }
            return;
        }

        if (target.tagName === 'INPUT' && target.type === 'date' && !target.disabled && !target.readOnly) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                if (activePopover && activePopover.type === 'date' && activePopover.anchor === target) {
                    closeActivePopover();
                }
                dispatchControlEvents(target);
                target.blur();
                return;
            }
            if (target.dataset.nativeDate !== '1' && (e.key === ' ' || e.key === 'ArrowDown')) {
                e.preventDefault();
                openDatePicker(target);
            }
            return;
        }

        if (e.key === 'Enter' && shouldBlockEnterFormSubmit(target)) {
            e.preventDefault();
            target.blur();
        }
    }, true);

    document.addEventListener('keypress', (e) => {
        const target = e.target;
        if (e.key === 'Enter' && target instanceof HTMLElement && shouldBlockEnterFormSubmit(target)) {
            e.preventDefault();
        }
    }, true);

    /* =========================================================================
       4. MODERN DARK TOOLTIP ENGINE (Menggantikan Tooltip Bawaan Browser [title])
       ========================================================================= */
    let tooltipEl = null;
    let tooltipTarget = null;
    let tooltipTimer = null;

    function ensureTooltipEl() {
        if (tooltipEl && tooltipEl.isConnected) return tooltipEl;
        tooltipEl = document.createElement('div');
        tooltipEl.className = 'uc-floating-tooltip';
        tooltipEl.setAttribute('role', 'tooltip');
        tooltipEl.innerHTML = '<span class="uc-floating-tooltip-text"></span><span class="uc-floating-tooltip-arrow"></span>';
        document.body.appendChild(tooltipEl);
        return tooltipEl;
    }

    function hideTooltip() {
        clearTimeout(tooltipTimer);
        tooltipTimer = null;
        if (tooltipTarget && tooltipTarget.dataset.ucSavedTitle !== undefined) {
            if (!tooltipTarget.getAttribute('title')) {
                tooltipTarget.setAttribute('title', tooltipTarget.dataset.ucSavedTitle);
            }
            delete tooltipTarget.dataset.ucSavedTitle;
        }
        tooltipTarget = null;
        if (tooltipEl) {
            tooltipEl.classList.remove('is-visible');
        }
    }

    function showTooltipFor(target) {
        if (!target || !target.isConnected) return;
        const text = (target.getAttribute('title') || target.dataset.ucSavedTitle || '').trim();
        if (!text) return;

        // Jangan duplikasi jika elemen sudah memiliki custom tooltip role="tooltip" di dalam kontainer .group
        const parentGroup = target.closest('.group');
        if (parentGroup && parentGroup.querySelector('[role="tooltip"]')) return;

        // Simpan lalu kosongkan attribute title agar browser tidak memunculkan kotak kuning/putih bawaan
        if (target.hasAttribute('title')) {
            target.dataset.ucSavedTitle = text;
            target.removeAttribute('title');
        }
        tooltipTarget = target;

        const el = ensureTooltipEl();
        el.querySelector('.uc-floating-tooltip-text').textContent = text;
        el.classList.remove('is-top', 'is-bottom', 'is-visible');

        const scale = getFixedCoordScale();
        const rect = target.getBoundingClientRect();
        const vw = window.innerWidth;
        const vh = window.innerHeight;
        const margin = 10 * scale;
        const gap = 8 * scale;

        el.style.left = '0px';
        el.style.top = '0px';
        const tipRect = el.getBoundingClientRect();

        // Default di atas elemen; balik ke bawah jika terlalu dekat tepi atas viewport
        let placeTop = rect.top - gap - tipRect.height >= margin;
        let topVis = placeTop ? (rect.top - gap - tipRect.height) : (rect.bottom + gap);
        if (!placeTop && topVis + tipRect.height > vh - margin) {
            placeTop = true;
            topVis = Math.max(margin, rect.top - gap - tipRect.height);
        }

        const anchorCenterX = rect.left + rect.width / 2;
        let leftVis = anchorCenterX - tipRect.width / 2;
        if (leftVis < margin) leftVis = margin;
        if (leftVis + tipRect.width > vw - margin) leftVis = Math.max(margin, vw - margin - tipRect.width);

        const arrow = el.querySelector('.uc-floating-tooltip-arrow');
        const arrowOffsetCss = Math.max(10, Math.min((tipRect.width / scale) - 10, (anchorCenterX - leftVis) / scale));
        arrow.style.left = `${Math.round(arrowOffsetCss)}px`;

        el.style.left = `${Math.round(leftVis / scale)}px`;
        el.style.top = `${Math.round(topVis / scale)}px`;
        el.classList.add(placeTop ? 'is-top' : 'is-bottom', 'is-visible');
    }

    function findTooltipHost(node) {
        if (!node || !(node instanceof Element)) return null;
        return node.closest('button[title], a[title], label[title], [data-uc-tooltip][title]');
    }

    document.addEventListener('pointerenter', (e) => {
        const host = findTooltipHost(e.target);
        if (!host) return;
        if (host === tooltipTarget) return;
        hideTooltip();
        // Simpan segera agar browser tidak sempat memunculkan native tooltip
        const rawTitle = (host.getAttribute('title') || '').trim();
        if (!rawTitle) return;
        host.dataset.ucSavedTitle = rawTitle;
        host.removeAttribute('title');
        tooltipTarget = host;
        tooltipTimer = setTimeout(() => {
            if (tooltipTarget === host) showTooltipFor(host);
        }, 160);
    }, true);

    document.addEventListener('pointerleave', (e) => {
        if (!tooltipTarget) return;
        if (e.target === tooltipTarget || (e.target instanceof Element && e.target.contains(tooltipTarget))) {
            hideTooltip();
        }
    }, true);

    document.addEventListener('mousedown', () => hideTooltip(), true);
    document.addEventListener('scroll', () => hideTooltip(), true);

    /* =========================================================================
     * 5. AUTO-FORMAT RUPIAH CURRENCY INPUT (Rp 250.000 / Rp 1.000.000)
     * ========================================================================= */
    function sanitizeRupiahDigits(raw) {
        let digits = String(raw ?? '').replace(/\D+/g, '');
        if (!digits) return '';
        return digits.replace(/^0+(?=\d)/, '');
    }

    function formatRupiahDisplay(raw) {
        const digits = sanitizeRupiahDigits(raw);
        if (!digits) return '';
        return 'Rp ' + digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function handleRupiahKeydown(e) {
        const el = e.target;
        if (!el || !(el instanceof HTMLInputElement)) return;

        // Bila Backspace tepat di belakang titik pemisah ribuan, hapus digit sebelum titiknya
        if (e.key === 'Backspace' && el.selectionStart === el.selectionEnd && el.selectionStart > 0) {
            const pos = el.selectionStart;
            if (el.value[pos - 1] === '.' && pos >= 2) {
                e.preventDefault();
                el.value = el.value.slice(0, pos - 2) + el.value.slice(pos);
                el.setSelectionRange(pos - 2, pos - 2);
                el.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
    }

    function applyRupiahMaskToElement(el) {
        if (!el || !(el instanceof HTMLInputElement)) return '';
        const prevVal = el.value || '';
        const selStart = typeof el.selectionStart === 'number' ? el.selectionStart : prevVal.length;
        const digitsBeforeCaret = prevVal.slice(0, selStart).replace(/\D+/g, '').length;

        const digits = sanitizeRupiahDigits(prevVal);
        const formatted = formatRupiahDisplay(digits);

        if (el.value !== formatted) {
            el.value = formatted;
        }

        if (document.activeElement === el && typeof el.setSelectionRange === 'function') {
            if (!formatted) {
                el.setSelectionRange(0, 0);
            } else if (digitsBeforeCaret <= 0) {
                el.setSelectionRange(3, 3);
            } else {
                let count = 0;
                let newPos = formatted.length;
                for (let i = 0; i < formatted.length; i++) {
                    if (/\d/.test(formatted[i])) {
                        count++;
                        if (count === digitsBeforeCaret) {
                            newPos = i + 1;
                            break;
                        }
                    }
                }
                el.setSelectionRange(newPos, newPos);
            }
        }

        return digits;
    }

    function syncRupiahTargets(root = document) {
        if (!root || !root.querySelectorAll) return;
        root.querySelectorAll('input[data-rupiah-target]').forEach((displayEl) => {
            const targetName = displayEl.getAttribute('data-rupiah-target');
            const form = displayEl.closest('form') || document;
            const hiddenEl = targetName ? form.querySelector(`input[type="hidden"][name="${targetName}"]`) : null;
            if (hiddenEl) {
                displayEl.value = formatRupiahDisplay(hiddenEl.value);
            } else if (displayEl.value) {
                displayEl.value = formatRupiahDisplay(displayEl.value);
            }
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.target instanceof HTMLInputElement && e.target.hasAttribute('data-rupiah-target')) {
            handleRupiahKeydown(e);
        }
    });

    document.addEventListener('input', (e) => {
        const el = e.target;
        if (!(el instanceof HTMLInputElement) || !el.hasAttribute('data-rupiah-target')) return;
        const digits = applyRupiahMaskToElement(el);
        const targetName = el.getAttribute('data-rupiah-target');
        const form = el.closest('form') || document;
        const hiddenEl = targetName ? form.querySelector(`input[type="hidden"][name="${targetName}"]`) : null;
        if (hiddenEl) {
            hiddenEl.value = digits;
            hiddenEl.dispatchEvent(new Event('input', { bubbles: true }));
            hiddenEl.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => syncRupiahTargets(document));
    } else {
        syncRupiahTargets(document);
    }

    window.ucpscRupiah = {
        sanitize: sanitizeRupiahDigits,
        format: formatRupiahDisplay,
        handleKeydown: handleRupiahKeydown,
        handleInput: applyRupiahMaskToElement,
        syncForm: syncRupiahTargets,
    };
})();
