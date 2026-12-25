'use strict';

if (!('commandForElement' in HTMLButtonElement.prototype)) {
    // Delegation also covers dialogs loaded after a search.
    document.addEventListener('click', event => {
        const button = event.target.closest('button[commandfor]');
        if (!button) return;
        const dialog = document.getElementById(button.getAttribute('commandfor'));
        if (button.getAttribute('command') === 'show-modal') dialog.showModal();
        if (button.getAttribute('command') === 'close') dialog.close();
    });
}

document.querySelectorAll('dialog').forEach(dialog => {
    if (dialog.hasAttribute('data-open') || dialog.querySelector('[role="alert"]')) dialog.showModal();
});

const toastStack = document.querySelector('.toast-stack');
const toastTemplate = document.querySelector('#toast-template');

function bindToastMotion(toast, duration) {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const entrance = !reduceMotion && toast.animate([
        { transform: 'translateX(calc(100% + 28px))', opacity: 0 },
        { transform: 'translateX(0)', opacity: 1 }
    ], { duration: 320, easing: 'cubic-bezier(.2,.8,.24,1)' });
    let countdown;
    let drag;
    let hovering = false;
    let closing = false;

    function dismiss(direction = 1) {
        if (closing) return;
        closing = true;
        countdown?.pause();
        if (reduceMotion) {
            toast.remove();
            return;
        }
        const exit = toast.animate([
            { transform: 'translateX(' + direction * 115 + '%)', opacity: 0 }
        ], { duration: 200, easing: 'ease-in', fill: 'forwards' });
        exit.onfinish = () => toast.remove();
    }
    toast.querySelector('button').addEventListener('click', () => dismiss());

    // The progress bar is the timer. Pausing it preserves the exact remaining time.
    function syncCountdown() {
        if (!countdown || closing || countdown.playState === 'finished') return;
        if (hovering || drag || toast.matches(':focus-within')) countdown.pause();
        else countdown.play();
    }

    if (duration) {
        const bar = document.createElement('span');
        bar.className = 'toast-progress';
        bar.setAttribute('aria-hidden', 'true');
        toast.append(bar);
        countdown = bar.animate([{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }], {
            duration, fill: 'forwards', easing: reduceMotion ? 'steps(10)' : 'linear'
        });
        countdown.onfinish = () => dismiss();
        toast.addEventListener('pointerenter', event => {
            hovering = event.pointerType === 'mouse';
            syncCountdown();
        });
        toast.addEventListener('pointerleave', () => {
            hovering = false;
            syncCountdown();
        });
        toast.addEventListener('focusin', syncCountdown);
        toast.addEventListener('focusout', syncCountdown);
    }

    toast.addEventListener('pointerdown', event => {
        if (closing || !event.isPrimary || event.button !== 0 || event.target.closest('button')) return;
        drag = { id: event.pointerId, x: event.clientX, y: event.clientY, offset: 0 };
        toast.setPointerCapture(event.pointerId);
        syncCountdown();
    });
    toast.addEventListener('pointermove', event => {
        if (event.pointerId !== drag?.id) return;
        const dx = event.clientX - drag.x;
        if (!drag.offset && Math.abs(dx) < Math.max(5, Math.abs(event.clientY - drag.y))) return;
        if (!drag.offset && entrance) entrance.cancel();
        drag.offset = dx;
        toast.classList.add('is-dragging');
        toast.style.transform = 'translateX(' + dx + 'px)';
        toast.style.opacity = Math.max(0.28, 1 - Math.abs(dx) / toast.offsetWidth);
    });
    function endDrag(event) {
        if (event.pointerId !== drag?.id) return;
        const { offset } = drag;
        drag = null;
        if (event.type === 'pointerup' && Math.abs(offset) >= toast.offsetWidth * 0.28) {
            dismiss(Math.sign(offset));
            return;
        }
        toast.classList.remove('is-dragging');
        toast.style.removeProperty('transform');
        toast.style.removeProperty('opacity');
        syncCountdown();
    }
    toast.addEventListener('pointerup', endDrag);
    toast.addEventListener('pointercancel', endDrag);
    toast.addEventListener('lostpointercapture', endDrag);
}

