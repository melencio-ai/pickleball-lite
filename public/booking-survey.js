// Keep normal links as a no-JavaScript fallback. Refresh only the survey panel.
let pendingBookingRequest;
let hasBookingHistory = false;

document.addEventListener('click', async event => {
    const link = event.target.closest('a');
    const panel = link?.closest('[data-booking-panel]');
    if (!panel || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target) return;
    if (!link.hasAttribute('data-booking-refresh')) {
        if (panel.getAttribute('aria-busy') === 'true') event.preventDefault();
        return;
    }
    const url = new URL(link.href, window.location.href);
    if (url.origin !== window.location.origin) return;
    event.preventDefault();
    pendingBookingRequest?.abort();
    const request = new AbortController();
    pendingBookingRequest = request;
    const focusKey = link.dataset.bookingFocus;
    const partial = new URL(url.href);
    partial.searchParams.set('partial', '1');
    panel.setAttribute('aria-busy', 'true');
    panel.querySelector('[data-booking-loading]').hidden = false;
    try {
        const response = await fetch(partial, { signal: request.signal, credentials: 'same-origin', cache: 'no-store' });
        if (!response.ok || response.redirected) throw new Error('Availability refresh failed');
        const html = new DOMParser().parseFromString(await response.text(), 'text/html');
        const next = html.querySelector('[data-booking-panel]');
        if (!next) throw new Error('Missing booking panel');
        if (request.signal.aborted || pendingBookingRequest !== request) return;
        panel.replaceWith(next);
        if (url.href !== window.location.href) {
            history.pushState({ bookingSurvey: true }, '', url.href);
            hasBookingHistory = true;
        }
        const focus = Array.from(next.querySelectorAll('[data-booking-focus]')).find(node => node.dataset.bookingFocus === focusKey)
            || next.querySelector('[aria-current="date"], .booking-duration[aria-current="true"]');
        focus?.focus({ preventScroll: true });
    } catch (error) {
        if (!request.signal.aborted) window.location.assign(url.href);
    } finally {
        if (pendingBookingRequest === request) {
            pendingBookingRequest = null;
            panel.removeAttribute('aria-busy');
            const loading = panel.querySelector('[data-booking-loading]');
            if (loading) loading.hidden = true;
        }
    }
});

window.addEventListener('popstate', () => {
    if (hasBookingHistory) window.location.reload();
});

// Guard the final submit against double taps.
const form = document.querySelector('[data-booking-form]');
const submit = form?.querySelector('[data-booking-submit]');
if (form && submit) {
    form.addEventListener('submit', event => {
        if (submit.disabled) { event.preventDefault(); return; }
        submit.disabled = true;
    });
    window.addEventListener('pageshow', () => { submit.disabled = false; });
}
