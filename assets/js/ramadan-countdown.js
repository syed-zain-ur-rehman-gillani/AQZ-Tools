/* ─────────────────────────────────────────────
   Ramadan Countdown — pure browser-side
   - Live tick every second, target chosen via a year dropdown.
   - Estimated dates come from the PHP page via data-attributes.
   - Saves the user's selected year to localStorage.
   ───────────────────────────────────────────── */

(() => {
    const root = document.querySelector('.countdown-section');
    if (!root) return;

    const STORAGE_KEY = 'aqz-ramadan-countdown-v1';

    // ── Static data from the PHP page ─────────
    let dates = {};
    try {
        dates = JSON.parse(root.dataset.ramadanDates || '{}');
    } catch (_) { dates = {}; }
    const defaultHijri = parseInt(root.dataset.defaultHijri, 10);

    // ── DOM refs ──────────────────────────────
    const yearSelect = root.querySelector('[data-cd-year]');
    const $$ = sel => root.querySelectorAll(sel);
    const setText = (key, val) => $$(`[data-cd="${key}"]`).forEach(el => el.textContent = val);
    const setNum = (key, val, pad = 2) => {
        $$(`[data-cd="${key}"]`).forEach(el => {
            const next = String(val).padStart(pad, '0');
            if (el.textContent !== next) el.textContent = next;
        });
    };
    const setKeydate = (key, val) =>
        document.querySelectorAll(`[data-keydate="${key}"]`).forEach(el => el.textContent = val);

    // ── Helpers ───────────────────────────────
    const fmtLongDate = d =>
        d.toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

    const fmtShortDate = d =>
        d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' });

    const addDays = (d, n) => {
        const r = new Date(d);
        r.setDate(r.getDate() + n);
        return r;
    };

    // Parse an ISO date as midnight LOCAL time (not UTC, so countdown matches user's wall clock).
    const parseLocal = iso => {
        const [y, m, d] = iso.split('-').map(Number);
        return new Date(y, m - 1, d, 0, 0, 0, 0);
    };

    // ── Persistence ──────────────────────────
    const saved = (() => {
        try { return JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}'); }
        catch (_) { return {}; }
    })();

    if (saved.hijri && yearSelect.querySelector(`option[value="${saved.hijri}"]`)) {
        yearSelect.value = saved.hijri;
    }

    yearSelect?.addEventListener('change', () => {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({ hijri: yearSelect.value }));
        } catch (_) {}
        render();
    });

    // ── Status banner ────────────────────────
    const statusEl = root.querySelector('[data-countdown-status]');
    const setStatus = (icon, text) => {
        if (!statusEl) return;
        statusEl.querySelector('.cd-status-icon').textContent = icon;
        statusEl.querySelector('.cd-status-text').textContent = text;
    };

    // ── Main render ──────────────────────────
    let currentTarget = null;

    const render = () => {
        const hijri = parseInt(yearSelect.value, 10);
        const iso   = dates[hijri];
        if (!iso) return;

        const target = parseLocal(iso);
        currentTarget = target;

        // Header text
        setText('hijri',       hijri);
        setText('targetDate',  fmtLongDate(target));

        // Key dates (relative to target)
        setKeydate('day1',     fmtShortDate(target));
        setKeydate('last10',   fmtShortDate(addDays(target, 20))); // night before 21st = night of 20th
        setKeydate('laylat',   fmtShortDate(addDays(target, 26)));
        setKeydate('eid',      fmtShortDate(addDays(target, 30))); // assume 30-day month

        tick();
    };

    const tick = () => {
        if (!currentTarget) return;
        const now = new Date();
        const ms  = currentTarget.getTime() - now.getTime();

        if (ms > 0) {
            // Counting down to start
            const totalSec = Math.floor(ms / 1000);
            const days     = Math.floor(totalSec / 86400);
            const hours    = Math.floor((totalSec % 86400) / 3600);
            const minutes  = Math.floor((totalSec % 3600) / 60);
            const seconds  = totalSec % 60;

            setNum('days',    days, 3);
            setNum('hours',   hours);
            setNum('minutes', minutes);
            setNum('seconds', seconds);
            setStatus('🌙', 'Ramadan begins in');
        } else {
            // Inside Ramadan — count days since start
            const daysSince = Math.floor(-ms / 86400000);
            const dayOfRamadan = daysSince + 1;
            if (dayOfRamadan <= 30) {
                setNum('days',    Math.max(0, 30 - dayOfRamadan), 3);
                setNum('hours',   0);
                setNum('minutes', 0);
                setNum('seconds', 0);
                setStatus('🕌', `Day ${dayOfRamadan} of Ramadan`);
            } else {
                // Ramadan has ended for this year
                setStatus('🎉', 'Eid Mubarak — Ramadan has ended');
                setNum('days', 0, 3); setNum('hours', 0); setNum('minutes', 0); setNum('seconds', 0);
            }
        }
    };

    // ── ICS download (Add to calendar) ───────
    const downloadIcs = () => {
        if (!currentTarget) return;
        const hijri = yearSelect.value;
        const start = currentTarget;
        const end   = addDays(start, 30); // 30-day estimate

        const fmtIcsDate = d => {
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${y}${m}${day}`;
        };

        const ics = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//AQZTools//Ramadan Countdown//EN',
            'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            `UID:ramadan-${hijri}@aqztools.com`,
            `DTSTAMP:${fmtIcsDate(new Date())}T000000Z`,
            `DTSTART;VALUE=DATE:${fmtIcsDate(start)}`,
            `DTEND;VALUE=DATE:${fmtIcsDate(end)}`,
            `SUMMARY:Ramadan ${hijri} AH (estimated)`,
            'DESCRIPTION:Estimated start of Ramadan. Confirmed start depends on local moon sighting.',
            'TRANSP:TRANSPARENT',
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ].join('\r\n');

        const blob = new Blob([ics], { type: 'text/calendar;charset=utf-8' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `ramadan-${hijri}.ics`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(a.href);
    };

    document.querySelector('[data-action="ics"]')?.addEventListener('click', downloadIcs);

    // ── Share ────────────────────────────────
    const buildShareText = () => {
        const days   = root.querySelector('[data-cd="days"]')?.textContent || '0';
        const hijri  = yearSelect.value;
        const target = root.querySelector('[data-cd="targetDate"]')?.textContent || '';
        const url    = window.location.href.split('?')[0];

        return [
            `🌙 Ramadan ${hijri} AH countdown`,
            ``,
            `Days remaining: ${parseInt(days, 10)}`,
            `Estimated start: ${target}`,
            ``,
            `"The month of Ramadan in which was revealed the Qur'an…"`,
            `— Qur'an 2:185`,
            ``,
            `Live countdown at AQZTools:`,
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
                await navigator.share({ title: 'Ramadan Countdown', text });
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

    // ── Boot ─────────────────────────────────
    render();
    setInterval(tick, 1000);
})();
