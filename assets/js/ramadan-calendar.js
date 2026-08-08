/* ─────────────────────────────────────────────
   Ramadan Calendar — daily Sehri/Iftar times
   - Free Aladhan API (https://aladhan.com/prayer-times-api)
   - Single fetch returns the entire Hijri month
   - Cached in localStorage so refresh is instant
   - Today's date is highlighted automatically
   ───────────────────────────────────────────── */

(() => {
    const form = document.querySelector('.cal-settings-form');
    if (!form) return;

    const STORAGE_KEY = 'aqz-ramadan-calendar-v1';
    const CACHE_KEY   = 'aqz-ramadan-calendar-cache-v1';
    const CACHE_TTL   = 30 * 24 * 60 * 60 * 1000; // 30 days — prayer times don't change

    // ── DOM refs ──────────────────────────────
    const $  = sel => document.querySelector(sel);
    const $$ = sel => document.querySelectorAll(sel);
    const elLoading   = $('[data-loading]');
    const elError     = $('[data-error]');
    const elErrorTitle= $('[data-error-title]');
    const elErrorMsg  = $('[data-error-msg]');
    const elResults   = $('[data-results]');
    const elTitle     = $('[data-result-title]');
    const elSub       = $('[data-result-sub]');
    const elBody      = $('[data-cal-body]');
    const elTodayCard = $('[data-today-card]');

    const setHidden = (el, hidden) => { if (el) el.hidden = !!hidden; };

    // ── Suggested method by country (sensible defaults) ──
    const COUNTRY_METHOD = {
        'pakistan': 1, 'india': 1, 'bangladesh': 1, 'afghanistan': 1, 'sri lanka': 1,
        'saudi arabia': 4, 'ksa': 4,
        'egypt': 5, 'syria': 5, 'libya': 5, 'sudan': 5, 'lebanon': 5, 'jordan': 5,
        'iran': 7,
        'uae': 8, 'united arab emirates': 8, 'oman': 8, 'bahrain': 8,
        'kuwait': 9,
        'qatar': 10,
        'singapore': 11, 'malaysia': 11, 'brunei': 11, 'indonesia': 11,
        'france': 12,
        'turkey': 13, 'türkiye': 13, 'turkiye': 13,
        // United States, Canada, UK, Europe → ISNA (2) is the default; method preselected to 2 in HTML
    };

    // ── Persistence (settings only) ───────────
    const loadSettings = () => {
        try {
            const data = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
            if (data.city)    form.city.value = data.city;
            if (data.country) form.country.value = data.country;
            if (data.year)    form.year.value = data.year;
            if (data.method)  form.method.value = data.method;
        } catch (_) {}
    };

    const saveSettings = () => {
        const data = {
            city: form.city.value,
            country: form.country.value,
            year: form.year.value,
            method: form.method.value,
        };
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(data)); } catch (_) {}
    };

    // ── Cache (per city/country/year/method) ──
    const cacheKey = (city, country, year, method) =>
        `${city.toLowerCase().trim()}|${country.toLowerCase().trim()}|${year}|${method}`;

    const cacheGet = key => {
        try {
            const all = JSON.parse(localStorage.getItem(CACHE_KEY) || '{}');
            const entry = all[key];
            if (entry && (Date.now() - entry.t) < CACHE_TTL) return entry.data;
        } catch (_) {}
        return null;
    };

    const cacheSet = (key, data) => {
        try {
            const all = JSON.parse(localStorage.getItem(CACHE_KEY) || '{}');
            all[key] = { t: Date.now(), data };
            // Cap at 8 entries (cities) to avoid storage bloat
            const keys = Object.keys(all);
            if (keys.length > 8) {
                const oldest = keys.sort((a, b) => all[a].t - all[b].t)[0];
                delete all[oldest];
            }
            localStorage.setItem(CACHE_KEY, JSON.stringify(all));
        } catch (_) {}
    };

    // ── Geocode city via OpenStreetMap Nominatim ──
    // Free, no API key, returns null for invalid city/country combinations.
    // https://nominatim.org/release-docs/latest/api/Search/
    // Throws GeocodeError with a reason: 'not_found' | 'too_obscure' | 'network'
    class GeocodeError extends Error {
        constructor(reason, found) {
            super(reason);
            this.reason = reason;
            this.found  = found || null;   // when 'too_obscure', includes the canonical name we rejected
        }
    }

    const geocodeCity = async (city, country) => {
        const url = new URL('https://nominatim.openstreetmap.org/search');
        url.searchParams.set('city', city);
        url.searchParams.set('country', country);
        url.searchParams.set('format', 'json');
        url.searchParams.set('limit', '5');             // grab top 5 to find the best real city
        url.searchParams.set('addressdetails', '1');
        url.searchParams.set('featuretype', 'city');    // bias towards cities

        let res;
        try {
            res = await fetch(url.toString(), {
                headers: { 'Accept-Language': 'en' },
            });
        } catch (_) {
            throw new GeocodeError('network');
        }
        if (!res.ok) throw new GeocodeError('network');

        const data = await res.json();
        if (!Array.isArray(data) || data.length === 0) {
            throw new GeocodeError('not_found');
        }

        // Among the candidates, pick the most "city-like" one.
        // Nominatim's place_rank: 13–16 = city, 17–18 = town, 19+ = village/hamlet.
        // importance: 0–1, higher = more notable (Karachi ≈ 0.85, Delhi-California ≈ 0.3).
        const score = r => {
            const rank = parseInt(r.place_rank, 10) || 99;
            const imp  = parseFloat(r.importance) || 0;
            // Lower rank is better, higher importance is better — combine with a weight.
            return (30 - rank) + (imp * 20);
        };
        const sorted = data.slice().sort((a, b) => score(b) - score(a));
        const best   = sorted[0];

        const placeRank  = parseInt(best.place_rank, 10) || 99;
        const importance = parseFloat(best.importance) || 0;

        // Reject obscure matches: small unincorporated places that almost certainly aren't
        // what the user meant. Real cities pass either rank ≤ 18 OR importance ≥ 0.4.
        const looksReal = (placeRank <= 18) || (importance >= 0.4);
        if (!looksReal) {
            const addr = best.address || {};
            const foundName = best.display_name ||
                [addr.city || addr.town || addr.village, addr.country].filter(Boolean).join(', ');
            throw new GeocodeError('too_obscure', foundName);
        }

        const addr = best.address || {};
        return {
            lat: parseFloat(best.lat),
            lng: parseFloat(best.lon),
            displayName:      best.display_name || `${city}, ${country}`,
            canonicalCity:    addr.city || addr.town || addr.village || addr.municipality || city,
            canonicalState:   addr.state || addr.region || '',
            canonicalCountry: addr.country || country,
        };
    };

    // ── Aladhan API call (now using lat/lng for precise coordinates) ─────────
    // https://aladhan.com/prayer-times-api#GetHijriCalendar
    const fetchCalendar = async (lat, lng, hijriYear, method) => {
        const url = new URL('https://api.aladhan.com/v1/hijriCalendar');
        url.searchParams.set('latitude', lat);
        url.searchParams.set('longitude', lng);
        url.searchParams.set('method', method);
        url.searchParams.set('month', 9);                  // 9 = Ramadan
        url.searchParams.set('year', hijriYear);

        const res = await fetch(url.toString());
        if (!res.ok) throw new Error('API request failed (' + res.status + ')');
        const json = await res.json();
        if (json.code !== 200 || !Array.isArray(json.data)) {
            throw new Error(json.data || 'No data returned');
        }
        return json.data;
    };

    // ── Helpers ───────────────────────────────
    // Convert API time string "05:34 (PKT)" → "5:34 AM"
    const fmtTime = raw => {
        if (!raw) return '—';
        const m = raw.match(/^(\d{1,2}):(\d{2})/);
        if (!m) return raw;
        let h = parseInt(m[1], 10);
        const min = m[2];
        const ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        return `${h}:${min} ${ampm}`;
    };

    // Parse API time as minutes-since-midnight
    const timeToMinutes = raw => {
        if (!raw) return null;
        const m = raw.match(/^(\d{1,2}):(\d{2})/);
        if (!m) return null;
        return parseInt(m[1], 10) * 60 + parseInt(m[2], 10);
    };

    const fmtDuration = mins => {
        if (!isFinite(mins) || mins <= 0) return '—';
        const h = Math.floor(mins / 60);
        const min = mins % 60;
        return `${h}h ${min}m`;
    };

    const isSameDate = (apiDate, today) => {
        // apiDate.gregorian.date is "DD-MM-YYYY"
        const [d, m, y] = apiDate.split('-').map(Number);
        return d === today.getDate() && m === (today.getMonth() + 1) && y === today.getFullYear();
    };

    // ── Render ────────────────────────────────
    const renderCalendar = (data, settings) => {
        const { city, country, state, year, methodLabel } = settings;
        // Canonical "Karachi, Sindh, Pakistan" — falls back gracefully if state missing
        const placeLabel = [city, state, country].filter(Boolean).join(', ');
        elBody.innerHTML = '';

        const today = new Date();
        let todayRow = null;

        data.forEach((day, i) => {
            const greg = day.date.gregorian;
            const hij  = day.date.hijri;
            const sehri = fmtTime(day.timings.Fajr);
            const iftar = fmtTime(day.timings.Maghrib);
            const sehriMin = timeToMinutes(day.timings.Fajr);
            const iftarMin = timeToMinutes(day.timings.Maghrib);
            const duration = fmtDuration(sehriMin && iftarMin ? iftarMin - sehriMin : null);

            const isToday = isSameDate(greg.date, today);

            const tr = document.createElement('tr');
            if (isToday) {
                tr.classList.add('cal-today-row');
                todayRow = { day: i + 1, greg, hij, sehri, iftar, duration };
            }

            // Build cells with DOM APIs (textContent) so any unexpected
            // characters in the API response render as text, not HTML.
            const tdNum = document.createElement('td');
            tdNum.className = 'cal-day-num';
            tdNum.textContent = i + 1;

            const tdGreg = document.createElement('td');
            const dGregMain = document.createElement('div');
            dGregMain.className = 'cal-date-main';
            dGregMain.textContent = `${greg.day} ${String(greg.month.en).slice(0, 3)} ${greg.year}`;
            const dGregWk = document.createElement('div');
            dGregWk.className = 'cal-date-weekday';
            dGregWk.textContent = greg.weekday.en;
            tdGreg.append(dGregMain, dGregWk);

            const tdHij = document.createElement('td');
            tdHij.className = 'cal-hijri';
            tdHij.textContent = `${hij.day} ${hij.month.en}`;

            const tdSehri = document.createElement('td');
            tdSehri.className = 'cal-time';
            tdSehri.textContent = sehri;

            const tdIftar = document.createElement('td');
            tdIftar.className = 'cal-time';
            tdIftar.textContent = iftar;

            const tdDur = document.createElement('td');
            tdDur.className = 'cal-duration';
            tdDur.textContent = duration;

            tr.append(tdNum, tdGreg, tdHij, tdSehri, tdIftar, tdDur);
            elBody.appendChild(tr);
        });

        // Title + subtitle (uses verified place name from geocoder)
        elTitle.textContent = `Ramadan ${year} AH · ${placeLabel}`;
        elSub.textContent   = `${data.length} days · ${methodLabel} · location verified ✓`;

        // Today's card
        if (todayRow) {
            elTodayCard.querySelector('[data-today-day]').textContent =
                `Day ${todayRow.day} of Ramadan`;
            elTodayCard.querySelector('[data-today-date]').textContent =
                `${todayRow.greg.weekday.en}, ${todayRow.greg.day} ${todayRow.greg.month.en} ${todayRow.greg.year} · ${todayRow.hij.day} ${todayRow.hij.month.en} ${todayRow.hij.year} AH`;
            elTodayCard.querySelector('[data-today-sehri]').textContent = todayRow.sehri;
            elTodayCard.querySelector('[data-today-iftar]').textContent = todayRow.iftar;
            elTodayCard.querySelector('[data-today-duration]').textContent = todayRow.duration;
            setHidden(elTodayCard, false);
        } else {
            setHidden(elTodayCard, true);
        }

        setHidden(elResults, false);

        // Scroll today into view if there's one
        if (todayRow) {
            setTimeout(() => {
                document.querySelector('.cal-today-row')?.scrollIntoView({
                    block: 'center',
                    behavior: 'smooth'
                });
            }, 200);
        }
    };

    const showError = (title, msg) => {
        if (elErrorTitle) elErrorTitle.textContent = title;
        if (elErrorMsg)   elErrorMsg.textContent = msg;
        setHidden(elError, false);
        setHidden(elLoading, false);
        setHidden(elLoading, true); // hide loading
    };

    const hideAllStates = () => {
        setHidden(elLoading, true);
        setHidden(elError, true);
        setHidden(elResults, true);
        setHidden(elTodayCard, true);
    };

    // ── Main load function ───────────────────
    let currentData = null;
    let currentSettings = null;

    const loadCalendar = async () => {
        const city    = form.city.value.trim();
        const country = form.country.value.trim();
        const year    = parseInt(form.year.value, 10);
        const method  = parseInt(form.method.value, 10);

        if (!city || !country) {
            showError('Missing details', 'Please enter both city and country.');
            return;
        }

        hideAllStates();
        setHidden(elLoading, false);

        const key = cacheKey(city, country, year, method);
        let cached = cacheGet(key);

        let data, geo;

        if (cached && cached.geo && cached.data) {
            // Cached entry already includes both geo + data
            data = cached.data;
            geo  = cached.geo;
        } else {
            // Step 1 — verify the city exists via OpenStreetMap Nominatim
            try {
                geo = await geocodeCity(city, country);
            } catch (err) {
                setHidden(elLoading, true);
                if (err instanceof GeocodeError) {
                    if (err.reason === 'not_found') {
                        showError(
                            'City not found',
                            `We couldn't find "${city}, ${country}" on the map. Check the spelling, or try the nearest large city.`
                        );
                    } else if (err.reason === 'too_obscure') {
                        // A real but tiny place was found — likely a different country than user meant
                        const found = err.found ? ` (matched: "${err.found}")` : '';
                        showError(
                            'Did you pick the right country?',
                            `We only found a very small place${found}. If you meant a famous city like "${city}" in another country, please correct the country and try again.`
                        );
                    } else {
                        showError(
                            "Couldn't reach the location service",
                            'Please check your internet connection and try again.'
                        );
                    }
                } else {
                    showError(
                        "Couldn't reach the location service",
                        'Please check your internet connection and try again.'
                    );
                }
                return;
            }

            // Step 2 — fetch precise prayer times using verified lat/lng
            try {
                data = await fetchCalendar(geo.lat, geo.lng, year, method);
            } catch (err) {
                setHidden(elLoading, true);
                showError(
                    "Couldn't load prayer times",
                    'The location is valid but the prayer-time service is unavailable. Try again in a moment.'
                );
                return;
            }

            cacheSet(key, { geo, data });
        }

        setHidden(elLoading, true);

        if (!data || !data.length) {
            showError('No data returned', 'The API returned no prayer times for this location. Try a different city.');
            return;
        }

        const methodLabel = form.method.options[form.method.selectedIndex].text;
        currentSettings = {
            city: geo.canonicalCity,
            country: geo.canonicalCountry,
            state: geo.canonicalState,
            displayName: geo.displayName,
            inputCity: city,
            inputCountry: country,
            year, method, methodLabel,
        };
        currentData = data;
        renderCalendar(data, currentSettings);
        saveSettings();
    };

    // ── Form submit ───────────────────────────
    form.addEventListener('submit', e => {
        e.preventDefault();
        loadCalendar();
    });

    // Auto-suggest calculation method when country changes
    form.country.addEventListener('change', () => {
        const c = form.country.value.toLowerCase().trim();
        const suggested = COUNTRY_METHOD[c];
        if (suggested && form.method.querySelector(`option[value="${suggested}"]`)) {
            form.method.value = suggested;
        }
    });

    // Reverse-geocode lat/lng → human-readable city/country (best effort)
    const reverseGeocode = async (lat, lng) => {
        try {
            const url = new URL('https://nominatim.openstreetmap.org/reverse');
            url.searchParams.set('lat', lat);
            url.searchParams.set('lon', lng);
            url.searchParams.set('format', 'json');
            url.searchParams.set('zoom', '10');
            url.searchParams.set('addressdetails', '1');
            const res = await fetch(url.toString(), { headers: { 'Accept-Language': 'en' } });
            if (!res.ok) return null;
            const r = await res.json();
            const a = r.address || {};
            return {
                canonicalCity:    a.city || a.town || a.village || a.municipality || a.county || 'My location',
                canonicalState:   a.state || a.region || '',
                canonicalCountry: a.country || '',
                displayName:      r.display_name || '',
            };
        } catch (_) { return null; }
    };

    // ── Reset ────────────────────────────────
    // Clear the form, drop any rendered calendar + cached settings,
    // and reset to the default Ramadan year/method preselected on load.
    document.querySelector('[data-action="reset"]')?.addEventListener('click', () => {
        form.reset();
        try { localStorage.removeItem(STORAGE_KEY); } catch (_) {}
        currentData = null;
        currentSettings = null;
        hideAllStates();
        if (elBody) elBody.innerHTML = '';
        const cityInput = form.querySelector('[name="city"]');
        if (cityInput) cityInput.focus();
    });

    // ── Use my location ──────────────────────
    document.querySelector('[data-action="use-location"]')?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            showError('Geolocation unavailable', 'Your browser does not support geolocation — please type your city manually.');
            return;
        }
        hideAllStates();
        setHidden(elLoading, false);
        navigator.geolocation.getCurrentPosition(
            async pos => {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                try {
                    // Run both in parallel — reverse-geocode for the label, prayer-times for the data.
                    // Race against a 30s timeout so a hung API never leaves the loading state stuck.
                    const work = Promise.all([
                        fetchCalendar(lat, lng, form.year.value, form.method.value),
                        reverseGeocode(lat, lng),
                    ]);
                    const timeout = new Promise((_, rej) =>
                        setTimeout(() => rej(new Error('Request timed out')), 30000));
                    const [data, geo] = await Promise.race([work, timeout]);
                    setHidden(elLoading, true);
                    const methodLabel = form.method.options[form.method.selectedIndex].text;
                    currentSettings = {
                        city:    geo?.canonicalCity    || 'My location',
                        state:   geo?.canonicalState   || '',
                        country: geo?.canonicalCountry || '',
                        displayName: geo?.displayName  || '',
                        year: form.year.value,
                        method: form.method.value,
                        methodLabel,
                    };
                    currentData = data;
                    renderCalendar(data, currentSettings);
                } catch (err) {
                    setHidden(elLoading, true);
                    showError("Couldn't load calendar", 'Try entering your city manually.');
                }
            },
            err => {
                setHidden(elLoading, true);
                showError('Location access denied', 'Please type your city manually instead.');
            },
            { timeout: 10000 }
        );
    });

    // ── Print ────────────────────────────────
    document.querySelector('[data-action="print"]')?.addEventListener('click', () => window.print());

    // ── Download as ICS ──────────────────────
    document.querySelector('[data-action="ics"]')?.addEventListener('click', () => {
        if (!currentData || !currentSettings) return;

        const fmtIcsDate = (greg) => {
            // gregorian.date is "DD-MM-YYYY"
            const [d, m, y] = greg.date.split('-');
            return `${y}${m}${d}`;
        };

        const events = [];
        currentData.forEach((day, i) => {
            const dStr = fmtIcsDate(day.date.gregorian);
            const sehri = day.timings.Fajr.replace(/[^0-9:]/g, '').trim().slice(0, 5).replace(':', '');
            const iftar = day.timings.Maghrib.replace(/[^0-9:]/g, '').trim().slice(0, 5).replace(':', '');
            // Sehri reminder
            events.push([
                'BEGIN:VEVENT',
                `UID:sehri-${currentSettings.year}-${i+1}@aqztools.com`,
                `DTSTAMP:${dStr}T000000Z`,
                `DTSTART:${dStr}T${sehri}00`,
                `DURATION:PT15M`,
                `SUMMARY:🌅 Sehri — Day ${i+1} of Ramadan`,
                `DESCRIPTION:Pre-dawn meal — fast begins at Fajr.`,
                'END:VEVENT',
            ].join('\r\n'));
            events.push([
                'BEGIN:VEVENT',
                `UID:iftar-${currentSettings.year}-${i+1}@aqztools.com`,
                `DTSTAMP:${dStr}T000000Z`,
                `DTSTART:${dStr}T${iftar}00`,
                `DURATION:PT15M`,
                `SUMMARY:🌇 Iftar — Day ${i+1} of Ramadan`,
                `DESCRIPTION:Break the fast at Maghrib.`,
                'END:VEVENT',
            ].join('\r\n'));
        });

        const ics = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//AQZTools//Ramadan Calendar//EN',
            'CALSCALE:GREGORIAN',
            ...events,
            'END:VCALENDAR',
            '',
        ].join('\r\n');

        const blob = new Blob([ics], { type: 'text/calendar;charset=utf-8' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `ramadan-${currentSettings.year}-${currentSettings.city.toLowerCase().replace(/\s+/g, '-')}.ics`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(a.href);
    });

    // ── Share ────────────────────────────────
    const buildShareText = () => {
        if (!currentData || !currentSettings) return '';
        const { city, country, state, year, methodLabel } = currentSettings;
        const placeLabel = [city, state, country].filter(Boolean).join(', ');
        const url = window.location.href.split('?')[0];
        const first = currentData[0];
        const last  = currentData[currentData.length - 1];
        const startDate = first ? `${first.date.gregorian.day} ${first.date.gregorian.month.en} ${first.date.gregorian.year}` : '';
        const endDate   = last  ? `${last.date.gregorian.day} ${last.date.gregorian.month.en} ${last.date.gregorian.year}` : '';

        return [
            `🌙 Ramadan ${year} Calendar`,
            `📍 ${placeLabel}`,
            `📅 ${startDate} → ${endDate}`,
            `🕌 ${methodLabel}`,
            ``,
            `Get full daily Sehri & Iftar times at AQZTools:`,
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
        if (!currentData) {
            showError('Nothing to share yet', 'Load the calendar first by entering your city or using your location.');
            return;
        }
        const text = buildShareText();
        if (navigator.share) {
            try {
                await navigator.share({ title: 'Ramadan Calendar', text });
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

    // ── Boot ─────────────────────────────────
    loadSettings();
    // Auto-load if user has previously saved settings
    if (form.city.value && form.country.value) {
        loadCalendar();
    }
})();
