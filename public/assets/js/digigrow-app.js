document.addEventListener('DOMContentLoaded', () => {
    // 1. Apply unified White & Gold theme
    document.documentElement.setAttribute('data-theme', 'bitcoin-gold');

    // 2. Mobile app sidebar drawer + backdrop toggle
    const sidebar = document.getElementById('dg-sidebar');
    const backdrop = document.getElementById('dg-sidebar-backdrop');
    const mobileBtn = document.getElementById('dg-mobile-toggle');
    const closeBtn = document.getElementById('dg-sidebar-close');

    const setSidebarOpen = (open) => {
        if (!sidebar) return;
        sidebar.classList.toggle('open', open);
        if (backdrop) backdrop.classList.toggle('open', open);
    };

    if (sidebar) {
        if (mobileBtn) mobileBtn.addEventListener('click', () => setSidebarOpen(!sidebar.classList.contains('open')));
        if (closeBtn) closeBtn.addEventListener('click', () => setSidebarOpen(false));
        if (backdrop) backdrop.addEventListener('click', () => setSidebarOpen(false));

        sidebar.querySelectorAll('a.dg-nav-link').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 820) setSidebarOpen(false);
            });
        });
    }

    // 3. Live avatar preview on My Profile page
    const avatarInput = document.getElementById('dg-avatar-input');
    const avatarPreview = document.getElementById('dg-avatar-preview');
    if (avatarInput && avatarPreview) {
        avatarInput.addEventListener('change', () => {
            const file = avatarInput.files && avatarInput.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                if (ev.target && typeof ev.target.result === 'string') {
                    avatarPreview.src = ev.target.result;
                }
            };
            reader.readAsDataURL(file);
        });
    }

    // 4. Live IST Countdown Timer (supports both single string and split HH:MM:SS dashboard cards).
    // Counts to a fixed end time (server's seconds left + the moment the page loaded), never "minus 1 per
    // tick": a phone pauses timers of an app in the background, and a ticking counter then falls behind.
    // Every device so shows the same time, whatever its own clock says. After 00:00:00 the next day's
    // countdown starts at once, without loading anything.
    document.querySelectorAll('[data-countdown-seconds]').forEach((el) => {
        let end = Date.now() + parseInt(el.getAttribute('data-countdown-seconds') || '0', 10) * 1000;
        let secs = 0;
        const dEl = el.querySelector('[data-cd-days]');
        const hEl = el.querySelector('[data-cd-hours]');
        const mEl = el.querySelector('[data-cd-mins]');
        const sEl = el.querySelector('[data-cd-secs]');

        const render = () => {
            if (Date.now() - end >= 1000) {
                while (Date.now() - end >= 1000) end += 86400000;
                document.querySelectorAll('[data-next-slot-after]').forEach((n) => { n.textContent = n.getAttribute('data-next-slot-after'); });
            }
            secs = Math.max(0, Math.ceil((end - Date.now()) / 1000));
            const d = String(Math.floor(secs / 86400)).padStart(2, '0');
            const h = String(Math.floor((dEl ? secs % 86400 : secs) / 3600)).padStart(2, '0');
            const m = String(Math.floor((secs % 3600) / 60)).padStart(2, '0');
            const s = String(secs % 60).padStart(2, '0');

            if (hEl && mEl && sEl) {
                if (dEl) dEl.textContent = d;
                hEl.textContent = h;
                mEl.textContent = m;
                sEl.textContent = s;
            } else {
                el.textContent = `${h}:${m}:${s}`;
            }

        };
        render();
        setInterval(render, 250);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) render(); });
    });

    // 5. Live Member Lookup (used on Register Sponsor ID & P2P E-Wallet Transfer)
    document.querySelectorAll('[data-member-lookup]').forEach((input) => {
        const targetId = input.getAttribute('data-member-lookup');
        const targetEl = document.getElementById(targetId);
        if (!targetEl) return;

        let timer = null;
        const doLookup = () => {
            const code = input.value.trim().toUpperCase();
            if (code.length < 4) {
                targetEl.textContent = '';
                return;
            }
            fetch(`/api/member/${encodeURIComponent(code)}`)
                .then((r) => r.json().then((d) => ({ ok: r.ok, d })))
                .then(({ ok, d }) => {
                    if (ok && d.found) {
                        targetEl.textContent = `${d.user_name} (${d.status})`;
                        targetEl.style.color = 'var(--dg-success)';
                    } else {
                        targetEl.textContent = 'DigiGrow ID not found';
                        targetEl.style.color = 'var(--dg-danger)';
                    }
                })
                .catch(() => {
                    targetEl.textContent = '';
                });
        };

        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(doLookup, 250);
        });
        input.addEventListener('blur', doLookup);
    });

    // 6. Copy to clipboard helper
    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-copy-text');
            try {
                await navigator.clipboard.writeText(text);
                const old = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(() => { btn.textContent = old; }, 1600);
            } catch (_) {}
        });
    });

    // Share button: the phone's own share sheet (WhatsApp, Telegram, SMS...). Browsers without one open WhatsApp.
    document.querySelectorAll('[data-share-url]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const url = btn.getAttribute('data-share-url');
            const text = btn.getAttribute('data-share-text') || '';
            if (navigator.share) {
                try {
                    await navigator.share({ title: 'DigiGrow', text, url });
                } catch (_) {} // closed without sharing
                return;
            }
            window.open('https://wa.me/?text=' + encodeURIComponent(`${text} ${url}`), '_blank', 'noopener');
        });
    });

    // 7. Live Withdrawal 5% Charge Preview
    const wdAmountInput = document.getElementById('withdrawal-amount-input');
    if (wdAmountInput) {
        const rate = parseFloat(wdAmountInput.getAttribute('data-charge-rate') || '5');
        const feeEl = document.getElementById('wd-fee-preview');
        const netEl = document.getElementById('wd-net-preview');
        const updateWd = () => {
            const amt = parseFloat(wdAmountInput.value || '0');
            if (amt > 0) {
                const fee = (amt * rate) / 100;
                const net = amt - fee;
                if (feeEl) feeEl.textContent = `₹${fee.toFixed(2)}`;
                if (netEl) netEl.textContent = `₹${net.toFixed(2)}`;
            } else {
                if (feeEl) feeEl.textContent = '₹0.00';
                if (netEl) netEl.textContent = '₹0.00';
            }
        };
        wdAmountInput.addEventListener('input', updateWd);
        updateWd();
    }
});