// Native dialogs sit above the page. Keep the same viewport position inside their top layer.
function dialogToastStack(dialog) {
    let stack = dialog.querySelector('.toast-stack');
    if (stack) return stack;
    stack = toastStack.cloneNode(false);
    dialog.append(stack);
    const reserveSpace = new ResizeObserver(() => {
        if (stack.childElementCount) {
            dialog.style.setProperty('--toast-space', Math.ceil(stack.getBoundingClientRect().bottom) + 'px');
        } else {
            dialog.style.removeProperty('--toast-space');
        }
    });
    reserveSpace.observe(stack);
    dialog.addEventListener('close', () => {
        reserveSpace.disconnect();
        dialog.style.removeProperty('--toast-space');
        stack.remove();
    }, { once: true });
    return stack;
}

function showToast(message, type = 'error', source = null) {
    if (!message || !toastStack || !toastTemplate) return;
    const dialog = document.querySelector('dialog[open]');
    const stack = dialog ? dialogToastStack(dialog) : toastStack;
    if ([...stack.querySelectorAll('.toast-copy p')].some(item => item.textContent === message)) return;

    const toast = toastTemplate.content.firstElementChild.cloneNode(true);
    const copy = toast.querySelector('.toast-copy');
    toast.classList.add(type);
    copy.setAttribute('role', type === 'error' ? 'alert' : 'status');
    copy.querySelector('strong').textContent = { success: 'Success', warning: 'Warning', error: 'Error' }[type] || 'Information';
    if (stack.children.length >= 3) stack.firstElementChild.remove();
    stack.append(toast);
    copy.querySelector('p').textContent = message;
    // Validation errors in a dialog stay visible until dismissed.
    bindToastMotion(toast, source?.closest('dialog') ? 0 : type === 'success' ? 4000 : 7000);
}

// Keep detailed form errors inline and leave the original messages intact without JavaScript.
document.querySelectorAll('[data-toast]').forEach(source => {
    showToast(source.dataset.summary || source.textContent.trim(), source.dataset.toast, source);
    if (!source.dataset.summary) source.hidden = true;
});
window.addEventListener('pagehide', () => toastStack?.replaceChildren());

function bindProductEditor(results) {
    // A direct edit link or a failed save renders the dialog on the first request.
    if (document.querySelector('#edit-product')) {
        const list = new URL(location.href);
        list.searchParams.delete('edit');
        history.replaceState(history.state, '', list);
    }
    document.addEventListener('close', event => {
        if (event.target.id === 'edit-product') event.target.remove();
    }, true);

    let pending;
    results.addEventListener('click', async event => {
        const link = event.target.closest('a[data-edit-product]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        pending?.abort();
        pending = new AbortController();
        const { signal } = pending;
        const status = document.querySelector('.search-status');
        link.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(link.href, {
                headers: { 'X-URPhone-Dialog': 'edit' }, signal
            });
            if (signal.aborted) return;
            if (response.redirected || response.status === 403) {
                showToast('Session ended. Sign in again to edit products.');
                return;
            }
            if (!response.ok) throw new Error('Product unavailable');
            const template = document.createElement('template');
            template.innerHTML = await response.text();
            if (signal.aborted) return;
            status.textContent = '';
            if (!link.isConnected || document.querySelector('dialog[open]')) return;
            const dialog = template.content.querySelector('#edit-product');
            if (!dialog) throw new Error('Missing product form');
            results.after(dialog);
            dialog.showModal();
        } catch (error) {
            if (!signal.aborted) showToast('Could not load this product. Refresh and try again.');
        } finally {
            link.removeAttribute('aria-busy');
        }
    });
}

if (document.querySelector('#add-product') && window.fetch && window.AbortController) {
    bindProductEditor(document.querySelector('#search-results'));
}

document.querySelector('.print-invoice-btn')?.addEventListener('click', () => window.print());
document.addEventListener('submit', event => {
    const prompt = event.submitter?.dataset.confirm;
    if (prompt && !window.confirm(prompt)) event.preventDefault();
});
document.querySelectorAll('.cart-qty-input').forEach(input => {
    input.addEventListener('change', () => {
        if (input.checkValidity()) input.form.requestSubmit();
    });
});

