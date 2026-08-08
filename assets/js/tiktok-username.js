/* ─────────────────────────────────────────────
   TikTok Username Generator
   - 11 vibe-specific word banks + Random
   - TikTok rule validation: 4–24 chars,
     [a-z0-9._], no leading/trailing dot, no ".."
   - Dot / underscore / numbers / lowercase toggles
   - Tap ↗ to open https://www.tiktok.com/@<name>
     in a new tab to check availability live
   - Favorites + last settings saved to localStorage
   ───────────────────────────────────────────── */

(() => {
    // Guard on a marker that actually exists in the markup. Body classes
    // aren't currently emitted (DB legacy schema doesn't carry body_class),
    // so we anchor to a data attribute rendered by the tool template.
    const root = document.querySelector('[data-tag-grid]');
    if (!root) return;

    const STORAGE_KEY = 'aqz-tiktok-v1';
    const FAV_KEY     = 'aqz-tiktok-favorites-v1';
    const AI_ENDPOINT = (document.body.dataset.basePath || '') + '/api/tiktok-generate.php';

    /* ════════════════════════════════════════
       WORD BANKS PER VIBE (curated, family-friendly)
       ════════════════════════════════════════ */

    const WORDS = {
        aesthetic: {
            adj: ['moonlit','starlit','soft','dreamy','hazy','misty','velvet','silver','golden','pastel',
                  'foggy','quiet','twilight','silken','cloudy','blossom','linen','silk','pearl','dust',
                  'ivory','muted','glassy','feather','satin','serene'],
            noun: ['diary','journal','letter','wave','aura','mood','muse','garden','breeze','poem',
                   'vibe','daydream','reverie','tape','linen','glow','haze','memory','echo','bloom',
                   'film','melody','room','sky','rain','moon','horizon','tide']
        },
        cute: {
            adj: ['miss','lil','baby','sweet','sugar','honey','cherry','peachy','strawberry','bubbly',
                  'fluffy','soft','cuddly','dainty','dolly','angel','bunny','kitten','plush','rosy',
                  'pinky','candy','glitter','pixie'],
            noun: ['angel','bunny','peach','cherry','muffin','cupcake','dolly','kitten','sparkle','pixie',
                   'puff','plum','cookie','daisy','rose','lily','butterfly','blossom','petal','heart',
                   'baby','star','sweet','honeybee','marshmallow','sprout']
        },
        vibey: {
            adj: ['ocean','coastal','salty','sandy','sunset','sunrise','golden','soft','breezy','desert',
                  'mountain','riverside','indie','retro','vintage','neon','twilight','quiet','slow','tropical'],
            noun: ['daze','wave','tide','horizon','sands','shore','breeze','tape','reel','journey',
                   'bloom','glow','drift','road','journal','film','vista','escape','poet','frame',
                   'reverie','session']
        },
        edgy: {
            adj: ['void','ghost','noir','toxic','dead','dark','smoke','glitch','crypt','dusk',
                  'shadow','rust','nyx','oblivion','severed','venom','frost','ash','crow','blackout'],
            noun: ['child','soul','wraith','muse','demon','vamp','crow','silhouette','wound','requiem',
                   'specter','ghost','rune','tomb','threnody','shade','flame','riot','reaper','venom']
        },
        funny: {
            adj: ['crispy','soggy','sneaky','sleepy','grumpy','cheesy','spicy','toasted','disco','bouncy',
                  'jolly','silly','wobbly','goofy','sassy','salty','rubber','mighty','dizzy','epic'],
            noun: ['toast','potato','banana','llama','pickle','noodle','sausage','goose','panda','sloth',
                   'walrus','muffin','dumpling','nugget','marshmallow','meatball','waffle','penguin','otter','corgi',
                   'capybara','quokka','duck','sandwich','crouton','meme']
        },
        foodie: {
            adj: ['matcha','chai','vanilla','caramel','cocoa','spicy','crispy','toasted','sweet','smoky',
                  'tangy','buttery','creamy','salted','warm','rosemary','cinnamon','honey','citrus','golden'],
            noun: ['kitchen','bites','recipes','plate','table','spoon','wrld','diary','bowl','platter',
                   'taste','feast','market','forager','bakehouse','pantry','recipe','gram','crumbs','kitchen',
                   'eats','cravings','reels','dish']
        },
        fitness: {
            adj: ['iron','strong','lean','swift','rapid','daily','peak','solid','core','elite',
                  'agile','athletic','warrior','pulse','primal','endurance','steel','clean','gritty','fierce'],
            noun: ['gains','lift','strong','rep','grind','pulse','flex','runner','sprint','iron',
                   'beast','mode','fit','set','routine','warrior','arena','bodywork','strength','elite',
                   'trainer','core']
        },
        influencer: {
            adj: ['daily','everyday','plus','official','tv','live','prime','main','original','candid',
                  'authentic','real','sunday','weekly','nightly','today'],
            noun: ['daily','tv','journal','vlog','reel','channel','space','plus','main','feed',
                   'world','life','story','minute','minutes','show','press','signal','record','file']
        },
        gaming: {
            adj: ['stryker','viper','phantom','shadow','rogue','elite','apex','alpha','swift','crimson',
                  'cyber','neon','pixel','digital','quantum','overlord','glitch','obsidian','rogue','toxic',
                  'omega','sniper','prime'],
            noun: ['exe','bot','arena','arcade','axis','duel','frag','noob','quest','raid',
                   'grid','clutch','ace','prowl','glitch','warden','striker','hunter','reaver','league']
        },
        beauty: {
            adj: ['glam','glow','radiant','silk','rose','blush','plush','luxe','satin','dewy',
                  'velvet','pearl','crimson','rouge','bronze','golden','muse','noir','minted','peachy'],
            noun: ['aura','muse','beauty','blush','glow','lips','lash','skin','dust','radiance',
                   'kissed','flame','pout','prism','salon','pigment','tint','satin','beautique','tresses',
                   'drama','reign']
        },
        music: {
            adj: ['sonic','indie','retro','synth','lofi','vinyl','melodic','minor','major','soulful',
                  'electric','acoustic','tropical','ambient','funky','deep','loud','dreamy','garage','arcade'],
            noun: ['kid','tape','reel','beat','tune','tone','melody','riff','chord','session',
                   'studio','demo','tracks','jam','remix','reprise','crescendo','album','single','encore',
                   'wave','bpm','scale']
        },
    };

    const NUMBERS_GENERIC = ['07','08','09','11','13','17','19','21','22','23','27','77','88','99','111','222','333'];
    const NUMBERS_SHORT   = ['1','2','3','5','7','8','9','11','22','77','99'];
    const PREFIXES        = ['its','the','official','call.me','simply','miss','mr','itz','ur','its.just'];
    const SUFFIXES        = ['xo','xx','official','daily','tv','wrld','plus','live','hq','vibes','core','co'];

    const VIBES = ['aesthetic','cute','vibey','edgy','funny','foodie','fitness','influencer','gaming','beauty','music'];

    /* ════════════════════════════════════════
       HELPERS
       ════════════════════════════════════════ */

    const pick = arr => arr[Math.floor(Math.random() * arr.length)];
    const cleanName = s => (s || '').replace(/[^a-z0-9]/gi, '').slice(0, 16);
    const lc = s => s.toLowerCase();

    // Apply user formatting + TikTok validation. Returns null if invalid.
    const format = (raw, opts) => {
        let s = raw;

        // Lowercase by default (TikTok handles are case-insensitive)
        if (opts.lowercase !== false) s = s.toLowerCase();

        // Strip anything not allowed (allowed: a-z 0-9 . _, plus uppercase if not lc)
        s = s.replace(/[^a-zA-Z0-9._]/g, '');

        // If the user disabled dots, strip them
        if (!opts.useDots) s = s.replace(/\./g, '');
        // If the user disabled underscores, strip them
        if (!opts.useUnderscores) s = s.replace(/_/g, '');

        // Collapse repeats — TikTok forbids consecutive dots and is uneasy
        // about "....." or "_____" runs in general.
        s = s.replace(/\.{2,}/g, '.').replace(/_{2,}/g, '_');

        // No leading/trailing dot or underscore
        s = s.replace(/^[._]+|[._]+$/g, '');

        // Length 4–24
        if (s.length < 4 || s.length > 24) return null;
        return s;
    };

    // Connector for a vibe given user toggles. Falls back gracefully.
    const conn = (vibe, opts) => {
        const dotVibes = ['aesthetic','cute','vibey','foodie','beauty','music','influencer'];
        const underVibes = ['edgy','gaming','fitness'];
        if (opts.useDots && dotVibes.includes(vibe))       return '.';
        if (opts.useUnderscores && underVibes.includes(vibe)) return '_';
        if (opts.useDots)        return '.';
        if (opts.useUnderscores) return '_';
        return '';
    };

    /* ════════════════════════════════════════
       PER-VIBE GENERATORS
       Each returns ONE candidate username (raw,
       pre-validation). format() applies rules.
       ════════════════════════════════════════ */

    const r = Math.random;

    const genAesthetic = ({ length, includeNumbers, name }, opts) => {
        const adj  = pick(WORDS.aesthetic.adj);
        const noun = pick(WORDS.aesthetic.noun);
        const c    = conn('aesthetic', opts);
        if (length === 'short') return r() < 0.5 ? noun : adj;
        let s = adj + c + noun;
        if (length === 'long' && r() < 0.55) s += c + pick(['diaries','tape','core','muse','wrld']);
        if (includeNumbers && r() < 0.35)    s += c + pick(NUMBERS_GENERIC);
        if (name && r() < 0.30) s = name + c + (r() < 0.5 ? adj : noun);
        return s;
    };

    const genCute = ({ length, includeNumbers, name }, opts) => {
        const adj  = pick(WORDS.cute.adj);
        const noun = pick(WORDS.cute.noun);
        const c    = conn('cute', opts);
        if (length === 'short') return noun + (r() < 0.4 ? 'xo' : '');
        let s = adj + c + noun;
        if (r() < 0.4)                       s += 'xo';
        if (length === 'long' && r() < 0.4)  s += c + pick(['vibes','dreams','daily']);
        if (includeNumbers && r() < 0.3)     s += pick(NUMBERS_SHORT);
        if (name && r() < 0.30) s = 'miss' + c + name;
        return s;
    };

    const genVibey = ({ length, includeNumbers, name }, opts) => {
        const adj  = pick(WORDS.vibey.adj);
        const noun = pick(WORDS.vibey.noun);
        const c    = conn('vibey', opts);
        if (length === 'short') return noun;
        let s = adj + c + noun;
        if (length === 'long' && r() < 0.5) s += c + pick(['daily','wrld','co','vibes']);
        if (includeNumbers && r() < 0.3)    s += pick(NUMBERS_GENERIC);
        if (name && r() < 0.3) s = name + c + adj;
        return s;
    };

    const genEdgy = ({ length, includeNumbers, name }, opts) => {
        const adj  = pick(WORDS.edgy.adj);
        const noun = pick(WORDS.edgy.noun);
        const c    = conn('edgy', opts);
        if (length === 'short') return noun + (opts.useUnderscores ? '_' : '');
        let s = adj + c + noun;
        if (length === 'long' && r() < 0.4) s = 'x' + c + s + c + 'x';
        if (includeNumbers && r() < 0.4)    s += pick(NUMBERS_GENERIC);
        if (name && r() < 0.25) s = name + c + adj;
        // edgy bias: trailing underscore
        if (opts.useUnderscores && r() < 0.35) s += '_';
        return s;
    };

    const genFunny = ({ length, includeNumbers, name }, opts) => {
        const adj  = pick(WORDS.funny.adj);
        const noun = pick(WORDS.funny.noun);
        const c    = conn('funny', opts);
        if (length === 'short') return noun;
        let s = (r() < 0.5 ? 'the' + c : '') + adj + c + noun;
        if (length === 'long' && r() < 0.5) s += c + pick(['tv','show','daily']);
        if (includeNumbers && r() < 0.4)    s += pick(NUMBERS_GENERIC);
        if (name && r() < 0.3) s = 'the' + c + name + c + noun;
        return s;
    };

    const genFoodie = ({ length, includeNumbers, name }, opts) => {
        const adj  = pick(WORDS.foodie.adj);
        const noun = pick(WORDS.foodie.noun);
        const c    = conn('foodie', opts);
        if (length === 'short') return adj;
        let s = adj + c + noun;
        if (length === 'long' && r() < 0.5) s += c + pick(['daily','wrld','recipes']);
        if (includeNumbers && r() < 0.3)    s += pick(NUMBERS_GENERIC);
        if (name && r() < 0.4) s = name + c + pick(['eats','kitchen','recipes','table']);
        return s;
    };

    const genFitness = ({ length, includeNumbers, name }, opts) => {
        const adj  = pick(WORDS.fitness.adj);
        const noun = pick(WORDS.fitness.noun);
        const c    = conn('fitness', opts);
        if (length === 'short') return adj + (opts.useUnderscores ? '_fit' : 'fit');
        let s = adj + c + noun;
        if (length === 'long' && r() < 0.5) s += c + 'fit';
        if (includeNumbers && r() < 0.4)    s += pick(NUMBERS_GENERIC);
        if (name && r() < 0.4) s = pick(['fitwith','train','coach']) + c + name;
        return s;
    };

    const genInfluencer = ({ length, includeNumbers, name }, opts) => {
        const noun = pick(WORDS.influencer.noun);
        const adj  = pick(WORDS.influencer.adj);
        const c    = conn('influencer', opts);
        const base = name || pick(['leo','kai','luna','iris','aria','nova','rio','milo','mia','noah','zara']);
        if (length === 'short') return base + c + 'tv';
        let s = base + c + (r() < 0.5 ? noun : adj);
        if (length === 'long' && r() < 0.5) s = adj + c + base + c + noun;
        if (includeNumbers && r() < 0.3)    s += pick(NUMBERS_GENERIC);
        return s;
    };

    const genGaming = ({ length, includeNumbers, name }, opts) => {
        const adj  = pick(WORDS.gaming.adj);
        const noun = pick(WORDS.gaming.noun);
        const c    = conn('gaming', opts);
        if (length === 'short') return adj;
        let s = adj + c + noun;
        if (length === 'long' && r() < 0.4) s = adj + c + noun + c + 'gg';
        if (includeNumbers && r() < 0.5)    s += pick(NUMBERS_GENERIC);
        if (name && r() < 0.3) s = name + c + adj;
        return s;
    };

    const genBeauty = ({ length, includeNumbers, name }, opts) => {
        const adj  = pick(WORDS.beauty.adj);
        const noun = pick(WORDS.beauty.noun);
        const c    = conn('beauty', opts);
        if (length === 'short') return adj + 'glam';
        let s = adj + c + noun;
        if (length === 'long' && r() < 0.5) s += c + pick(['daily','muse','co']);
        if (includeNumbers && r() < 0.3)    s += pick(NUMBERS_GENERIC);
        if (name && r() < 0.4) s = pick(['glamby','lipsby','beautyby','lookby']) + c + name;
        return s;
    };

    const genMusic = ({ length, includeNumbers, name }, opts) => {
        const adj  = pick(WORDS.music.adj);
        const noun = pick(WORDS.music.noun);
        const c    = conn('music', opts);
        if (length === 'short') return adj + 'kid';
        let s = adj + c + noun;
        if (length === 'long' && r() < 0.5) s += c + pick(['07','99','tape','demo']);
        if (includeNumbers && r() < 0.5)    s += c + pick(NUMBERS_GENERIC);
        if (name && r() < 0.35) s = name + c + adj;
        return s;
    };

    const GENS = {
        aesthetic:  genAesthetic,
        cute:       genCute,
        vibey:      genVibey,
        edgy:       genEdgy,
        funny:      genFunny,
        foodie:     genFoodie,
        fitness:    genFitness,
        influencer: genInfluencer,
        gaming:     genGaming,
        beauty:     genBeauty,
        music:      genMusic,
    };

    /* ════════════════════════════════════════
       BATCH GENERATE — unique, validated
       ════════════════════════════════════════ */

    const generate = (vibe, count, options) => {
        const out = new Set();
        const vibes = vibe === 'random' ? VIBES : [vibe];
        let attempts = 0;
        const max = count * 25;
        while (out.size < count && attempts < max) {
            const v = pick(vibes);
            const raw = GENS[v](options, options);
            const handle = format(raw, options);
            if (handle) out.add(handle);
            attempts++;
        }
        return Array.from(out);
    };

    /* ════════════════════════════════════════
       DOM REFS
       ════════════════════════════════════════ */

    const $  = sel => document.querySelector(sel);
    const $$ = sel => document.querySelectorAll(sel);

    let currentVibe   = 'aesthetic';
    let currentTags   = [];

    const vibeCards   = $$('.vibe-card');
    const lengthSel   = $('#tt-length');
    const qtySel      = $('#tt-quantity');
    const nameInput   = $('#tt-name');
    const dotsToggle  = $('input[name="useDots"]');
    const usToggle    = $('input[name="useUnderscores"]');
    const numToggle   = $('input[name="includeNumbers"]');
    const lcToggle    = $('input[name="lowercase"]');
    const elResults   = $('[data-results]');
    const elGrid      = $('[data-tag-grid]');
    const elVibeLbl   = $('[data-vibe-label]');
    const elCountLbl  = $('[data-count-label]');
    const elFavCard   = $('[data-fav-card]');
    const elFavGrid   = $('[data-fav-grid]');

    /* ════════════════════════════════════════
       PERSISTENCE
       ════════════════════════════════════════ */

    const saveSettings = () => {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({
                vibe: currentVibe,
                length: lengthSel.value,
                quantity: qtySel.value,
                name: nameInput.value,
                useDots: dotsToggle.checked,
                useUnderscores: usToggle.checked,
                includeNumbers: numToggle.checked,
                lowercase: lcToggle.checked,
            }));
        } catch (_) {}
    };

    const loadSettings = () => {
        try {
            const data = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
            if (data.vibe && (GENS[data.vibe] || data.vibe === 'random')) currentVibe = data.vibe;
            if (data.length)   lengthSel.value = data.length;
            if (data.quantity) qtySel.value = data.quantity;
            if (typeof data.name === 'string') nameInput.value = data.name;
            if (typeof data.useDots === 'boolean')        dotsToggle.checked = data.useDots;
            if (typeof data.useUnderscores === 'boolean') usToggle.checked = data.useUnderscores;
            if (typeof data.includeNumbers === 'boolean') numToggle.checked = data.includeNumbers;
            if (typeof data.lowercase === 'boolean')      lcToggle.checked = data.lowercase;
        } catch (_) {}
        vibeCards.forEach(card => {
            const isActive = card.dataset.vibe === currentVibe;
            card.classList.toggle('active', isActive);
            card.setAttribute('aria-checked', isActive ? 'true' : 'false');
        });
    };

    /* ════════════════════════════════════════
       FAVORITES
       ════════════════════════════════════════ */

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
        document.querySelectorAll(`[data-tag="${cssEscape(tag)}"]`).forEach(card => {
            card.classList.toggle('fav', favs.includes(tag));
        });
    };
    const cssEscape = s => (window.CSS && CSS.escape) ? CSS.escape(s) : s.replace(/(["\\])/g, '\\$1');

    /* ════════════════════════════════════════
       RENDER
       ════════════════════════════════════════ */

    const escapeHtml = s => s.replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    const tagCard = (tag) => {
        const fav = isFav(tag);
        const safe = escapeHtml(tag);
        const div = document.createElement('div');
        div.className = 'tt-card' + (fav ? ' fav' : '');
        div.dataset.tag = tag;
        div.innerHTML = `
            <button type="button" class="tt-text" data-action="copy" title="Click to copy">
                <span class="tt-at">@</span>${safe}
            </button>
            <div class="tt-card-actions">
                <a href="https://www.tiktok.com/@${encodeURIComponent(tag)}" target="_blank" rel="noopener" class="tt-check" title="Open on TikTok to check availability" aria-label="Check ${safe} on TikTok">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><path d="M7 17L17 7M9 7h8v8"/></svg>
                </a>
                <button type="button" class="tt-fav" data-action="toggle-fav" aria-label="${fav ? 'Remove from favorites' : 'Add to favorites'}" title="${fav ? 'Remove from favorites' : 'Save to favorites'}">
                    <svg viewBox="0 0 24 24" fill="${fav ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                </button>
            </div>
        `;
        return div;
    };

    const cap = s => s ? s[0].toUpperCase() + s.slice(1) : '';

    const renderResults = (tags) => {
        elGrid.innerHTML = '';
        tags.forEach((t, i) => {
            const card = tagCard(t);
            card.style.animationDelay = (i * 0.04) + 's';
            elGrid.appendChild(card);
        });
        elVibeLbl.textContent = currentVibe === 'random' ? 'Random mix' : cap(currentVibe);
        elCountLbl.textContent = tags.length;
        elResults.hidden = false;
    };

    const renderFavorites = () => {
        const favs = getFavs();
        if (!favs.length) { elFavCard.hidden = true; return; }
        elFavCard.hidden = false;
        elFavGrid.innerHTML = '';
        favs.forEach(t => elFavGrid.appendChild(tagCard(t)));
    };

    /* ════════════════════════════════════════
       COPY + TOAST
       ════════════════════════════════════════ */

    const toastEl = $('[data-copy-toast]');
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
       EVENT WIRING
       ════════════════════════════════════════ */

    vibeCards.forEach(card => {
        card.addEventListener('click', () => {
            vibeCards.forEach(c => { c.classList.remove('active'); c.setAttribute('aria-checked', 'false'); });
            card.classList.add('active');
            card.setAttribute('aria-checked', 'true');
            currentVibe = card.dataset.vibe;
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

    const tryAIGenerate = async (vibe, count, opts) => {
        try {
            const params = new URLSearchParams({
                vibe,
                length:         opts.length,
                count:          String(count),
                name:           opts.name || '',
                useDots:        opts.useDots ? '1' : '',
                useUnderscores: opts.useUnderscores ? '1' : '',
                includeNumbers: opts.includeNumbers ? '1' : '',
                lowercase:      opts.lowercase ? '1' : '',
            });
            const res = await fetch(AI_ENDPOINT, {
                method:  'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body:    params.toString(),
            });
            if (res.status === 501) return { ok: false, configured: false };
            const data = await res.json();
            if (!res.ok || !data.ok || !Array.isArray(data.handles)) {
                return { ok: false, configured: true, error: data.error || `HTTP ${res.status}` };
            }
            return { ok: true, configured: true, handles: data.handles, model: data.model };
        } catch (err) {
            return { ok: false, configured: true, error: err.message || 'Network error' };
        }
    };

    let aiHintShown = false;

    const doGenerate = async () => {
        const opts = {
            length: lengthSel.value,
            quantity: parseInt(qtySel.value, 10),
            useDots: dotsToggle.checked,
            useUnderscores: usToggle.checked,
            includeNumbers: numToggle.checked,
            lowercase: lcToggle.checked,
            name: cleanName(nameInput.value),
        };

        setGenBusy(true);
        try {
            const ai = await tryAIGenerate(currentVibe, opts.quantity, opts);
            if (ai.ok) {
                // AI returned more than asked? Trim. Less than asked? Top up with templates.
                let tags = ai.handles.slice(0, opts.quantity);
                if (tags.length < opts.quantity) {
                    const filler = generate(currentVibe, opts.quantity - tags.length, opts);
                    const seen = new Set(tags.map(t => t.toLowerCase()));
                    filler.forEach(t => { if (!seen.has(t.toLowerCase())) { seen.add(t.toLowerCase()); tags.push(t); } });
                }
                currentTags = tags;
                showToast('✨ Generated with AI · ' + (ai.model || 'gpt'));
            } else {
                currentTags = generate(currentVibe, opts.quantity, opts);
                if (!ai.configured && !aiHintShown) {
                    aiHintShown = true;
                    showToast('💡 Add an OpenAI key in Settings → AI for premium handles');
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

    // Click on grid → handle copy / favorite (skip the ↗ link)
    document.addEventListener('click', async (e) => {
        if (e.target.closest('.tt-check')) return;
        const action = e.target.closest('[data-action]')?.dataset.action;
        if (!action) return;
        const card = e.target.closest('.tt-card');
        const tag  = card?.dataset.tag;
        if (action === 'copy' && tag) {
            await copyToClipboard(tag);
            showToast('Copied @' + tag);
        }
        if (action === 'toggle-fav' && tag) {
            toggleFav(tag);
            showToast(isFav(tag) ? 'Saved ⭐' : 'Removed');
        }
    });

    document.querySelector('[data-action="copy-all"]')?.addEventListener('click', async () => {
        if (!currentTags.length) return;
        await copyToClipboard(currentTags.map(t => '@' + t).join('\n'));
        showToast(`Copied ${currentTags.length} handles`);
    });

    /* ════════════════════════════════════════
       CUSTOM CONFIRM MODAL
       Promise-based replacement for window.confirm().
       Uses the same data-modal-* selectors as the bio /
       water-fasting tools so styling is shared.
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

    document.querySelector('[data-action="clear-favorites"]')?.addEventListener('click', async () => {
        const ok = await showConfirm({
            title:       'Remove all favorites?',
            body:        "Your saved handles will be cleared. This can't be undone.",
            confirmText: 'Yes, clear',
            cancelText:  'Cancel',
        });
        if (!ok) return;
        setFavs([]);
        renderFavorites();
        showToast('Favorites cleared');
    });

    // Reset — clear the form and any generated handles. Confirm only if
    // the user actually has something to lose.
    document.querySelectorAll('[data-action="reset"]').forEach(btn =>
        btn.addEventListener('click', async () => {
            const hasContent = (nameInput?.value || '') !== '' || currentTags.length > 0;
            if (hasContent) {
                const ok = await showConfirm({
                    title:       'Reset the form?',
                    body:        'Your typed name and generated handles will be cleared. Saved favorites will be kept.',
                    confirmText: 'Yes, reset',
                    cancelText:  'Cancel',
                });
                if (!ok) return;
            }
            // Reset form to defaults
            if (nameInput) nameInput.value = '';
            if (lengthSel) lengthSel.value = 'medium';
            if (qtySel)    qtySel.value    = '12';
            if (dotsToggle) dotsToggle.checked = true;
            if (usToggle)   usToggle.checked   = false;
            if (numToggle)  numToggle.checked  = false;
            if (lcToggle)   lcToggle.checked   = true;
            // Reset vibe to aesthetic
            currentVibe = 'aesthetic';
            vibeCards.forEach(card => {
                const isActive = card.dataset.vibe === currentVibe;
                card.classList.toggle('active', isActive);
                card.setAttribute('aria-checked', isActive ? 'true' : 'false');
            });
            currentTags = [];
            elGrid.innerHTML = '';
            elResults.hidden = true;
            saveSettings();
            showToast('Reset');
        }));

    /* ════════════════════════════════════════
       SHARE
       ════════════════════════════════════════ */

    const buildShareText = () => {
        if (!currentTags.length) return '';
        return [
            `🎵 My TikTok username ideas (${currentVibe === 'random' ? 'mixed' : currentVibe}):`,
            ``,
            ...currentTags.map(t => `• @${t}`),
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
        if (!currentTags.length) { showToast('Generate some handles first'); return; }
        const text = buildShareText();
        if (navigator.share) {
            try { await navigator.share({ title: 'My TikTok Username Ideas', text }); return; }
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

    // Auto-save settings on change
    [lengthSel, qtySel, dotsToggle, usToggle, numToggle, lcToggle, nameInput].forEach(el =>
        el?.addEventListener('change', saveSettings));
    nameInput?.addEventListener('input', saveSettings);

    /* ════════════════════════════════════════
       BOOT
       ════════════════════════════════════════ */

    loadSettings();
    renderFavorites();
    doGenerate();
})();
