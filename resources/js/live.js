// The loading bar, and the gate screen keeping itself current without reloading the page.
const bar = () => document.getElementById('netbar');
let working = 0;
const busyBar = (on) => {
    working = Math.max(0, working + (on ? 1 : -1));
    if (bar()) bar().hidden = working === 0;
};

// Leaving the page: show the bar until the next one arrives.
document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href]');
    if (a && !e.defaultPrevented && !e.ctrlKey && !e.metaKey && !a.target && !a.href.includes('/export') && a.origin === location.origin && !a.getAttribute('href').startsWith('#')) {
        busyBar(true);
    }
});
document.addEventListener('submit', (e) => !e.defaultPrevented && busyBar(true));
window.addEventListener('pageshow', (e) => {
    // Only when coming back with the Back button: on a normal load the first refresh is already running.
    if (e.persisted) {
        working = 0;
        if (bar()) bar().hidden = true;
    }
});

// Something half typed or opened must not be wiped by new data.
const inUse = (live) =>
    live.contains(document.activeElement) && document.activeElement.matches('input, select, textarea') ||
    [...live.querySelectorAll('input')].some((i) => (i.type === 'checkbox' ? i.checked : i.type !== 'hidden' && i.value !== i.defaultValue)) ||
    live.querySelector('[aria-expanded="true"]') !== null;

let syncing = false;
async function sync() {
    const live = document.getElementById('live');
    if (!live || syncing || document.hidden) return;
    syncing = true;
    busyBar(true);
    try {
        const res = await fetch(live.dataset.refresh, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ date: live.dataset.date }),
        });
        const { state } = res.ok ? await res.json() : {};
        if (state === 'busy') {
            setTimeout(sync, 4000);
            return;
        }
        const page = await fetch(location.href, { headers: { Accept: 'text/html' } });
        const fresh = new DOMParser().parseFromString(await page.text(), 'text/html').getElementById('live');
        if (fresh && !inUse(live)) live.innerHTML = fresh.innerHTML;
    } catch (e) {
        // Offline for a moment: keep what is on screen and try again later.
    } finally {
        syncing = false;
        busyBar(false);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (!document.getElementById('live')) return;
    sync();
    setInterval(sync, 90000);
});
