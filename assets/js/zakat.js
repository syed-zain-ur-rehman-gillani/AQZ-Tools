/* ─────────────────────────────────────────────
   Zakat Calculator — pure browser-side
   ─────────────────────────────────────────────
   - All calculation runs locally. Nothing leaves the device.
   - Inputs auto-save to localStorage so users can come back later.
   - One recalc on every input change keeps the summary live.
   ───────────────────────────────────────────── */

(() => {
    const form = document.querySelector('.zakat-form');
    if (!form) return;

    const STORAGE_KEY = 'aqz-zakat-v1';

    // Nisab thresholds (grams of pure metal — Prophetic standard)
    const NISAB_SILVER_G = 612.36; // 52.5 tola
    const NISAB_GOLD_G   = 87.48;  // 7.5 tola

    // 1 tola = 11.664 g (subcontinental standard)
    const TOLA_TO_G = 11.664;

    // ── Helpers ────────────────────────────────
    const $  = sel => form.querySelector(sel) || document.querySelector(sel);
    const $$ = sel => document.querySelectorAll(sel);

    const num = name => {
        const el = form.querySelector(`[name="${name}"]`);
        const v = parseFloat(el?.value);
        return isFinite(v) && v > 0 ? v : 0;
    };

    const checked = name => !!form.querySelector(`[name="${name}"]`)?.checked;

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

    // ── Currency / unit handling ──────────────
    const updateCurrencySymbol = () => {
        const sel = $('[name="currency"]');
        const opt = sel?.options[sel.selectedIndex];
        currencySymbol = opt?.dataset.symbol || '$';
        $$('[data-currency-symbol]').forEach(el => el.textContent = currencySymbol);
    };

    const updateUnitLabel = () => {
        const unit = $('[name="unit"]')?.value || 'g';
        const labelText  = unit === 'tola' ? '(tola)' : '(grams)';
        const suffixText = unit === 'tola' ? 'tola'   : 'g';
        $$('[data-unit-label]').forEach(el  => el.textContent = labelText);
        $$('[data-unit-suffix]').forEach(el => el.textContent = suffixText);
    };

    // Convert a weight value (in user's chosen unit) to grams
    const toGrams = weight => {
        const unit = $('[name="unit"]')?.value || 'g';
        return unit === 'tola' ? weight * TOLA_TO_G : weight;
    };

    // ── Main calculation ──────────────────────
    const calc = () => {
        // Reference prices (always per gram of pure metal)
        const goldPrice   = num('gold_price');
        const silverPrice = num('silver_price');

        // Holdings → weights in grams
        const goldGrams   = toGrams(num('gold_weight'));
        const silverGrams = toGrams(num('silver_weight'));

        // Karat purity (24k = 100%, 22k = 91.67%, etc.)
        const karat = parseFloat($('[name="gold_karat"]')?.value || 24);
        const purity = karat / 24;

        // Asset values
        const cash = num('cash_hand') + num('cash_bank') + num('cash_other');
        const goldValue = goldGrams * purity * goldPrice;
        const silverValue = silverGrams * silverPrice;
        const investments = num('inv_stocks') + num('inv_crypto') + num('inv_pension') + num('inv_other');
        const business = num('biz_inventory') + num('biz_receivables') + num('biz_cash');
        const liabilities = num('liab_short') + num('liab_bills') + num('liab_other');

        const totalAssets = cash + goldValue + silverValue + investments + business;
        const netWealth = Math.max(0, totalAssets - liabilities);

        // Nisab threshold (in user's currency)
        const basis = $('[name="nisab_basis"]')?.value || 'silver';
        const nisabValue = basis === 'gold'
            ? NISAB_GOLD_G * goldPrice
            : NISAB_SILVER_G * silverPrice;

        const aboveNisab = nisabValue > 0 && netWealth >= nisabValue;
        const hawlOk = checked('hawl_confirmed');
        const zakat = (aboveNisab && hawlOk) ? netWealth * 0.025 : 0;

        // Progress to nisab (capped at 100% for the bar)
        const progressRaw = nisabValue > 0 ? (netWealth / nisabValue) * 100 : 0;
        const progressPct = Math.min(100, progressRaw);

        // ── Update outputs ────────────────────
        setText('totalAssets', fmt(totalAssets));
        setText('totalLiab',   fmt(liabilities));
        setText('netWealth',   fmt(netWealth));
        setText('netWealth2',  fmt(netWealth));
        setText('nisabValue',  fmt(nisabValue));
        setText('zakatDue',    fmt(zakat));
        setText('nisabProgress', Math.round(progressRaw) + '%');

        const fill = document.querySelector('[data-output="progressFill"]');
        if (fill) fill.style.width = progressPct + '%';

        // Breakdown table
        setText('bd_cash',         fmt(cash));
        setText('bd_gold',         fmt(goldValue));
        setText('bd_silver',       fmt(silverValue));
        setText('bd_investments',  fmt(investments));
        setText('bd_business',     fmt(business));
        setText('bd_totalAssets',  fmt(totalAssets));
        setText('bd_liabilities',  fmt(liabilities));
        setText('bd_netWealth',    fmt(netWealth));
        setText('bd_nisab',        fmt(nisabValue));
        setText('bd_nisabBasis',   basis);
        setText('bd_aboveNisab',   aboveNisab ? '✓ Yes' : '✗ No');
        setText('bd_hawl',         hawlOk ? '✓ Yes' : '✗ Not confirmed');
        setText('bd_zakat',        fmt(zakat));

        // Status banner
        updateStatus({ totalAssets, netWealth, nisabValue, aboveNisab, hawlOk, zakat });
    };

    const updateStatus = ({ totalAssets, aboveNisab, hawlOk, zakat }) => {
        const banner = document.querySelector('[data-zakat-status]');
        if (!banner) return;
        const icon = banner.querySelector('.zakat-status-icon');
        const text = banner.querySelector('.zakat-status-text');
        banner.dataset.state = '';

        if (totalAssets <= 0) {
            banner.dataset.state = 'idle';
            icon.textContent = '⏳';
            text.textContent = 'Enter your assets to see your Zakat';
        } else if (!aboveNisab) {
            banner.dataset.state = 'below';
            icon.textContent = '🌱';
            text.textContent = 'Your wealth is below nisab — no Zakat is due this year.';
        } else if (!hawlOk) {
            banner.dataset.state = 'pending';
            icon.textContent = '📅';
            text.textContent = 'Above nisab — confirm hawl below to finalise the amount.';
        } else if (zakat > 0) {
            banner.dataset.state = 'due';
            icon.textContent = '✅';
            text.textContent = 'You owe Zakat. Distribute the amount below to those eligible.';
        }
    };

    // ── Persistence ────────────────────────────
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

    // ── Live gold/silver prices ────────────────
    // Server proxy (cached, multi-provider, never hard-fails). We convert its
    // USD/gram figure into the user's currency via the shared FX cache, then
    // fill the price fields — unless the user has typed their own (manual mode).
    const METAL_ENDPOINT = (document.body.dataset.basePath || '') + '/api/metal-prices.php';
    const FX_CACHE_KEY   = 'aqz-fx-v2';          // shared with fitrana/qurbani
    const FX_TTL_MS      = 60 * 60 * 1000;       // 1 hour
    const PRICE_MODE_KEY = 'aqz-zakat-pricemode-v1';

    const goldInput   = form.querySelector('[name="gold_price"]');
    const silverInput = form.querySelector('[name="silver_price"]');
    const liveWrap    = document.querySelector('[data-live-rates]');
    const statusEl    = document.querySelector('[data-live-status]');

    let liveUSD = null;                          // { gold, silver } USD/gram, pre-FX
    let priceMode = 'auto';
    try { priceMode = localStorage.getItem(PRICE_MODE_KEY) || 'auto'; } catch (_) {}

    const setPriceMode = (m) => {
        priceMode = m;
        try { localStorage.setItem(PRICE_MODE_KEY, m); } catch (_) {}
        if (liveWrap) liveWrap.dataset.mode = m;
    };
    if (liveWrap) liveWrap.dataset.mode = priceMode;

    const curCurrency = () => $('[name="currency"]')?.value || 'USD';

    const setStatus = (html, state) => {
        if (liveWrap) liveWrap.dataset.state = state || '';
        if (statusEl) statusEl.innerHTML = html;
    };

    const agoText = (ts) => {
        if (!ts) return '';
        const s = Math.max(0, Math.floor(Date.now() / 1000 - ts));
        if (s < 90) return 'just now';
        const m = Math.floor(s / 60);
        if (m < 60) return m + ' min ago';
        const h = Math.floor(m / 60);
        if (h < 48) return h + ' hr ago';
        return Math.floor(h / 24) + ' d ago';
    };

    // Shared FX cache (open.er-api.com). Returns USD→target rate, or null on failure.
    const fxRate = async (target) => {
        if (!target || target === 'USD') return 1;
        let rates = null;
        try {
            const raw = localStorage.getItem(FX_CACHE_KEY);
            if (raw) {
                const c = JSON.parse(raw);
                if (c?.rates && (Date.now() - c.t) < FX_TTL_MS) rates = c.rates;
            }
        } catch (_) {}
        if (!rates) {
            try {
                const res = await fetch('https://open.er-api.com/v6/latest/USD');
                if (res.ok) {
                    const d = await res.json();
                    if (d?.result === 'success' && d?.rates) {
                        rates = d.rates;
                        try { localStorage.setItem(FX_CACHE_KEY, JSON.stringify({ t: Date.now(), rates })); } catch (_) {}
                    }
                }
            } catch (_) {}
        }
        const r = rates?.[target];
        return isFinite(r) && r > 0 ? r : null;
    };

    // Fill the price inputs from liveUSD, converted into the selected currency.
    const applyLive = async () => {
        if (!liveUSD) return 1;
        const fx   = await fxRate(curCurrency());
        const rate = fx === null ? 1 : fx;
        if (goldInput)   goldInput.value   = (liveUSD.gold   * rate).toFixed(2);
        if (silverInput) silverInput.value = (liveUSD.silver * rate).toFixed(2);
        calc(); save();
        return fx;
    };

    const showLiveStatus = (data, fxOk) => {
        const ccy = curCurrency();
        if (data.stale) {
            setStatus('⚠ Live rates are temporarily unavailable — using approximate values. Please verify today’s price or enter it manually.', 'warn');
        } else if (priceMode !== 'auto') {
            setStatus('You’re using your own prices. <button type="button" class="zakat-live-btn" data-action="use-live">↺ Switch to live rates</button>', 'idle');
        } else if (fxOk === null && ccy !== 'USD') {
            setStatus('🟢 Live gold &amp; silver applied in <b>USD</b> (couldn’t convert to ' + ccy + ') · updated ' + agoText(data.updated_at) + ' · <button type="button" class="zakat-live-btn" data-action="refresh-rates">refresh</button>', 'warn');
        } else {
            setStatus('🟢 Live rates applied · <b>' + ccy + '</b> · updated ' + agoText(data.updated_at) + ' · <button type="button" class="zakat-live-btn" data-action="refresh-rates">refresh</button>', 'live');
        }
    };

    const fetchLive = async ({ refresh = false } = {}) => {
        setStatus('⏳ Fetching live gold &amp; silver rates…', 'loading');
        try {
            const res = await fetch(METAL_ENDPOINT + (refresh ? '?refresh=1' : ''));
            if (!res.ok) throw 0;
            const data = await res.json();
            if (!data || !data.ok || !(data.gold_usd_g > 0)) throw 0;
            liveUSD = { gold: data.gold_usd_g, silver: data.silver_usd_g };
            let fxOk = 1;
            if (priceMode === 'auto') fxOk = await applyLive();
            showLiveStatus(data, fxOk);
        } catch (_) {
            setStatus('⚠ Couldn’t fetch live rates. Enter today’s gold/silver price manually for an accurate result.', 'warn');
        }
    };

    // Typing in a price field switches to manual mode (stops auto-overwrites).
    [goldInput, silverInput].forEach(el => el?.addEventListener('input', () => {
        if (priceMode !== 'manual') {
            setPriceMode('manual');
            setStatus('You’re using your own prices. <button type="button" class="zakat-live-btn" data-action="use-live">↺ Switch to live rates</button>', 'idle');
        }
    }));

    // Delegated clicks for the refresh / use-live buttons inside the status bar.
    liveWrap?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;
        if (btn.dataset.action === 'refresh-rates') fetchLive({ refresh: true });
        else if (btn.dataset.action === 'use-live')  { setPriceMode('auto'); fetchLive(); }
    });

    // ── Wire up ────────────────────────────────
    load();
    updateCurrencySymbol();
    updateUnitLabel();
    calc();
    fetchLive();  // progressive enhancement — page already works without it

    form.addEventListener('input', () => { calc(); save(); });
    form.addEventListener('change', () => {
        updateCurrencySymbol();
        updateUnitLabel();
        calc();
        save();
        if (priceMode === 'auto' && liveUSD) applyLive(); // re-convert on currency change
    });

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
        setPriceMode('auto');
        updateCurrencySymbol();
        updateUnitLabel();
        calc();
        fetchLive(); // pull fresh live prices back in after a reset
    });

    // Print
    document.querySelector('[data-action="print"]')?.addEventListener('click', () => window.print());

    // ── Share ──────────────────────────────────
    const buildShareText = () => {
        const zakat   = document.querySelector('[data-output="zakatDue"]')?.textContent || '';
        const net     = document.querySelector('[data-output="netWealth"]')?.textContent || '';
        const above   = document.querySelector('[data-output="bd_aboveNisab"]')?.textContent || '';
        const url     = window.location.href.split('?')[0];
        const year    = new Date().getFullYear();

        return [
            `🤲 My Zakat calculation for ${year}`,
            ``,
            `Net wealth:   ${net}`,
            `Above nisab:  ${above.replace(/[✓✗]\s?/, '')}`,
            `Zakat due:    ${zakat}  (2.5%)`,
            ``,
            `"Take from their wealth a charity by which you purify them."`,
            `— Qur'an 9:103`,
            ``,
            `Calculated with the free Zakat Calculator at AQZTools.`,
            url,
        ].join('\n');
    };

    const shareModal = document.querySelector('[data-share-modal]');
    const shareTextEl = document.getElementById('share-text');

    const openShare = () => {
        if (!shareModal || !shareTextEl) return;
        shareTextEl.value = buildShareText();
        shareModal.hidden = false;
        shareModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        // Update social links with current text
        updateSocialLinks();
        // Focus textarea so user can edit immediately
        setTimeout(() => shareTextEl.focus(), 50);
    };

    const closeShare = () => {
        if (!shareModal) return;
        shareModal.hidden = true;
        shareModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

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

    document.querySelector('[data-action="share"]')?.addEventListener('click', async () => {
        const text = buildShareText();
        // Try native Web Share API first (mobile + modern browsers)
        if (navigator.share) {
            try {
                await navigator.share({
                    title: 'My Zakat Calculation',
                    text:  text,
                });
                return;
            } catch (err) {
                // User cancelled or share failed — fall through to modal
                if (err.name === 'AbortError') return;
            }
        }
        openShare();
    });

    // Modal close handlers
    document.querySelectorAll('[data-share-close]').forEach(el =>
        el.addEventListener('click', closeShare));
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && shareModal && !shareModal.hidden) closeShare();
    });

    // Copy to clipboard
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
            // Fallback: select the textarea so user can copy manually
            shareTextEl?.select();
        }
    });

    // Update social links live as user edits the textarea
    shareTextEl?.addEventListener('input', updateSocialLinks);
})();
