/* ─────────────────────────────────────────────
   Gamertag Generator
   - 6 curated word banks (cool, funny, pro, cute, mythical, classic).
   - Each style has its own combination rules.
   - Favorites + last settings saved to localStorage.
   ───────────────────────────────────────────── */

(() => {
    // Guard on a marker that actually exists in the markup. Body classes
    // aren't currently emitted (DB legacy schema doesn't carry body_class),
    // so we anchor to a data attribute rendered by the tool template.
    const root = document.querySelector('[data-tag-grid]');
    if (!root) return;

    const STORAGE_KEY  = 'aqz-gamertag-v1';
    const FAV_KEY      = 'aqz-gamertag-favorites-v1';
    const AI_ENDPOINT  = (document.body.dataset.basePath || '') + '/api/gamertag-generate.php';

    // ── Word banks (curated, family-friendly) ──
    const WORDS = {
        cool: {
            adjectives: ['Dark','Shadow','Storm','Frost','Fire','Ice','Blade','Silent','Swift','Savage',
                'Ghost','Phantom','Viper','Void','Raven','Alpha','Ember','Neon','Crimson','Midnight',
                'Thunder','Eclipse','Silver','Golden','Iron','Steel','Cobalt','Obsidian','Wraith','Rogue',
                'Cursed','Scarlet','Inferno','Arctic','Onyx'],
            nouns: ['Wolf','Dragon','Phoenix','Falcon','Hawk','Panther','Tiger','Raven','Knight','Samurai',
                'Ninja','Warrior','Hunter','Ronin','Viking','Reaper','Specter','Stalker','Sentinel','Paladin',
                'Guardian','Ranger','Reaver','Slayer','Striker','Saber','Blade','Wolverine','Cobra','Eagle']
        },
        funny: {
            adjectives: ['Dancing','Sneaky','Sleepy','Hungry','Grumpy','Dizzy','Cheesy','Wobbly','Soggy','Bouncy',
                'Sassy','Fluffy','Jolly','Silly','Goofy','Crispy','Toasted','Disco','Magnetic','Rubber',
                'Pixelated','Spicy','Cosmic','Frozen','Greasy','Ticklish','Glittery','Burping'],
            nouns: ['Potato','Banana','Taco','Pickle','Llama','Sausage','Burrito','Panda','Otter','Sloth',
                'Walrus','Hedgehog','Capybara','Narwhal','Donkey','Muffin','Waffle','Biscuit','Noodle','Pretzel',
                'Dumpling','Toast','Pancake','Nugget','Sushi','Marshmallow','Cookie','Pickle','Goose','Corgi',
                'Quokka']
        },
        pro: {
            adjectives: ['Alpha','Omega','Elite','Tactical','Prime','Apex','Sigma','Vanguard','Iron','Steel',
                'Cyber','Digital','Quantum','Neural','Stealth','Covert','Rapid','Strike','Recon','Bravo',
                'Echo','Zulu','Delta','Hyper','Ultra','Mega','Lethal','Critical'],
            nouns: ['Sniper','Scout','Recon','Ghost','Viper','Agent','Soldier','Commander','Ranger','Captain',
                'Pilot','Ace','Operative','Marksman','Marshal','Sentinel','Specialist','Marine','Falcon','Wolf',
                'Hawk','Cobra','Phantom','Hornet','Raptor']
        },
        cute: {
            adjectives: ['Dreamy','Starry','Moonlit','Sunny','Cherry','Peachy','Fluffy','Sparkly','Cozy','Sweet',
                'Bubbly','Gentle','Soft','Pretty','Lovely','Magical','Fairy','Angelic','Honey','Berry',
                'Misty','Velvet','Sleepy','Cuddly','Twinkly','Blossom','Glittery','Pastel','Marshmallow'],
            nouns: ['Cloud','Star','Moon','Sun','Petal','Flower','Bunny','Kitten','Puppy','Butterfly',
                'Angel','Dream','Wish','Sparkle','Rose','Daisy','Lily','Peach','Berry','Pearl',
                'Heart','Snowflake','Whisper','Cupcake','Macaron','Lollipop','Pixie','Cherub','Plum']
        },
        mythical: {
            adjectives: ['Ancient','Eternal','Mystic','Divine','Celestial','Arcane','Sacred','Primal','Legendary','Immortal',
                'Ethereal','Astral','Cosmic','Runic','Stellar','Forgotten','Lost','Crystal','Shadow','Radiant',
                'Hallowed','Twilight','Dusk','Dawn','Rune'],
            nouns: ['Dragon','Phoenix','Griffin','Kraken','Chimera','Hydra','Basilisk','Wyvern','Leviathan','Behemoth',
                'Valkyrie','Titan','Oracle','Sage','Druid','Mage','Wizard','Sorcerer','Warlock','Sphinx',
                'Pegasus','Unicorn','Centaur','Specter','Wraith','Spirit','Phantom','Seraph','Beholder','Lich']
        }
    };

    const NUMBERS = ['7','21','42','47','99','69','77','88','13','24','100','333','777','1337','420','01','111'];
    const SUFFIXES = ['TheGreat','OG','Pro','HD','Live','Tv','YT','Gaming','Plays','Beast','GG','Lord','King','Queen','Master','Boss'];

    // ── Helpers ───────────────────────────────
    const pick = arr => arr[Math.floor(Math.random() * arr.length)];
    const pickN = (arr, n) => {
        const out = [];
        const used = new Set();
        while (out.length < n && used.size < arr.length) {
            const v = pick(arr);
            if (!used.has(v)) { used.add(v); out.push(v); }
        }
        return out;
    };
    const cap = s => s ? s[0].toUpperCase() + s.slice(1).toLowerCase() : '';
    const cleanName = s => (s || '').replace(/[^a-z0-9]/gi, '').slice(0, 16);

    // ── Generators per style ──────────────────
    // Each receives an options bag and returns ONE tag string.
    const genCool = ({ length, includeNumbers, name }) => {
        const adj = pick(WORDS.cool.adjectives);
        const noun = pick(WORDS.cool.nouns);
        if (length === 'short') return name && Math.random() < 0.3 ? cap(name) + noun : noun;
        let tag = adj + noun;
        if (length === 'long' && includeNumbers && Math.random() < 0.7) tag += pick(NUMBERS);
        else if (includeNumbers && Math.random() < 0.4) tag += pick(NUMBERS);
        if (name && Math.random() < 0.25) tag = cap(name) + adj + noun;
        return tag;
    };

    const genFunny = ({ length, includeNumbers, name }) => {
        const adj = pick(WORDS.funny.adjectives);
        const noun = pick(WORDS.funny.nouns);
        if (length === 'short') return noun + (includeNumbers && Math.random() < 0.3 ? pick(NUMBERS) : '');
        let tag = adj + noun;
        if (includeNumbers && Math.random() < 0.5) tag += pick(NUMBERS);
        if (name && Math.random() < 0.25) tag = cap(name) + 'The' + adj + noun;
        if (length === 'long' && Math.random() < 0.4) tag += 'YT';
        return tag;
    };

    const genPro = ({ length, includeNumbers, name }) => {
        const adj = pick(WORDS.pro.adjectives);
        const noun = pick(WORDS.pro.nouns);
        if (length === 'short') return adj;
        let tag = adj + noun;
        if (includeNumbers && Math.random() < 0.6) {
            const dig = pick(['01','07','99','42','007','13']);
            tag += dig;
        }
        if (name && Math.random() < 0.25) tag = noun + cap(name);
        if (length === 'long' && Math.random() < 0.3) tag = 'Team' + adj + noun;
        return tag;
    };

    const genCute = ({ length, includeNumbers, name }) => {
        const adj = pick(WORDS.cute.adjectives);
        const noun = pick(WORDS.cute.nouns);
        if (length === 'short') return noun + (Math.random() < 0.3 ? '_' : '');
        let tag = adj + noun;
        if (includeNumbers && Math.random() < 0.4) tag += pick(['7','13','21','77','99']);
        if (name && Math.random() < 0.3) tag = cap(name) + adj;
        if (length === 'long' && Math.random() < 0.4) tag += 'Vibes';
        return tag;
    };

    const genMythical = ({ length, includeNumbers, name }) => {
        const adj = pick(WORDS.mythical.adjectives);
        const noun = pick(WORDS.mythical.nouns);
        if (length === 'short') return noun;
        let tag = adj + noun;
        if (includeNumbers && Math.random() < 0.4) tag += pick(NUMBERS);
        if (name && Math.random() < 0.25) tag = cap(name) + 'The' + noun;
        if (length === 'long' && Math.random() < 0.5) tag = 'The' + adj + noun;
        return tag;
    };

    const genClassic = ({ length, includeNumbers, name }) => {
        // Classic Xbox-era patterns: xX{Word}Xx, {Word}_{Number}, etc.
        const pool = [...WORDS.cool.nouns, ...WORDS.mythical.nouns];
        const noun = pick(pool);
        const num = pick(NUMBERS);
        const patterns = [
            () => `xX${noun}Xx`,
            () => `${noun}_${num}`,
            () => `${noun}_${pick(SUFFIXES)}`,
            () => `${pick(WORDS.cool.adjectives)}${noun}_${num}`,
            () => `_${noun}_`,
        ];
        let tag = pick(patterns)();
        if (name && Math.random() < 0.25) tag = `xX${cap(name)}Xx`;
        if (length === 'short') tag = noun + '_' + num;
        return tag;
    };

    const GENS = { cool: genCool, funny: genFunny, pro: genPro, cute: genCute, mythical: genMythical, classic: genClassic };

    // Generate a unique batch of N tags
    const generate = (style, count, options) => {
        const out = new Set();
        const styles = style === 'random' ? Object.keys(GENS) : [style];
        let attempts = 0;
        while (out.size < count && attempts < count * 20) {
            const s = pick(styles);
            const tag = GENS[s](options);
            if (tag && tag.length >= 3 && tag.length <= 24) {
                out.add(tag);
            }
            attempts++;
        }
        return Array.from(out);
    };

    // ── State + DOM refs ─────────────────────
    const $$ = sel => document.querySelectorAll(sel);
    const $  = sel => document.querySelector(sel);

    let currentStyle = 'cool';
    let currentTags  = [];

    const styleCards = document.querySelectorAll('.style-card');
    const lengthSel  = $('#gt-length');
    const qtySel     = $('#gt-quantity');
    const nameInput  = $('#gt-name');
    const numToggle  = $('input[name="includeNumbers"]');
    const elResults  = $('[data-results]');
    const elGrid     = $('[data-tag-grid]');
    const elStyleLbl = $('[data-style-label]');
    const elCountLbl = $('[data-count-label]');
    const elFavCard  = $('[data-fav-card]');
    const elFavGrid  = $('[data-fav-grid]');

    // ── Persistence ──────────────────────────
    const saveSettings = () => {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({
                style: currentStyle,
                length: lengthSel.value,
                quantity: qtySel.value,
                name: nameInput.value,
                includeNumbers: numToggle.checked,
            }));
        } catch (_) {}
    };

    const loadSettings = () => {
        try {
            const data = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
            if (data.style && GENS[data.style]) currentStyle = data.style;
            if (data.style === 'random') currentStyle = 'random';
            if (data.length)   lengthSel.value = data.length;
            if (data.quantity) qtySel.value = data.quantity;
            if (data.name)     nameInput.value = data.name;
            if (typeof data.includeNumbers === 'boolean') numToggle.checked = data.includeNumbers;
        } catch (_) {}
        // Update active style card
        styleCards.forEach(card => {
            const isActive = card.dataset.style === currentStyle;
            card.classList.toggle('active', isActive);
            card.setAttribute('aria-checked', isActive ? 'true' : 'false');
        });
    };

    // ── Favorites ────────────────────────────
    const getFavs = () => {
        try { return JSON.parse(localStorage.getItem(FAV_KEY) || '[]'); }
        catch (_) { return []; }
    };

    const setFavs = list => {
        try { localStorage.setItem(FAV_KEY, JSON.stringify(list)); } catch (_) {}
    };

    const isFav = tag => getFavs().includes(tag);

    const toggleFav = tag => {
        const favs = getFavs();
        const i = favs.indexOf(tag);
        if (i === -1) favs.push(tag);
        else favs.splice(i, 1);
        setFavs(favs);
        renderFavorites();
        // Refresh result hearts
        document.querySelectorAll(`[data-tag="${cssEscape(tag)}"]`).forEach(card => {
            card.classList.toggle('fav', favs.includes(tag));
        });
    };

    // CSS.escape polyfill (older browsers safe)
    const cssEscape = (s) => (window.CSS && CSS.escape) ? CSS.escape(s) : s.replace(/(["\\])/g, '\\$1');

    // ── Render ────────────────────────────────
    const tagCard = (tag) => {
        const fav = isFav(tag);
        const div = document.createElement('div');
        div.className = 'tag-card' + (fav ? ' fav' : '');
        div.dataset.tag = tag;
        div.innerHTML = `
            <button type="button" class="tag-text" data-action="copy" title="Click to copy">${escapeHtml(tag)}</button>
            <button type="button" class="tag-fav" data-action="toggle-fav" aria-label="${fav ? 'Remove from favorites' : 'Add to favorites'}" title="${fav ? 'Remove from favorites' : 'Save to favorites'}">
                <svg viewBox="0 0 24 24" fill="${fav ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            </button>
        `;
        return div;
    };

    const escapeHtml = (s) => s.replace(/[&<>"']/g, c => ({
        '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
    }[c]));

    const renderResults = (tags) => {
        elGrid.innerHTML = '';
        tags.forEach((t, i) => {
            const card = tagCard(t);
            card.style.animationDelay = (i * 0.04) + 's';
            elGrid.appendChild(card);
        });
        elStyleLbl.textContent = currentStyle === 'random' ? 'Random mix' : cap(currentStyle);
        elCountLbl.textContent = tags.length;
        elResults.hidden = false;
    };

    const renderFavorites = () => {
        const favs = getFavs();
        if (!favs.length) {
            elFavCard.hidden = true;
            return;
        }
        elFavCard.hidden = false;
        elFavGrid.innerHTML = '';
        favs.forEach(t => elFavGrid.appendChild(tagCard(t)));
    };

    // ── Copy + toast ─────────────────────────
    const toastEl = document.querySelector('[data-copy-toast]');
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
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch (_) {
            // Fallback
            const ta = document.createElement('textarea');
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); } catch (_) {}
            ta.remove();
            return true;
        }
    };

    // ── Event handlers ───────────────────────
    // Style cards
    styleCards.forEach(card => {
        card.addEventListener('click', () => {
            styleCards.forEach(c => { c.classList.remove('active'); c.setAttribute('aria-checked', 'false'); });
            card.classList.add('active');
            card.setAttribute('aria-checked', 'true');
            currentStyle = card.dataset.style;
            saveSettings();
        });
    });

    /* ════════════════════════════════════════
       BUSY STATE — spinner on the generate buttons
       ════════════════════════════════════════ */

    const setGenBusy = (busy) => {
        document.querySelectorAll('[data-action="generate"]').forEach(b => {
            b.disabled = !!busy;
            b.classList.toggle('is-busy', !!busy);
            if (!b.dataset.origLabel) b.dataset.origLabel = b.innerHTML;
            b.innerHTML = busy
                ? '<span class="ig-genbtn-spinner" aria-hidden="true"></span> Generating with AI…'
                : b.dataset.origLabel;
        });
    };

    /* ════════════════════════════════════════
       AI MODE — try the API first, fall back to
       offline templates on 501 (no key) or error.
       ════════════════════════════════════════ */

    const tryAIGenerate = async (style, count, opts) => {
        try {
            const params = new URLSearchParams({
                style,
                length:         opts.length,
                count:          String(count),
                name:           opts.name || '',
                includeNumbers: opts.includeNumbers ? '1' : '',
            });
            const res = await fetch(AI_ENDPOINT, {
                method:  'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body:    params.toString(),
            });
            if (res.status === 501) return { ok: false, configured: false };
            const data = await res.json();
            if (!res.ok || !data.ok || !Array.isArray(data.tags)) {
                return { ok: false, configured: true, error: data.error || `HTTP ${res.status}` };
            }
            return { ok: true, configured: true, tags: data.tags, model: data.model };
        } catch (err) {
            return { ok: false, configured: true, error: err.message || 'Network error' };
        }
    };

    let aiHintShown = false;

    // Generate (or "Generate more") — AI-first, template fallback.
    const doGenerate = async () => {
        const opts = {
            length: lengthSel.value,
            quantity: parseInt(qtySel.value, 10),
            includeNumbers: numToggle.checked,
            name: cleanName(nameInput.value),
        };

        setGenBusy(true);
        try {
            const ai = await tryAIGenerate(currentStyle, opts.quantity, opts);
            if (ai.ok) {
                let tags = ai.tags.slice(0, opts.quantity);
                if (tags.length < opts.quantity) {
                    const filler = generate(currentStyle, opts.quantity - tags.length, opts);
                    const seen = new Set(tags.map(t => t.toLowerCase()));
                    filler.forEach(t => { if (!seen.has(t.toLowerCase())) { seen.add(t.toLowerCase()); tags.push(t); } });
                }
                currentTags = tags;
                showToast('✨ Generated with AI · ' + (ai.model || 'gpt'));
            } else {
                currentTags = generate(currentStyle, opts.quantity, opts);
                if (!ai.configured && !aiHintShown) {
                    aiHintShown = true;
                    showToast('💡 Add an OpenAI key in Settings → AI for premium tags');
                } else if (ai.error) {
                    showToast('⚠ AI unavailable — using offline templates');
                }
            }
            renderResults(currentTags);
            saveSettings();
            setTimeout(() => elResults.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
        } finally {
            setGenBusy(false);
        }
    };

    document.querySelectorAll('[data-action="generate"]').forEach(b =>
        b.addEventListener('click', doGenerate));

    // Click on grid → handle copy / favorite
    document.addEventListener('click', async (e) => {
        const action = e.target.closest('[data-action]')?.dataset.action;
        if (!action) return;

        const card = e.target.closest('.tag-card');
        const tag  = card?.dataset.tag;

        if (action === 'copy' && tag) {
            await copyToClipboard(tag);
            showToast('Copied!');
            return;
        }
        if (action === 'toggle-fav' && tag) {
            toggleFav(tag);
            const newFav = isFav(tag);
            showToast(newFav ? 'Saved to favorites ⭐' : 'Removed');
            return;
        }
    });

    // Copy all
    document.querySelector('[data-action="copy-all"]')?.addEventListener('click', async () => {
        if (!currentTags.length) return;
        await copyToClipboard(currentTags.join('\n'));
        showToast(`Copied ${currentTags.length} names`);
    });

    /* ════════════════════════════════════════
       CUSTOM CONFIRM MODAL
       Shared data-modal-* selectors so styling matches
       the bio / TikTok / water-fasting tools.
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

    // Clear favorites — styled confirm modal
    document.querySelector('[data-action="clear-favorites"]')?.addEventListener('click', async () => {
        const ok = await showConfirm({
            title:       'Remove all favorites?',
            body:        "Your saved gamertags will be cleared. This can't be undone.",
            confirmText: 'Yes, clear',
            cancelText:  'Cancel',
        });
        if (!ok) return;
        setFavs([]);
        renderFavorites();
        showToast('Favorites cleared');
    });

    // Reset — clear the form and any generated tags. Confirm only if
    // the user actually has something to lose.
    document.querySelectorAll('[data-action="reset"]').forEach(btn =>
        btn.addEventListener('click', async () => {
            const hasContent = (nameInput?.value || '') !== '' || currentTags.length > 0;
            if (hasContent) {
                const ok = await showConfirm({
                    title:       'Reset the form?',
                    body:        'Your typed name and generated gamertags will be cleared. Saved favorites will be kept.',
                    confirmText: 'Yes, reset',
                    cancelText:  'Cancel',
                });
                if (!ok) return;
            }
            // Reset to defaults
            if (nameInput) nameInput.value = '';
            if (lengthSel) lengthSel.value = 'medium';
            if (qtySel)    qtySel.value    = '12';
            if (numToggle) numToggle.checked = true;
            currentStyle = 'cool';
            styleCards.forEach(card => {
                const isActive = card.dataset.style === currentStyle;
                card.classList.toggle('active', isActive);
                card.setAttribute('aria-checked', isActive ? 'true' : 'false');
            });
            currentTags = [];
            elGrid.innerHTML = '';
            elResults.hidden = true;
            saveSettings();
            showToast('Reset');
        }));

    // ── Share ────────────────────────────────
    const buildShareText = () => {
        if (!currentTags.length) return '';
        return [
            `🎮 My ${currentStyle === 'random' ? 'gamertag' : currentStyle} ideas:`,
            ``,
            ...currentTags.map(t => `• ${t}`),
            ``,
            `Generate yours: ${window.location.href.split('?')[0]}`,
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
        if (!currentTags.length) {
            showToast('Generate some names first');
            return;
        }
        const text = buildShareText();
        if (navigator.share) {
            try {
                await navigator.share({ title: 'My Gamertag Ideas', text });
                return;
            } catch (err) { if (err.name === 'AbortError') return; }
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

    // ── Auto-save settings on change ─────────
    [lengthSel, qtySel, numToggle, nameInput].forEach(el =>
        el?.addEventListener('change', saveSettings));
    nameInput?.addEventListener('input', saveSettings);

    // ── Boot ─────────────────────────────────
    loadSettings();
    renderFavorites();
    doGenerate(); // generate an initial batch on first visit
})();
