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
function bindCart(form) {
    const content = form.closest('#cart-content');
    const badge = document.querySelector('.store-cart');
    const checkout = form.querySelector('.checkout a');
    let timer;
    let saving = false;
    let dirty = false;
    let checkoutPending = false;
    const removals = new Set();

    function applyCart(next, sent) {
        const count = next.dataset.count;
        content.dataset.count = count;
        badge.querySelector('span').textContent = count;
        badge.setAttribute('aria-label', 'Cart, ' + count + ' items');
        if (!next.querySelector('#cart-form')) {
            content.replaceChildren(...next.childNodes);
            return;
        }

        // Keep live inputs in place so typing and holding a stepper never lose focus.
        const rows = new Map([...form.querySelectorAll('.cart-item')].map(row => [row.dataset.product, row]));
        for (const updated of next.querySelectorAll('.cart-item')) {
            const row = rows.get(updated.dataset.product);
            if (!row) {
                form.querySelector('.cart-list').append(updated);
                continue;
            }
            rows.delete(updated.dataset.product);
            const input = row.querySelector('.cart-qty-input');
            const saved = updated.querySelector('.cart-qty-input');
            input.max = saved.max;
            if (sent.has(input.name) && input.valueAsNumber === Number(sent.get(input.name)) && input.value !== saved.value) {
                input.value = saved.value;
            }
            input.defaultValue = saved.value;
            for (const selector of ['.cart-unit-price', '.cart-item-price strong']) {
                row.querySelector(selector).textContent = updated.querySelector(selector).textContent;
            }
        }
        rows.forEach(row => row.remove());
        form.querySelector('.summary-box strong').textContent = next.querySelector('.summary-box strong').textContent;
    }

    // Serialize writes to the session. Edits made in flight are sent together on the next pass.
    async function save() {
        clearTimeout(timer);
        if (saving || !form.isConnected) return;
        if (!removals.size && !form.checkValidity()) {
            checkoutPending = false;
            return;
        }
        const data = new FormData(form);
        if (removals.size) {
            const id = removals.values().next().value;
            data.set('remove', id);
            removals.delete(id);
        }
        dirty = removals.size > 0;
        saving = true;
        form.setAttribute('aria-busy', 'true');
        try {
            // Only submit whole numbers, including values entered with leading zeros.
            for (const input of form.querySelectorAll('.cart-qty-input')) {
                if (input.validity.valid) data.set(input.name, String(input.valueAsNumber));
                else data.delete(input.name);
            }
            const response = await fetch(form.getAttribute('action'), {
                method: 'POST', body: data, headers: { 'X-URPhone-Cart': 'update' }
            });
            if (response.redirected || response.status === 403) {
                throw new Error('expired');
            }
            if (!response.ok) throw new Error('Cart unavailable');
            const template = document.createElement('template');
            template.innerHTML = await response.text();
            const next = template.content.querySelector('#cart-content');
            if (!next) throw new Error('Missing cart');
            applyCart(next, data);
            if (next.dataset.type !== 'success') checkoutPending = false;
            if (next.dataset.notice && (!dirty || next.dataset.type !== 'success')) {
                showToast(next.dataset.notice, next.dataset.type);
            }
        } catch (error) {
            removals.clear();
            checkoutPending = false;
            dirty = true;
            showToast(error.message === 'expired'
                ? 'Session expired. Refresh the page and try again.'
                : 'Could not confirm cart changes. Try again.');
            return;
        } finally {
            saving = false;
            form.removeAttribute('aria-busy');
        }
        if (dirty) save();
        else if (checkoutPending && form.isConnected) location.assign(checkout.href);
    }

    form.addEventListener('input', event => {
        if (!event.target.matches('.cart-qty-input')) return;
        dirty = true;
        clearTimeout(timer);
        timer = setTimeout(save, 250);
    });
    form.addEventListener('change', event => {
        if (event.target.matches('.cart-qty-input')) event.target.reportValidity();
    });
    form.addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target.matches('.cart-qty-input')) {
            event.preventDefault();
            form.requestSubmit();
        }
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (event.submitter?.name === 'remove') {
            removals.add(event.submitter.value);
            checkoutPending = false;
            dirty = true;
        }
        save();
    });
    checkout.addEventListener('click', event => {
        if (!form.reportValidity()) {
            event.preventDefault();
            return;
        }
        if (!dirty && !saving) return;
        event.preventDefault();
        checkoutPending = true;
        save();
    });
}

