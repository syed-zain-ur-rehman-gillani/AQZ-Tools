/* ─────────────────────────────────────────────
   Instagram Bio Generator
   - 12 vibes, each with its own line templates
     and emoji palette
   - Multi-line bios composed of role+detail+quote+CTA
   - Live IG-profile preview, char counter (150-limit)
   - Click any line to regenerate just that line
   - Favorites + last settings saved to localStorage
   ───────────────────────────────────────────── */

(() => {
    // Mount when the bio grid container is on the page — independent of body
    // classes so the tool keeps working regardless of header/SEO changes.
    const root = document.querySelector('[data-bio-grid]');
    if (!root) return;

    const STORAGE_KEY = 'aqz-igbio-v1';
    const FAV_KEY     = 'aqz-igbio-favorites-v1';
    const IG_LIMIT    = 150;

    /* ════════════════════════════════════════
       HELPERS
       ════════════════════════════════════════ */

    const r = Math.random;
    const pick = arr => arr[Math.floor(r() * arr.length)];
    const cap  = s => s ? s[0].toUpperCase() + s.slice(1).toLowerCase() : '';
    const charLen = s => [...s].length; // count graphemes-ish

    /* ════════════════════════════════════════
       VIBE LIBRARIES
       Each vibe has 4 line buckets:
         identity, detail, quote, cta
       Templates use placeholders: {name} {city} {age}
       {interest} {emoji} {role} {noun}
       ════════════════════════════════════════ */

    const VIBES = {
        aesthetic: {
            label: 'Aesthetic',
            roles: ['soft creative','slow-living writer','quiet observer','visual storyteller','art-school dropout','dreamer'],
            interests: ['slow mornings','golden hour','journaling','old film cameras','linen & tea','quiet rituals','poetry'],
            identity: [
                '✨ {name} · {role} based in {city}',
                '🌙 {role} · {city} · forever {age}',
                '✨ {name} — {role}',
                '🌷 {role} writing about {interest1}',
                '✨ {role} · {city} → softness everywhere',
            ],
            detail: [
                '✦ {interest1} · {interest2} · the in-between',
                '🌿 quiet notes on {interest1} + {interest2}',
                '🤍 here for {interest1}, {interest2} and slow afternoons',
                '☁️ {city}-based · into {interest1}',
                '✦ here for {interest1}, {interest2} and quiet things',
            ],
            quote: [
                '"romanticise the ordinary."',
                '"be soft in a loud world."',
                '"the small things are everything."',
                '"slow days, soft heart."',
                '"chasing light + meaning."',
            ],
            cta: [
                '↓ latest essay in the link',
                '↓ moodboard + words below',
                '↓ tap for the diary',
                '✦ shop my prints ↓',
                '↓ join 2k+ on the newsletter',
            ],
        },

        cute: {
            label: 'Cute',
            roles: ['cottagecore girlie','strawberry-girl','soft girlie','main character'],
            interests: ['matcha','strawberry milk','plushies','pinterest boards','coquette','bubble tea','romcoms'],
            identity: [
                '🎀 {name} · {age} · {city}',
                '🍓 {name} ♡ a soft & sparkly {role}',
                '🩰 {role} · {city} · forever {age}',
                '🎀 hi, i\'m {name} ♡',
                '🍓 {role} living a pink life',
            ],
            detail: [
                '♡ {interest1} + {interest2} enjoyer',
                '🧁 obsessed with {interest1} & {interest2}',
                '🌸 {city} ♡ {interest1} ♡ slow afternoons',
                '🩰 it-girl in training · {interest1} all day',
                '✨ {interest1} + {interest2} + main-character moments',
            ],
            quote: [
                '"main character energy, always."',
                '"hot girl walks & soft skin."',
                '"delulu is the solulu ♡"',
                '"keep it pink, keep it kind."',
                '"little luxuries are everything."',
            ],
            cta: [
                '↓ pinterest moodboard in bio',
                '↓ shop my fave little things',
                '↓ outfit details + codes',
                '✨ dms always open ↓',
                '↓ tap for the cute stuff',
            ],
        },

        funny: {
            label: 'Funny',
            roles: ['professional overthinker','part-time menace','low-key icon','full-time chaos','reformed gym-bro','self-proclaimed genius'],
            interests: ['snacks','procrastination','3am thoughts','bad decisions','iced coffee','overthinking','unread emails'],
            identity: [
                '😎 {name} · {role} · {city}',
                '🤣 {role} disguised as a {age}-year-old',
                '💀 {name} · running on {interest1} & spite',
                '🌚 your friendly neighborhood {role}',
                '😎 {role} since birth · {city}',
            ],
            detail: [
                '⚠️ powered by {interest1}, vibes & poor decisions',
                '🥴 fluent in sarcasm, {interest1} & {interest2}',
                '👀 currently: {interest1} (badly)',
                '💀 personality type: {interest1} & {interest2}',
                '🍕 99% {interest1} · 1% functional adult',
            ],
            quote: [
                '"i\'m not lazy — i\'m on energy-saving mode."',
                '"plot twist: there was never a plan."',
                '"emotionally hungry, physically full."',
                '"i contain multitudes (mostly snacks)."',
                '"yes i have a personality. it\'s tired."',
            ],
            cta: [
                '↓ chaos quarterly newsletter',
                '↓ yes, i have a linktree',
                '↓ memes pinned',
                '↓ dms open for bad ideas',
                '↓ tap if you also overthink',
            ],
        },

        quotes: {
            label: 'Quotes',
            roles: ['reader','seeker','quiet writer','student of stoicism','recovering perfectionist'],
            interests: ['rumi','marcus aurelius','self-mastery','poetry','journaling','contemplation'],
            identity: [
                '📜 {name} · {role} · {city}',
                '✨ {role} writing about {interest1}',
                '🌙 {age}, {role}, slowly figuring it out',
                '🕊️ {name} — words, books, becoming',
                '📖 {role} on a quieter path',
            ],
            detail: [
                '✦ currently reading {interest1} & {interest2}',
                '📖 a slow obsession with {interest1}',
                '✨ daily reflections on {interest1} + {interest2}',
                '💭 collecting wisdom from {interest1}',
                '🌿 writing essays about {interest1}',
            ],
            quote: [
                '"be soft. do not let the world make you hard." — vonnegut',
                '"the wound is where the light enters you." — rumi',
                '"start where you are. use what you have."',
                '"slowly, then all at once."',
                '"you are the universe experiencing itself."',
                '"what you seek is seeking you." — rumi',
            ],
            cta: [
                '↓ free weekly reflections',
                '↓ longer essays in the link',
                '↓ tap for the reading list',
                '↓ join 5k+ on the newsletter',
            ],
        },

        business: {
            label: 'Business',
            roles: ['founder','co-founder','brand strategist','growth consultant','design lead','agency owner'],
            interests: ['brand strategy','growth','positioning','design systems','content','user research'],
            identity: [
                '💼 {name} · {role} · {city}',
                '✨ {role} · helping ambitious teams scale',
                '🌐 {role} · {interest1} & {interest2} for brands',
                '📈 {name} | {role} · 8+ yrs in {interest1}',
                '🤝 {role} based in {city}',
            ],
            detail: [
                '📍 {city} · clients in 12+ countries',
                '✦ {interest1} · {interest2} · clear outcomes',
                '🚀 trusted by 50+ founders',
                '✨ specialising in {interest1} for SaaS & DTC',
                '📈 6-figure brand systems · proven framework',
            ],
            quote: [
                '"strategy without execution is hallucination."',
                '"build the boring brilliantly."',
                '"compound the right things, daily."',
                '"clarity beats clever."',
            ],
            cta: [
                '↓ book a free 30-min call',
                '↓ case studies + portfolio',
                '↓ inquiries in DMs',
                '↓ start a project below',
            ],
        },

        influencer: {
            label: 'Influencer',
            roles: ['content creator','lifestyle creator','digital storyteller','full-time creator'],
            interests: ['fashion','wellness','travel','beauty','lifestyle','home'],
            identity: [
                '✨ {name} · {role} · {city}',
                '📸 {role} sharing {interest1} + {interest2}',
                '🌟 {role} · {age} · {city}-based',
                '💌 {name} | weekly {interest1} + reels',
                '✨ {role} · {interest1} obsessed',
            ],
            detail: [
                '✦ {interest1} · {interest2} · honest reviews',
                '📍 {city} · documenting daily {interest1}',
                '💌 worked with 80+ brands',
                '✨ weekly reels · monthly favorites',
                '📸 sharing {interest1} that actually delivers',
            ],
            quote: [
                '"keep it honest, keep it kind."',
                '"made with main-character energy."',
                '"behind every reel is a real life."',
                '"choose joy. choose softness."',
            ],
            cta: [
                '↓ shop my faves + codes',
                '↓ collabs in the DMs',
                '↓ press kit + media kit',
                '↓ new reel pinned',
            ],
        },

        fitness: {
            label: 'Fitness',
            roles: ['certified coach','strength coach','online trainer','nutrition coach','PN1 coach'],
            interests: ['hypertrophy','strength','nutrition','recovery','mobility','fat loss'],
            identity: [
                '💪 {name} · {role} · {city}',
                '🏋️ {role} · 8+ years in {interest1}',
                '⚡ {role} · {age} · helping you {interest1}',
                '🔥 online {role} | {interest1} & {interest2}',
                '💪 {name} · {role} for everyday athletes',
            ],
            detail: [
                '✦ {interest1} · {interest2} · sustainable fat loss',
                '📍 {city} & online · 1:1 + group coaching',
                '🥑 200+ clients transformed',
                '⚡ no quick fixes — real protocols, real results',
                '💪 evidence-based · macro-friendly · life-friendly',
            ],
            quote: [
                '"discipline beats motivation, every time."',
                '"progress over perfection."',
                '"consistency is the only secret."',
                '"trust the process — show up tomorrow."',
            ],
            cta: [
                '↓ apply for 1:1 coaching',
                '↓ FREE 12-week strength plan',
                '↓ macros calculator + meal guide',
                '↓ book a free assessment',
            ],
        },

        foodie: {
            label: 'Foodie',
            roles: ['home cook','recipe developer','food writer','self-taught chef','baker'],
            interests: ['italian','sourdough','street food','plant-based','ramen','korean','baking'],
            identity: [
                '🍝 {name} · {role} · {city}',
                '☕ {role} · weekly {interest1} + {interest2} recipes',
                '🥐 {role} sharing the recipes from my kitchen',
                '🍓 {name} · {role} · {city}-based',
                '🍕 {role} · {interest1} obsessed',
            ],
            detail: [
                '✦ {interest1} · {interest2} · simple weeknight cooking',
                '📍 {city} kitchen · honest recipes only',
                '🍣 weekly recipe · monthly cookbook drop',
                '✨ tested in my home, written for yours',
                '🥐 no fluff, no 10-page intro — just recipes',
            ],
            quote: [
                '"first we eat, then we do everything else." — fisher',
                '"good food is the foundation of happiness."',
                '"made with patience, eaten with joy."',
                '"the best meals are simple."',
            ],
            cta: [
                '↓ this week\'s recipe',
                '↓ free meal-prep template (PDF)',
                '↓ my saved-spots map below',
                '↓ cookbook + meal-prep guide',
            ],
        },

        travel: {
            label: 'Travel',
            roles: ['slow traveler','solo traveler','digital nomad','travel writer','expat'],
            interests: ['slow travel','off-grid','islands','mountains','japan','europe','south america'],
            identity: [
                '✈️ {name} · {role} · 47 countries & counting',
                '🌍 {role} · into {interest1} & {interest2}',
                '📍 currently: {city} → next: ?',
                '🗺️ {role} · {age} · home base {city}',
                '🏔️ {name} · full-time {role}',
            ],
            detail: [
                '✦ {interest1} · {interest2} · honest itineraries',
                '📍 4 continents · still no favourite',
                '🌅 budget tips · solo travel · hidden gems',
                '✈️ trips planned, not just photographed',
                '🗺️ no influencer fluff, just real notes',
            ],
            quote: [
                '"not all who wander are lost."',
                '"collect moments, not stamps."',
                '"the world is a book — keep reading."',
                '"take the trip. it never gets cheaper."',
            ],
            cta: [
                '↓ free 7-day itinerary template',
                '↓ trip plans + budget templates',
                '↓ honest country guides',
                '↓ join 10k on the newsletter',
            ],
        },

        beauty: {
            label: 'Beauty',
            roles: ['makeup artist','MUA','skincare educator','beauty editor','clean-beauty obsessed'],
            interests: ['glass skin','clean beauty','minimal makeup','red lips','glowy skin','skincare science'],
            identity: [
                '💄 {name} · {role} · {city}',
                '🌹 {role} · {interest1} + {interest2}',
                '✨ {role} · honest beauty reviews',
                '💋 {name} | {role} · book me ↓',
                '💄 {role} sharing what actually works',
            ],
            detail: [
                '✦ {interest1} · {interest2} · routines that work',
                '📍 {city} · bookings open · 7-day waitlist',
                '✨ no PR fluff — only what I\'d use myself',
                '🌹 weekly tutorials · monthly empties',
                '💎 trained in {city} · taking new clients',
            ],
            quote: [
                '"beauty begins the moment you decide to be yourself." — chanel',
                '"makeup is confidence with a brush."',
                '"glow up is daily, not seasonal."',
                '"keep it clean, keep it glowy."',
            ],
            cta: [
                '↓ book a session in {city}',
                '↓ shop my codes + faves',
                '↓ FREE skincare routine template',
                '↓ latest tutorial pinned',
            ],
        },

        music: {
            label: 'Music',
            roles: ['singer-songwriter','indie artist','producer','dj','musician'],
            interests: ['indie pop','lo-fi','r&b','synthwave','dream pop','hip-hop','jazz'],
            identity: [
                '🎶 {name} · {role} · {city}',
                '🎤 {role} · {interest1} & {interest2}',
                '🎧 {role} · debut EP out now',
                '🪩 {name} · {role} · {age}',
                '🎵 {role} · sounds like {interest1} meets {interest2}',
            ],
            detail: [
                '✦ {interest1} · {interest2} · honest songwriting',
                '📍 {city} · touring select cities',
                '🎤 new single — out everywhere now',
                '🎶 self-produced · written from real life',
                '🎸 inspired by {interest1} & late-night {interest2}',
            ],
            quote: [
                '"without music, life would be a mistake." — nietzsche',
                '"made with love and late nights."',
                '"songs about everything I couldn\'t say."',
                '"music is just feelings, slowed down."',
            ],
            cta: [
                '↓ stream the new single',
                '↓ tour dates + tickets',
                '↓ spotify · apple · bandcamp',
                '↓ booking in DMs',
            ],
        },

        gamer: {
            label: 'Gamer',
            roles: ['variety streamer','full-time streamer','content creator','speedrunner','esports player'],
            interests: ['valorant','league','apex','minecraft','genshin','rocket league','souls-likes'],
            identity: [
                '🎮 {name} · {role} · {age}',
                '👾 {role} · {interest1} main · live on twitch',
                '🕹️ {role} · {city} · partnered',
                '🔥 {name} · {role} · daily streams',
                '🎯 {role} · {interest1} & {interest2} · diamond rank',
            ],
            detail: [
                '✦ {interest1} · {interest2} · variety nights',
                '📍 live MWF 7pm EST · weekend tournaments',
                '🎯 immortal in {interest1} · climbing in {interest2}',
                '👾 5,000+ hours streamed · 12k+ family',
                '🔥 build · grind · vibe · repeat',
            ],
            quote: [
                '"GG always."',
                '"community over everything."',
                '"one more game."',
                '"git gud — together."',
            ],
            cta: [
                '↓ watch live on twitch',
                '↓ discord + schedule',
                '↓ youtube highlights',
                '↓ sub for emotes ↓',
            ],
        },
    };

    /* ════════════════════════════════════════
       PLACEHOLDER FILL — uses a locked persona per bio so identity / detail /
       quote / cta lines all share the same role + interests instead of each
       line picking randomly (which produced incoherent multi-line bios).
       ════════════════════════════════════════ */

    /** Split user-typed interests like "coffee, photography" into clean tokens. */
    const splitInterests = (raw) => String(raw || '')
        .split(/[,;|/]/)
        .map(s => s.trim())
        .filter(Boolean);

    /**
     * Build a "persona" once per bio: a stable role and two DISTINCT interests
     * that all lines share. If the user typed 2+ interests we use those; if
     * they typed 1, we pair it with a complementary one from the vibe pool
     * (never duplicating the same word — was producing "digital media · digital
     * media" before).
     */
    const buildPersona = (vibe, ctx) => {
        const v = VIBES[vibe];
        const userInterests = splitInterests(ctx.interest);

        // Pull two distinct picks from the vibe pool (used as fallbacks)
        const pool = [...v.interests];
        const poolA = pool.splice(Math.floor(r() * pool.length), 1)[0] || '';
        const poolB = pool.splice(Math.floor(r() * pool.length), 1)[0] || poolA;

        let interest1 = userInterests[0] || poolA;
        let interest2 = userInterests[1] || poolB;

        // Belt-and-braces: if both ended up the same word, force interest2 to
        // a different one from the pool so templates with `· {interest1} ·
        // {interest2} ·` don't repeat themselves.
        if (interest1 && interest1 === interest2) {
            const alt = v.interests.filter(x => x !== interest1);
            interest2 = alt.length ? pick(alt) : '';
        }

        return {
            // Offline fallbacks — only used when the user leaves a field blank.
            // A diverse, globally-inclusive pool keeps bios varied (less repetition)
            // and relevant to a worldwide audience. Kept lowercase/aesthetic to
            // match the Instagram vibe. (AI mode generates names contextually.)
            name:  ctx.name || pick([
                'luna','iris','aria','nova','mia','zara','ivy','cleo','wren','sage','juno','rue','vera','ada',
                'milo','leo','kai','ezra','theo','remy','jules','zayn','adam','ari',
                'aisha','layla','yara','amina','noor','hana','sara','zoya','maya',
                'omar','ali','bilal','ayaan','aarav','veer','mei','jin',
            ]),
            city:  ctx.city || pick([
                'NYC','LA','London','Paris','Tokyo','Toronto','Sydney','Lisbon','Berlin','Mumbai',
                'Dubai','Karachi','Lahore','Istanbul','Riyadh','Jakarta','Singapore','Cairo',
                'Seoul','Amsterdam','Barcelona','Melbourne','Kuala Lumpur',
            ]),
            age:   ctx.age  || (18 + Math.floor(r() * 14)),
            role:  pick(v.roles),
            interest1,
            interest2,
        };
    };

    const fill = (template, persona) => template
        .replace(/\{name\}/g,      persona.name)
        .replace(/\{city\}/g,      persona.city)
        .replace(/\{age\}/g,       persona.age)
        .replace(/\{role\}/g,      persona.role)
        .replace(/\{interest1\}/g, persona.interest1)
        .replace(/\{interest2\}/g, persona.interest2)
        // Back-compat: any leftover {interest} resolves to interest1
        .replace(/\{interest\}/g,  persona.interest1);

    const buildLine = (vibe, bucket, persona) =>
        fill(pick(VIBES[vibe][bucket]), persona);

    /* ════════════════════════════════════════
       BIO ASSEMBLY
       Bucket order by length:
         2 → identity, cta
         3 → identity, detail, cta
         4 → identity, detail, quote, cta
         5 → identity, detail, quote, detail, cta
       ════════════════════════════════════════ */

    const BUCKETS_BY_LEN = {
        2: ['identity','cta'],
        3: ['identity','detail','cta'],
        4: ['identity','detail','quote','cta'],
        5: ['identity','detail','quote','detail','cta'],
    };

    /**
     * Bucket-aware template picker. Prefers templates that:
     *   - INCLUDE {name} when the user supplied a name (so the bio actually
     *     mentions them — was being dropped ~50% of the time)
     *   - EXCLUDE {city} on the second use of a bucket if {city} already
     *     showed up in an earlier line (avoids "Dubai · Dubai" repetition)
     */
    const pickTemplate = (vibe, bucket, persona, opts = {}) => {
        const all = VIBES[vibe][bucket];
        const userGaveName = !!(persona && persona._userName);
        let pool = all;

        if (bucket === 'identity' && userGaveName) {
            const named = pool.filter(t => t.includes('{name}'));
            if (named.length) pool = named;
        }
        if (opts.cityUsedAlready) {
            const noCity = pool.filter(t => !t.includes('{city}'));
            if (noCity.length) pool = noCity;
        }
        return pick(pool);
    };

    const buildBio = (vibe, length, ctx) => {
        const buckets = BUCKETS_BY_LEN[length] || BUCKETS_BY_LEN[3];
        const persona = buildPersona(vibe, ctx);
        // Track whether user actually provided a name (for name-led identity preference)
        persona._userName = !!ctx.name;

        const seen = {};
        let cityUsedAlready = false;
        const lines = buckets.map(b => {
            let line, tpl, attempts = 0;
            do {
                tpl = pickTemplate(vibe, b, persona, { cityUsedAlready });
                line = fill(tpl, persona);
                attempts++;
            } while (seen[b] === line && attempts < 8);
            seen[b] = line;
            if (tpl && tpl.includes('{city}')) cityUsedAlready = true;
            return { bucket: b, text: line };
        });
        return { vibe, length, ctx: { ...ctx }, persona, lines };
    };

    const bioToText = (bio) => bio.lines.map(l => l.text).join('\n');

    const generate = (vibe, length, count, ctx) => {
        const out = [];
        const seen = new Set();
        let attempts = 0;
        while (out.length < count && attempts < count * 30) {
            const bio = buildBio(vibe, length, ctx);
            const text = bioToText(bio);
            if (!seen.has(text)) {
                seen.add(text);
                out.push(bio);
            }
            attempts++;
        }
        return out;
    };

    /* ════════════════════════════════════════
       DOM REFS + STATE
       ════════════════════════════════════════ */

    const $  = sel => document.querySelector(sel);
    const $$ = sel => document.querySelectorAll(sel);

    let currentVibe   = 'aesthetic';
    let currentLength = 3;
    let currentQty    = 3;
    let currentBios   = [];
    let bioIdSeed     = 0;

    const vibeCards     = $$('.vibe-card');
    const lengthPills   = $('[data-length-pills]');
    const qtyPills      = $('[data-quantity-pills]');

    // Customize-input refs (used by the Reset button)
    const elName     = $('#ig-name');
    const elAge      = $('#ig-age');
    const elCity     = $('#ig-city');
    const elInterest = $('#ig-interest');
    const nameInput     = $('#ig-name');
    const cityInput     = $('#ig-city');
    const ageInput      = $('#ig-age');
    const interestInput = $('#ig-interest');
    const elResults     = $('[data-results]');
    const elPreviewCard = $('[data-preview-card]');
    const elPreview     = $('[data-preview]');
    const elPreviewName = $('[data-preview-name]');
    const elPreviewHand = $('[data-preview-handle]');
    const elPreviewBio  = $('[data-preview-bio]');
    const elGrid        = $('[data-bio-grid]');
    const elVibeLbl     = $('[data-vibe-label]');
    const elCntLbl      = $('[data-count-label]');
    const elFavCard     = $('[data-fav-card]');
    const elFavGrid     = $('[data-fav-grid]');
    const toastEl       = $('[data-copy-toast]');

    /* ════════════════════════════════════════
       PERSISTENCE
       ════════════════════════════════════════ */

    const getCtx = () => ({
        name:     nameInput.value.trim(),
        city:     cityInput.value.trim(),
        age:      ageInput.value.trim(),
        interest: interestInput.value.trim().toLowerCase(),
    });

    const saveSettings = () => {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({
                vibe: currentVibe,
                length: currentLength,
                qty: currentQty,
                ...getCtx(),
            }));
        } catch (_) {}
    };

    const loadSettings = () => {
        try {
            const data = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
            if (data.vibe && VIBES[data.vibe]) currentVibe = data.vibe;
            if (data.length) currentLength = parseInt(data.length, 10) || 3;
            if (data.qty)    currentQty    = parseInt(data.qty, 10) || 3;
            if (typeof data.name === 'string')     nameInput.value = data.name;
            if (typeof data.city === 'string')     cityInput.value = data.city;
            if (typeof data.age === 'string')      ageInput.value = data.age;
            if (typeof data.interest === 'string') interestInput.value = data.interest;
        } catch (_) {}
        // Update active states
        vibeCards.forEach(c => {
            const a = c.dataset.vibe === currentVibe;
            c.classList.toggle('active', a);
            c.setAttribute('aria-checked', a ? 'true' : 'false');
        });
        lengthPills.querySelectorAll('.ig-length-pill').forEach(p =>
            p.classList.toggle('active', parseInt(p.dataset.length, 10) === currentLength));
        qtyPills.querySelectorAll('.ig-length-pill').forEach(p =>
            p.classList.toggle('active', parseInt(p.dataset.qty, 10) === currentQty));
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
    const isFav = (text) => getFavs().some(b => b.text === text);
    const toggleFav = (bio) => {
        const text = bioToText(bio);
        const favs = getFavs();
        const i = favs.findIndex(b => b.text === text);
        if (i === -1) favs.push({ text, vibe: bio.vibe });
        else favs.splice(i, 1);
        setFavs(favs);
        renderFavorites();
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

    const charBadge = (text) => {
        const len = charLen(text);
        const fits = len <= IG_LIMIT;
        const pct  = Math.min(100, Math.round((len / IG_LIMIT) * 100));
        return `
            <div class="ig-bio-counter">
                <span class="ec-stat"><strong>${len}</strong>/${IG_LIMIT} chars</span>
                <span class="ec-bar ${fits ? 'ok' : 'over'}">
                    <span class="ec-bar-fill" style="width:${pct}%"></span>
                </span>
                <span class="ec-fit">${fits ? 'Fits IG bio' : 'Over IG limit'}</span>
            </div>
        `;
    };

    const bioCard = (bio, opts = {}) => {
        const id = 'bio-' + (++bioIdSeed);
        const text = bioToText(bio);
        const fav = isFav(text);
        const isFavCard = !!opts.favView;

        const div = document.createElement('div');
        div.className = 'ig-bio-card' + (fav ? ' fav' : '');
        div.dataset.bioId = id;

        const linesHtml = bio.lines.map((l, i) => `
            <button type="button" class="ig-bio-line" data-line-index="${i}" title="Click to regenerate this line">
                <span class="ig-bio-line-text">${escapeHtml(l.text)}</span>
                <span class="ig-bio-line-refresh" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="23 4 23 10 17 10"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10"/></svg>
                </span>
            </button>
        `).join('');

        div.innerHTML = `
            <div class="ig-bio-card-head">
                <span class="ig-bio-card-vibe">${VIBES[bio.vibe].label}</span>
                <button type="button" class="ig-bio-fav" data-action="toggle-fav" aria-label="${fav ? 'Remove favorite' : 'Save favorite'}" title="${fav ? 'Remove from favorites' : 'Save to favorites'}">
                    <svg viewBox="0 0 24 24" fill="${fav ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                </button>
            </div>
            <div class="ig-bio-lines${isFavCard ? ' frozen' : ''}">${linesHtml}</div>
            ${charBadge(text)}
            <div class="ig-bio-card-actions">
                <button type="button" class="btn-secondary ig-bio-copy" data-action="copy-bio">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    Copy bio
                </button>
                ${isFavCard ? '' : `
                <button type="button" class="btn-secondary ig-bio-preview-btn" data-action="set-preview" title="Show in preview">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12" y2="18.01"/></svg>
                    Preview
                </button>
                <button type="button" class="btn-secondary ig-bio-shuffle" data-action="shuffle-bio" title="Regenerate this whole bio">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                    Shuffle
                </button>
                `}
            </div>
        `;
        return div;
    };

    const renderResults = () => {
        elGrid.innerHTML = '';
        currentBios.forEach((bio, i) => {
            const card = bioCard(bio);
            card.style.animationDelay = (i * 0.05) + 's';
            card.dataset.bioIndex = i;
            elGrid.appendChild(card);
        });
        elVibeLbl.textContent = VIBES[currentVibe].label;
        elCntLbl.textContent = currentBios.length;
        elResults.hidden = false;
        if (currentBios[0]) updatePreview(currentBios[0]);
    };

    const renderFavorites = () => {
        const favs = getFavs();
        if (!favs.length) { elFavCard.hidden = true; return; }
        elFavCard.hidden = false;
        elFavGrid.innerHTML = '';
        favs.forEach(stored => {
            // Reconstruct as a frozen bio (lines from text split)
            const lines = stored.text.split('\n').map((t, i) => ({ bucket: 'line' + i, text: t }));
            const bio = { vibe: stored.vibe || 'aesthetic', length: lines.length, ctx: {}, lines };
            elFavGrid.appendChild(bioCard(bio, { favView: true }));
        });
    };

    /* ════════════════════════════════════════
       PREVIEW
       ════════════════════════════════════════ */

    const updatePreview = (bio) => {
        const ctx = bio.ctx || {};
        const name = ctx.name || nameInput.value.trim() || 'Your name';
        const handle = (ctx.name || nameInput.value.trim() || 'yourhandle')
            .toLowerCase()
            .replace(/[^a-z0-9._]/g, '');
        elPreviewName.textContent = name;
        elPreviewHand.textContent = '@' + handle;
        elPreviewBio.textContent = bioToText(bio);
        elPreviewCard.hidden = false;
        elPreview.dataset.vibe = bio.vibe;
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

    lengthPills.querySelectorAll('.ig-length-pill').forEach(p => {
        p.addEventListener('click', () => {
            lengthPills.querySelectorAll('.ig-length-pill').forEach(x => x.classList.remove('active'));
            p.classList.add('active');
            currentLength = parseInt(p.dataset.length, 10);
            saveSettings();
        });
    });

    qtyPills.querySelectorAll('.ig-length-pill').forEach(p => {
        p.addEventListener('click', () => {
            qtyPills.querySelectorAll('.ig-length-pill').forEach(x => x.classList.remove('active'));
            p.classList.add('active');
            currentQty = parseInt(p.dataset.qty, 10);
            saveSettings();
        });
    });

    [nameInput, cityInput, ageInput, interestInput].forEach(el =>
        el?.addEventListener('input', saveSettings));

    /* ────────── AI MODE ──────────
       When an OpenAI key is configured server-side, the bio-generate endpoint
       returns LLM-quality, context-aware bios. The JS tries the API first;
       on 501 (no key) or 5xx/network errors it falls back to the offline
       template engine, so the tool always produces something. */

    const elGenBtn = document.querySelector('[data-action="generate"]');

    const setGenBusy = (busy) => {
        document.querySelectorAll('[data-action="generate"]').forEach(b => {
            b.disabled = !!busy;
            b.classList.toggle('is-busy', !!busy);
            // Preserve the original label once
            if (!b.dataset.origLabel) b.dataset.origLabel = b.innerHTML;
            b.innerHTML = busy
                ? '<span class="ig-genbtn-spinner" aria-hidden="true"></span> Generating with AI…'
                : b.dataset.origLabel;
        });
    };

    /** Convert API response shape (array of string-arrays) into legacy bio shape. */
    const aiBiosToLegacy = (vibe, length, ctx, aiBios) => {
        // Give each AI bio its OWN persona (was one shared across all bios) so
        // single-line regenerate pulls coherent, independent fallback lines.
        return aiBios.map(lines => ({
            vibe, length,
            ctx: { ...ctx },
            persona: buildPersona(vibe, ctx),
            ai: true,
            lines: lines.map((text, i) => ({
                bucket: ['identity','detail','quote','detail','cta'][i] || 'detail',
                text: String(text).trim(),
            })),
        }));
    };

    /** Try the AI endpoint. Resolves with bios on success, null on graceful fallback. */
    const tryAIGenerate = async (vibe, length, count, ctx) => {
        try {
            const params = new URLSearchParams({
                vibe,
                length:   String(length),
                count:    String(count),
                name:     ctx.name     || '',
                city:     ctx.city     || '',
                age:      ctx.age      || '',
                interest: ctx.interest || '',
            });
            const res = await fetch((document.body.dataset.basePath || '') + '/api/bio-generate.php', {
                method:  'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body:    params.toString(),
            });
            if (res.status === 501) return { ok: false, configured: false }; // no API key
            const data = await res.json();
            if (!res.ok || !data.ok || !Array.isArray(data.bios)) {
                return { ok: false, configured: true, error: data.error || `HTTP ${res.status}` };
            }
            return { ok: true, configured: true, bios: data.bios, model: data.model };
        } catch (err) {
            return { ok: false, configured: true, error: err.message || 'Network error' };
        }
    };

    let aiHintShown = false;
    const showAIToast = (msg) => showToast(msg);

    const doGenerate = async () => {
        const ctx = getCtx();
        setGenBusy(true);
        try {
            const ai = await tryAIGenerate(currentVibe, currentLength, currentQty, ctx);
            if (ai.ok) {
                currentBios = aiBiosToLegacy(currentVibe, currentLength, ctx, ai.bios);
                showAIToast('✨ Generated with AI · ' + (ai.model || 'gpt'));
            } else {
                // Fallback to offline template engine
                currentBios = generate(currentVibe, currentLength, currentQty, ctx);
                if (!ai.configured && !aiHintShown) {
                    aiHintShown = true;
                    showAIToast('💡 Add an OpenAI key in Settings → AI for premium bios');
                } else if (ai.error) {
                    showAIToast('⚠ AI unavailable — using offline templates');
                }
            }
            renderResults();
            saveSettings();
            setTimeout(() => elPreviewCard.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
        } finally {
            setGenBusy(false);
        }
    };

    document.querySelectorAll('[data-action="generate"]').forEach(b =>
        b.addEventListener('click', doGenerate));

    // Reset — clears the form to defaults and hides any generated results.
    // Form-only reset (favorites are kept; users clear those via the modal).
    document.querySelectorAll('[data-action="reset"]').forEach(btn =>
        btn.addEventListener('click', async () => {
            // Only confirm if there's something to lose (typed input or generated bios).
            const hasContent =
                (elName?.value || '') !== '' ||
                (elAge?.value  || '') !== '' ||
                (elCity?.value || '') !== '' ||
                (elInterest?.value || '') !== '' ||
                currentBios.length > 0;
            if (hasContent) {
                const ok = await showConfirm({
                    title:       'Reset the form?',
                    body:        'Inputs and generated bios will be cleared. Saved favorites are kept.',
                    confirmText: 'Yes, reset',
                    cancelText:  'Cancel',
                });
                if (!ok) return;
            }
            if (elName)     elName.value     = '';
            if (elAge)      elAge.value      = '';
            if (elCity)     elCity.value     = '';
            if (elInterest) elInterest.value = '';

            currentVibe   = 'aesthetic';
            currentLength = 3;
            currentQty    = 3;
            currentBios   = [];

            document.querySelectorAll('[data-vibe]').forEach(c =>
                c.classList.toggle('active', c.dataset.vibe === 'aesthetic'));
            lengthPills?.querySelectorAll('[data-length]').forEach(p =>
                p.classList.toggle('active', parseInt(p.dataset.length, 10) === 3));
            qtyPills?.querySelectorAll('[data-qty]').forEach(p =>
                p.classList.toggle('active', parseInt(p.dataset.qty, 10) === 3));

            elGrid.innerHTML = '';
            if (elResults)     elResults.hidden     = true;
            if (elPreviewCard) elPreviewCard.hidden = true;

            saveSettings();
        }));

    // Delegated clicks within the bio grid: line refresh, copy, shuffle, preview, fav, fav-grid copy
    document.addEventListener('click', async (e) => {
        const lineBtn = e.target.closest('.ig-bio-line');
        if (lineBtn) {
            const card = lineBtn.closest('.ig-bio-card');
            const lines = card.querySelector('.ig-bio-lines');
            if (lines.classList.contains('frozen')) return;
            const idx = parseInt(card.dataset.bioIndex, 10);
            const bio = currentBios[idx];
            if (!bio) return;
            const li  = parseInt(lineBtn.dataset.lineIndex, 10);
            const bucket = bio.lines[li].bucket;
            // Reuse this bio's locked persona so the new line stays consistent
            // with the others (was rebuilding from getCtx() which broke coherence).
            const persona = bio.persona || buildPersona(bio.vibe, bio.ctx || getCtx());
            let next, attempts = 0;
            do {
                next = fill(pickTemplate(bio.vibe, bucket, persona), persona);
                attempts++;
            } while (next === bio.lines[li].text && attempts < 6);
            bio.lines[li].text = next;
            // Re-render this card only
            const fresh = bioCard(bio);
            fresh.dataset.bioIndex = idx;
            card.replaceWith(fresh);
            // If this was the previewed bio, update preview
            if (idx === 0) updatePreview(bio);
            return;
        }

        const action = e.target.closest('[data-action]')?.dataset.action;
        if (!action) return;

        const card = e.target.closest('.ig-bio-card');
        const isFavView = !!card?.closest('[data-fav-grid]');
        const idx = card ? parseInt(card.dataset.bioIndex, 10) : -1;
        const bio = (!isFavView && idx >= 0) ? currentBios[idx] : null;
        const text = card ? card.querySelectorAll('.ig-bio-line-text')
            ? Array.from(card.querySelectorAll('.ig-bio-line-text')).map(s => s.textContent).join('\n')
            : '' : '';

        if (action === 'copy-bio' && text) {
            await copyToClipboard(text);
            showToast('Copied bio · paste in IG');
            return;
        }

        if (action === 'toggle-fav' && card) {
            if (bio) {
                toggleFav(bio);
                card.classList.toggle('fav', isFav(bioToText(bio)));
                showToast(isFav(bioToText(bio)) ? 'Saved ⭐' : 'Removed');
            } else if (isFavView && text) {
                // Remove from favorites
                const favs = getFavs().filter(b => b.text !== text);
                setFavs(favs);
                renderFavorites();
                showToast('Removed');
            }
            return;
        }

        if (action === 'set-preview' && bio) {
            updatePreview(bio);
            elPreviewCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }

        if (action === 'shuffle-bio' && bio) {
            const fresh = buildBio(bio.vibe, bio.length, getCtx());
            currentBios[idx] = fresh;
            const replacement = bioCard(fresh);
            replacement.dataset.bioIndex = idx;
            card.replaceWith(replacement);
            if (idx === 0) updatePreview(fresh);
            return;
        }
    });

    /* ════════════════════════════════════════
       CUSTOM CONFIRM MODAL
       Promise-based replacement for window.confirm() — same pattern + class
       names as the water-fasting + old-english tools so styling is shared.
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

    // Clear favorites — uses styled confirm modal instead of window.confirm()
    document.querySelector('[data-action="clear-favorites"]')?.addEventListener('click', async () => {
        const ok = await showConfirm({
            title:       'Remove all saved bios?',
            body:        "Your favorites list will be cleared. This can't be undone.",
            confirmText: 'Yes, clear',
            cancelText:  'Cancel',
        });
        if (!ok) return;
        setFavs([]);
        renderFavorites();
    });

    /* ════════════════════════════════════════
       SHARE
       ════════════════════════════════════════ */

    const buildShareText = () => {
        if (!currentBios.length) return '';
        return [
            `📸 ${VIBES[currentVibe].label} IG bio ideas:`,
            ``,
            ...currentBios.map((b, i) => `— Bio ${i + 1} —\n${bioToText(b)}`),
            ``,
            `Generate yours: ${window.location.href.split('?')[0]}`,
        ].join('\n\n');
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
        if (!currentBios.length) { showToast('Generate first'); return; }
        const text = buildShareText();
        if (navigator.share) {
            try { await navigator.share({ title: 'IG Bio Ideas', text }); return; }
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
    renderFavorites();
    doGenerate();
})();