// Show / hide password: adds an eye button to every password field.
document.addEventListener('DOMContentLoaded', () => {
    const eye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeOff = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

    document.querySelectorAll('input[type="password"]').forEach((input) => {
        if (input.closest('.dg-pw-wrap')) return;
        const wrap = document.createElement('span');
        wrap.className = 'dg-pw-wrap';
        if (input.style.flex || input.style.minWidth) {
            wrap.style.flex = input.style.flex;
            wrap.style.minWidth = input.style.minWidth;
        }
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'dg-pw-toggle';
        btn.setAttribute('aria-label', 'Show password');
        btn.innerHTML = eye;
        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? eyeOff : eye;
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            input.focus({ preventScroll: true });
        });
        wrap.appendChild(btn);
    });
});

// Installable app (PWA): service worker + "Install App" button.
(() => {
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
        });
    }

    const KEY = 'dg-pwa-installed';
    const store = {
        get: () => { try { return localStorage.getItem(KEY) === '1'; } catch (e) { return false; } },
        set: (on) => { try { on ? localStorage.setItem(KEY, '1') : localStorage.removeItem(KEY); } catch (e) {} },
    };
    const isStandalone = () =>
        window.matchMedia('(display-mode: standalone)').matches ||
        window.matchMedia('(display-mode: minimal-ui)').matches ||
        window.navigator.standalone === true;
    const isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

    let deferredPrompt = null;
    const setVisible = (on) => document.querySelectorAll('[data-pwa-install]').forEach((b) => { b.hidden = !on; });

    // Chrome / Edge / Android: the browser says the app can be installed.
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        if (isStandalone()) return;
        deferredPrompt = e;
        store.set(false); // offered again, so it is not installed (any more)
        setVisible(true);
    });

    window.addEventListener('appinstalled', () => {
        deferredPrompt = null;
        store.set(true);
        setVisible(false);
    });

    const init = () => {
        if (isStandalone()) {
            store.set(true);
            setVisible(false);
            return;
        }
        // iPhone / iPad have no install prompt: offer Add to Home Screen steps.
        if (isIOS && !store.get()) setVisible(true);

        const modal = document.getElementById('dg-ios-install');
        const closeModal = () => modal && modal.classList.remove('open');

        document.querySelectorAll('[data-pwa-install]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                if (deferredPrompt) {
                    const prompt = deferredPrompt;
                    deferredPrompt = null;
                    prompt.prompt();
                    const choice = await prompt.userChoice.catch(() => null);
                    // Accepted: hidden by 'appinstalled'. Dismissed: hide until the browser offers it again.
                    setVisible(false);
                    if (choice && choice.outcome === 'accepted') store.set(true);
                    return;
                }
                if (isIOS && modal) modal.classList.add('open');
            });
        });

        if (modal) {
            modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
            modal.querySelectorAll('[data-ios-install-close]').forEach((b) => b.addEventListener('click', closeModal));
            modal.querySelectorAll('[data-ios-install-done]').forEach((b) => b.addEventListener('click', () => {
                store.set(true);
                setVisible(false);
                closeModal();
            }));
        }
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();

