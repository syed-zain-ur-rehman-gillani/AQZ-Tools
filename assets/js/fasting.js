/* ─────────────────────────────────────────────
   Fasting Calculator — pure browser-side
   - All calculation runs locally.
   - Auto-saves to localStorage.
   - Recalcs on every input change.
   ───────────────────────────────────────────── */

(() => {
    const form = document.querySelector('.fasting-form');
    if (!form) return;

    const STORAGE_KEY = 'aqz-fasting-v1';

    // ── Helpers ────────────────────────────────
    const $  = sel => form.querySelector(sel) || document.querySelector(sel);
    const $$ = sel => document.querySelectorAll(sel);

    const num = name => {
        const el = form.querySelector(`[name="${name}"]`);
        const v = parseFloat(el?.value);
        return isFinite(v) && v > 0 ? v : 0;
    };

    const intVal = name => {
        const el = form.querySelector(`[name="${name}"]`);
        const v = parseInt(el?.value, 10);
        return isFinite(v) && v >= 0 ? v : 0;
    };

    const timeVal = name => form.querySelector(`[name="${name}"]`)?.value || '';

    let currencySymbol = '$';

    const fmt = n => {
        if (!isFinite(n)) n = 0;
        return currencySymbol + n.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    };

    const setText = (key, val) => {
        $$(`[data-output="${key}"]`).forEach(el => el.textContent = val);
    };

    // ── Time helpers ──────────────────────────
    // "04:30" → 270 (minutes since midnight)
    const timeToMinutes = t => {
        if (!t || !t.includes(':')) return null;
        const [h, m] = t.split(':').map(Number);
        if (!isFinite(h) || !isFinite(m)) return null;
        return h * 60 + m;
    };

    // Duration in minutes between Suhur and Iftar.
    // If Iftar < Suhur (data error), treat as zero rather than wrap.
    const fastDurationMinutes = (suhur, iftar) => {
        const a = timeToMinutes(suhur);
        const b = timeToMinutes(iftar);
        if (a === null || b === null) return 0;
        const d = b - a;
        return d > 0 ? d : 0;
    };

    // 270 → "4h 30m"
    const fmtDuration = mins => {
        if (!mins || mins < 0) return '0h 0m';
        const h = Math.floor(mins / 60);
        const m = Math.round(mins % 60);
        return `${h}h ${m}m`;
    };

    const fmtHours = mins => {
        const h = mins / 60;
        return h.toLocaleString('en-US', { maximumFractionDigits: 1 }) + 'h';
    };

    // ── Currency ──────────────────────────────
    const updateCurrencySymbol = () => {
        const sel = $('[name="currency"]');
        const opt = sel?.options[sel.selectedIndex];
        currencySymbol = opt?.dataset.symbol || '$';
        $$('[data-currency-symbol]').forEach(el => el.textContent = currencySymbol);
    };

    // Pretty-format a "HH:MM" 24h time as "4:30 AM" for the preview card.
    const fmtTimePretty = t => {
        const m = timeToMinutes(t);
        if (m === null) return '—';
        let h = Math.floor(m / 60);
        const min = m % 60;
        const ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        return `${h}:${min.toString().padStart(2, '0')} ${ampm}`;
    };

    // ── Main calculation ──────────────────────
    const calc = () => {
        const suhur = timeVal('suhur');
        const iftar = timeVal('iftar');
        const ramadanDays = intVal('ramadan_days') || 30;
        const completed   = Math.min(intVal('days_completed'), ramadanDays);
        const remaining   = Math.max(0, ramadanDays - completed);
        const missed      = intVal('missed_fasts');
        const fidyaRate   = num('fidya_rate');

        const dailyMins   = fastDurationMinutes(suhur, iftar);
        const totalMins   = dailyMins * ramadanDays;
        const fastedMins  = dailyMins * completed;
        const remainMins  = dailyMins * remaining;
        const fidyaTotal  = missed * fidyaRate;

        // Live summary (sticky panel)
        setText('dailyDuration',  fmtDuration(dailyMins));
        setText('totalHours',     fmtHours(totalMins));
        setText('daysRemaining',  remaining + (remaining === 1 ? ' day' : ' days'));
        setText('hoursFasted',    fmtHours(fastedMins));
        setText('fidyaTotal',     fmt(fidyaTotal));

        // Inline preview (inside the Today's Fast card)
        setText('previewDuration', fmtDuration(dailyMins));
        setText('previewSuhur',    fmtTimePretty(suhur));
        setText('previewIftar',    fmtTimePretty(iftar));
        updateTimeline(suhur, iftar);

        // Detailed breakdown
        setText('bd_suhur',         suhur || '—');
        setText('bd_iftar',         iftar || '—');
        setText('bd_daily',         fmtDuration(dailyMins));
        setText('bd_ramadanDays',   ramadanDays);
        setText('bd_completed',     completed);
        setText('bd_remaining',     remaining);
        setText('bd_totalHours',    fmtDuration(totalMins));
        setText('bd_hoursFasted',   fmtDuration(fastedMins));
        setText('bd_hoursRemaining',fmtDuration(remainMins));
        setText('bd_missed',        missed + (missed === 1 ? ' day' : ' days'));
        setText('bd_fidyaRate',     fmt(fidyaRate));
        setText('bd_fidya',         fmt(fidyaTotal));

        // Status banner
        updateStatus({ dailyMins, completed, ramadanDays, missed });
    };

    // Position the 24-hour timeline fill bar + Suhur/Iftar markers.
    // The track represents 0:00–24:00, so each minute is (1/1440) of the width.
    const updateTimeline = (suhur, iftar) => {
        const fill   = document.querySelector('[data-ft-fill]');
        const sMark  = document.querySelector('[data-ft-suhur]');
        const iMark  = document.querySelector('[data-ft-iftar]');
        if (!fill || !sMark || !iMark) return;

        const sMin = timeToMinutes(suhur);
        const iMin = timeToMinutes(iftar);

        if (sMin === null || iMin === null || iMin <= sMin) {
            fill.style.left = '0%';
            fill.style.width = '0%';
            sMark.style.opacity = '0';
            iMark.style.opacity = '0';
            return;
        }

        const sPct = (sMin / 1440) * 100;
        const iPct = (iMin / 1440) * 100;
        fill.style.left   = sPct + '%';
        fill.style.width  = (iPct - sPct) + '%';
        sMark.style.left  = sPct + '%';
        iMark.style.left  = iPct + '%';
        sMark.style.opacity = '1';
        iMark.style.opacity = '1';
    };

    const updateStatus = ({ dailyMins, completed, ramadanDays, missed }) => {
        const banner = document.querySelector('[data-fast-status]');
        if (!banner) return;
        const icon = banner.querySelector('.zakat-status-icon');
        const text = banner.querySelector('.zakat-status-text');
        banner.dataset.state = '';

        if (!dailyMins) {
            banner.dataset.state = 'idle';
            icon.textContent = '⏰';
            text.textContent = 'Enter Suhur and Iftar times to begin';
        } else if (completed >= ramadanDays) {
            banner.dataset.state = 'due';
            icon.textContent = '🎉';
            text.textContent = 'Mubarak! You completed all fasts of Ramadan.';
        } else if (completed > 0) {
            banner.dataset.state = 'pending';
            icon.textContent = '🌙';
            text.textContent = `Ramadan in progress — ${ramadanDays - completed} days to go.`;
        } else if (missed > 0) {
            banner.dataset.state = 'pending';
            icon.textContent = '🤲';
            text.textContent = 'Fidya is owed for missed fasts.';
        } else {
            banner.dataset.state = 'below';
            icon.textContent = '🌅';
            text.textContent = 'Daily fast duration calculated.';
        }
    };

    // ── Persistence ───────────────────────────
    const save = () => {
        const data = {};
        form.querySelectorAll('input, select').forEach(el => {
            if (!el.name) return;
            data[el.name] = el.type === 'checkbox' ? el.checked : el.value;
        });
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(data)); } catch (_) {}
    };

    const load = () => {
        let data;
        try { data = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}'); } catch (_) { data = {}; }
        Object.entries(data).forEach(([name, val]) => {
            const el = form.querySelector(`[name="${name}"]`);
            if (!el) return;
            if (el.type === 'checkbox') el.checked = !!val;
            else el.value = val;
        });
    };

    // ── Wire up ────────────────────────────────
    load();
    updateCurrencySymbol();
    calc();

    form.addEventListener('input',  () => { calc(); save(); });
    form.addEventListener('change', () => { updateCurrencySymbol(); calc(); save(); });

    // ── Auto-fill Suhur/Iftar from location (Aladhan API) ──
    // Optional convenience: today's Fajr (Suhur) + Maghrib (Iftar) for the
    // user's coordinates. Times come back as "HH:MM" 24h — drop-in for the
    // <input type="time"> fields. The tool works fully without this.
    (() => {
        const btn    = document.querySelector('[data-fill-times]');
        const wrap   = document.querySelector('[data-autofill]');
        const statEl = document.querySelector('[data-fill-status]');
        if (!btn) return;

        const suhurInput = form.querySelector('[name="suhur"]');
        const iftarInput = form.querySelector('[name="iftar"]');
        const pad = n => String(n).padStart(2, '0');

        const setState = (state, msg) => {
            if (wrap)   wrap.dataset.state = state;
            if (statEl) statEl.textContent = msg || '';
        };

        const fetchTimes = (lat, lng) => {
            const d = new Date();
            const date = `${pad(d.getDate())}-${pad(d.getMonth() + 1)}-${d.getFullYear()}`;
            const url = `https://api.aladhan.com/v1/timings/${date}?latitude=${lat}&longitude=${lng}`;
            return fetch(url).then(r => { if (!r.ok) throw 0; return r.json(); }).then(j => {
                const t = j && j.data && j.data.timings;
                if (!t || !t.Fajr || !t.Maghrib) throw 0;
                // Aladhan may append a tz label like "04:34 (PKT)" — keep HH:MM only.
                const clean = s => (String(s).match(/\d{1,2}:\d{2}/) || [''])[0];
                const suhur = clean(t.Fajr), iftar = clean(t.Maghrib);
                if (!suhur || !iftar) throw 0;
                if (suhurInput) suhurInput.value = suhur;
                if (iftarInput) iftarInput.value = iftar;
                calc(); save();
                const place = (j.data.meta && j.data.meta.timezone) || 'your location';
                setState('done', `✓ Filled for ${place} · Suhur ${suhur}, Iftar ${iftar} today. Adjust to your local masjid if it differs.`);
            });
        };

        btn.addEventListener('click', () => {
            if (!navigator.geolocation) {
                setState('warn', 'Your browser can’t share location — please enter the times manually.');
                return;
            }
            setState('loading', 'Getting your location…');
            navigator.geolocation.getCurrentPosition(
                pos => {
                    setState('loading', 'Fetching today’s Suhur & Iftar…');
                    fetchTimes(pos.coords.latitude.toFixed(4), pos.coords.longitude.toFixed(4))
                        .catch(() => setState('warn', 'Couldn’t fetch prayer times — please enter them manually.'));
                },
                err => setState('warn', err && err.code === 1
                    ? 'Location permission blocked — allow it and retry, or enter times manually.'
                    : 'Couldn’t get your location — please enter the times manually.'),
                { enableHighAccuracy: false, timeout: 12000, maximumAge: 10 * 60 * 1000 }
            );
        });
    })();

    /* Promise-based confirm — drop-in replacement for window.confirm()
       that uses the shared wf-modal markup with focus trap, ESC + backdrop. */
    const elModal         = document.querySelector('[data-modal]');
    const elModalBackdrop = document.querySelector('[data-modal-backdrop]');
    const elModalConfirm  = document.querySelector('[data-modal-confirm]');
    const elModalCancel   = document.querySelector('[data-modal-cancel]');
    const showConfirm = (opts = {}) => new Promise((resolve) => {
        if (!elModal) { resolve(window.confirm(opts.body || 'Continue?')); return; }
        const lastFocus = document.activeElement;
        elModal.hidden = false;
        document.body.classList.add('wf-modal-open');
        setTimeout(() => elModalConfirm && elModalConfirm.focus(), 30);
        const close = (result) => {
            elModal.hidden = true;
            document.body.classList.remove('wf-modal-open');
            elModalConfirm.removeEventListener('click', onConfirm);
            elModalCancel.removeEventListener('click', onCancel);
            elModalBackdrop.removeEventListener('click', onCancel);
            document.removeEventListener('keydown', onKey);
            if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
            resolve(result);
        };
        const onConfirm = () => close(true);
        const onCancel  = () => close(false);
        const onKey = (e) => {
            if (e.key === 'Escape') { e.preventDefault(); close(false); return; }
            if (e.key === 'Tab') {
                const targets = [elModalCancel, elModalConfirm];
                const i = targets.indexOf(document.activeElement);
                e.preventDefault();
                const next = e.shiftKey
                    ? (i <= 0 ? targets[targets.length - 1] : targets[i - 1])
                    : (i === -1 || i === targets.length - 1 ? targets[0] : targets[i + 1]);
                next.focus();
            }
        };
        elModalConfirm.addEventListener('click', onConfirm);
        elModalCancel.addEventListener('click', onCancel);
        elModalBackdrop.addEventListener('click', onCancel);
        document.addEventListener('keydown', onKey);
    });

    // Reset
    document.querySelector('[data-action="reset"]')?.addEventListener('click', async () => {
        const ok = await showConfirm();
        if (!ok) return;
        form.reset();
        try { localStorage.removeItem(STORAGE_KEY); } catch (_) {}
        updateCurrencySymbol();
        calc();
    });

    // Print
    document.querySelector('[data-action="print"]')?.addEventListener('click', () => window.print());

    // ── Share ─────────────────────────────────
    const buildShareText = () => {
        const daily   = document.querySelector('[data-output="dailyDuration"]')?.textContent || '0h 0m';
        const total   = document.querySelector('[data-output="totalHours"]')?.textContent   || '0h';
        const fidya   = document.querySelector('[data-output="fidyaTotal"]')?.textContent   || '$0.00';
        const url     = window.location.href.split('?')[0];
        const year    = new Date().getFullYear();

        return [
            `🌙 My Ramadan ${year} fasting plan`,
            ``,
            `Daily fast:    ${daily}`,
            `Total hours:   ${total}`,
            `Fidya owed:    ${fidya}`,
            ``,
            `"O you who have believed, decreed upon you is fasting..."`,
            `— Qur'an 2:183`,
            ``,
            `Calculated with the free Fasting Calculator at AQZTools.`,
            url,
        ].join('\n');
    };

    const shareModal  = document.querySelector('[data-share-modal]');
    const shareTextEl = document.getElementById('share-text');

    const updateSocialLinks = () => {
        const text = encodeURIComponent(shareTextEl?.value || '');
        const url  = encodeURIComponent(window.location.href.split('?')[0]);
        document.querySelectorAll('[data-share-platform]').forEach(a => {
            const p = a.dataset.sharePlatform;
            if (p === 'whatsapp') a.href = `https://wa.me/?text=${text}`;
            if (p === 'twitter')  a.href = `https://twitter.com/intent/tweet?text=${text}`;
            if (p === 'facebook') a.href = `https://www.facebook.com/sharer/sharer.php?u=${url}&quote=${text}`;
        });
    };

    const openShare = () => {
        if (!shareModal || !shareTextEl) return;
        shareTextEl.value = buildShareText();
        shareModal.hidden = false;
        shareModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        updateSocialLinks();
        setTimeout(() => shareTextEl.focus(), 50);
    };

    const closeShare = () => {
        if (!shareModal) return;
        shareModal.hidden = true;
        shareModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    document.querySelector('[data-action="share"]')?.addEventListener('click', async () => {
        const text = buildShareText();
        if (navigator.share) {
            try {
                await navigator.share({ title: 'My Ramadan Plan', text });
                return;
            } catch (err) {
                if (err.name === 'AbortError') return;
            }
        }
        openShare();
    });

    document.querySelectorAll('[data-share-close]').forEach(el =>
        el.addEventListener('click', closeShare));
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && shareModal && !shareModal.hidden) closeShare();
    });

    document.querySelector('[data-share-copy]')?.addEventListener('click', async () => {
        const text = shareTextEl?.value || '';
        const label = document.querySelector('[data-copy-label]');
        try {
            await navigator.clipboard.writeText(text);
            if (label) {
                const original = label.textContent;
                label.textContent = '✓ Copied!';
                setTimeout(() => { label.textContent = original; }, 2000);
            }
        } catch (_) {
            shareTextEl?.select();
        }
    });

    shareTextEl?.addEventListener('input', updateSocialLinks);
})();