const cartForm = document.querySelector('#cart-form');
if (cartForm && window.fetch) bindCart(cartForm);

function bindPaymentPicker(picker) {
    const select = document.getElementById('payment_method');
    const dropdown = picker.querySelector('.payment-dropdown');
    const trigger = picker.querySelector('#payment-trigger');
    const menu = picker.querySelector('#payment-menu');
    const options = [...menu.querySelectorAll('.payment-option')];
    const value = picker.querySelector('#payment-value');
    const icon = picker.querySelector('.payment-icon');
    const panels = picker.querySelectorAll('.payment-panel');
    const order = select.form.querySelector('#place-order');
    const amount = select.form.querySelector('.payment-total strong').textContent;

    function syncSelection() {
        const selected = options.find(option => option.value === select.value);
        value.textContent = selected.value;
        icon.replaceChildren(selected.querySelector('svg').cloneNode(true));
        options.forEach(option => option.setAttribute('aria-checked', option === selected));
        panels.forEach(panel => panel.inert = panel.dataset.method !== selected.value);
        order.textContent = selected.value === 'Cash on Delivery' ? 'Place order' : 'Place order · ' + amount;
    }

    function toggleMenu(open) {
        if (open) {
            const rect = trigger.getBoundingClientRect();
            const below = window.innerHeight - rect.bottom;
            const above = below < menu.scrollHeight + 16 && rect.top > below;
            dropdown.classList.toggle('opens-up', above);
            menu.style.maxHeight = Math.max(96, (above ? rect.top : below) - 16) + 'px';
        }
        trigger.setAttribute('aria-expanded', open);
        menu.inert = !open;
        if (open) menu.querySelector('[aria-checked="true"]').focus({ preventScroll: true });
    }

    trigger.addEventListener('click', () => toggleMenu(menu.inert));
    options.forEach(option => option.addEventListener('click', () => {
        select.value = option.value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        toggleMenu(false);
        trigger.focus({ preventScroll: true });
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            value.animate([{ opacity: 0, transform: 'translateY(4px)' }, { opacity: 1, transform: 'none' }], 220);
            icon.animate([{ transform: 'scale(.7)' }, { transform: 'scale(1.12)' }, { transform: 'none' }], 250);
        }
    }));
    dropdown.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !menu.inert) {
            event.preventDefault();
            toggleMenu(false);
            trigger.focus();
            return;
        }
        if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        const index = options.indexOf(document.activeElement);
        if (menu.inert) toggleMenu(true);
        if (event.key === 'Home') options[0].focus();
        else if (event.key === 'End') options[options.length - 1].focus();
        else if (index !== -1) {
            const step = event.key === 'ArrowDown' ? 1 : -1;
            options[(index + step + options.length) % options.length].focus();
        }
    });
    dropdown.addEventListener('focusout', event => {
        if (!dropdown.contains(event.relatedTarget)) toggleMenu(false);
    });
    document.addEventListener('click', event => {
        if (!menu.inert && !dropdown.contains(event.target)) toggleMenu(false);
    });

    // Keep the native select as the only payment field submitted to checkout.
    select.addEventListener('change', syncSelection);
    window.addEventListener('pageshow', syncSelection);
    syncSelection();
    select.hidden = true;
    document.getElementById('payment-label').htmlFor = trigger.id;
    picker.hidden = false;
}

const paymentPicker = document.querySelector('.payment-picker');
if (paymentPicker && 'inert' in HTMLElement.prototype) bindPaymentPicker(paymentPicker);

