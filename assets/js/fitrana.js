/* ─────────────────────────────────────────────
   Fitrana (Zakat al-Fitr) Calculator
   - All calculation runs locally in the browser.
   - Stepper buttons (+/-) drive the household counters.
   - Food-type cards auto-fill a typical per-person rate
     for the chosen currency, which user can override.
   - Auto-saves to localStorage.
   ───────────────────────────────────────────── */

(() => {
    const form = document.querySelector('.fitrana-form');
    if (!form) return;

    const STORAGE_KEY = 'aqz-fitrana-v2';

    /* ── Per-currency typical Fitrana rates by staple food ──
       Numbers are typical values published by major mosques /
       Islamic charities for recent Ramadans. Real rates are set
       by your local mosque each year — these are starting points
       so users see realistic figures. User can always override. */
    const RATES = {
        // Common — sourced from Islamic Relief / HHRD / ICNA Relief published Fitrana rates
        // (which DO differentiate by food: cheapest wheat → most expensive dates).
        USD: { wheat: 7,     flour: 7,     barley: 10,    dates: 15,    raisins: 12,    rice: 8     },
        GBP: { wheat: 4,     flour: 4,     barley: 6,     dates: 12,    raisins: 8,     rice: 5     },
        EUR: { wheat: 5,     flour: 5,     barley: 7,     dates: 13,    raisins: 10,    rice: 6     },
        CAD: { wheat: 8,     flour: 8,     barley: 11,    dates: 20,    raisins: 15,    rice: 10    },
        AUD: { wheat: 9,     flour: 9,     barley: 12,    dates: 22,    raisins: 17,    rice: 11    },
        // Middle East
        SAR: { wheat: 20,    flour: 22,    barley: 25,    dates: 35,    raisins: 40,    rice: 25    },
        AED: { wheat: 22,    flour: 25,    barley: 28,    dates: 40,    raisins: 45,    rice: 28    },
        KWD: { wheat: 2,     flour: 2,     barley: 2.5,   dates: 3.5,   raisins: 4,     rice: 2.5   },
        QAR: { wheat: 20,    flour: 22,    barley: 25,    dates: 35,    raisins: 40,    rice: 25    },
        OMR: { wheat: 2,     flour: 2,     barley: 2.5,   dates: 3.5,   raisins: 4,     rice: 2.5   },
        BHD: { wheat: 2,     flour: 2,     barley: 2.5,   dates: 3.5,   raisins: 4,     rice: 2.5   },
        JOD: { wheat: 4,     flour: 4,     barley: 5,     dates: 7,     raisins: 8,     rice: 5     },
        IQD: { wheat: 13000, flour: 14000, barley: 17000, dates: 22000, raisins: 25000, rice: 14000 },
        IRR: { wheat: 420000,flour: 450000,barley: 550000,dates: 700000,raisins: 800000,rice: 450000},
        YER: { wheat: 2500,  flour: 2700,  barley: 3200,  dates: 4000,  raisins: 4500,  rice: 2800  },
        LBP: { wheat: 80000, flour: 85000, barley: 100000,dates: 130000,raisins: 150000,rice: 90000 },
        TRY: { wheat: 80,    flour: 90,    barley: 100,   dates: 140,   raisins: 160,   rice: 100   },
        // South Asia
        PKR: { wheat: 300,   flour: 350,   barley: 400,   dates: 3000,  raisins: 4000,  rice: 700   },
        INR: { wheat: 100,   flour: 120,   barley: 150,   dates: 350,   raisins: 500,   rice: 200   },
        BDT: { wheat: 250,   flour: 280,   barley: 350,   dates: 800,   raisins: 1200,  rice: 400   },
        AFN: { wheat: 300,   flour: 320,   barley: 400,   dates: 500,   raisins: 600,   rice: 350   },
        LKR: { wheat: 600,   flour: 650,   barley: 800,   dates: 1200,  raisins: 1500,  rice: 700   },
        // Southeast Asia
        IDR: { wheat: 35000, flour: 40000, barley: 50000, dates: 80000, raisins: 100000,rice: 45000 },
        MYR: { wheat: 7,     flour: 8,     barley: 9,     dates: 15,    raisins: 18,    rice: 8     },
        SGD: { wheat: 12,    flour: 13,    barley: 15,    dates: 22,    raisins: 25,    rice: 13    },
        BND: { wheat: 12,    flour: 13,    barley: 15,    dates: 22,    raisins: 25,    rice: 13    },
        // Africa
        EGP: { wheat: 75,    flour: 90,    barley: 100,   dates: 150,   raisins: 180,   rice: 100   },
        NGN: { wheat: 4500,  flour: 5000,  barley: 6000,  dates: 9000,  raisins: 10000, rice: 5500  },
        MAD: { wheat: 30,    flour: 32,    barley: 38,    dates: 50,    raisins: 60,    rice: 35    },
        DZD: { wheat: 200,   flour: 220,   barley: 260,   dates: 350,   raisins: 400,   rice: 240   },
        TND: { wheat: 8,     flour: 9,     barley: 11,    dates: 15,    raisins: 18,    rice: 10    },
        LYD: { wheat: 15,    flour: 17,    barley: 20,    dates: 28,    raisins: 32,    rice: 18    },
        SDG: { wheat: 800,   flour: 900,   barley: 1100,  dates: 1500,  raisins: 1800,  rice: 1000  },
        SOS: { wheat: 800,   flour: 900,   barley: 1100,  dates: 1500,  raisins: 1800,  rice: 1000  },
        ZAR: { wheat: 35,    flour: 40,    barley: 50,    dates: 70,    raisins: 80,    rice: 45    },
        // Central Asia
        KZT: { wheat: 1500,  flour: 1700,  barley: 2000,  dates: 2800,  raisins: 3200,  rice: 1800  },
        UZS: { wheat: 30000, flour: 33000, barley: 40000, dates: 55000, raisins: 65000, rice: 35000 },
        AZN: { wheat: 5,     flour: 6,     barley: 7,     dates: 10,    raisins: 12,    rice: 7     },
    };

    // Fall back to USD if a currency isn't in the matrix
    const ratesFor = currency => RATES[currency] || RATES.USD;

    /* ── Optional live FX (opt-in via toggle) ──────────────
       Uses open.er-api.com — a free, no-key, CORS-enabled service that
       supports 160+ currencies including PKR / AED / SAR / KWD / IRR / EGP
       (Frankfurter only covers ~30 major ECB currencies, so it broke for
       most users. Switched 2026-04-30.)
       Single fetch returns ALL rates → cached for 1 hour, then converted
       client-side for any currency the user picks. */
    const FX_CACHE_KEY = 'aqz-fx-v2';   // bumped from v1 to invalidate old cached entries
    const FX_TTL_MS = 60 * 60 * 1000;   // 1 hour

    // Returns an object like { PKR: 280.5, AED: 3.67, ... } or null on failure
    const fetchAllFXRates = async () => {
        // Try cache first
        try {
            const raw = localStorage.getItem(FX_CACHE_KEY);
            if (raw) {
                const cache = JSON.parse(raw);
                if (cache?.rates && (Date.now() - cache.t) < FX_TTL_MS) {
                    return cache.rates;
                }
            }
        } catch (_) {}

        // Cache miss / expired → fetch fresh
        try {
            const res = await fetch('https://open.er-api.com/v6/latest/USD');
            if (!res.ok) return null;
            const data = await res.json();
            if (data?.result !== 'success' || !data?.rates) return null;

            try {
                localStorage.setItem(FX_CACHE_KEY, JSON.stringify({
                    t: Date.now(),
                    rates: data.rates,
                }));
            } catch (_) {}

            return data.rates;
        } catch (_) {
            return null; // Offline / CORS / API down → caller falls back to local rates
        }
    };

    const fetchFXRate = async (target) => {
        if (target === 'USD') return 1;
        const all = await fetchAllFXRates();
        if (!all) return null;
        const rate = all[target];
        return isFinite(rate) ? rate : null;
    };

    // Build FX-converted rates: take USD base values × today's FX rate
    const ratesFromFX = (target, fxRate) => {
        const usd = RATES.USD;
        const out = {};
        Object.keys(usd).forEach(food => { out[food] = usd[food] * fxRate; });
        return out;
    };

    /* ── Timezone → currency mapping ──
       Used to auto-pick the most relevant currency on first visit
       (no permission prompt, no IP tracking — purely browser-side).
       Covers the timezones most relevant to Muslim users worldwide. */
    const TZ_TO_CCY = {
        // Middle East / Gulf
        'Asia/Riyadh':       'SAR',
        'Asia/Jeddah':       'SAR',
        'Asia/Mecca':        'SAR',
        'Asia/Dubai':        'AED',
        'Asia/Kuwait':       'KWD',
        'Asia/Qatar':        'QAR',
        'Asia/Muscat':       'OMR',
        'Asia/Bahrain':      'BHD',
        'Asia/Amman':        'JOD',
        'Asia/Baghdad':      'IQD',
        'Asia/Tehran':       'IRR',
        'Asia/Aden':         'YER',
        'Asia/Beirut':       'LBP',
        'Asia/Damascus':     'LBP',  // SYP not in matrix; LBP closest
        'Europe/Istanbul':   'TRY',
        // South Asia
        'Asia/Karachi':      'PKR',
        'Asia/Lahore':       'PKR',
        'Asia/Kolkata':      'INR',
        'Asia/Calcutta':     'INR',
        'Asia/Dhaka':        'BDT',
        'Asia/Kabul':        'AFN',
        'Asia/Colombo':      'LKR',
        'Asia/Thimphu':      'INR',  // closest neighbour
        // Southeast Asia
        'Asia/Jakarta':      'IDR',
        'Asia/Pontianak':    'IDR',
        'Asia/Makassar':     'IDR',
        'Asia/Jayapura':     'IDR',
        'Asia/Kuala_Lumpur': 'MYR',
        'Asia/Kuching':      'MYR',
        'Asia/Singapore':    'SGD',
        'Asia/Brunei':       'BND',
        // Central Asia
        'Asia/Tashkent':     'UZS',
        'Asia/Samarkand':    'UZS',
        'Asia/Almaty':       'KZT',
        'Asia/Aqtobe':       'KZT',
        'Asia/Baku':         'AZN',
        // Africa
        'Africa/Cairo':      'EGP',
        'Africa/Lagos':      'NGN',
        'Africa/Casablanca': 'MAD',
        'Africa/Rabat':      'MAD',
        'Africa/Algiers':    'DZD',
        'Africa/Tunis':      'TND',
        'Africa/Tripoli':    'LYD',
        'Africa/Khartoum':   'SDG',
        'Africa/Mogadishu':  'SOS',
        'Africa/Johannesburg':'ZAR',
        // Europe
        'Europe/London':     'GBP',
        'Europe/Dublin':     'EUR',
        // America / Pacific
        'America/Toronto':   'CAD',
        'America/Vancouver': 'CAD',
        'America/Montreal':  'CAD',
        'Australia/Sydney':  'AUD',
        'Australia/Melbourne':'AUD',
        'Australia/Perth':   'AUD',
    };

    // Most Eurozone timezones map to EUR
    const EURO_PREFIXES = ['Europe/Paris','Europe/Berlin','Europe/Madrid','Europe/Rome','Europe/Amsterdam',
        'Europe/Brussels','Europe/Vienna','Europe/Athens','Europe/Helsinki','Europe/Warsaw','Europe/Prague',
        'Europe/Lisbon','Europe/Stockholm','Europe/Copenhagen','Europe/Oslo'];

    const detectCurrencyFromTimezone = () => {
        try {
            const tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
            if (TZ_TO_CCY[tz]) return TZ_TO_CCY[tz];
            if (EURO_PREFIXES.includes(tz)) return 'EUR';
            if (tz.startsWith('America/'))   return 'USD';
            if (tz.startsWith('Australia/')) return 'AUD';
            return null;
        } catch (_) { return null; }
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
        return isFinite(v) && v > 0 ? v : 0;
    };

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

    // ── Currency ──────────────────────────────
    const updateCurrencySymbol = () => {
        const sel = $('[name="currency"]');
        const opt = sel?.options[sel.selectedIndex];
        currencySymbol = opt?.dataset.symbol || '$';
        $$('[data-currency-symbol]').forEach(el => el.textContent = currencySymbol);
    };

    // Format a rate value compactly for the food-card labels (no decimals, with currency)
    const fmtRateShort = n => {
        if (!isFinite(n) || n <= 0) return '—';
        const rounded = n >= 100 ? Math.round(n) : (Math.round(n * 100) / 100);
        return currencySymbol + rounded.toLocaleString('en-US');
    };

    // Briefly pulse the food-card rate pills (and the rate input) so the user
    // gets clear visual feedback that rates updated when currency changes.
    const flashRates = () => {
        document.querySelectorAll('.food-card .food-rate').forEach(el => {
            el.classList.remove('flash');
            // Force reflow so the animation can re-trigger each time
            void el.offsetWidth;
            el.classList.add('flash');
        });
        const input = document.querySelector('.input-currency');
        if (input) {
            input.classList.remove('flash');
            void input.offsetWidth;
            input.classList.add('flash');
        }
    };

    // Show a small label under the dropdown indicating which currency is active.
    const updateCurrencyLabel = () => {
        const sel = $('[name="currency"]');
        if (!sel) return;
        const opt = sel.options[sel.selectedIndex];
        const code = sel.value;
        const symbol = (opt?.dataset.symbol || '').trim() || code;
        const name = (opt?.textContent || code).split('—')[1]?.trim() || code;
        let lbl = document.querySelector('[data-active-ccy]');
        if (!lbl) {
            lbl = document.createElement('div');
            lbl.className = 'active-ccy';
            lbl.setAttribute('data-active-ccy', '');
            sel.closest('.form-field')?.appendChild(lbl);
        }
        lbl.innerHTML = `<span>💰</span> Showing rates in <strong>${code}</strong> (${name})`;
    };

    // ── Food selection ───────────────────────
    const foodCards = document.querySelectorAll('.food-card');
    const rateInput = $('[name="rate"]');
    let selectedFood = 'wheat';
    let userTouchedRate = false; // becomes true when user manually edits the rate

    // Refresh-generation token: when the user rapidly toggles currency or live-FX,
    // earlier in-flight async refreshes must not overwrite a newer one. Each call
    // captures the current token; if it has advanced by the time the await resolves,
    // we drop the stale result.
    let refreshGen = 0;

    // Update the per-currency rate shown on each food card AND fill the active rate input.
    // Async because, when the live-FX toggle is on, we may need to fetch from the API.
    const refreshFoodRates = async ({ overwriteInput = true } = {}) => {
        const myGen = ++refreshGen;
        const sel    = $('[name="currency"]');
        const code   = sel?.value || 'USD';
        const useFx  = !!form.querySelector('[name="useLiveFx"]')?.checked;

        let table = ratesFor(code);

        // If live-FX is on, replace the local table with FX-converted USD base rates
        if (useFx && code !== 'USD') {
            const fx = await fetchFXRate(code);
            if (myGen !== refreshGen) return; // stale — newer refresh in flight
            if (fx) table = ratesFromFX(code, fx);
            // If fx is null (API down / unsupported currency), silently fall back to local rates
        }

        foodCards.forEach(card => {
            const food = card.dataset.food;
            const r = table[food];
            const lbl = card.querySelector('[data-food-rate]');
            if (lbl) lbl.textContent = fmtRateShort(r);
        });

        // If user hasn't manually overridden the rate, fill it from the selected food
        if (overwriteInput && rateInput && !userTouchedRate) {
            const v = table[selectedFood] ?? 0;
            // Whole numbers (Rs 300) stay clean; small decimals (€8.50) keep precision
            rateInput.value = v >= 1
                ? Math.round(v * 100) / 100        // strip trailing zeros, keep up to 2 decimals
                : (Math.round(v * 1000) / 1000);   // sub-1 values keep 3 decimals
            // Trigger calc since we changed the input value programmatically
            calc();
        }
    };

    // Show / hide the FX warning banner based on toggle state
    const updateFxWarning = () => {
        const useFx   = !!form.querySelector('[name="useLiveFx"]')?.checked;
        const banner  = document.querySelector('[data-fx-warning]');
        if (banner) banner.hidden = !useFx;
    };

    foodCards.forEach(card => {
        card.addEventListener('click', () => {
            foodCards.forEach(c => {
                c.classList.remove('active');
                c.setAttribute('aria-checked', 'false');
            });
            card.classList.add('active');
            card.setAttribute('aria-checked', 'true');
            selectedFood = card.dataset.food;
            userTouchedRate = false;     // picking a new food resets the override
            refreshFoodRates();           // fill rate from new food
            calc();
            save();
        });
    });

    // Detect manual edits to the rate (so we don't overwrite the user's choice)
    rateInput?.addEventListener('input', () => { userTouchedRate = true; });

    // ── Steppers (+ / − buttons) ─────────────
    // Each stepper wraps a number <input>; clicking +/- adjusts within min/max
    // and dispatches an 'input' event so the live calc picks it up.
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
    const calc = () => {
        const self     = 1;
        const spouse   = Math.min(intVal('spouse'), 1);
        const children = intVal('children');
        const other    = intVal('other');
        const people   = self + spouse + children + other;
        const rate     = num('rate');
        const total    = people * rate;

        const peopleWord = people === 1 ? 'person' : 'people';

        // Live summary
        setText('totalPeople',   people);
        setText('totalPeople2',  `${people} ${peopleWord}`);
        setText('peopleWord',    peopleWord);
        setText('ratePerPerson', fmt(rate));
        setText('totalFitrana',  fmt(total));
        setText('totalFitrana2', fmt(total));

        // Detailed breakdown
        setText('bd_self',         self);
        setText('bd_spouse',       spouse);
        setText('bd_children',     children);
        setText('bd_other',        other);
        setText('bd_total_people', `${people} ${peopleWord}`);
        setText('bd_rate',         fmt(rate));
        setText('bd_total',        fmt(total));

        updateStatus({ people, total });
    };

    const updateStatus = ({ people, total }) => {
        const banner = document.querySelector('[data-fit-status]');
        if (!banner) return;
        const icon = banner.querySelector('.zakat-status-icon');
        const text = banner.querySelector('.zakat-status-text');
        banner.dataset.state = '';

        if (total <= 0) {
            banner.dataset.state = 'idle';
            icon.textContent = '🤲';
            text.textContent = 'Enter a rate to see your total';
        } else {
            banner.dataset.state = 'due';
            icon.textContent = '⏰';
            text.textContent = `Pay before Eid prayer · ${people} ${people === 1 ? 'person' : 'people'}`;
        }
    };

    // ── Persistence ───────────────────────────
    const save = () => {
        const data = {};
        form.querySelectorAll('input, select').forEach(el => {
            if (!el.name) return;
            data[el.name] = el.type === 'checkbox' ? el.checked : el.value;
        });
        // Also remember which food card was selected and whether user edited the rate
        data.__food = selectedFood;
        data.__userTouchedRate = userTouchedRate;
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(data)); } catch (_) {}
    };

    const load = () => {
        let data;
        try { data = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}'); } catch (_) { data = {}; }
        Object.entries(data).forEach(([name, val]) => {
            if (name.startsWith('__')) return;
            const el = form.querySelector(`[name="${name}"]`);
            if (!el) return;
            if (el.type === 'checkbox') el.checked = !!val;
            else el.value = val;
        });
        if (data.__food) {
            const card = document.querySelector(`.food-card[data-food="${data.__food}"]`);
            if (card) {
                foodCards.forEach(c => { c.classList.remove('active'); c.setAttribute('aria-checked', 'false'); });
                card.classList.add('active');
                card.setAttribute('aria-checked', 'true');
                selectedFood = data.__food;
            }
        }
        userTouchedRate = !!data.__userTouchedRate;
    };

    // ── Auto-detect currency from timezone on first visit ────
    // Only runs if the user hasn't manually picked one before
    // (i.e. no saved value in localStorage for this calculator).
    let autoDetected = false;
    const ccySelect = $('[name="currency"]');
    const hasSavedData = (() => {
        try { return !!localStorage.getItem(STORAGE_KEY); } catch (_) { return false; }
    })();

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
    updateCurrencyLabel();                                  // show "Showing rates in XXX" pill
    updateFxWarning();                                      // show banner if user had FX mode on previously
    refreshFoodRates({ overwriteInput: !hasSavedData });    // fresh visitor → fill rate from detected currency
    calc();

    // Show a brief "auto-detected" hint when we picked a non-default currency on first visit
    if (autoDetected && ccySelect.value !== 'USD') {
        const hint = document.createElement('div');
        hint.className = 'auto-detect-hint';
        hint.innerHTML = `<span>📍</span> Detected <strong>${ccySelect.value}</strong> from your timezone — change the dropdown if needed.`;
        const target = ccySelect.closest('.form-field') || ccySelect.parentNode;
        target.appendChild(hint);
        setTimeout(() => { hint.classList.add('fade'); setTimeout(() => hint.remove(), 600); }, 8000);
    }

    // ── If saved currency doesn't match user's timezone, offer a one-click switch ─
    // (E.g. user is in Pakistan but previously saved USD.)
    if (hasSavedData && ccySelect) {
        const tzGuess = detectCurrencyFromTimezone();
        if (tzGuess && tzGuess !== ccySelect.value && ccySelect.querySelector(`option[value="${tzGuess}"]`)) {
            const banner = document.createElement('div');
            banner.className = 'mismatch-hint';
            banner.innerHTML = `
                <span class="mh-icon">📍</span>
                <span class="mh-text">You seem to be in a region that uses <strong>${tzGuess}</strong>. Switch?</span>
                <button type="button" class="mh-btn-yes" data-mh-yes>Switch to ${tzGuess}</button>
                <button type="button" class="mh-btn-no"  data-mh-close aria-label="Dismiss">×</button>
            `;
            ccySelect.closest('.form-field')?.appendChild(banner);

            banner.querySelector('[data-mh-yes]')?.addEventListener('click', () => {
                ccySelect.value = tzGuess;
                userTouchedRate = false;
                updateCurrencySymbol();
                updateCurrencyLabel();
                refreshFoodRates();
                flashRates();
                calc();
                save();
                banner.classList.add('fade');
                setTimeout(() => banner.remove(), 400);
            });
            banner.querySelector('[data-mh-close]')?.addEventListener('click', () => {
                banner.classList.add('fade');
                setTimeout(() => banner.remove(), 400);
            });
        }
    }

    form.addEventListener('input',  () => { calc(); save(); });
    form.addEventListener('change', async e => {
        updateCurrencySymbol();
        // Currency change OR FX toggle flip both trigger a rate refresh.
        // Either action should always re-fill the rate input — the user's
        // intent has changed, so any prior manual override is no longer relevant.
        if (e.target.name === 'currency' || e.target.name === 'useLiveFx') {
            userTouchedRate = false;
            updateFxWarning();
            await refreshFoodRates();
            updateCurrencyLabel();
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
        userTouchedRate = false;
        selectedFood = 'wheat';
        foodCards.forEach((c, i) => {
            c.classList.toggle('active', i === 0);
            c.setAttribute('aria-checked', i === 0 ? 'true' : 'false');
        });
        updateCurrencySymbol();
        refreshFoodRates();
        calc();
    });

    // Print
    document.querySelector('[data-action="print"]')?.addEventListener('click', () => window.print());

    // ── Share ─────────────────────────────────
    const buildShareText = () => {
        const total  = document.querySelector('[data-output="totalFitrana"]')?.textContent  || '$0.00';
        const people = document.querySelector('[data-output="totalPeople"]')?.textContent   || '1';
        const url    = window.location.href.split('?')[0];
        const year   = new Date().getFullYear();

        return [
            `🤲 My Fitrana for ${year}`,
            ``,
            `Household:    ${people} ${parseInt(people, 10) === 1 ? 'person' : 'people'}`,
            `Total to pay: ${total}`,
            `Deadline:     before Eid prayer`,
            ``,
            `"Pay one saa' of dates or barley for every member of your household"`,
            `— Hadith, Sahih al-Bukhari 1503`,
            ``,
            `Calculate yours at AQZTools:`,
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
                await navigator.share({ title: 'My Fitrana', text });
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