// Every page reloads once after 09:00 AM IST, 20 to 90 seconds later at a random moment. At 09:00 itself nothing
// needs a reload: the countdown restarts and the Buy NFT card shows the new slot by itself (below). Reloading
// all phones at 09:00:00 used up the hosting's limit of 20 new database connections per second, and buyers
// got an error page. <body data-reload-in> holds the seconds until 09:00 from the server's clock.
// A page that was in the background reloads when it is shown again. Someone typing gets up to 2 more minutes.
(function () {
    var seconds = parseInt(document.body && document.body.getAttribute('data-reload-in'), 10);
    if (!(seconds >= 0) || seconds > 26 * 3600) { return; }

    var deadline = Date.now() + seconds * 1000 + 20000 + Math.floor(Math.random() * 70000);
    var typing = false;
    document.addEventListener('input', function (e) {
        if (e.target && e.target.matches && e.target.matches('input, textarea')) { typing = true; }
    }, true);
    document.addEventListener('submit', function () { typing = false; }, true);

    var reloading = false;
    function check() {
        var now = Date.now();
        if (reloading || now < deadline) { return; }
        if (typing && now < deadline + 120000) { return; }
        if (document.querySelector('.dg-buy-now-btn:disabled')) { return; } // in the queue or buying
        reloading = true;
        window.location.reload();
    }

    setTimeout(check, Math.max(0, deadline - Date.now()) + 50);
    setInterval(check, 1000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { check(); } });
    window.addEventListener('focus', check);
})();

/* Buy NFT card: slot number, total and available count stay live without a page reload.
   - /slot-status.json is a plain file: read every second from 09:00 AM for 90 seconds, otherwise every 15 seconds.
   - If the new slot has not appeared just after 09:00, the page asks the server, which opens it.
   - "Refresh" asks the server and falls back to the file if the server is busy; in the rush, the other way round.
   - "Buy" is sent once per click: the button locks until the answer comes. In the rush it first takes a place in
     the line. The file is checked before sending: nothing is sent for a slot that has no NFT left. */
