/**
 * UC PSC Global Inner Table Scrollbar
 *
 * Ensures every scrollable <table> wrapper across the application keeps its
 * purple <thead> 100% full-width edge-to-edge (never notched or clipped on the
 * right by a native OS scrollbar gutter) and renders sleek neutral-gray
 * floating scrollbars cleanly INSIDE the table body area.
 */

const MANAGED_ATTR = 'data-uc-table-scroll-bound';
const OVERFLOW_SELECTOR = [
    '.overflow-auto',
    '.overflow-y-auto',
    '.overflow-x-auto',
].join(',');

const instances = new Map();

function isTableScrollHost(el) {
    if (!(el instanceof HTMLElement)) return false;
    if (el.closest('[data-no-inner-scrollbar]')) return false;
    // Must directly wrap a <table>
    for (const child of el.children) {
        if (child.tagName === 'TABLE') {
            return true;
        }
    }
    return false;
}

function getDirectTable(el) {
    for (const child of el.children) {
        if (child.tagName === 'TABLE') {
            return child;
        }
    }
    return null;
}

function bindTableScrollbar(scrollEl) {
    if (scrollEl.getAttribute(MANAGED_ATTR) === '1' && instances.has(scrollEl)) {
        instances.get(scrollEl).update();
        return;
    }

    const parent = scrollEl.parentElement;
    if (!parent) return;

    scrollEl.setAttribute(MANAGED_ATTR, '1');
    scrollEl.classList.add('uc-table-scroll-host');

    // Ensure parent is positioned so inset scrollbar tracks align cleanly to scrollEl
    const parentStyle = window.getComputedStyle(parent);
    if (parentStyle.position === 'static') {
        parent.classList.add('uc-table-scroll-parent');
    }

    // Create vertical track + thumb
    const vTrack = document.createElement('div');
    vTrack.className = 'uc-table-vscroll-track';
    vTrack.setAttribute('aria-hidden', 'true');
    const vThumb = document.createElement('div');
    vThumb.className = 'uc-table-vscroll-thumb';
    vTrack.appendChild(vThumb);

    // Create horizontal track + thumb
    const hTrack = document.createElement('div');
    hTrack.className = 'uc-table-hscroll-track';
    hTrack.setAttribute('aria-hidden', 'true');
    const hThumb = document.createElement('div');
    hThumb.className = 'uc-table-hscroll-thumb';
    hTrack.appendChild(hThumb);

    parent.appendChild(vTrack);
    parent.appendChild(hTrack);

    let rafId = null;

    const update = () => {
        if (!scrollEl.isConnected || !parent.isConnected) {
            destroy();
            return;
        }

        const table = getDirectTable(scrollEl);
        if (!table) {
            vTrack.style.display = 'none';
            hTrack.style.display = 'none';
            scrollEl.classList.remove('uc-has-vscroll', 'uc-has-hscroll');
            return;
        }

        const clientH = scrollEl.clientHeight;
        const scrollH = scrollEl.scrollHeight;
        const clientW = scrollEl.clientWidth;
        const scrollW = scrollEl.scrollWidth;

        // If hidden (e.g., inactive Alpine tab/modal)
        if (clientH === 0 || clientW === 0) {
            vTrack.style.display = 'none';
            hTrack.style.display = 'none';
            return;
        }

        const hasV = scrollH - clientH > 2;
        const hasH = scrollW - clientW > 2;

        scrollEl.classList.toggle('uc-has-vscroll', hasV);
        scrollEl.classList.toggle('uc-has-hscroll', hasH);

        const thead = table.querySelector('thead');
        const theadH = thead ? thead.offsetHeight : 0;

        // Offset of scrollEl inside parent (works even when parent has a card title bar above scrollEl)
        const offsetTop = scrollEl.offsetTop;
        const offsetLeft = scrollEl.offsetLeft;
        const parentRightGap = Math.max(0, parent.clientWidth - (offsetLeft + scrollEl.offsetWidth));
        const parentBottomGap = Math.max(0, parent.clientHeight - (offsetTop + scrollEl.offsetHeight));

        if (hasV) {
            const topInset = theadH > 0 ? theadH + 6 : 6;
            const bottomInset = hasH ? 14 : 6;
            const trackHeight = Math.max(24, clientH - topInset - bottomInset);

            vTrack.style.display = 'block';
            vTrack.style.top = `${offsetTop + topInset}px`;
            vTrack.style.right = `${parentRightGap + 4}px`;
            vTrack.style.height = `${trackHeight}px`;

            const ratio = clientH / scrollH;
            const thumbH = Math.max(28, Math.round(trackHeight * ratio));
            const maxScrollTop = Math.max(1, scrollH - clientH);
            const maxThumbTop = Math.max(0, trackHeight - thumbH);
            const thumbTop = Math.round((scrollEl.scrollTop / maxScrollTop) * maxThumbTop);

            vThumb.style.height = `${thumbH}px`;
            vThumb.style.transform = `translateY(${thumbTop}px)`;
        } else {
            vTrack.style.display = 'none';
        }

        if (hasH) {
            const leftInset = 6;
            const rightInset = hasV ? 14 : 6;
            const trackWidth = Math.max(24, clientW - leftInset - rightInset);

            hTrack.style.display = 'block';
            hTrack.style.left = `${offsetLeft + leftInset}px`;
            hTrack.style.bottom = `${parentBottomGap + 4}px`;
            hTrack.style.width = `${trackWidth}px`;

            const ratio = clientW / scrollW;
            const thumbW = Math.max(32, Math.round(trackWidth * ratio));
            const maxScrollLeft = Math.max(1, scrollW - clientW);
            const maxThumbLeft = Math.max(0, trackWidth - thumbW);
            const thumbLeft = Math.round((scrollEl.scrollLeft / maxScrollLeft) * maxThumbLeft);

            hThumb.style.width = `${thumbW}px`;
            hThumb.style.transform = `translateX(${thumbLeft}px)`;
        } else {
            hTrack.style.display = 'none';
        }
    };

    const scheduleUpdate = () => {
        if (rafId !== null) return;
        rafId = window.requestAnimationFrame(() => {
            rafId = null;
            update();
        });
    };

    // Vertical thumb drag
    const onVThumbDown = (e) => {
        if (e.button !== 0) return;
        e.preventDefault();
        e.stopPropagation();

        vThumb.setPointerCapture(e.pointerId);
        vTrack.classList.add('is-dragging');

        const startClientY = e.clientY;
        const startScrollTop = scrollEl.scrollTop;
        const trackRect = vTrack.getBoundingClientRect();
        const zoomScale = vTrack.offsetHeight > 0 ? trackRect.height / vTrack.offsetHeight : 1;
        const trackH = vTrack.offsetHeight;
        const thumbH = vThumb.offsetHeight;
        const maxThumbTravel = Math.max(1, trackH - thumbH);
        const maxScrollTop = Math.max(1, scrollEl.scrollHeight - scrollEl.clientHeight);

        const onMove = (ev) => {
            const deltaCssPx = (ev.clientY - startClientY) / zoomScale;
            scrollEl.scrollTop = startScrollTop + (deltaCssPx / maxThumbTravel) * maxScrollTop;
        };

        const onUp = () => {
            vTrack.classList.remove('is-dragging');
            vThumb.removeEventListener('pointermove', onMove);
            vThumb.removeEventListener('pointerup', onUp);
            vThumb.removeEventListener('pointercancel', onUp);
        };

        vThumb.addEventListener('pointermove', onMove);
        vThumb.addEventListener('pointerup', onUp);
        vThumb.addEventListener('pointercancel', onUp);
    };

    // Click on vertical track jumps scroll position
    const onVTrackDown = (e) => {
        if (e.target === vThumb || e.button !== 0) return;
        e.preventDefault();
        const rect = vTrack.getBoundingClientRect();
        const clickRatio = Math.min(1, Math.max(0, (e.clientY - rect.top) / Math.max(1, rect.height)));
        scrollEl.scrollTop = clickRatio * (scrollEl.scrollHeight - scrollEl.clientHeight);
    };

    // Horizontal thumb drag
    const onHThumbDown = (e) => {
        if (e.button !== 0) return;
        e.preventDefault();
        e.stopPropagation();

        hThumb.setPointerCapture(e.pointerId);
        hTrack.classList.add('is-dragging');

        const startClientX = e.clientX;
        const startScrollLeft = scrollEl.scrollLeft;
        const trackRect = hTrack.getBoundingClientRect();
        const zoomScale = hTrack.offsetWidth > 0 ? trackRect.width / hTrack.offsetWidth : 1;
        const trackW = hTrack.offsetWidth;
        const thumbW = hThumb.offsetWidth;
        const maxThumbTravel = Math.max(1, trackW - thumbW);
        const maxScrollLeft = Math.max(1, scrollEl.scrollWidth - scrollEl.clientWidth);

        const onMove = (ev) => {
            const deltaCssPx = (ev.clientX - startClientX) / zoomScale;
            scrollEl.scrollLeft = startScrollLeft + (deltaCssPx / maxThumbTravel) * maxScrollLeft;
        };

        const onUp = () => {
            hTrack.classList.remove('is-dragging');
            hThumb.removeEventListener('pointermove', onMove);
            hThumb.removeEventListener('pointerup', onUp);
            hThumb.removeEventListener('pointercancel', onUp);
        };

        hThumb.addEventListener('pointermove', onMove);
        hThumb.addEventListener('pointerup', onUp);
        hThumb.addEventListener('pointercancel', onUp);
    };

    const onHTrackDown = (e) => {
        if (e.target === hThumb || e.button !== 0) return;
        e.preventDefault();
        const rect = hTrack.getBoundingClientRect();
        const clickRatio = Math.min(1, Math.max(0, (e.clientX - rect.left) / Math.max(1, rect.width)));
        scrollEl.scrollLeft = clickRatio * (scrollEl.scrollWidth - scrollEl.clientWidth);
    };

    scrollEl.addEventListener('scroll', scheduleUpdate, { passive: true });
    vThumb.addEventListener('pointerdown', onVThumbDown);
    vTrack.addEventListener('pointerdown', onVTrackDown);
    hThumb.addEventListener('pointerdown', onHThumbDown);
    hTrack.addEventListener('pointerdown', onHTrackDown);

    const resizeObserver = new ResizeObserver(scheduleUpdate);
    resizeObserver.observe(scrollEl);
    resizeObserver.observe(parent);
    const table = getDirectTable(scrollEl);
    if (table) {
        resizeObserver.observe(table);
    }

    const destroy = () => {
        if (rafId !== null) window.cancelAnimationFrame(rafId);
        scrollEl.removeEventListener('scroll', scheduleUpdate);
        vThumb.removeEventListener('pointerdown', onVThumbDown);
        vTrack.removeEventListener('pointerdown', onVTrackDown);
        hThumb.removeEventListener('pointerdown', onHThumbDown);
        hTrack.removeEventListener('pointerdown', onHTrackDown);
        resizeObserver.disconnect();
        vTrack.remove();
        hTrack.remove();
        instances.delete(scrollEl);
    };

    instances.set(scrollEl, { update: scheduleUpdate, destroy });
    scheduleUpdate();
}

