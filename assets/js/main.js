/* ─────────────────────────────────────────────
   AQZTools — global JS
   ───────────────────────────────────────────── */

/* ── Tools dropdown ─────────────────────────── */
(() => {
    const toolsItem = document.getElementById('toolsItem');
    const toolsToggle = document.getElementById('toolsToggle');
    if (!toolsItem || !toolsToggle) return;

    toolsToggle.addEventListener('click', e => {
        e.stopPropagation();
        const isOpen = toolsItem.classList.toggle('open');
        toolsToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
    document.addEventListener('click', e => {
        if (!toolsItem.contains(e.target)) {
            toolsItem.classList.remove('open');
            toolsToggle.setAttribute('aria-expanded', 'false');
        }
    });
})();

/* ── Mobile menu drawer ─────────────────────────
   Hamburger toggle was previously unwired — clicking ☰
   did nothing. This now opens the .nav-menu drawer
   below the nav bar on small screens, with a backdrop,
   ESC-to-close, and route-change auto-close. */
(() => {
    const toggle = document.getElementById('menuToggle');
    const menu = document.getElementById('navMenu');
    const backdrop = document.getElementById('navBackdrop');
    if (!toggle || !menu) return;

    const setOpen = (open) => {
        toggle.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        menu.classList.toggle('is-open', open);
        document.body.classList.toggle('nav-open', open);
        if (backdrop) {
            backdrop.hidden = false;
            // Force reflow so the .is-open transition runs even when
            // toggling immediately after the [hidden] removal.
            // eslint-disable-next-line no-unused-expressions
            backdrop.offsetHeight;
            backdrop.classList.toggle('is-open', open);
            if (!open) setTimeout(() => { backdrop.hidden = true; }, 250);
        }
    };

    toggle.addEventListener('click', (e) => {
        e.stopPropagation();
        setOpen(!menu.classList.contains('is-open'));
    });
    backdrop?.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && menu.classList.contains('is-open')) setOpen(false);
    });
    // Close when a nav link is clicked (so navigation feels snappy)
    menu.querySelectorAll('a').forEach(a =>
        a.addEventListener('click', () => setOpen(false)));
    // Close if the viewport grows past the breakpoint while open
    window.addEventListener('resize', () => {
        if (window.innerWidth > 768 && menu.classList.contains('is-open')) setOpen(false);
    });
})();

/* ── FAQ accordion ──────────────────────────── */
document.querySelectorAll('.faq-item').forEach(item => {
    const q = item.querySelector('.faq-q');
    if (q) q.addEventListener('click', () => item.classList.toggle('open'));
});

/* ── Newsletter form (saves to database) ──
   Submits email to /api/newsletter endpoint and shows success state. */
function handleNewsletter(e) {
    e.preventDefault();
    const form = e.currentTarget || e.target;
    if (!form) return;
    const input = form.querySelector('input[type="email"]');
    const btn = form.querySelector('button[type="submit"]');
    if (!btn || !input) return;

    const origLabel = btn.dataset.origLabel || btn.textContent;
    btn.dataset.origLabel = origLabel;
    btn.disabled = true;
    btn.textContent = '⏳ Subscribing...';

    const basePath = document.querySelector('[data-base-path]')?.dataset.basePath || '';

    fetch(basePath + '/api/newsletter.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ email: input.value })
        })
        .then(r => r.json())
        .then(data => {
            btn.textContent = data.success ? '✓ Subscribed' : '✗ Error';
            btn.classList.add(data.success ? 'is-success' : 'is-error');
            if (data.success && input) input.value = '';
            clearTimeout(window.__nlTimer);
            window.__nlTimer = setTimeout(() => {
                btn.disabled = false;
                btn.textContent = origLabel;
                btn.classList.remove('is-success', 'is-error');
            }, 3000);
        })
        .catch(() => {
            btn.textContent = '✗ Error';
            btn.classList.add('is-error');
            clearTimeout(window.__nlTimer);
            window.__nlTimer = setTimeout(() => {
                btn.disabled = false;
                btn.textContent = origLabel;
                btn.classList.remove('is-success', 'is-error');
            }, 3000);
        });
}
window.handleNewsletter = handleNewsletter;

/* ── Contact form (saves to database) ── */
function handleContact(e) {
    e.preventDefault();
    const form = e.currentTarget || e.target;
    if (!form) return;
    const btn = form.querySelector('button[type="submit"]');
    if (!btn) return;

    const origLabel = btn.textContent;
    btn.disabled = true;
    btn.textContent = '⏳ Sending...';

    const basePath = document.querySelector('[data-base-path]')?.dataset.basePath || '';
    const data = new FormData(form);

    fetch(basePath + '/api/contact.php', { method: 'POST', body: data })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                btn.textContent = '✅ Message sent!';
                form.reset();
            } else {
                btn.textContent = '✗ ' + (res.error || 'Error');
            }
            setTimeout(() => {
                btn.disabled = false;
                btn.textContent = origLabel;
            }, 3000);
        })
        .catch(err => {
            btn.textContent = '✗ Network error';
            setTimeout(() => {
                btn.disabled = false;
                btn.textContent = origLabel;
            }, 3000);
        });
}
window.handleContact = handleContact;

/* ── Scrollable filter row (arrows + edge-fade state) ─────────────
   Exposes `data-overflow`, `data-at-start`, `data-at-end` on each
   [data-filter-row] so CSS can hide arrows / fades cleanly.
   ──────────────────────────────────────────────────────────────── */
(() => {
    const rows = document.querySelectorAll('[data-filter-row]');
    if (!rows.length) return;

    rows.forEach(row => {
        const track = row.querySelector('[data-filter-track]');
        if (!track) return;

        const update = () => {
            const overflow = track.scrollWidth > track.clientWidth + 2;
            const atStart = track.scrollLeft <= 2;
            const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
            row.dataset.overflow = String(overflow);
            row.dataset.atStart = String(atStart);
            row.dataset.atEnd = String(atEnd);
        };

        // Initial state + on resize
        update();
        window.addEventListener('resize', update, { passive: true });
        track.addEventListener('scroll', update, { passive: true });

        // Wire arrow buttons
        row.querySelectorAll('[data-arrow]').forEach(btn => {
            btn.addEventListener('click', () => {
                const dir = btn.dataset.arrow === 'left' ? -1 : 1;
                const delta = Math.max(track.clientWidth * 0.7, 200);
                track.scrollBy({ left: dir * delta, behavior: 'smooth' });
            });
        });

        // Scroll the active pill into view on load (helpful when category is pre-selected)
        const active = track.querySelector('.active');
        if (active) {
            const trackRect = track.getBoundingClientRect();
            const activeRect = active.getBoundingClientRect();
            if (activeRect.left < trackRect.left || activeRect.right > trackRect.right) {
                active.scrollIntoView({ inline: 'center', block: 'nearest' });
            }
        }
    });
})();