const slides = document.querySelectorAll('.slider-image');
const dots = document.querySelectorAll('.slider-dots .dot');
if (slides.length > 1) {
    let active = 0;
    const showSlide = index => {
        active = (index + slides.length) % slides.length;
        document.querySelector('#slider-track').style.transform = 'translateX(-' + active * 100 + '%)';
        slides.forEach((slide, i) => slide.parentElement.inert = i !== active);
        dots.forEach((dot, i) => dot.classList.toggle('active', i === active));
    };
    document.querySelector('.slider-prev').addEventListener('click', () => showSlide(active - 1));
    document.querySelector('.slider-next').addEventListener('click', () => showSlide(active + 1));
    dots.forEach((dot, index) => dot.addEventListener('click', () => showSlide(index)));
} else {
    document.querySelectorAll('.slider-arrow').forEach(button => button.remove());
}

function bindPhotoPreview(dialog) {
    const title = dialog.querySelector('h2');
    const navigation = dialog.querySelector('.preview-navigation');
    const counter = navigation.querySelector('span');
    const stage = dialog.querySelector('.preview-stage');
    const zoom = stage.querySelector('button');
    const image = zoom.querySelector('img');
    const unavailable = stage.querySelector('[role="status"]');
    let photos = [];
    let current = 0;

    function show(index) {
        current = (index + photos.length) % photos.length;
        const source = photos[current].querySelector('img');
        title.textContent = source.alt;
        navigation.hidden = photos.length === 1;
        counter.textContent = (current + 1) + ' / ' + photos.length;
        zoom.setAttribute('aria-pressed', 'false');
        zoom.hidden = false;
        unavailable.hidden = true;
        image.alt = source.alt;
        image.src = source.currentSrc || source.src;
    }

    // The admin table and edit form can both be replaced without a page load.
    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-preview]');
        if (!trigger || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        photos = [...trigger.closest('[data-gallery]').querySelectorAll('[data-preview]')];
        show(photos.indexOf(trigger));
        dialog.showModal();
    });
    navigation.addEventListener('click', event => {
        const button = event.target.closest('[data-step]');
        if (button) show(current + Number(button.dataset.step));
    });
    dialog.addEventListener('keydown', event => {
        if (photos.length < 2 || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        show(current + (event.key === 'ArrowRight' ? 1 : -1));
    });
    zoom.addEventListener('click', event => {
        const enlarge = zoom.getAttribute('aria-pressed') === 'false';
        zoom.setAttribute('aria-pressed', String(enlarge));
        if (enlarge) {
            const x = event.detail ? event.offsetX : stage.clientWidth / 2;
            const y = event.detail ? event.offsetY : stage.clientHeight / 2;
            stage.scrollTo(x * 2 - stage.clientWidth / 2, y * 2 - stage.clientHeight / 2);
        }
    });
    image.addEventListener('error', () => {
        zoom.hidden = true;
        unavailable.hidden = false;
    });
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => { photos = []; });
}

const photoPreview = document.querySelector('#photo-preview');
if (photoPreview) bindPhotoPreview(photoPreview);

document.addEventListener('click', event => {
    const button = event.target.closest('[data-add-image]');
    if (!button) return;
    const slots = button.form.querySelector('[data-photo-slots]');
    const newSlot = slots.firstElementChild.cloneNode(true);
    newSlot.querySelector('[data-preview]')?.remove();
    newSlot.querySelectorAll('input').forEach(input => {
        input.name = input.name.replace(/\[\d+\]/, '[' + slots.children.length + ']');
        input.value = '';
        input.checked = false;
    });
    slots.append(newSlot);
    newSlot.querySelector('input').focus();
});

function renderReports() {
    document.querySelectorAll('canvas[data-chart]').forEach(canvas => {
        const section = canvas.closest('section');
        const rows = [...section.querySelectorAll('.report-bar')];
        canvas.parentElement.hidden = false;
        new Chart(canvas, {
            type: canvas.dataset.chart,
            data: {
                labels: rows.map(row => row.dataset.label),
                datasets: [{
                    label: section.querySelector('h2').textContent,
                    data: rows.map(row => Number(row.dataset.value)),
                    backgroundColor: ['#ed4d2d','#269487','#edab35','#5275ba','#be6899','#798349'],
                    borderColor: canvas.dataset.chart === 'line' ? '#ed4d2d' : '#fff'
                }]
            },
            options: { maintainAspectRatio: false, plugins: { legend: {display: canvas.dataset.chart === 'pie'} } }
        });
        section.querySelector('details').open = false;
    });
}
if (window.Chart) renderReports();
else document.querySelector('#chart-lib')?.addEventListener('load', renderReports);

