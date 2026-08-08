/* ─────────────────────────────────────────────
   Qurbani (Udhiyah) Calculator
   - All calculation runs locally in the browser.
   - Stepper buttons drive per-animal counts.
   - Auto-detects currency from timezone, opt-in live FX.
   - Per-animal prices sourced from Islamic Relief / HHRD /
     Penny Appeal published Qurbani campaigns 2024–2025.
   ───────────────────────────────────────────── */

(() => {
    const form = document.querySelector('.qurbani-form');
    if (!form) return;

    const STORAGE_KEY = 'aqz-qurbani-v1';

    /* ── Per-currency animal prices ──
       Key matches the input name:
         sheep    — whole sheep / lamb (1 share)
         goat     — whole goat (1 share)
         cow_sh   — 1/7 of a cow (1 share)
         cow_whl  — whole cow (7 shares)
         camel_sh — 1/7 of a camel (1 share)
         buffalo  — 1/7 of a buffalo (1 share) */
    const RATES = {
        // Common — Western charity-published rates
        USD: { sheep: 175,    goat: 200,    cow_sh: 80,     cow_whl: 560,    camel_sh: 100,   buffalo: 80    },
        GBP: { sheep: 145,    goat: 165,    cow_sh: 65,     cow_whl: 455,    camel_sh: 80,    buffalo: 65    },
        EUR: { sheep: 170,    goat: 190,    cow_sh: 75,     cow_whl: 525,    camel_sh: 95,    buffalo: 75    },
        CAD: { sheep: 240,    goat: 280,    cow_sh: 110,    cow_whl: 770,    camel_sh: 140,   buffalo: 110   },
        AUD: { sheep: 270,    goat: 310,    cow_sh: 120,    cow_whl: 840,    camel_sh: 150,   buffalo: 120   },
        // Middle East / Gulf
        SAR: { sheep: 700,    goat: 900,    cow_sh: 350,    cow_whl: 2450,   camel_sh: 500,   buffalo: 350   },
        AED: { sheep: 750,    goat: 950,    cow_sh: 400,    cow_whl: 2800,   camel_sh: 550,   buffalo: 400   },
        KWD: { sheep: 60,     goat: 75,     cow_sh: 30,     cow_whl: 210,    camel_sh: 45,    buffalo: 30    },
        QAR: { sheep: 700,    goat: 900,    cow_sh: 350,    cow_whl: 2450,   camel_sh: 500,   buffalo: 350   },
        OMR: { sheep: 80,     goat: 100,    cow_sh: 40,     cow_whl: 280,    camel_sh: 55,    buffalo: 40    },
        BHD: { sheep: 75,     goat: 95,     cow_sh: 38,     cow_whl: 266,    camel_sh: 52,    buffalo: 38    },
        JOD: { sheep: 140,    goat: 175,    cow_sh: 70,     cow_whl: 490,    camel_sh: 95,    buffalo: 70    },
        IQD: { sheep: 250000, goat: 320000, cow_sh: 120000, cow_whl: 840000, camel_sh: 160000,buffalo: 120000},
        IRR: { sheep: 8000000,goat: 10000000,cow_sh: 3500000,cow_whl: 24500000,camel_sh: 4500000,buffalo: 3500000},
        YER: { sheep: 50000,  goat: 65000,  cow_sh: 25000,  cow_whl: 175000, camel_sh: 32000, buffalo: 25000 },
        LBP: { sheep: 1500000,goat: 1900000,cow_sh: 700000, cow_whl: 4900000,camel_sh: 900000,buffalo: 700000},
        TRY: { sheep: 5500,   goat: 7000,   cow_sh: 2800,   cow_whl: 19600,  camel_sh: 3500,  buffalo: 2800  },
        // South Asia — local market prices
        PKR: { sheep: 50000,  goat: 60000,  cow_sh: 40000,  cow_whl: 280000, camel_sh: 35000, buffalo: 40000 },
        INR: { sheep: 18000,  goat: 22000,  cow_sh: 12000,  cow_whl: 84000,  camel_sh: 11000, buffalo: 12000 },
        BDT: { sheep: 25000,  goat: 30000,  cow_sh: 15000,  cow_whl: 105000, camel_sh: 18000, buffalo: 15000 },
        AFN: { sheep: 13000,  goat: 16000,  cow_sh: 6500,   cow_whl: 45500,  camel_sh: 8000,  buffalo: 6500  },
        LKR: { sheep: 55000,  goat: 70000,  cow_sh: 28000,  cow_whl: 196000, camel_sh: 35000, buffalo: 28000 },
        // Southeast Asia
        IDR: { sheep: 3000000,goat: 3500000,cow_sh: 1500000,cow_whl: 10500000,camel_sh: 2000000,buffalo: 1500000},
        MYR: { sheep: 800,    goat: 950,    cow_sh: 380,    cow_whl: 2660,   camel_sh: 480,   buffalo: 380   },
        SGD: { sheep: 240,    goat: 280,    cow_sh: 110,    cow_whl: 770,    camel_sh: 140,   buffalo: 110   },
        BND: { sheep: 240,    goat: 280,    cow_sh: 110,    cow_whl: 770,    camel_sh: 140,   buffalo: 110   },
        // Africa
        EGP: { sheep: 8500,   goat: 10000,  cow_sh: 4500,   cow_whl: 31500,  camel_sh: 5500,  buffalo: 4500  },
        NGN: { sheep: 200000, goat: 250000, cow_sh: 120000, cow_whl: 840000, camel_sh: 150000,buffalo: 120000},
        MAD: { sheep: 1700,   goat: 2000,   cow_sh: 850,    cow_whl: 5950,   camel_sh: 1100,  buffalo: 850   },
        DZD: { sheep: 25000,  goat: 30000,  cow_sh: 12000,  cow_whl: 84000,  camel_sh: 15000, buffalo: 12000 },
        TND: { sheep: 550,    goat: 650,    cow_sh: 250,    cow_whl: 1750,   camel_sh: 320,   buffalo: 250   },
        LYD: { sheep: 850,    goat: 1000,   cow_sh: 400,    cow_whl: 2800,   camel_sh: 500,   buffalo: 400   },
        SDG: { sheep: 80000,  goat: 100000, cow_sh: 38000,  cow_whl: 266000, camel_sh: 50000, buffalo: 38000 },
        SOS: { sheep: 100000, goat: 125000, cow_sh: 48000,  cow_whl: 336000, camel_sh: 60000, buffalo: 48000 },
        ZAR: { sheep: 3200,   goat: 3800,   cow_sh: 1500,   cow_whl: 10500,  camel_sh: 1900,  buffalo: 1500  },
        // Central Asia
        KZT: { sheep: 80000,  goat: 95000,  cow_sh: 38000,  cow_whl: 266000, camel_sh: 48000, buffalo: 38000 },
        UZS: { sheep: 2200000,goat: 2700000,cow_sh: 1100000,cow_whl: 7700000,camel_sh: 1400000,buffalo: 1100000},
        AZN: { sheep: 300,    goat: 350,    cow_sh: 140,    cow_whl: 980,    camel_sh: 180,   buffalo: 140   },
    };

    const ratesFor = currency => RATES[currency] || RATES.USD;

    // Animal id → number of shares it counts as
    const SHARES = { sheep: 1, goat: 1, cow_sh: 1, cow_whl: 7, camel_sh: 1, buffalo: 1 };

    // ── Timezone → currency (same as Fitrana — covers major Muslim regions) ──
    const TZ_TO_CCY = {
        'Asia/Riyadh':'SAR','Asia/Jeddah':'SAR','Asia/Mecca':'SAR','Asia/Dubai':'AED',
        'Asia/Kuwait':'KWD','Asia/Qatar':'QAR','Asia/Muscat':'OMR','Asia/Bahrain':'BHD',
        'Asia/Amman':'JOD','Asia/Baghdad':'IQD','Asia/Tehran':'IRR','Asia/Aden':'YER',
        'Asia/Beirut':'LBP','Asia/Damascus':'LBP','Europe/Istanbul':'TRY',
        'Asia/Karachi':'PKR','Asia/Lahore':'PKR','Asia/Kolkata':'INR','Asia/Calcutta':'INR',
        'Asia/Dhaka':'BDT','Asia/Kabul':'AFN','Asia/Colombo':'LKR',
        'Asia/Jakarta':'IDR','Asia/Pontianak':'IDR','Asia/Makassar':'IDR','Asia/Jayapura':'IDR',
        'Asia/Kuala_Lumpur':'MYR','Asia/Kuching':'MYR','Asia/Singapore':'SGD','Asia/Brunei':'BND',
        'Asia/Tashkent':'UZS','Asia/Samarkand':'UZS','Asia/Almaty':'KZT','Asia/Aqtobe':'KZT','Asia/Baku':'AZN',
        'Africa/Cairo':'EGP','Africa/Lagos':'NGN','Africa/Casablanca':'MAD','Africa/Rabat':'MAD',
        'Africa/Algiers':'DZD','Africa/Tunis':'TND','Africa/Tripoli':'LYD','Africa/Khartoum':'SDG',
        'Africa/Mogadishu':'SOS','Africa/Johannesburg':'ZAR',
        'Europe/London':'GBP','Europe/Dublin':'EUR',
        'America/Toronto':'CAD','America/Vancouver':'CAD','America/Montreal':'CAD',
        'Australia/Sydney':'AUD','Australia/Melbourne':'AUD','Australia/Perth':'AUD',
    };
    const EURO_TZ = ['Europe/Paris','Europe/Berlin','Europe/Madrid','Europe/Rome','Europe/Amsterdam',
        'Europe/Brussels','Europe/Vienna','Europe/Athens','Europe/Helsinki','Europe/Warsaw',
        'Europe/Prague','Europe/Lisbon','Europe/Stockholm','Europe/Copenhagen','Europe/Oslo'];

    const detectCurrencyFromTimezone = () => {
        try {
            const tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
            if (TZ_TO_CCY[tz]) return TZ_TO_CCY[tz];
            if (EURO_TZ.includes(tz)) return 'EUR';
            if (tz.startsWith('America/'))   return 'USD';
            if (tz.startsWith('Australia/')) return 'AUD';
            return null;
        } catch (_) { return null; }
    };

    /* ── Live FX (opt-in) — same provider as Fitrana ── */
    const FX_CACHE_KEY = 'aqz-fx-v2';   // shared with Fitrana
    const FX_TTL_MS = 60 * 60 * 1000;   // 1 hour

    const fetchAllFXRates = async () => {
        try {
            const raw = localStorage.getItem(FX_CACHE_KEY);
            if (raw) {
                const cache = JSON.parse(raw);
                if (cache?.rates && (Date.now() - cache.t) < FX_TTL_MS) return cache.rates;
            }
        } catch (_) {}

        try {
            const res = await fetch('https://open.er-api.com/v6/latest/USD');
            if (!res.ok) return null;
            const data = await res.json();
            if (data?.result !== 'success' || !data?.rates) return null;
            try {
                localStorage.setItem(FX_CACHE_KEY, JSON.stringify({ t: Date.now(), rates: data.rates }));
            } catch (_) {}
            return data.rates;
        } catch (_) { return null; }
    };

    const fetchFXRate = async (target) => {
        if (target === 'USD') return 1;
        const all = await fetchAllFXRates();
        if (!all) return null;
        const r = all[target];
        return isFinite(r) ? r : null;
    };

    const ratesFromFX = (target, fx) => {
        const usd = RATES.USD;
        const out = {};
        Object.keys(usd).forEach(k => { out[k] = usd[k] * fx; });
        return out;
    };

    // ── Helpers ───────────────────────────────
    const $  = sel => form.querySelector(sel) || document.querySelector(sel);
    const $$ = sel => document.querySelectorAll(sel);

    const intVal = name => {
        const el = form.querySelector(`[name="${name}"]`);
        const v = parseInt(el?.value, 10);
        return isFinite(v) && v >= 0 ? v : 0;
    };

    const num = name => {
        const el = form.querySelector(`[name="${name}"]`);
        const v = parseFloat(el?.value);
        return isFinite(v) && v >= 0 ? v : 0;
    };

    const strVal = name => {
        const el = form.querySelector(`[name="${name}"]`);
        return el?.value || '';
    };

    // Format an ISO date "2026-04-30" → "30 Apr 2026" using the user's locale
    const fmtReceiptDate = iso => {
        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '—';
        const [y, m, d] = iso.split('-').map(Number);
        const dt = new Date(y, m - 1, d);
        try {
            return dt.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
        } catch (_) {
            return iso;
        }
    };

    let currencySymbol = '$';

    const fmt = n => {
        if (!isFinite(n)) n = 0;
        return currencySymbol + n.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    };

    const fmtRateShort = n => {
        if (!isFinite(n) || n <= 0) return '—';
        const rounded = n >= 100 ? Math.round(n) : (Math.round(n * 100) / 100);
        return currencySymbol + rounded.toLocaleString('en-US');
    };

    const setText = (key, val) => $$(`[data-output="${key}"]`).forEach(el => el.textContent = val);

    // ── Currency symbol + active label ────────
    const updateCurrencySymbol = () => {
        const sel = $('[name="currency"]');
        const opt = sel?.options[sel.selectedIndex];
        currencySymbol = opt?.dataset.symbol || '$';
        $$('[data-currency-symbol]').forEach(el => el.textContent = currencySymbol);
    };

    const flashRates = () => {
        // Pulse each animal-price input wrapper when prices auto-update
        document.querySelectorAll('.animal-row .input-currency-sm').forEach(el => {
            el.classList.remove('flash');
            void el.offsetWidth;
            el.classList.add('flash');
        });
    };

    // Show / hide FX warning banner based on toggle
    const updateFxWarning = () => {
        const useFx  = !!form.querySelector('[name="useLiveFx"]')?.checked;
        const banner = document.querySelector('[data-fx-warning]');
        if (banner) banner.hidden = !useFx;
    };

    // Read the current per-animal price from the user-editable input.
    // (Custom values entered by the user always win over the rate-matrix defaults.)
    const getAnimalPrice = (id) => {
        const input = document.querySelector(`.animal-row[data-animal="${id}"] [data-animal-price-input]`);
        const v = parseFloat(input?.value);
        return isFinite(v) && v >= 0 ? v : 0;
    };

    // Format a price for the small inline price input
    // (whole numbers stay clean, decimals only when needed)
    const priceForInput = v => {
        if (!isFinite(v) || v <= 0) return 0;
        return v >= 1 ? Math.round(v * 100) / 100 : Math.round(v * 1000) / 1000;
    };

    // Refresh per-animal prices from the rate matrix or live-FX table.
    // This OVERWRITES the price inputs — used when currency changes,
    // FX toggles, or user hits Reset. Manual edits made afterwards win
    // until the next currency / FX / reset event.
    const refreshAnimalPrices = async () => {
        const sel   = $('[name="currency"]');
        const code  = sel?.value || 'USD';
        const useFx = !!form.querySelector('[name="useLiveFx"]')?.checked;

        let table = ratesFor(code);
        if (useFx && code !== 'USD') {
            const fx = await fetchFXRate(code);
            if (fx) table = ratesFromFX(code, fx);
        }

        document.querySelectorAll('.animal-row').forEach(row => {
            const id = row.dataset.animal;
            const price = table[id];
            const input = row.querySelector('[data-animal-price-input]');
            if (input && isFinite(price)) {
                const formatted = priceForInput(price);
                input.value = formatted;
                input.dataset.default = formatted;
            }
        });

        calc();
    };

    // ── Steppers (+/-) ───────────────────────
    document.querySelectorAll('.stepper').forEach(stepper => {
        const input = stepper.querySelector('input[type="number"]');
        if (!input) return;
        const min = parseInt(input.min, 10);
        const max = parseInt(input.max, 10);

        stepper.querySelectorAll('[data-stepper]').forEach(btn => {
            btn.addEventListener('click', () => {
                const delta = btn.dataset.stepper === '+' ? 1 : -1;
                let next = (parseInt(input.value, 10) || 0) + delta;
                if (isFinite(min)) next = Math.max(min, next);
                if (isFinite(max)) next = Math.min(max, next);
                if (String(next) === input.value) return;
                input.value = next;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
    });

    // ── Main calculation ──────────────────────
    // Reads quantities AND per-animal prices straight from the form inputs,
    // so any custom price the user has typed is respected immediately.
    const calc = () => {
        const counts = {
            sheep:    intVal('sheep'),
            goat:     intVal('goat'),
            cow_sh:   intVal('cow_sh'),
            cow_whl:  intVal('cow_whl'),
            camel_sh: intVal('camel_sh'),
            buffalo:  intVal('buffalo'),
        };

        // Per-animal subtotals
        const sub = {};
        let animalsSubtotal = 0;
        let totalAnimals = 0;
        let totalShares = 0;

        Object.keys(counts).forEach(k => {
            const qty = counts[k];
            const price = getAnimalPrice(k);   // ← read from the editable input
            const lineCost = qty * price;
            sub[k] = { qty, price, lineCost };
            animalsSubtotal += lineCost;
            totalAnimals    += qty;
            totalShares     += qty * (SHARES[k] || 1);
        });

        // Additional expenses (Step 3)
        const extras = {
            qasai:     num('extra_qasai'),
            feed:      num('extra_feed'),
            transport: num('extra_transport'),
            other:     num('extra_other'),
        };
        const extrasSubtotal = extras.qasai + extras.feed + extras.transport + extras.other;
        const grandTotal     = animalsSubtotal + extrasSubtotal;

        // Receipt date — defaults to today if blank
        const dateIso  = strVal('receipt_date') || new Date().toISOString().slice(0, 10);
        const datePretty = fmtReceiptDate(dateIso);

        // Live summary panel
        setText('animalsSubtotal', fmt(animalsSubtotal));
        setText('extrasSubtotal',  fmt(extrasSubtotal));
        setText('grandTotal',      fmt(grandTotal));
        setText('grandTotal2',     fmt(grandTotal));
        setText('totalAnimals',    totalAnimals);
        setText('totalShares',     totalShares);
        setText('receiptDate',     datePretty);

        // Detailed breakdown — "qty × price = line"
        const fmtLine = ({ qty, price, lineCost }) => `${qty} × ${fmt(price)} = ${fmt(lineCost)}`;
        setText('bd_sheep',         fmtLine(sub.sheep));
        setText('bd_goat',          fmtLine(sub.goat));
        setText('bd_cow_sh',        fmtLine(sub.cow_sh));
        setText('bd_cow_whl',       fmtLine(sub.cow_whl));
        setText('bd_camel_sh',      fmtLine(sub.camel_sh));
        setText('bd_buffalo',       fmtLine(sub.buffalo));
        setText('bd_total_animals', totalAnimals);
        setText('bd_total_shares',  totalShares);
        setText('bd_animals_subtotal', fmt(animalsSubtotal));
        setText('bd_qasai',         fmt(extras.qasai));
        setText('bd_feed',          fmt(extras.feed));
        setText('bd_transport',     fmt(extras.transport));
        setText('bd_other_extras',  fmt(extras.other));
        setText('bd_extras_subtotal', fmt(extrasSubtotal));
        setText('bd_total',         fmt(grandTotal));
        setText('bd_date',          datePretty);

        updateStatus({ totalAnimals, totalShares, totalCost: grandTotal });
    };

    const updateStatus = ({ totalAnimals, totalShares, totalCost }) => {
        const banner = document.querySelector('[data-q-status]');
        if (!banner) return;
        const icon = banner.querySelector('.zakat-status-icon');
        const text = banner.querySelector('.zakat-status-text');
        banner.dataset.state = '';

        if (totalAnimals <= 0) {
            banner.dataset.state = 'idle';
            icon.textContent = '🐑';
            text.textContent = 'Pick at least one animal';
        } else {
            banner.dataset.state = 'due';
            icon.textContent = '✅';
            text.textContent = `${totalAnimals} ${totalAnimals === 1 ? 'animal' : 'animals'} · ${totalShares} ${totalShares === 1 ? 'share' : 'shares'}`;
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

    // ── Auto-detect currency on first visit ──
    const ccySelect = $('[name="currency"]');
    const hasSavedData = (() => {
        try { return !!localStorage.getItem(STORAGE_KEY); } catch (_) { return false; }
    })();
    let autoDetected = false;
    if (!hasSavedData && ccySelect) {
        const guess = detectCurrencyFromTimezone();
        if (guess && ccySelect.querySelector(`option[value="${guess}"]`)) {
            ccySelect.value = guess;
            autoDetected = true;
        }
    }

    // ── Wire up ────────────────────────────────
    load();
    updateCurrencySymbol();
    updateFxWarning();
    refreshAnimalPrices(); // also runs calc() internally

    form.addEventListener('input',  () => { calc(); save(); });
    form.addEventListener('change', async e => {
        updateCurrencySymbol();
        if (e.target.name === 'currency' || e.target.name === 'useLiveFx') {
            updateFxWarning();
            await refreshAnimalPrices();
            flashRates();
        }
        calc();
        save();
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
        // Restore sensible defaults
        const sheepInput = form.querySelector('[name="sheep"]');
        if (sheepInput) sheepInput.value = 1;
        ['extra_qasai','extra_feed','extra_transport','extra_other'].forEach(n => {
            const el = form.querySelector(`[name="${n}"]`);
            if (el) el.value = 0;
        });
        const dateInput = form.querySelector('[name="receipt_date"]');
        if (dateInput) dateInput.value = new Date().toISOString().slice(0, 10);
        updateCurrencySymbol();
        updateFxWarning();
        refreshAnimalPrices();
    });

    // Print
    document.querySelector('[data-action="print"]')?.addEventListener('click', () => window.print());

    // Auto-detect hint
    if (autoDetected && ccySelect.value !== 'USD') {
        const hint = document.createElement('div');
        hint.className = 'auto-detect-hint';
        hint.innerHTML = `<span>📍</span> Detected <strong>${ccySelect.value}</strong> from your timezone — change above if needed.`;
        ccySelect.closest('.form-field')?.appendChild(hint);
        setTimeout(() => { hint.classList.add('fade'); setTimeout(() => hint.remove(), 600); }, 8000);
    }

    // ── Share ────────────────────────────────
    const buildShareText = () => {
        const grandTotal      = document.querySelector('[data-output="grandTotal"]')?.textContent      || '$0.00';
        const animalsSubtotal = document.querySelector('[data-output="animalsSubtotal"]')?.textContent || '$0.00';
        const extrasSubtotal  = document.querySelector('[data-output="extrasSubtotal"]')?.textContent  || '$0.00';
        const animals         = document.querySelector('[data-output="totalAnimals"]')?.textContent || '0';
        const shares          = document.querySelector('[data-output="totalShares"]')?.textContent  || '0';
        const date            = document.querySelector('[data-output="receiptDate"]')?.textContent  || '—';
        const url             = window.location.href.split('?')[0];
        const year            = new Date().getFullYear();

        return [
            `🐑 My Qurbani receipt — ${year}`,
            `📅 ${date}`,
            ``,
            `Animals:           ${animals}`,
            `Shares:            ${shares}`,
            `Animals subtotal:  ${animalsSubtotal}`,
            `Other expenses:    ${extrasSubtotal}`,
            `─────────────────────────────`,
            `Grand total:       ${grandTotal}`,
            ``,
            `"What reaches Allah is the piety from you." — Qur'an 22:37`,
            ``,
            `Plan yours at AQZTools:`,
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
                await navigator.share({ title: 'My Qurbani Plan', text });
                return;
            } catch (err) {
                if (err.name === 'AbortError') return;
            }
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