function scanAndBind(root = document) {
    // Clean up any detached instances
    for (const [el, inst] of instances.entries()) {
        if (!el.isConnected) {
            inst.destroy();
        }
    }

    const candidates = root.querySelectorAll ? root.querySelectorAll(OVERFLOW_SELECTOR) : [];
    for (const el of candidates) {
        if (isTableScrollHost(el)) {
            bindTableScrollbar(el);
        }
    }
}

function initTableInnerScrollbars() {
    scanAndBind(document);

    window.addEventListener('resize', () => {
        for (const inst of instances.values()) {
            inst.update();
        }
    }, { passive: true });

    let mutationTimer = null;
    const isInternalScrollNode = (node) => {
        if (!(node instanceof HTMLElement)) return false;
        return (
            node.classList.contains('uc-table-vscroll-track') ||
            node.classList.contains('uc-table-vscroll-thumb') ||
            node.classList.contains('uc-table-hscroll-track') ||
            node.classList.contains('uc-table-hscroll-thumb') ||
            node.getAttribute(MANAGED_ATTR) === '1'
        );
    };

    const mo = new MutationObserver((records) => {
        let shouldScan = false;
        for (const rec of records) {
            if (isInternalScrollNode(rec.target)) continue;
            if (rec.type === 'childList') {
                const onlyOwnTracks =
                    [...rec.addedNodes, ...rec.removedNodes].every((n) => isInternalScrollNode(n));
                if (onlyOwnTracks) continue;
            }
            shouldScan = true;
            break;
        }
        if (!shouldScan || mutationTimer) return;
        mutationTimer = window.requestAnimationFrame(() => {
            mutationTimer = null;
            scanAndBind(document);
        });
    });

    mo.observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['style', 'class'],
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initTableInnerScrollbars);
} else {
    initTableInnerScrollbars();
}