(function () {
    var card = document.querySelector('[data-slot-card]');
    var btn = document.querySelector('[data-nft-refresh]');
    if (!card || !btn) { return; }

    var seconds = parseInt(document.body.getAttribute('data-reload-in'), 10);
    var opensAt = Date.now() + (seconds >= 0 ? seconds : 86400) * 1000;
    var slotBefore = maxShown();
    var label = btn.textContent;

    function maxShown() {
        return Math.max.apply(null, [0].concat(Array.prototype.map.call(card.querySelectorAll('[data-slot]'), function (el) {
            return parseInt(el.getAttribute('data-slot'), 10) || 0;
        })));
    }

    // The number of slots on the card changed (admin released several): needs a fresh page, at most once a minute.
    function reloadOnce() {
        try {
            if (Date.now() - (parseInt(sessionStorage.getItem('dgSlotReload'), 10) || 0) < 60000) { return; }
            sessionStorage.setItem('dgSlotReload', String(Date.now()));
        } catch (e) { return; }
        window.location.reload();
    }

    function getJson(url) {
        var ctl = window.AbortController ? new AbortController() : null;
        var timer = setTimeout(function () { if (ctl) { ctl.abort(); } }, 5000);
        return fetch(url, { headers: { 'Accept': 'application/json' }, cache: 'no-store', credentials: 'same-origin', signal: ctl ? ctl.signal : undefined })
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
            .then(function (d) { clearTimeout(timer); if (!d || !Array.isArray(d.display)) { throw new Error('bad data'); } return d.display; },
                function (e) { clearTimeout(timer); throw e; });
    }
    function fromFile() { return getJson('/slot-status.json?t=' + Date.now()); }
    function fromServer() { return getJson(btn.getAttribute('data-nft-refresh')); }

    // The first 90 seconds after 09:00. A page loaded just after 09:00 counts down to tomorrow: still today's rush.
    function inRush() {
        var since = Date.now() - opensAt;
        return (since >= 0 && since < 90000) || (since < -86310000 && since >= -86400000);
    }
    // After 09:00 with yesterday's sold-out slot still on the card.
    function isWaiting() {
        var since = Date.now() - opensAt;
        return since >= 0 && since < 3600000 && maxShown() === slotBefore && !isOpen();
    }
    function isOpen() { return !!card.getAttribute('data-nft-open-slots'); }

    function setText(el, value) {
        if (!el || el.textContent.trim() === String(value)) { return; }
        el.textContent = value;
        el.style.transition = 'none';
        el.style.opacity = '0.3';
        requestAnimationFrame(function () { el.style.transition = 'opacity .4s'; el.style.opacity = '1'; });
    }

    function apply(slots) {
        var boxes = card.querySelectorAll('[data-slot]');
        if (!slots.length) { return; }
        // Answers can arrive out of order: never go back to an older slot.
        if (slots[slots.length - 1].slot < maxShown()) { return; }
        var options = document.querySelectorAll('[data-nft-option]');
        if (slots.length !== boxes.length || options.length !== slots.length) { reloadOnce(); return; }

        slots.forEach(function (s, i) {
            var box = boxes[i], avail = box.querySelector('[data-nft-avail]'), opt = options[i];
            box.setAttribute('data-slot', s.slot);
            setText(box.querySelector('[data-slot-code]'), s.code);
            setText(box.querySelector('[data-slot-total]'), s.total);
            setText(avail, s.available);
            avail.setAttribute('data-nft-avail', s.slot);
            opt.value = s.slot;
            opt.setAttribute('data-nft-option', s.slot);
            opt.textContent = 'Slot ' + s.code + ' — Available ' + s.available + ' / ' + s.total +
                ' (Matures at ' + String(s.slot + 3).padStart(7, '0') + ')';
        });

        var open = slots.filter(function (s) { return s.open; });
        card.setAttribute('data-nft-open-slots', open.map(function (s) { return s.slot; }).join(','));
        var badge = document.querySelector('[data-slot-badge]');
        if (badge) {
            badge.textContent = open.length ? 'Booking Open' : 'Sold Out';
            badge.classList.toggle('dg-badge-success', open.length > 0);
            badge.classList.toggle('dg-badge-danger', open.length === 0);
        }
        var pill = document.querySelector('.dg-timer-status-pill');
        if (pill && pill.lastChild) {
            pill.classList.toggle('closed', open.length === 0);
            pill.lastChild.textContent = open.length ? ' Booking Open' : ' Sold Out · Next slot 09:00 AM';
        }
    }

    // Opening the slot needs one page to ask the server; the others then see it in the file. Random times over
    // 6 seconds: with many pages open the first asks almost at once and most never have to.
    var asks = 0, nextAsk = opensAt + 200 + Math.random() * 6000, lastPoll = 0, busy = false;
    function tick() {
        var now = Date.now();
        var rush = inRush();
        if (document.hidden || busy || now - lastPoll < (rush ? 900 : 15000)) { return; }
        lastPoll = now;
        busy = true;
        // Still sold out with yesterday's slot after 09:00: ask the server, which opens the new one.
        var waiting = isWaiting();
        var ask = waiting && now >= nextAsk && asks < 8;
        if (ask) { asks++; nextAsk = now + 3000 + Math.random() * 5000; }
        (ask ? fromServer() : fromFile()).then(apply).catch(function () {}).then(function () { busy = false; });
    }
    setInterval(tick, 250);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { lastPoll = 0; tick(); } });

    btn.addEventListener('click', function () {
        if (btn.disabled) { return; }
        btn.disabled = true;
        btn.textContent = '↻ Checking…';
        // In the rush the file is as fresh as the server and leaves the server to the buyers.
        (inRush() && !isWaiting() ? fromFile().catch(fromServer) : fromServer().catch(fromFile)).then(function (slots) {
            apply(slots);
            btn.textContent = '✓ Updated ' + new Date().toLocaleTimeString('en-IN', { timeZone: 'Asia/Kolkata' });
        }).catch(function () {
            btn.textContent = 'Retry ↻';
        }).then(function () {
            btn.disabled = false;
            setTimeout(function () { if (!btn.disabled) { btn.textContent = label; } }, 2500);
        });
    });

    var buyForm = document.querySelector('.dg-buy-now-btn') && document.querySelector('.dg-buy-now-btn').form;
    if (!buyForm) { return; }
    var buyBtn = buyForm.querySelector('.dg-buy-now-btn');
    var buyLabel = buyBtn.textContent, unlockTimer = null;

    function lock(text, ms) {
        buyBtn.disabled = true;
        buyBtn.textContent = text;
        clearTimeout(unlockTimer);
        unlockTimer = setTimeout(unlock, ms);
    }
    function unlock() { clearTimeout(unlockTimer); buyBtn.disabled = false; buyBtn.textContent = buyLabel; }
    var note = buyForm.querySelector('[data-buy-message]');
    function say(text, kind) {
        if (!note) { return; }
        note.hidden = !text;
        note.textContent = text || '';
        note.className = 'dg-alert dg-alert-' + (kind || 'info');
    }

    // Sends the purchase once. It is never sent again by itself: without a clear answer the page reloads and
    // shows the real wallet and NFTs.
    function send() {
        lock('Processing…', 60000);
        fetch(buyForm.action, { method: 'POST', body: new FormData(buyForm), credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) {
                if (r.ok || r.status === 422) { return r.json(); }
                throw new Error(r.status);
            })
            .then(function (d) {
                if (d.ok) { window.location.reload(); return; }
                unlock();
                say(d.message || 'Purchase not completed.', 'error');
                fromFile().then(apply).catch(function () {});
            })
            .catch(function () {
                say('No clear answer from the server. Opening your latest balance…', 'error');
                setTimeout(function () { window.location.reload(); }, 1500 + Math.random() * 2500);
            });
    }

    // Sold out is told from the status file, without troubling the server.
    function sendIfOpen() {
        fromFile().then(function (slots) {
            apply(slots);
            if (isOpen()) { send(); return; }
            lock('Sold Out', 1500);
            say('All NFTs of this slot are sold out. Next slot at 09:00 AM.', 'error');
        }).catch(send);
    }

    // 09:00 rush: take a place in the line (15 members per second) and wait here until it is our turn.
    // The member only sees "Processing…"; the line itself is not shown.
    function queue() {
        lock('Processing…', 10000);
        var ctl = window.AbortController ? new AbortController() : null;
        var timer = setTimeout(function () { if (ctl) { ctl.abort(); } }, 4000);
        fetch(buyForm.getAttribute('data-queue-url'), { cache: 'no-store', signal: ctl ? ctl.signal : undefined })
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
            .then(function (t) {
                clearTimeout(timer);
                var turnAt = Date.now() + t.wait_ms;
                (function wait() {
                    var left = turnAt - Date.now();
                    if (left <= 0) { sendIfOpen(); return; }
                    // Sold out while waiting: no need to wait any longer.
                    if (!isOpen()) { sendIfOpen(); return; }
                    lock('Processing…', left + 10000);
                    setTimeout(wait, Math.min(250, left));
                })();
            })
            .catch(function () { clearTimeout(timer); sendIfOpen(); });
    }

    buyForm.addEventListener('submit', function (e) {
        e.preventDefault();
        if (buyBtn.disabled) { return; }
        say('');
        lock('Processing…', 8000);
        if (inRush() && isOpen() && buyForm.getAttribute('data-queue-url')) { queue(); } else { sendIfOpen(); }
    });
    // Back button: the browser may bring the page back with the button still locked.
    window.addEventListener('pageshow', function (e) { if (e.persisted) { unlock(); } });
})();
