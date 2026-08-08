/* ─────────────────────────────────────────────
   Water Fasting Calculator
   - Live progress ring + countdown (1s tick)
   - 9 metabolic phases keyed off elapsed hours
   - Calorie burn / fat loss / water intake estimates
   - Settings persist in localStorage
   ───────────────────────────────────────────── */

(() => {
    // Mount when the protocol grid is on the page — independent of body class
    // so the tool keeps working regardless of header/SEO changes.
    const root = document.querySelector('[data-proto-grid]');
    if (!root) return;

    const STORAGE_KEY = 'aqz-waterfast-v1';

    /* ════════════════════════════════════════
       FASTING PHASES — hour ranges + descriptions
       Keys: from (incl), to (excl), name, emoji, desc.
       ════════════════════════════════════════ */

    const PHASES = [
        {
            from: 0, to: 4,
            name: 'Digestion',
            emoji: '🍽️',
            desc: 'Your body is processing your last meal — insulin is high and energy is being stored as glycogen and fat.',
        },
        {
            from: 4, to: 12,
            name: 'Glycogen Burn',
            emoji: '⚡',
            desc: 'Insulin drops. Liver glycogen becomes the main fuel. Hunger waves are normal — they pass.',
        },
        {
            from: 12, to: 16,
            name: 'Fat Burning',
            emoji: '🔥',
            desc: 'Glycogen runs low; the body shifts to oxidising stored fat. Energy stabilises.',
        },
        {
            from: 16, to: 18,
            name: 'Mild Ketosis',
            emoji: '🧠',
            desc: 'Ketone bodies start rising. Many people notice mental clarity and reduced hunger.',
        },
        {
            from: 18, to: 24,
            name: 'Autophagy Begins',
            emoji: '♻️',
            desc: 'Cellular cleanup activates — old, damaged proteins are broken down and recycled.',
        },
        {
            from: 24, to: 36,
            name: 'Deep Ketosis',
            emoji: '⚙️',
            desc: 'Ketone production peaks for most people. Inflammation markers tend to drop.',
        },
        {
            from: 36, to: 48,
            name: 'HGH Spike',
            emoji: '💪',
            desc: 'Human growth hormone rises significantly — supports muscle preservation and fat metabolism.',
        },
        {
            from: 48, to: 72,
            name: 'Stem Cell Renewal',
            emoji: '🧬',
            desc: 'Old immune cells break down; the body starts producing new stem cells. Strong autophagy continues.',
        },
        {
            from: 72, to: Infinity,
            name: 'Immune Reset',
            emoji: '🛡️',
            desc: 'Long-term gene-expression and immune-cell renewal effects. Continue only with medical guidance.',
        },
    ];

    /* ════════════════════════════════════════
       HELPERS
       ════════════════════════════════════════ */

    const $  = (sel) => document.querySelector(sel);
    const $$ = (sel) => document.querySelectorAll(sel);

    const pad2 = (n) => String(n).padStart(2, '0');

    const fmtElapsed = (sec) => {
        const s = Math.max(0, Math.floor(sec));
        const h = Math.floor(s / 3600);
        const m = Math.floor((s % 3600) / 60);
        const ss = s % 60;
        return `${pad2(h)}:${pad2(m)}:${pad2(ss)}`;
    };

    const fmtRemaining = (sec) => {
        const s = Math.max(0, Math.floor(sec));
        const h = Math.floor(s / 3600);
        const m = Math.floor((s % 3600) / 60);
        if (h >= 1) return `${h}h ${pad2(m)}m`;
        return `${m}m ${pad2(s % 60)}s`;
    };

    const fmtClock = (date) => {
        const d = date.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' });
        const t = date.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
        return `${t} · ${d}`;
    };

    // Format datetime-local string (browser-local, no TZ offset)
    const toLocalDTValue = (date) => {
        const o = date.getTimezoneOffset();
        const local = new Date(date.getTime() - o * 60000);
        return local.toISOString().slice(0, 16);
    };
    const fromLocalDTValue = (s) => {
        if (!s) return null;
        const d = new Date(s);
        return isNaN(d.getTime()) ? null : d;
    };

    /* ════════════════════════════════════════
       STATE
       ════════════════════════════════════════ */

    // `startMs: null` means "no fast started yet" — the UI shows a CTA instead
    // of a fake-running timer. Set to a real timestamp once the user clicks a
    // quick button or types into the datetime input.
    let state = {
        proto: '16:8',
        targetHours: 16,
        customHours: '',
        startMs: null,
        weight: '',
        unit: 'kg',
        activity: 'light',
    };

    /* ════════════════════════════════════════
       DOM REFS
       ════════════════════════════════════════ */

    const elProtoGrid   = $('[data-proto-grid]');
    const elCustomRow   = $('[data-custom-row]');
    const elCustomHrs   = $('#wf-custom-hours');
    const elStart       = $('#wf-start');
    const elWeight      = $('#wf-weight');
    const elUnitToggle  = $('[data-unit-toggle]');
    const elActivity    = $('#wf-activity');

    const elRingFill    = $('[data-ring-fill]');
    const elRingPct     = $('[data-ring-pct]');
    const elRingElapsed = $('[data-ring-elapsed]');
    const elTimeRem     = $('[data-time-remaining]');
    const elEndTime     = $('[data-end-time]');
    const elProtoLabel  = $('[data-proto-label]');
    const elStatusPill  = $('[data-status-pill]');
    const elStatusText  = $('[data-status-text]');

    const elPhaseEmoji  = $('[data-phase-emoji]');
    const elPhaseName   = $('[data-phase-name]');
    const elPhaseDesc   = $('[data-phase-desc]');
    const elPhaseNextRow  = $('[data-phase-next-row]');
    const elPhaseNextName = $('[data-phase-next-name]');
    const elPhaseNextTime = $('[data-phase-next-time]');

    const elTimeline    = $('[data-timeline]');

    const elEstCal      = $('[data-est-cal]');
    const elEstFat      = $('[data-est-fat]');
    const elEstWater    = $('[data-est-water]');
    const elEstWaterOz  = $('[data-est-water-oz]');

    const elProgressCard = $('[data-progress-card]');
    const elActionStart  = $('[data-action-start]');
    const elActionReset  = $('[data-action-reset]');
    const elStartHint    = $('[data-start-hint]');

    // Modal refs (custom replacement for window.confirm)
    const elModal         = $('[data-modal]');
    const elModalBackdrop = $('[data-modal-backdrop]');
    const elModalConfirm  = $('[data-modal-confirm]');
    const elModalCancel   = $('[data-modal-cancel]');
    const elModalTitle    = $('[data-modal-title]');
    const elModalBody     = $('[data-modal-body]');

    /**
     * Promise-based confirm modal — drop-in replacement for window.confirm()
     * with a styled UI, focus management, ESC-to-cancel, and backdrop-click
     * to cancel. Resolves true on confirm, false on cancel.
     */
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
        // Focus the destructive primary by default — matches standard confirm semantics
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
            // Restore focus to the trigger so keyboard users don't jump to <body>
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

        // Esc cancels; Tab is trapped between the two buttons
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
       PERSISTENCE
       ════════════════════════════════════════ */

    const save = () => {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch (_) {}
    };
    const VALID_PROTOS = ['16:8','18:6','20:4','OMAD','24h','36h','48h','72h','5-day','custom'];
    const VALID_UNITS  = ['kg','lb'];
    const VALID_ACTV   = ['sedentary','light','moderate','active','athlete'];

    const load = () => {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return;
            const data = JSON.parse(raw);
            if (!data || typeof data !== 'object') return;

            // Each field gets type-checked; anything wrong is dropped silently
            // so a malformed save never breaks the UI.
            if (typeof data.proto === 'string' && VALID_PROTOS.includes(data.proto))
                state.proto = data.proto;
            if (typeof data.targetHours === 'number' && Number.isFinite(data.targetHours)
                && data.targetHours > 0 && data.targetHours <= 240)
                state.targetHours = data.targetHours;
            if (typeof data.customHours === 'string' || typeof data.customHours === 'number')
                state.customHours = String(data.customHours);
            if (data.startMs === null) {
                state.startMs = null;
            } else if (typeof data.startMs === 'number' && Number.isFinite(data.startMs)) {
                // Reject obviously bad values (more than 1 year in the future, or
                // before 2020) — likely clock skew or stale data from older versions.
                const now = Date.now();
                const oneYear = 365 * 24 * 3600 * 1000;
                if (data.startMs <= now + oneYear && data.startMs >= 1577836800000)
                    state.startMs = data.startMs;
            }
            if (typeof data.weight === 'string' || typeof data.weight === 'number')
                state.weight = String(data.weight);
            if (typeof data.unit === 'string' && VALID_UNITS.includes(data.unit))
                state.unit = data.unit;
            if (typeof data.activity === 'string' && VALID_ACTV.includes(data.activity))
                state.activity = data.activity;
        } catch (_) {}
    };

    /* ════════════════════════════════════════
       PROTOCOL HANDLING
       ════════════════════════════════════════ */

    /**
     * Apply a protocol selection. The optional `userInitiated` flag distinguishes
     * an actual click from the boot-time hydration call — we only auto-focus the
     * custom-hours input on real user clicks, otherwise reloading the page with
     * Custom selected would steal focus and scroll-jump the viewport.
     */
    const setProto = (proto, hours, userInitiated = false) => {
        state.proto = proto;
        if (proto === 'custom') {
            const v = parseInt(state.customHours, 10);
            state.targetHours = Number.isFinite(v) && v > 0 ? Math.min(v, 240) : 16;
        } else {
            state.targetHours = hours;
        }
        elProtoGrid.querySelectorAll('.wf-proto-card').forEach(c => {
            const isActive = c.dataset.proto === proto;
            c.classList.toggle('active', isActive);
            c.setAttribute('aria-checked', isActive ? 'true' : 'false');
        });
        elCustomRow.hidden = proto !== 'custom';
        if (proto === 'custom' && userInitiated) elCustomHrs.focus();
        save();
        tick(); // immediate refresh
    };

    /* ════════════════════════════════════════
       CALCULATIONS
       ════════════════════════════════════════ */

    // kg/kg conversion
    const weightKg = () => {
        const w = parseFloat(state.weight);
        if (!Number.isFinite(w) || w <= 0) return null;
        return state.unit === 'lb' ? w * 0.453592 : w;
    };

    // Daily kcal/kg by activity (rough estimates for fasting state — basal-leaning)
    const KCAL_PER_KG = {
        sedentary: 25,
        light:     28,
        moderate:  31,
        active:    34,
        athlete:   38,
    };

    const phaseAt = (hours) => {
        for (const p of PHASES) {
            if (hours >= p.from && hours < p.to) return p;
        }
        return PHASES[PHASES.length - 1];
    };

    const nextPhase = (current) => {
        const i = PHASES.indexOf(current);
        return i >= 0 && i < PHASES.length - 1 ? PHASES[i + 1] : null;
    };

    /* ════════════════════════════════════════
       RENDER — timeline (built once + updated)
       ════════════════════════════════════════ */

    const renderTimeline = (elapsedHours, targetHours) => {
        elTimeline.innerHTML = '';
        PHASES.forEach((p, i) => {
            const reached = elapsedHours >= p.from;
            const completed = elapsedHours >= p.to;
            const isCurrent = reached && !completed;
            const inTarget = p.from < targetHours; // milestone within this fast's target

            const li = document.createElement('li');
            li.className = 'wf-timeline-item' +
                (completed ? ' done' : '') +
                (isCurrent ? ' current' : '') +
                (!reached && !inTarget ? ' beyond' : '');
            li.innerHTML = `
                <div class="wf-timeline-marker">
                    <span class="wf-timeline-emoji">${p.emoji}</span>
                </div>
                <div class="wf-timeline-body">
                    <div class="wf-timeline-row">
                        <span class="wf-timeline-name">${p.name}</span>
                        <span class="wf-timeline-range">${p.from}–${p.to === Infinity ? '∞' : p.to}h</span>
                    </div>
                    <div class="wf-timeline-status">
                        ${completed ? '<span class="wf-timeline-tag done">Reached</span>'
                                    : isCurrent ? '<span class="wf-timeline-tag now">In progress</span>'
                                    : `<span class="wf-timeline-tag upcoming">Starts at ${p.from}h</span>`}
                    </div>
                </div>
            `;
            elTimeline.appendChild(li);
        });
    };

    /* ════════════════════════════════════════
       RING — uses CSS variable for stroke-dashoffset
       ════════════════════════════════════════ */

    // Circle of r=86 → circumference ≈ 540.35
    const RING_C = 2 * Math.PI * 86;

    const setRing = (pct) => {
        const p = Math.max(0, Math.min(100, pct));
        // Stroke offset: full at 0%, zero at 100%
        const offset = RING_C * (1 - p / 100);
        elRingFill.style.strokeDasharray = `${RING_C}`;
        elRingFill.style.strokeDashoffset = `${offset}`;
    };

    /* ════════════════════════════════════════
       MAIN TICK
       ════════════════════════════════════════ */

    const tick = () => {
        const now = Date.now();
        const targetHours = state.targetHours || 16;
        const targetSec = targetHours * 3600;
        const fastActive = Number.isFinite(state.startMs) && state.startMs !== null;

        // Future-dated meal time → treat as "haven't eaten yet" rather than
        // letting the timer run negative. User probably meant to set the past.
        const inFuture = fastActive && state.startMs > now;

        // ── No fast started yet (or future-dated) — empty state ───────────
        if (!fastActive || inFuture) {
            setRing(0);
            elRingPct.textContent = '—';
            elRingElapsed.textContent = '00:00:00';
            elTimeRem.textContent = '—';
            elEndTime.textContent = '—';
            elProtoLabel.textContent = state.proto === 'custom' ? `${targetHours}h custom` : state.proto;
            elStatusText.textContent = inFuture
                ? 'Pick a past time'
                : 'Ready when you are';
            elStatusPill.classList.remove('done', 'active');
            elStatusPill.classList.add('idle');
            elProgressCard.classList.add('idle');
            elProgressCard.classList.remove('complete');

            elActionStart.hidden = false;

            // First phase (Digestion) shown statically so the timeline isn't blank
            const first = PHASES[0];
            elPhaseEmoji.textContent = first.emoji;
            elPhaseName.textContent  = first.name;
            elPhaseDesc.textContent  = 'Once you start, this card will show your current metabolic phase live.';
            elPhaseNextRow.hidden = true;

            renderTimeline(0, targetHours);

            // Estimates depend only on elapsed time → all zero in idle
            elEstCal.textContent = '0';
            elEstFat.textContent = '0';
            const wkg = weightKg();
            if (wkg) {
                const waterMl = Math.round(wkg * 32 + 500);
                elEstWater.textContent = waterMl.toLocaleString();
                elEstWaterOz.textContent = Math.round(waterMl / 29.5735);
            } else {
                elEstWater.textContent = '—';
                elEstWaterOz.textContent = '—';
            }
            return;
        }

        // ── Active fast ───────────────────────────────────────────────────
        const elapsedSec = Math.max(0, (now - state.startMs) / 1000);
        const elapsedHours = elapsedSec / 3600;
        const remainingSec = Math.max(0, targetSec - elapsedSec);

        const pct = Math.min(100, (elapsedSec / targetSec) * 100);
        setRing(pct);
        elRingPct.textContent = pct.toFixed(0) + '%';
        elRingElapsed.textContent = fmtElapsed(elapsedSec);

        elProgressCard.classList.remove('idle');
        elActionStart.hidden = true;

        if (elapsedSec >= targetSec) {
            elTimeRem.textContent = '🎉 Complete';
            elStatusText.textContent = 'Fast complete — break gently!';
            elStatusPill.classList.remove('idle');
            elStatusPill.classList.add('done');
            elProgressCard.classList.add('complete');
        } else {
            elTimeRem.textContent = fmtRemaining(remainingSec);
            elStatusText.textContent = 'Fasting in progress';
            elStatusPill.classList.remove('idle', 'done');
            elStatusPill.classList.add('active');
            elProgressCard.classList.remove('complete');
        }
        const endDate = new Date(state.startMs + targetSec * 1000);
        elEndTime.textContent = fmtClock(endDate);
        elProtoLabel.textContent = state.proto === 'custom' ? `${targetHours}h custom` : state.proto;

        // Current phase
        const current = phaseAt(elapsedHours);
        elPhaseEmoji.textContent = current.emoji;
        elPhaseName.textContent  = current.name;
        elPhaseDesc.textContent  = current.desc;

        const next = nextPhase(current);
        if (next && next.from > elapsedHours) {
            elPhaseNextRow.hidden = false;
            elPhaseNextName.textContent = next.name;
            const remHours = next.from - elapsedHours;
            const remH = Math.floor(remHours);
            const remM = Math.round((remHours - remH) * 60);
            elPhaseNextTime.textContent = remH > 0 ? `${remH}h ${pad2(remM)}m` : `${remM}m`;
        } else {
            elPhaseNextRow.hidden = true;
        }

        renderTimeline(elapsedHours, targetHours);

        // Estimates
        const wkg = weightKg();
        if (wkg) {
            const kcalPerKgDay = KCAL_PER_KG[state.activity] || KCAL_PER_KG.light;
            const kcalPerHour = (kcalPerKgDay * wkg) / 24;
            const kcalBurned = kcalPerHour * elapsedHours;
            const fatKg = kcalBurned / 7700;
            const waterMl = Math.round(wkg * 32 + 500);
            const waterOz = Math.round(waterMl / 29.5735);

            elEstCal.textContent = Math.round(kcalBurned).toLocaleString();
            elEstFat.textContent = fatKg < 0.05 ? '<0.05' : fatKg.toFixed(2);
            elEstWater.textContent = waterMl.toLocaleString();
            elEstWaterOz.textContent = waterOz;
        } else {
            elEstCal.textContent = '—';
            elEstFat.textContent = '—';
            elEstWater.textContent = '—';
            elEstWaterOz.textContent = '—';
        }
    };

    /* ════════════════════════════════════════
       EVENT WIRING
       ════════════════════════════════════════ */

    elProtoGrid.querySelectorAll('.wf-proto-card').forEach(card => {
        card.addEventListener('click', () => {
            const proto = card.dataset.proto;
            const hours = parseInt(card.dataset.hours, 10) || 0;
            setProto(proto, hours, /* userInitiated */ true);
        });
    });

    elCustomHrs.addEventListener('input', () => {
        state.customHours = elCustomHrs.value;
        if (state.proto === 'custom') {
            const v = parseInt(elCustomHrs.value, 10);
            if (Number.isFinite(v) && v > 0) {
                state.targetHours = Math.min(v, 240);
                save();
                tick();
            }
        }
    });

    elStart.addEventListener('change', () => {
        const d = fromLocalDTValue(elStart.value);
        if (!d) return;
        const ms = d.getTime();
        // Reject future-dated meal times — flash the hint and don't update state.
        if (ms > Date.now() + 60 * 1000) {
            if (elStartHint) {
                elStartHint.textContent = '⚠ That time is in the future — pick a past time when you last ate.';
                elStartHint.classList.add('warn');
            }
            return;
        }
        if (elStartHint) {
            elStartHint.textContent = 'Use this if your last meal was hours or days ago — the timer picks up from that moment.';
            elStartHint.classList.remove('warn');
        }
        state.startMs = ms;
        save();
        tick();
    });

    document.querySelectorAll('.wf-quick').forEach(btn => {
        btn.addEventListener('click', () => {
            const hoursAgo = parseFloat(btn.dataset.quick) || 0;
            const t = Date.now() - hoursAgo * 3600 * 1000;
            state.startMs = t;
            elStart.value = toLocalDTValue(new Date(t));
            save();
            tick();
        });
    });

    // Start fast now — same as "Just now" quick button but lives in the
    // progress card so the user can start without scrolling back to step 2.
    if (elActionStart) {
        elActionStart.addEventListener('click', () => {
            state.startMs = Date.now();
            elStart.value = toLocalDTValue(new Date(state.startMs));
            save();
            tick();
        });
    }

    // Reset — clears the current fast and stored prefs, returns to defaults.
    if (elActionReset) {
        elActionReset.addEventListener('click', async () => {
            const ok = await showConfirm({
                title:       'Reset the calculator?',
                body:        "Your current fast and saved preferences will be cleared. This can't be undone.",
                confirmText: 'Yes, reset',
                cancelText:  'Cancel',
            });
            if (!ok) return;
            try { localStorage.removeItem(STORAGE_KEY); } catch (_) {}
            state = {
                proto: '16:8',
                targetHours: 16,
                customHours: '',
                startMs: null,
                weight: '',
                unit: 'kg',
                activity: 'light',
            };
            // Sync UI back to defaults
            elStart.value = '';
            elWeight.value = '';
            elActivity.value = 'light';
            elCustomHrs.value = '';
            elCustomRow.hidden = true;
            elUnitToggle.querySelectorAll('.wf-unit-btn').forEach(b =>
                b.classList.toggle('active', b.dataset.unit === 'kg'));
            elProtoGrid.querySelectorAll('.wf-proto-card').forEach(c => {
                const isActive = c.dataset.proto === '16:8';
                c.classList.toggle('active', isActive);
                c.setAttribute('aria-checked', isActive ? 'true' : 'false');
            });
            if (elStartHint) {
                elStartHint.textContent = 'Use this if your last meal was hours or days ago — the timer picks up from that moment.';
                elStartHint.classList.remove('warn');
            }
            tick();
        });
    }

    elWeight.addEventListener('input', () => {
        state.weight = elWeight.value;
        save();
        tick();
    });

    elUnitToggle.querySelectorAll('.wf-unit-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            elUnitToggle.querySelectorAll('.wf-unit-btn').forEach(x => x.classList.remove('active'));
            btn.classList.add('active');
            const newUnit = btn.dataset.unit;
            const w = parseFloat(state.weight);
            // Convert displayed value when unit changes
            if (Number.isFinite(w) && w > 0 && newUnit !== state.unit) {
                if (state.unit === 'kg' && newUnit === 'lb')      state.weight = (w / 0.453592).toFixed(1);
                else if (state.unit === 'lb' && newUnit === 'kg') state.weight = (w * 0.453592).toFixed(1);
                elWeight.value = state.weight;
            }
            state.unit = newUnit;
            save();
            tick();
        });
    });

    elActivity.addEventListener('change', () => {
        state.activity = elActivity.value;
        save();
        tick();
    });

    /* ════════════════════════════════════════
       BOOT
       ════════════════════════════════════════ */

    load();

    // Cap the datetime input at "now" — most browsers will refuse picks past it,
    // and our save-side validation catches anything that slips through.
    const setDateMax = () => { elStart.max = toLocalDTValue(new Date()); };
    setDateMax();
    // Refresh the cap each time the picker opens so it stays accurate.
    elStart.addEventListener('focus', setDateMax);
    elStart.addEventListener('click', setDateMax);

    // Sync UI to state — leave the datetime input blank when no fast started
    elStart.value = state.startMs ? toLocalDTValue(new Date(state.startMs)) : '';
    elWeight.value = state.weight || '';
    elActivity.value = state.activity || 'light';
    elCustomHrs.value = state.customHours || '';
    elUnitToggle.querySelectorAll('.wf-unit-btn').forEach(b =>
        b.classList.toggle('active', b.dataset.unit === state.unit));

    // Find protocol card matching state.proto, fall back to 16:8
    const matchCard = elProtoGrid.querySelector(`.wf-proto-card[data-proto="${state.proto}"]`)
                   || elProtoGrid.querySelector('.wf-proto-card[data-proto="16:8"]');
    if (matchCard) {
        const proto = matchCard.dataset.proto;
        const hours = parseInt(matchCard.dataset.hours, 10) || 0;
        setProto(proto, hours);
    } else {
        tick();
    }

    // Tick every second
    setInterval(tick, 1000);
})();