function bindLiveSearch(form, results, preview = false) {
    const input = form.elements.search;
    const status = preview ? results : document.querySelector('.search-status');
    const count = document.querySelector('[data-search-count]');
    let timer;
    let request;

    function cancel() {
        clearTimeout(timer);
        request?.abort();
        results.removeAttribute('aria-busy');
        if (preview) results.hidden = true;
    }

    async function search() {
        const url = new URL(form.action);
        url.search = new URLSearchParams(new FormData(form));
        url.hash = '';
        for (const key of ['search', 'status']) {
            if (!url.searchParams.get(key)?.trim()) url.searchParams.delete(key);
        }
        request = new AbortController();
        const { signal } = request;
        results.setAttribute('aria-busy', 'true');
        if (!preview) status.textContent = 'Searching...';
        try {
            const response = await fetch(url, {
                signal,
                headers: { 'X-URPhone-Search': preview ? 'suggestions' : 'results' }
            });
            if (signal.aborted) return;
            if (response.redirected || response.status === 403) {
                status.textContent = '';
                showToast('Session ended. Sign in again to search.');
                return;
            }
            if (!response.ok) throw new Error('Search unavailable');
            const html = await response.text();
            if (signal.aborted) return;

            const template = document.createElement('template');
            template.innerHTML = html;
            const next = template.content.querySelector('#' + results.id);
            if (!next) throw new Error('Missing search results');
            results.replaceChildren(...next.childNodes);
            if (preview) {
                results.hidden = false;
            } else {
                const total = next.dataset.count;
                results.dataset.count = total;
                if (count) count.textContent = total;
                status.textContent = '';
                history.replaceState(history.state, '', url);
            }
        } catch (error) {
            if (signal.aborted) return;
            if (preview) {
                const link = document.createElement('a');
                link.href = url.href;
                link.textContent = 'Open full search results';
                results.replaceChildren(link);
                results.hidden = false;
                showToast('Search suggestions are unavailable.', 'warning');
            } else {
                status.textContent = '';
                showToast('Search failed. Previous results are still shown. Try again.');
            }
        } finally {
            if (!signal.aborted) results.removeAttribute('aria-busy');
        }
    }

    function schedule(delay) {
        cancel();
        if (preview && !input.value.trim()) return;
        if (delay) timer = setTimeout(search, delay);
        else search();
    }

    input.addEventListener('input', event => {
        if (event.isComposing) cancel();
        else schedule(input.value ? 250 : 0);
    });
    input.addEventListener('compositionend', () => schedule(250));
    form.addEventListener('submit', event => {
        if (preview && !input.value.trim()) return;
        event.preventDefault();
        schedule(0);
    });

    if (!preview) {
        form.addEventListener('change', event => {
            if (event.target !== input) schedule(0);
        });
        form.querySelector('[data-clear-search]').addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            input.value = '';
            form.querySelectorAll('input[type=checkbox]').forEach(box => box.checked = false);
            form.querySelectorAll('select').forEach(select => select.selectedIndex = 0);
            input.focus();
            schedule(0);
        });
        return;
    }

    form.addEventListener('focusout', event => {
        if (!form.contains(event.relatedTarget)) cancel();
    });
    form.addEventListener('keydown', event => {
        if (event.isComposing) return;
        if (event.key === 'Escape' && !results.hidden) {
            event.preventDefault();
            cancel();
            input.focus();
        }
        if (!['ArrowDown', 'ArrowUp'].includes(event.key) || results.hidden) return;
        event.preventDefault();
        const links = [...results.querySelectorAll('a')];
        const index = links.indexOf(document.activeElement);
        const next = index === -1 && event.key === 'ArrowUp' ? links.length - 1
            : index + (event.key === 'ArrowDown' ? 1 : -1);
        (links[next] || input).focus();
    });
}

if (window.fetch && window.AbortController) {
    const listSearch = document.querySelector('[data-live-search]');
    if (listSearch) bindLiveSearch(listSearch, document.querySelector('#search-results'));
    const matches = document.querySelector('#phone-matches');
    if (matches) bindLiveSearch(matches.closest('form'), matches, true);
}