function bindCatalogPicker(picker) {
    const trigger = picker.querySelector('.catalog-picker-trigger');
    const menu = picker.querySelector('.catalog-picker-menu');
    const search = menu.querySelector('input[type=search]');
    const list = menu.querySelector('.catalog-picker-options');
    const options = [...list.querySelectorAll('button')];
    const empty = list.querySelector('.brand-picker-empty');
    const form = trigger.form;
    const select = form.elements.namedItem(picker.dataset.catalogPicker);

    function syncSelection() {
        const label = select.selectedOptions[0].textContent.trim();
        trigger.querySelector('span').textContent = label;
        trigger.setAttribute('aria-label', select.getAttribute('aria-label') + ': ' + label);
        options.forEach(option => option.setAttribute('aria-pressed', option.value === select.value));
    }

    function filterOptions() {
        const query = search.value.trim().toLowerCase();
        options.forEach(option => {
            option.hidden = !option.querySelector('.catalog-picker-label').textContent.toLowerCase().includes(query);
        });
        empty.hidden = options.some(option => !option.hidden);
        list.scrollTop = 0;
    }

    function positionMenu() {
        const rect = trigger.getBoundingClientRect();
        const { clientHeight, clientWidth } = document.documentElement;
        const width = Math.min(270, clientWidth - 24);
        const below = clientHeight - rect.bottom - 18;
        const above = rect.top - 18;
        const opensUp = below < 300 && above > below;
        menu.style.width = width + 'px';
        menu.style.left = Math.max(12, Math.min(rect.left, clientWidth - width - 12)) + 'px';
        menu.style.top = opensUp ? 'auto' : rect.bottom + 6 + 'px';
        menu.style.bottom = opensUp ? clientHeight - rect.top + 6 + 'px' : 'auto';
        menu.style.maxHeight = Math.max(88, Math.min(300, opensUp ? above : below)) + 'px';
        menu.style.setProperty('--picker-slide', opensUp ? '6px' : '-6px');
    }

    function repositionOpenMenu() {
        if (menu.matches(':popover-open')) positionMenu();
    }

    menu.addEventListener('beforetoggle', event => {
        if (event.newState === 'open') {
            if (search) {
                search.value = '';
                filterOptions();
            } else {
                list.scrollTop = 0;
            }
            positionMenu();
        }
    });
    window.addEventListener('resize', repositionOpenMenu);
    window.addEventListener('scroll', repositionOpenMenu, { passive: true });
    search?.addEventListener('input', filterOptions);
    list.addEventListener('click', event => {
        const option = event.target.closest('.catalog-picker-option');
        if (!option) return;
        const changed = select.value !== option.value;
        select.value = option.value;
        syncSelection();
        menu.hidePopover();
        trigger.focus({ preventScroll: true });
        if (changed) form.requestSubmit();
    });
    picker.addEventListener('keydown', event => {
        if (event.isComposing) return;
        const open = menu.matches(':popover-open');
        const visible = options.filter(option => !option.hidden);
        if (event.key === 'Enter' && event.target === search) {
            event.preventDefault();
            visible[0]?.click();
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (!open) {
                menu.showPopover();
                if (!search) (event.key === 'ArrowDown' ? visible[0] : visible.at(-1))?.focus();
                return;
            }
            if (!visible.length) return;
            const index = visible.indexOf(document.activeElement);
            let next = (index + (event.key === 'ArrowDown' ? 1 : -1)) % visible.length;
            if (event.key === 'ArrowUp' && index <= 0) next = index === 0 && search ? -1 : visible.length - 1;
            (visible[next] || search).focus();
        } else if (event.key === 'Escape' && open) {
            event.preventDefault();
            menu.hidePopover();
            trigger.focus({ preventScroll: true });
        }
    });
    picker.addEventListener('focusout', event => {
        if (event.relatedTarget && !picker.contains(event.relatedTarget)) menu.hidePopover();
    });
    select.addEventListener('change', syncSelection);
    window.addEventListener('pageshow', syncSelection);
    syncSelection();
    select.hidden = true;
    picker.hidden = false;
}

if ('showPopover' in HTMLElement.prototype) {
    document.querySelectorAll('[data-catalog-picker]').forEach(bindCatalogPicker);
}

