/* ─────────────────────────────────────────────
   Old English Text Generator — 28 medieval styles
   - Live preview as user types
   - Click any card → copy
   - Search filter, favorites, copy-all
   ───────────────────────────────────────────── */

(() => {
    // Mount whenever the results container is present — independent of body
    // classes so the tool keeps running regardless of header/SEO changes.
    const root = document.querySelector('[data-oe-results]');
    if (!root) return;

    const STORAGE_KEY = 'aqz-oldenglish-v1';
    const FAV_KEY     = 'aqz-oldenglish-favorites-v1';

    /* ════════════════════════════════════════
       HELPERS
       ════════════════════════════════════════ */

    // Map text against per-style upper/lower (and optional digit) tables.
    const mapWith = (upper, lower, digit) => (text) => {
        let out = '';
        for (const ch of text) {
            const code = ch.charCodeAt(0);
            if (code >= 65 && code <= 90)               out += upper[code - 65] ?? ch;
            else if (code >= 97 && code <= 122)         out += lower[code - 97] ?? ch;
            else if (digit && code >= 48 && code <= 57) out += digit[code - 48] ?? ch;
            else                                         out += ch;
        }
        return out;
    };

    // Build a contiguous Unicode range with optional letter-hole exceptions.
    const range = (start, count = 26, exceptions = {}) => {
        const arr = [];
        for (let i = 0; i < count; i++) {
            arr.push(exceptions[i] ?? String.fromCodePoint(start + i));
        }
        return arr;
    };

    // Wrap "{decor} text {decor}".
    const wrap = (l, r) => (t) => `${l} ${t} ${r ?? l}`;

    // Insert separator between every input character: H·e·l·l·o
    const sep = (s) => (t) => [...t].join(s);

    // Compose: apply transform A, then transform B
    const pipe = (a, b) => (t) => b(a(t));

    /* ════════════════════════════════════════
       FONT MAPS — Mathematical Alphanumeric Symbols
       (Latin-only by Unicode design)
       ════════════════════════════════════════ */

    // Fraktur (the classic "Old English"): 𝔄𝔅 / 𝔞𝔟
    const FRAK_U = range(0x1D504, 26, {
        2: 'ℭ', 7: 'ℌ', 8: 'ℑ', 17: 'ℜ', 25: 'ℨ',
    });
    const FRAK_L = range(0x1D51E);

    // Bold Fraktur: 𝕬𝕭 / 𝖆𝖇 — the heaviest "Old English"
    const BFRAK_U = range(0x1D56C);
    const BFRAK_L = range(0x1D586);

    // Double-struck (outline): 𝔸𝔹
    const DSTRK_U = range(0x1D538, 26, {
        2: 'ℂ', 7: 'ℍ', 13: 'ℕ', 15: 'ℙ', 16: 'ℚ', 17: 'ℝ', 25: 'ℤ',
    });
    const DSTRK_L = range(0x1D552);
    const DSTRK_D = range(0x1D7D8, 10);

    // Script (handwritten): 𝒜ℬ / 𝒶𝒷
    const SCRIPT_U = range(0x1D49C, 26, {
        1: 'ℬ', 4: 'ℰ', 5: 'ℱ', 7: 'ℋ', 8: 'ℐ',
        11: 'ℒ', 12: 'ℳ', 17: 'ℛ',
    });
    const SCRIPT_L = range(0x1D4B6, 26, { 4: 'ℯ', 6: 'ℊ', 14: 'ℴ' });

    // Bold Script: 𝓐𝓑 / 𝓪𝓫
    const BSCRIPT_U = range(0x1D4D0);
    const BSCRIPT_L = range(0x1D4EA);

    // Italic: 𝐴𝐵 / 𝑎𝑏
    const ITAL_U = range(0x1D434);
    const ITAL_L = range(0x1D44E, 26, { 7: 'ℎ' });

    // Bold Italic: 𝑨𝑩 / 𝒂𝒃
    const BITAL_U = range(0x1D468);
    const BITAL_L = range(0x1D482);

    // Bold Serif (for emphasis): 𝐀𝐁 / 𝐚𝐛
    const BOLD_U  = range(0x1D400);
    const BOLD_L  = range(0x1D41A);
    const BOLD_D  = range(0x1D7CE, 10);

    /* ════════════════════════════════════════
       RUNIC — Younger Futhark mapping (approximate)
       Many letters share rune symbols (no real 1:1 mapping
       exists for the modern English alphabet). Maps below
       give a "looks runic" feel rather than linguistic accuracy.
       ════════════════════════════════════════ */
    const RUNES_U = [
        'ᚨ','ᛒ','ᚲ','ᛞ','ᛖ','ᚠ','ᚷ','ᚺ','ᛁ','ᛃ',
        'ᚲ','ᛚ','ᛗ','ᚾ','ᛟ','ᛈ','ᛩ','ᚱ','ᛋ','ᛏ',
        'ᚢ','ᚡ','ᚹ','ᛪ','ᚤ','ᛉ',
    ];
    const RUNES_L = RUNES_U.slice(); // no lowercase distinction in runes

    /* ════════════════════════════════════════
       INDIVIDUAL STYLE FUNCTIONS
       ════════════════════════════════════════ */

    // Blackletter/script/italic have no native digit glyphs in Unicode, so we
    // route 0-9 to bold-serif digits (𝟎-𝟗). This keeps numbers styled instead
    // of dropping to plain ASCII — and because the decorated styles below pipe
    // through these base fns, every fraktur-derived variant inherits it too.
    const fraktur     = mapWith(FRAK_U,    FRAK_L,   BOLD_D);
    const boldFraktur = mapWith(BFRAK_U,   BFRAK_L,  BOLD_D);
    const dstruck     = mapWith(DSTRK_U,   DSTRK_L,  DSTRK_D);
    const script      = mapWith(SCRIPT_U,  SCRIPT_L, BOLD_D);
    const boldScript  = mapWith(BSCRIPT_U, BSCRIPT_L, BOLD_D);
    const italic      = mapWith(ITAL_U,    ITAL_L,   BOLD_D);
    const boldItalic  = mapWith(BITAL_U,   BITAL_L,  BOLD_D);
    const bold        = mapWith(BOLD_U,    BOLD_L,   BOLD_D);
    const runic       = mapWith(RUNES_U,   RUNES_L);

    const upperOf = (fn) => (t) => fn(t.toUpperCase());

    /* ════════════════════════════════════════
       STYLE LIBRARY (28 styles)
       Each entry: { id, name, hint, fn }
       ════════════════════════════════════════ */

    const STYLES = [
        // ── Pure typographic ─────────────────
        { id: 'fraktur',      name: 'Old English (Fraktur)',  hint: '𝔄𝔅𝔇 — the classic',                  fn: fraktur },
        { id: 'bold-fraktur', name: 'Bold Blackletter',        hint: '𝕬𝕭𝕮 — heaviest blackletter',         fn: boldFraktur },
        { id: 'dstruck',      name: 'Double-struck',           hint: '𝔸𝔹ℂ — outline / hollow',             fn: dstruck },
        { id: 'script',       name: 'Calligraphy Script',      hint: '𝒜ℬ𝒞 — flowing handwriting',           fn: script },
        { id: 'bold-script',  name: 'Bold Calligraphy',        hint: '𝓐𝓑𝓒 — fancy & bold',                fn: boldScript },
        { id: 'italic',       name: 'Italic Manuscript',       hint: '𝐴𝐵𝐶 — leaning serif',                fn: italic },
        { id: 'bold-italic',  name: 'Bold Italic',             hint: '𝑨𝑩𝑪 — emphatic & slanted',          fn: boldItalic },
        { id: 'bold',         name: 'Bold Serif',              hint: '𝐀𝐁𝐂 — strong & solid',               fn: bold },
        { id: 'fraktur-caps', name: 'Blackletter ALL CAPS',    hint: '𝕭𝕷𝕬𝕮𝕶 — for names / titles',        fn: upperOf(boldFraktur) },
        { id: 'runic',        name: 'Runic Futhark',           hint: 'ᚱᚢᚾᛁᚲ — viking / norse style',         fn: runic },

        // ── Decorated / wrapped ──────────────
        { id: 'royal',        name: 'Royal Decree',            hint: '⚜ 𝔄 ⚜ — official seal',              fn: pipe(fraktur, wrap('⚜')) },
        { id: 'crown',        name: 'Crowned',                  hint: '👑 𝔄 👑 — kingly',                   fn: pipe(fraktur, wrap('👑')) },
        { id: 'sword',        name: 'Knightly',                 hint: '⚔ 𝔄 ⚔ — warrior',                  fn: pipe(fraktur, wrap('⚔')) },
        { id: 'castle',       name: 'Castle',                  hint: '🏰 𝔄 🏰 — kingdom',                  fn: pipe(fraktur, wrap('🏰')) },
        { id: 'dragon',       name: 'Dragon\'s Breath',        hint: '🐉 𝔄 🐉 — legendary',                fn: pipe(fraktur, wrap('🐉')) },
        { id: 'cross',        name: 'Holy Cross',              hint: '✟ 𝔄 ✟ — sacred',                    fn: pipe(fraktur, wrap('✟')) },
        { id: 'tomb',         name: 'Gothic Tomb',             hint: '✠ 𝔄 ✠ — solemn',                    fn: pipe(fraktur, wrap('✠')) },
        { id: 'star',         name: 'Astral',                   hint: '✦ 𝔄 ✦ — celestial',                  fn: pipe(fraktur, wrap('✦')) },
        { id: 'goblet',       name: 'Royal Feast',             hint: '🍷 𝔄 🍷 — banquet',                  fn: pipe(fraktur, wrap('🍷')) },
        { id: 'rose',         name: 'Rose Manuscript',         hint: '❦ 𝔄 ❦ — illuminated',                fn: pipe(fraktur, wrap('❦')) },
        { id: 'royal-banner', name: 'Royal Banner',            hint: '⚜👑 𝔄 👑⚜ — pageantry',              fn: pipe(fraktur, wrap('⚜👑', '👑⚜')) },
        { id: 'magic',        name: 'Wizardry',                hint: '🪄✨ 𝔄 ✨🪄 — sorcery',                fn: pipe(fraktur, wrap('🪄✨', '✨🪄')) },
        { id: 'diamond',      name: 'Diamond Insignia',        hint: '❖ 𝔄 ❖ — heraldic',                  fn: pipe(fraktur, wrap('❖')) },
        { id: 'angle',        name: 'Anchored',                hint: '⟨ 𝔄 ⟩ — bracketed',                  fn: pipe(fraktur, (t) => `⟨ ${t} ⟩`) },
        { id: 'quote',        name: 'Royal Quotation',         hint: '« 𝔄 » — quoted decree',              fn: pipe(fraktur, (t) => `« ${t} »`) },
        { id: 'crossed',      name: 'Crossed Swords',          hint: '⚔ ◇ 𝔄 ◇ ⚔ — battle-ready',          fn: pipe(fraktur, (t) => `⚔ ◇ ${t} ◇ ⚔`) },

        // ── Composite typography ─────────────
        { id: 'fraktur-dotted', name: 'Spaced Blackletter',   hint: '𝔅·𝔩·𝔞·𝔠·𝔨 — dot-spaced',           fn: pipe(fraktur, sep('·')) },
        { id: 'fraktur-rule',   name: 'Royal Rule',           hint: '━ 𝔄 ━ — bannered',                   fn: pipe(fraktur, (t) => `━━ ${t} ━━`) },
    ];

    /* ════════════════════════════════════════
       DOM REFS + STATE
       ════════════════════════════════════════ */

    const $  = sel => document.querySelector(sel);
    const $$ = sel => document.querySelectorAll(sel);

    const elInput     = $('#oe-input');
    const elResults   = $('[data-oe-results]');
    const elSearch    = $('[data-oe-search]');
    const elCharCnt   = $('[data-char-count]');
    const elVisCnt    = $('[data-style-visible]');
    const elTotalCnt  = $('[data-style-total]');
    const elFavCard   = $('[data-fav-card]');
    const elFavGrid   = $('[data-fav-grid]');
    const toastEl     = $('[data-copy-toast]');

    let query = '';

    /* ════════════════════════════════════════
       PERSISTENCE
       ════════════════════════════════════════ */

    const saveSettings = () => {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify({ text: elInput.value })); }
        catch (_) {}
    };

    const loadSettings = () => {
        try {
            const data = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
            if (typeof data.text === 'string' && data.text.length) elInput.value = data.text;
        } catch (_) {}
    };

    const getFavs = () => {
        try { return JSON.parse(localStorage.getItem(FAV_KEY) || '[]'); }
        catch (_) { return []; }
    };
    const setFavs = list => {
        try { localStorage.setItem(FAV_KEY, JSON.stringify(list)); } catch (_) {}
    };
    const isFav = id => getFavs().includes(id);
    const toggleFav = id => {
        const favs = getFavs();
        const i = favs.indexOf(id);
        if (i === -1) favs.push(id);
        else favs.splice(i, 1);
        setFavs(favs);
        renderFavorites();
        document.querySelectorAll(`[data-style-id="${id}"]`).forEach(card => {
            card.classList.toggle('fav', favs.includes(id));
        });
    };

    /* ════════════════════════════════════════
       COPY + TOAST
       ════════════════════════════════════════ */

    let toastTimer;
    const showToast = (msg = 'Copied!') => {
        if (!toastEl) return;
        toastEl.querySelector('.copy-toast-text').textContent = msg;
        toastEl.hidden = false;
        toastEl.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toastEl.classList.remove('show');
            setTimeout(() => { toastEl.hidden = true; }, 250);
        }, 1400);
    };

    const copyToClipboard = async (text) => {
        try { await navigator.clipboard.writeText(text); }
        catch (_) {
            const ta = document.createElement('textarea');
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); } catch (_) {}
            ta.remove();
        }
    };

    /* ════════════════════════════════════════
       RENDER
       ════════════════════════════════════════ */

    const escapeHtml = s => s.replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    const styleCard = (style, transformed, opts = {}) => {
        const fav = isFav(style.id);
        const card = document.createElement('div');
        card.className = 'wt-card oe-card' + (fav ? ' fav' : '');
        card.dataset.styleId = style.id;
        card.innerHTML = `
            <div class="wt-card-head">
                <span class="wt-style-name">${escapeHtml(style.name)}</span>
                <span class="oe-style-hint">${escapeHtml(style.hint)}</span>
                <button type="button" class="oe-fav" data-action="toggle-fav"
                        aria-label="${fav ? 'Remove favorite' : 'Save favorite'}"
                        title="${fav ? 'Remove from favorites' : 'Save to favorites'}">
                    <svg viewBox="0 0 24 24" fill="${fav ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                </button>
            </div>
            <button type="button" class="oe-output" data-action="copy" title="Click to copy">
                <span class="oe-output-text">${escapeHtml(transformed)}</span>
                <span class="wt-copy-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                </span>
            </button>
        `;
        return card;
    };

    const filterStyles = () => {
        const q = query.trim().toLowerCase();
        if (!q) return STYLES;
        return STYLES.filter(s =>
            s.name.toLowerCase().includes(q) ||
            s.id.includes(q) ||
            s.hint.toLowerCase().includes(q)
        );
    };

    const renderResults = () => {
        const text = elInput.value || '';
        const list = filterStyles();
        elResults.innerHTML = '';
        list.forEach((s, i) => {
            const card = styleCard(s, s.fn(text));
            card.style.animationDelay = (i * 0.02) + 's';
            elResults.appendChild(card);
        });
        if (elVisCnt) elVisCnt.textContent = list.length;
        if (elTotalCnt) elTotalCnt.textContent = STYLES.length;
        if (!list.length) {
            const empty = document.createElement('div');
            empty.className = 'wt-empty';
            empty.innerHTML = '🔍 No styles match — try a different keyword.';
            elResults.appendChild(empty);
        }
    };

    const renderFavorites = () => {
        const favs = getFavs();
        if (!favs.length) { elFavCard.hidden = true; return; }
        elFavCard.hidden = false;
        elFavGrid.innerHTML = '';
        const text = elInput.value || '';
        favs.forEach(id => {
            const s = STYLES.find(x => x.id === id);
            if (!s) return;
            elFavGrid.appendChild(styleCard(s, s.fn(text)));
        });
    };

    const updateCharCount = () => {
        if (elCharCnt) elCharCnt.textContent = [...elInput.value].length;
    };

    /* ════════════════════════════════════════
       EVENT WIRING
       ════════════════════════════════════════ */

    const refresh = () => {
        updateCharCount();
        renderResults();
        renderFavorites();
        saveSettings();
    };

    elInput.addEventListener('input', refresh);

    document.querySelector('[data-action="clear"]')?.addEventListener('click', () => {
        elInput.value = '';
        elInput.focus();
        refresh();
    });

    const elSearchClear = document.querySelector('[data-oe-search-clear]');
    const syncSearchClear = () => {
        if (elSearchClear) elSearchClear.hidden = !elSearch || elSearch.value === '';
    };
    elSearch?.addEventListener('input', () => {
        query = elSearch.value;
        syncSearchClear();
        renderResults();
    });
    elSearchClear?.addEventListener('click', () => {
        if (!elSearch) return;
        elSearch.value = '';
        query = '';
        syncSearchClear();
        renderResults();
        elSearch.focus();
    });
    syncSearchClear();

    // Delegated clicks: copy / toggle-fav
    document.addEventListener('click', async (e) => {
        const action = e.target.closest('[data-action]')?.dataset.action;
        if (!action) return;
        const card = e.target.closest('.wt-card');
        const id = card?.dataset.styleId;
        if (!id) return;
        const style = STYLES.find(s => s.id === id);
        if (!style) return;

        if (action === 'copy') {
            const text = style.fn(elInput.value || '');
            await copyToClipboard(text);
            card.classList.add('copied');
            setTimeout(() => card.classList.remove('copied'), 700);
            showToast('Copied · ' + style.name);
            return;
        }
        if (action === 'toggle-fav') {
            e.stopPropagation();
            toggleFav(id);
            showToast(isFav(id) ? 'Saved ⭐' : 'Removed');
            return;
        }
    });

    // Copy all
    document.querySelector('[data-action="copy-all"]')?.addEventListener('click', async () => {
        const text = elInput.value || '';
        if (!text.trim()) { showToast('Type something first'); return; }
        const out = STYLES.map(s => `${s.name}\n${s.fn(text)}`).join('\n\n');
        await copyToClipboard(out);
        showToast(`Copied ${STYLES.length} styles`);
    });

    // Clear favorites — uses styled confirm modal instead of window.confirm()
    document.querySelector('[data-action="clear-favorites"]')?.addEventListener('click', async () => {
        const ok = await showConfirm({
            title:       'Remove all saved styles?',
            body:        "Your favorites list will be cleared. This can't be undone.",
            confirmText: 'Yes, clear',
            cancelText:  'Cancel',
        });
        if (!ok) return;
        setFavs([]);
        renderFavorites();
        document.querySelectorAll('.wt-card.fav').forEach(c => c.classList.remove('fav'));
    });

    /* ════════════════════════════════════════
       CUSTOM CONFIRM MODAL
       Promise-based replacement for window.confirm() — same pattern + class
       names as the water-fasting tool so the styling is shared.
       ════════════════════════════════════════ */

    const elModal         = document.querySelector('[data-modal]');
    const elModalBackdrop = document.querySelector('[data-modal-backdrop]');
    const elModalConfirm  = document.querySelector('[data-modal-confirm]');
    const elModalCancel   = document.querySelector('[data-modal-cancel]');
    const elModalTitle    = document.querySelector('[data-modal-title]');
    const elModalBody     = document.querySelector('[data-modal-body]');

    let modalLastFocus = null;
    let modalKeyHandler = null;

    const showConfirm = (opts = {}) => new Promise((resolve) => {
        if (!elModal) { resolve(window.confirm(opts.body || 'Continue?')); return; }
        if (elModalTitle && opts.title) elModalTitle.textContent = opts.title;
        if (elModalBody  && opts.body)  elModalBody.textContent  = opts.body;
        if (elModalConfirm && opts.confirmText) elModalConfirm.textContent = opts.confirmText;
        if (elModalCancel  && opts.cancelText)  elModalCancel.textContent  = opts.cancelText;

        modalLastFocus = document.activeElement;
        elModal.hidden = false;
        document.body.classList.add('wf-modal-open');
        setTimeout(() => elModalConfirm && elModalConfirm.focus(), 30);

        const close = (result) => {
            elModal.hidden = true;
            document.body.classList.remove('wf-modal-open');
            elModalConfirm.removeEventListener('click', onConfirm);
            elModalCancel.removeEventListener('click', onCancel);
            elModalBackdrop.removeEventListener('click', onCancel);
            if (modalKeyHandler) {
                document.removeEventListener('keydown', modalKeyHandler);
                modalKeyHandler = null;
            }
            if (modalLastFocus && typeof modalLastFocus.focus === 'function') {
                modalLastFocus.focus();
            }
            resolve(result);
        };
        const onConfirm = () => close(true);
        const onCancel  = () => close(false);

        elModalConfirm.addEventListener('click', onConfirm);
        elModalCancel.addEventListener('click', onCancel);
        elModalBackdrop.addEventListener('click', onCancel);
        modalKeyHandler = (e) => {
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
        document.addEventListener('keydown', modalKeyHandler);
    });

    /* ════════════════════════════════════════
       SHARE
       ════════════════════════════════════════ */

    const buildShareText = () => {
        const text = elInput.value || '';
        if (!text.trim()) return '';
        const top = STYLES.slice(0, 6).map(s => `${s.name}: ${s.fn(text)}`).join('\n');
        return [
            `⚜ Medieval text styles for "${text}":`,
            ``,
            top,
            ``,
            `25+ more: ${window.location.href.split('?')[0]}`,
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
        if (!elInput.value.trim()) { showToast('Type something first'); return; }
        const text = buildShareText();
        if (navigator.share) {
            try { await navigator.share({ title: 'Medieval Text', text }); return; }
            catch (err) { if (err.name === 'AbortError') return; }
        }
        openShare();
    });

    document.querySelectorAll('[data-share-close]').forEach(el => el.addEventListener('click', closeShare));
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && shareModal && !shareModal.hidden) closeShare();
    });

    document.querySelector('[data-share-copy]')?.addEventListener('click', async () => {
        const text = shareTextEl?.value || '';
        const label = document.querySelector('[data-copy-label]');
        await copyToClipboard(text);
        if (label) {
            const original = label.textContent;
            label.textContent = '✓ Copied!';
            setTimeout(() => { label.textContent = original; }, 2000);
        }
    });

    shareTextEl?.addEventListener('input', updateSocialLinks);

    /* ════════════════════════════════════════
       BOOT
       ════════════════════════════════════════ */

    loadSettings();
    refresh();
})();