function bindLiveCatalog(form) {
    const results = document.querySelector('#catalog-results');
    const title = document.querySelector('#catalog .catalog-title h1');
    const summary = document.querySelector('[data-catalog-summary]');
    const status = document.querySelector('[data-catalog-status]');
    let request;
    let priceTimer;

    async function loadCatalog(url, addHistory) {
        request?.abort();
        request = new AbortController();
        const { signal } = request;
        results.setAttribute('aria-busy', 'true');
        status.textContent = 'Loading products...';
        try {
            const response = await fetch(url, { signal, headers: { 'X-URPhone-Search': 'catalog' } });
            if (!response.ok || response.redirected) throw new Error('Catalog unavailable');
            const html = await response.text();
            if (signal.aborted) return;
            const template = document.createElement('template');
            template.innerHTML = html;
            const next = template.content.querySelector('#catalog-results');
            if (!next) throw new Error('Missing catalog results');

            const counts = next.querySelector('[data-catalog-counts]').content.querySelectorAll('[data-brand]');
            const brandCounts = new Map([...counts].map(item => [item.dataset.brand, item.textContent]));
            form.querySelectorAll('#brand-menu .catalog-picker-option').forEach(option => {
                option.querySelector('.brand-picker-count').textContent = brandCounts.get(option.value) ?? '0';
            });
            results.replaceChildren(...next.childNodes);
            title.textContent = next.dataset.title;
            summary.textContent = next.dataset.summary;
            document.title = next.dataset.pageTitle;
            if (addHistory && url.href !== location.href) history.pushState(null, '', url);
            status.textContent = next.dataset.summary;
            results.querySelectorAll('[data-toast]').forEach(source => {
                showToast(source.dataset.summary || source.textContent.trim(), source.dataset.toast, source);
            });
        } catch {
            if (signal.aborted) return;
            status.textContent = '';
            showToast('Could not update products. The previous results are still shown. Try Apply again.');
        } finally {
            if (!signal.aborted) results.removeAttribute('aria-busy');
        }
    }

    form.addEventListener('input', event => {
        if (!event.target.matches('input[name="min_price"], input[name="max_price"]')) return;
        clearTimeout(priceTimer);
        request?.abort();
        results.removeAttribute('aria-busy');
        status.textContent = '';
        priceTimer = setTimeout(() => {
            if (form.matches(':valid')) form.requestSubmit();
        }, 350);
    });
    form.addEventListener('change', event => {
        if (event.target.matches('input[name="deals"], input[name="stock"]') && form.matches(':valid')) {
            form.requestSubmit();
        }
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        clearTimeout(priceTimer);
        const url = new URL(form.action);
        url.search = new URLSearchParams(new FormData(form));
        loadCatalog(url, true);
    });
    window.addEventListener('popstate', () => {
        clearTimeout(priceTimer);
        const url = new URL(location.href);
        for (const field of form.elements) {
            if (!field.name) continue;
            const value = url.searchParams.get(field.name);
            if (field.type === 'checkbox') {
                field.checked = value !== null;
            } else if (field instanceof HTMLSelectElement) {
                field.value = value ?? '';
                if (field.selectedIndex < 0) field.selectedIndex = 0;
                field.dispatchEvent(new Event('change'));
            } else {
                field.value = value ?? '';
            }
        }
        loadCatalog(url, false);
    });
}

const liveCatalog = document.querySelector('[data-live-catalog]');
if (liveCatalog && window.fetch && window.AbortController && history.pushState) bindLiveCatalog(liveCatalog);

const emailPasswordField = document.querySelector('[data-email-password]');
if (emailPasswordField) {
    const password = emailPasswordField.querySelector('input');
    const email = password.form.elements.namedItem('email');
    const syncEmailPassword = () => {
        const emailChanged = email.value.trim() !== email.defaultValue;
        emailPasswordField.hidden = !emailChanged;
        password.disabled = !emailChanged;
        password.required = emailChanged;
        if (!emailChanged) password.value = '';
    };

    email.addEventListener('input', syncEmailPassword);
    email.addEventListener('change', syncEmailPassword);
    window.addEventListener('pageshow', syncEmailPassword);
    syncEmailPassword();
}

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
