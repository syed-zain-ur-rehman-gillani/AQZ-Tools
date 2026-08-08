/* ─────────────────────────────────────────────
   Random Emoji Generator — refined
   - Multi-select categories (mix Faces + Hearts + …)
   - Custom quantity + separator format
   - Live char/byte counter (IG-bio fit)
   - Surprise-me · 70+ themed combos · search
   - Recent copies strip · favorites
   - Settings + favorites + recents persist in localStorage
   ───────────────────────────────────────────── */

(() => {
    // Guard on a marker that actually exists in the markup. Body classes
    // aren't currently emitted (DB legacy schema doesn't carry body_class),
    // so we anchor to a data attribute rendered by the tool template.
    const root = document.querySelector('[data-emoji-grid]');
    if (!root) return;

    const STORAGE_KEY  = 'aqz-emoji-v2';
    const FAV_KEY      = 'aqz-emoji-favorites-v1';
    const RECENT_KEY   = 'aqz-emoji-recents-v1';

    /* ════════════════════════════════════════
       EMOJI BANKS BY CATEGORY
       ════════════════════════════════════════ */

    const FACES = [..."😀😃😄😁😆😅😂🤣😊😇🙂🙃😉😌😍🥰😘😗😙😚😋😛😝😜🤪🤨🧐🤓😎🥸🤩🥳😏😒😞😔😟😕🙁☹️😣😖😫😩🥺😢😭😤😠😡🤬🤯😳🥵🥶😱😨😰😥😓🤗🤔🤭🤫🫢🫣🤥😶😐😑😬🙄😯😦😧😮😲🥱😴🤤😪😵🥴😮‍💨🤐🥱😷🤒🤕🤢🤮🤧🥳🥹🤠😈👿👹👺🤡💩👻💀☠️👽👾🤖🎃"];

    const HEARTS = [..."❤️🧡💛💚💙💜🤎🖤🤍❣️💕💞💓💗💖💘💝💟♥️💔❤️‍🔥❤️‍🩹💌💋"];

    const HANDS = [..."👋🤚🖐️✋🖖👌🤌🤏✌️🤞🫰🤟🤘🤙👈👉👆🖕👇☝️🫵👍👎✊👊🤛🤜👏🙌👐🤲🙏✍️💅🤳💪🦾"];

    const ANIMALS = [..."🐶🐱🐭🐹🐰🦊🐻🐼🐨🐯🦁🐮🐷🐽🐸🐵🙈🙉🙊🐒🐔🐧🐦🐤🐣🐥🦆🦅🦉🦇🐺🐗🐴🦄🐝🐛🦋🐌🐞🐜🪰🪲🪳🦟🦗🕷️🕸️🦂🐢🐍🦎🦖🦕🐙🦑🦐🦞🦀🐡🐠🐟🐬🐳🐋🦈🐊🐅🐆🦓🦍🦧🦣🐘🦛🦏🐪🐫🦒🦘🦬🐃🐂🐄🐎🐖🐏🐑🦙🐐🦌🐕🐩🦮🐈🪶🐓🦃🦤🦚🦜🦢🦩🕊️🐇🦝🦨🦡🦫🦦🦥🐁🐀🐿️🦔"];

    const FOOD = [..."🍏🍎🍐🍊🍋🍌🍉🍇🍓🫐🍈🍒🍑🥭🍍🥥🥝🍅🍆🥑🥦🥬🥒🌶️🫑🌽🥕🫒🧄🧅🥔🍠🥐🥯🍞🥖🥨🧀🥚🍳🧈🥞🧇🥓🥩🍗🍖🌭🍔🍟🍕🥪🥙🧆🌮🌯🫔🥗🥘🫕🥫🍝🍜🍲🍛🍣🍱🥟🦪🍤🍙🍚🍘🍥🥠🥮🍢🍡🍧🍨🍦🥧🧁🍰🎂🍮🍭🍬🍫🍿🍩🍪🌰🥜🍯🥛🍼☕🍵🧃🥤🧋🍶🍺🍻🥂🍷🥃🍸🍹🧉🍾🥄🍴🍽️🥣🥡🥢🧂"];

    const NATURE = [..."🌱🌲🌳🌴🌵🌾🌿☘️🍀🍁🍂🍃🪴🌷🌹🥀🌺🌸🌼🌻🌞🌝🌛🌜🌚🌕🌖🌗🌘🌑🌒🌓🌔🌙🌎🌍🌏💫⭐🌟✨⚡☄️💥🔥🌪️🌈☀️🌤️⛅🌥️☁️🌦️🌧️⛈️🌩️🌨️❄️☃️⛄🌬️💨💧💦☔☂️🌊🪐"];

    const TRAVEL = [..."🚗🚕🚙🚌🚎🏎️🚓🚑🚒🚐🛻🚚🚛🚜🛴🚲🛵🏍️🛺🚨🚔🚍🚘🚖🚡🚠🚟🚃🚋🚞🚝🚄🚅🚈🚂🚆🚇🚊🚉✈️🛫🛬🛩️💺🛰️🚀🛸🚁🛶⛵🚤🛥️🛳️⛴️🚢⚓⛽🚧🚦🚥🚏🗺️🗿🗽🗼🏰🏯🏟️🎡🎢🎠⛲⛱️🏖️🏝️🏜️🌋⛰️🏔️🗻🏕️⛺🏠🏡🏘️🏚️🏗️🏭🏢🏬🏣🏤🏥🏦🏨🏪🏫🏩💒🏛️⛪🕌🛕🕍🕋⛩️🛤️🛣️🗾🎑🏞️🌅🌄🌠🎇🎆🌇🌆🏙️🌃🌌🌉🌁"];

    const ACTIVITIES = [..."⚽🏀🏈⚾🥎🎾🏐🏉🥏🎱🪀🏓🏸🏒🏑🥍🏏🪃🥅⛳🪁🏹🎣🤿🥊🥋🎽🛹🛼🛷⛸️🥌🎿⛷️🏂🪂🏋️🤼🤸⛹️🤺🤾🏌️🏇🧘🏄🏊🤽🚣🧗🚵🚴🏆🥇🥈🥉🏅🎖️🏵️🎗️🎫🎟️🎪🤹🎭🩰🎨🎬🎤🎧🎼🎹🥁🪘🎷🎺🎸🪕🎻🎲♟️🎯🎳🎮🎰🧩"];

    const OBJECTS = [..."⌚📱📲💻⌨️🖥️🖨️🖱️🖲️🕹️🗜️💽💾💿📀📼📷📸📹🎥📽️🎞️📞☎️📟📠📺📻🎙️🎚️🎛️🧭⏱️⏲️⏰🕰️⌛⏳📡🔋🪫🔌💡🔦🕯️🪔🧯🛢️💸💵💴💶💷🪙💰💳💎⚖️🪜🧰🪛🔧🔨⚒️🛠️⛏️🪚🔩⚙️🪤🧱⛓️🧲🔫💣🧨🪓🔪🗡️⚔️🛡️🚬⚰️🪦⚱️🏺🔮📿🧿🪬💈⚗️🔭🔬🩹🩺🩻🩼💊💉🧬🦠🧫🧪🌡️🧹🪠🧺🧻🚽🚰🚿🛁🛀🧼🪥🪒🧽🪣🧴🛎️🔑🗝️🚪🪑🛋️🛏️🛌🧸🪆🖼️🪞🪟🛍️🛒🎁🎈🎏🎀🪄🪅🪩🎊🎉🎎🏮🎐🧧✉️📩📨📧💌📥📤📦🏷️🪧📪📫📬📭📮📯📜📃📄📑🧾📊📈📉🗒️🗓️📅📆🗑️📇🗃️🗳️🗄️📋📁📂🗂️🗞️📰📓📔📒📕📗📘📙📚📖🔖🧷🔗📎🖇️📐📏🧮📌📍✂️🖊️🖋️✒️🖌️🖍️📝✏️🔍🔎🔏🔐🔒🔓"];

    const SYMBOLS = [..."✨💫⭐🌟⚡🔥💎👑🏆🎯🎁🎀💐✅❌⛔🚫⚠️🔞☢️☣️♻️⚜️🔱📛🔰🌐♾️®️©️™️🔟💯🆗🆕🆒🆓🆖🆙🆎🆑🅾️🅱️🅰️🆔Ⓜ️🈲🈴🈳㊗️㊙️🈂️🈁🈹🈵🈶🈚🈸🈺🈷️🉐🈯💢💯❣️💕💞💓💗💖💘💝💟☸️🕉️✡️🔯🕎☯️☦️🛐⛎♈♉♊♋♌♍♎♏♐♑♒♓⚛️"];

    const AESTHETIC = [..."✨🌸🦋🌙⭐💫🌷🌹💐🌺🌼🌻🌿🍀☘️🪻🪷🍃🌾🌱🌳🌴🌲☁️🌫️🌊⚡🔥💎👑🎀💕💖💘💝💟❤️🧡💛💚💙💜🤎🖤🤍♥️🌈🦄🐰🐱🐶🐢🐠🐬🐳🦋🐝🌅🌄🌠🎇🎆🌇🌆🌃🌌🌉⛰️🏔️🗻🏖️🏝️🌋⛅🌤️☀️🌝🌞🌜🌛🪐🛸💌🥺🥹💞🪞📷"];

    const CATEGORIES = [
        { id: 'aesthetic',  name: 'Aesthetic',  emoji: '✨', pool: AESTHETIC },
        { id: 'faces',      name: 'Faces',      emoji: '😀', pool: FACES },
        { id: 'hearts',     name: 'Hearts',     emoji: '❤️', pool: HEARTS },
        { id: 'hands',      name: 'Hands',      emoji: '👋', pool: HANDS },
        { id: 'animals',    name: 'Animals',    emoji: '🦊', pool: ANIMALS },
        { id: 'food',       name: 'Food',       emoji: '🍕', pool: FOOD },
        { id: 'nature',     name: 'Nature',     emoji: '🌸', pool: NATURE },
        { id: 'travel',     name: 'Travel',     emoji: '✈️', pool: TRAVEL },
        { id: 'activities', name: 'Activities', emoji: '⚽', pool: ACTIVITIES },
        { id: 'objects',    name: 'Objects',    emoji: '📱', pool: OBJECTS },
        { id: 'symbols',    name: 'Symbols',    emoji: '⭐', pool: SYMBOLS },
    ];

    const ALL_POOL = CATEGORIES.flatMap(c => c.pool);

    /* ════════════════════════════════════════
       AESTHETIC COMBOS — themed bundles (~75)
       tag values: aesthetic, vibes, cute, edgy,
                   seasonal, love, cosmic, y2k
       ════════════════════════════════════════ */

    const COMBOS = [
        // Aesthetic
        { name: 'Cute Girly',      emojis: '✨🌸🦋',   tags: ['aesthetic','cute'] },
        { name: 'Soft Pink',       emojis: '🎀💕🍑',   tags: ['aesthetic','cute'] },
        { name: 'Pastel Dream',    emojis: '🌷🍦💗',   tags: ['aesthetic','cute'] },
        { name: 'Cherry Blossom',  emojis: '🌸🍃🌷',   tags: ['aesthetic','cute'] },
        { name: 'Butterfly',       emojis: '🦋💜✨',   tags: ['aesthetic','cute'] },
        { name: 'Strawberry',      emojis: '🍓🎀🍰',   tags: ['aesthetic','cute'] },
        { name: 'Peachy',          emojis: '🍑🌷✨',   tags: ['aesthetic','cute'] },
        { name: 'Vanilla',         emojis: '🤍🥛🕊️',   tags: ['aesthetic'] },

        // Vibes
        { name: 'Beach Days',      emojis: '🏖️🌊☀️',   tags: ['vibes','seasonal'] },
        { name: 'Coffee Mornings', emojis: '☕📖🌿',   tags: ['vibes'] },
        { name: 'Bookworm',        emojis: '📚☕🌙',   tags: ['vibes'] },
        { name: 'Plant Mom',       emojis: '🪴🌱🌿',   tags: ['vibes'] },
        { name: 'Cozy Night',      emojis: '🕯️📖🍵',   tags: ['vibes'] },
        { name: 'Sunset',          emojis: '🌅🌴🍹',   tags: ['vibes','seasonal'] },
        { name: 'Ocean Vibes',     emojis: '🌊🐚🐬',   tags: ['vibes'] },
        { name: 'Mountain',        emojis: '🏔️🌲🥾',   tags: ['vibes'] },
        { name: 'City Lights',     emojis: '🌆🚕🥂',   tags: ['vibes'] },
        { name: 'Road Trip',       emojis: '🚗🗺️🎶',   tags: ['vibes'] },
        { name: 'Foodie',          emojis: '🍝🍷🍰',   tags: ['vibes'] },
        { name: 'Gym Time',        emojis: '🏋️💪🥤',   tags: ['vibes'] },
        { name: 'Studying',        emojis: '📝📚☕',   tags: ['vibes'] },

        // Cosmic
        { name: 'Dreamy Night',    emojis: '🌙⭐💫',   tags: ['cosmic','aesthetic'] },
        { name: 'Galaxy',          emojis: '🌌🪐⭐',   tags: ['cosmic'] },
        { name: 'Cosmic Witch',    emojis: '🔮🌙✨',   tags: ['cosmic','edgy'] },
        { name: 'Star Sailor',     emojis: '⭐🌠🌃',   tags: ['cosmic'] },
        { name: 'Moon Child',      emojis: '🌙🌜✨',   tags: ['cosmic','aesthetic'] },
        { name: 'Solar System',    emojis: '☀️🪐🌍',   tags: ['cosmic'] },
        { name: 'Astro Vibes',     emojis: '🚀🌌👾',   tags: ['cosmic'] },
        { name: 'Stardust',        emojis: '✨💫🌟',   tags: ['cosmic','aesthetic'] },

        // Cute
        { name: 'Fairy Vibes',     emojis: '🧚‍♀️✨🌷', tags: ['cute','aesthetic'] },
        { name: 'Bunny Love',      emojis: '🐰🥕💕',   tags: ['cute'] },
        { name: 'Kitty Mood',      emojis: '🐱🐾💖',   tags: ['cute'] },
        { name: 'Puppy Love',      emojis: '🐶🦴🐾',   tags: ['cute'] },
        { name: 'Pink Bow',        emojis: '🎀💗🩰',   tags: ['cute'] },
        { name: 'Plushy',          emojis: '🧸💕🎀',   tags: ['cute'] },
        { name: 'Mochi',           emojis: '🍡🌸💗',   tags: ['cute'] },
        { name: 'Boba Tea',        emojis: '🧋🐰🍡',   tags: ['cute'] },
        { name: 'Rainbow',         emojis: '🌈💖🦄',   tags: ['cute'] },

        // Y2K
        { name: 'Y2K Aesthetic',   emojis: '💿🔮🦋',   tags: ['y2k','aesthetic'] },
        { name: 'Disco Glam',      emojis: '🪩💃✨',   tags: ['y2k','vibes'] },
        { name: 'Cyber',           emojis: '👾💻🪩',   tags: ['y2k'] },
        { name: 'Pixel Heart',     emojis: '🩷💾💿',   tags: ['y2k'] },
        { name: 'Retro Wave',      emojis: '🌴🌅🛼',   tags: ['y2k','vibes'] },
        { name: 'Glitter Pop',     emojis: '✨💖🪩',   tags: ['y2k','cute'] },

        // Edgy
        { name: 'Goth Aesthetic',  emojis: '🖤🕷️🥀',   tags: ['edgy'] },
        { name: 'Dark Academia',   emojis: '📜🕯️📖',   tags: ['edgy','vibes'] },
        { name: 'Vampire',         emojis: '🦇🩸🖤',   tags: ['edgy'] },
        { name: 'Witchcraft',      emojis: '🔮🕯️🌙',   tags: ['edgy','cosmic'] },
        { name: 'Skull',           emojis: '💀🖤⛓️',   tags: ['edgy'] },
        { name: 'Devil Mode',      emojis: '😈🔥🩸',   tags: ['edgy'] },
        { name: 'Smoke',           emojis: '🌫️🖤🥀',   tags: ['edgy'] },
        { name: 'Fire Soul',       emojis: '🔥💀⚡',   tags: ['edgy'] },

        // Seasonal
        { name: 'Summer',          emojis: '☀️🌴🍉',   tags: ['seasonal'] },
        { name: 'Autumn Cozy',     emojis: '🍂🍁🎃',   tags: ['seasonal'] },
        { name: 'Winter Wonder',   emojis: '❄️☃️🌨️',   tags: ['seasonal'] },
        { name: 'Spring Bloom',    emojis: '🌷🌸🐝',   tags: ['seasonal'] },
        { name: 'Halloween',       emojis: '🎃👻🦇',   tags: ['seasonal'] },
        { name: 'Christmas',       emojis: '🎄🎅🎁',   tags: ['seasonal'] },
        { name: 'New Year',        emojis: '🎆🥂🪩',   tags: ['seasonal'] },
        { name: 'Easter',          emojis: '🐰🥚🌷',   tags: ['seasonal','cute'] },
        { name: 'Valentine',       emojis: '💘🌹💌',   tags: ['seasonal','love'] },

        // Love
        { name: 'Crushing',        emojis: '🥺💗💕',   tags: ['love'] },
        { name: 'Couple Goals',    emojis: '👫💞🌹',   tags: ['love'] },
        { name: 'Heart Eyes',      emojis: '😍💖✨',   tags: ['love'] },
        { name: 'Love Letter',     emojis: '💌🌹❤️',   tags: ['love'] },
        { name: 'Wedding',         emojis: '💍👰💒',   tags: ['love'] },
        { name: 'Heartbreak',      emojis: '💔🥀🖤',   tags: ['love','edgy'] },
        { name: 'Soft Love',       emojis: '🤍🩷🌷',   tags: ['love','aesthetic'] },

        // Luxury / Misc aesthetic
        { name: 'Luxury Vibes',    emojis: '👑💎🥂',   tags: ['vibes'] },
        { name: 'Cottage Core',    emojis: '🌿🍄🌻',   tags: ['aesthetic','vibes'] },
        { name: 'Fairy Garden',    emojis: '🌼🍄🦋',   tags: ['aesthetic','cute'] },
        { name: 'Cherry Cola',     emojis: '🍒🥤💋',   tags: ['y2k','vibes'] },
        { name: 'Boss Mood',       emojis: '💼💰📈',   tags: ['vibes'] },
        { name: 'Manifesting',     emojis: '✨🙏🌙',   tags: ['cosmic','vibes'] },
        { name: 'Self Love',       emojis: '🌷🫶💖',   tags: ['love','aesthetic'] },
        { name: 'Mermaid',         emojis: '🧜‍♀️🐚🌊', tags: ['cute','vibes'] },
        { name: 'Angel',           emojis: '👼🤍✨',   tags: ['cute','aesthetic'] },
        { name: 'Mushroom Core',   emojis: '🍄🌿🦋',   tags: ['aesthetic','cute'] },
    ];

    const COMBO_TABS = [
        { id: 'all',       name: 'All',       emoji: '✨' },
        { id: 'aesthetic', name: 'Aesthetic', emoji: '🌸' },
        { id: 'vibes',     name: 'Vibes',     emoji: '🌊' },
        { id: 'cute',      name: 'Cute',      emoji: '🎀' },
        { id: 'cosmic',    name: 'Cosmic',    emoji: '🌙' },
        { id: 'love',      name: 'Love',      emoji: '💕' },
        { id: 'edgy',      name: 'Edgy',      emoji: '🖤' },
        { id: 'y2k',       name: 'Y2K',       emoji: '💿' },
        { id: 'seasonal',  name: 'Seasonal',  emoji: '🍂' },
    ];

    /* ════════════════════════════════════════
       HELPERS
       ════════════════════════════════════════ */

    const pick = (arr) => arr[Math.floor(Math.random() * arr.length)];

    const buildPool = (selectedIds) => {
        if (!selectedIds.length) return ALL_POOL;
        const ids = new Set(selectedIds);
        return CATEGORIES.filter(c => ids.has(c.id)).flatMap(c => c.pool);
    };

    const generate = (selectedIds, count, allowDupes) => {
        const pool = buildPool(selectedIds);
        if (!pool.length) return [];
        if (allowDupes || count >= pool.length) {
            return Array.from({ length: count }, () => pick(pool));
        }
        const shuffled = pool.slice().sort(() => Math.random() - 0.5);
        return shuffled.slice(0, count);
    };

    const SEPARATORS = {
        none:  '',
        space: ' ',
        dot:   ' · ',
        line:  '\n',
    };

    const formatOutput = (emojis, sep) => emojis.join(SEPARATORS[sep] ?? '');

    /* ════════════════════════════════════════
       DOM REFS
       ════════════════════════════════════════ */

    const $  = (sel) => document.querySelector(sel);
    const elCats        = $('[data-emoji-cats]');
    const elQty         = $('[data-qty-pills]');
    const elQtyCustom   = $('[data-qty-custom]');
    const elFormat      = $('[data-format-pills]');
    const elCombined    = $('[data-emoji-combined]');
    const elCounter     = $('[data-counter]');
    const elGrid        = $('[data-emoji-grid]');
    const elResults     = $('[data-results]');
    const elCatLabel    = $('[data-cat-label]');
    const elCntLabel    = $('[data-count-label]');
    const elComboTabs   = $('[data-combo-tabs]');
    const elComboSearch = $('[data-combo-search]');
    const elComboGrid   = $('[data-combo-grid]');
    const elComboEmpty  = $('[data-combo-empty]');
    const elFavCard     = $('[data-fav-card]');
    const elFavGrid     = $('[data-fav-grid]');
    const elRecentCard  = $('[data-recent-card]');
    const elRecentGrid  = $('[data-recent-grid]');
    const elSelectAll   = $('[data-cat-all]');
    const elClearCats   = $('[data-cat-clear]');
    const elSurprise    = $('[data-action="surprise"]');
    const dupeToggle    = $('input[name="allowDupes"]');
    const toastEl       = $('[data-copy-toast]');

    /* ════════════════════════════════════════
       STATE
       ════════════════════════════════════════ */

    let selectedCats = ['aesthetic'];
    let currentQty   = 5;
    let currentFmt   = 'none';
    let comboTab     = 'all';
    let comboQuery   = '';
    let currentEmojis = [];

    /* ════════════════════════════════════════
       PERSISTENCE
       ════════════════════════════════════════ */

    const saveSettings = () => {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({
                cats: selectedCats,
                qty:  currentQty,
                fmt:  currentFmt,
                allowDupes: dupeToggle.checked,
            }));
        } catch (_) {}
    };

    const loadSettings = () => {
        try {
            const data = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
            if (Array.isArray(data.cats)) {
                const valid = data.cats.filter(id => CATEGORIES.find(c => c.id === id));
                if (valid.length) selectedCats = valid;
            }
            if (data.qty) currentQty = data.qty;
            if (data.fmt && SEPARATORS[data.fmt] !== undefined) currentFmt = data.fmt;
            if (typeof data.allowDupes === 'boolean') dupeToggle.checked = data.allowDupes;
        } catch (_) {}
    };

    /* ════════════════════════════════════════
       FAVORITES
       ════════════════════════════════════════ */

    const getFavs = () => {
        try { return JSON.parse(localStorage.getItem(FAV_KEY) || '[]'); }
        catch (_) { return []; }
    };
    const setFavs = (list) => {
        try { localStorage.setItem(FAV_KEY, JSON.stringify(list)); } catch (_) {}
    };
    const toggleFav = (emoji) => {
        const favs = getFavs();
        const i = favs.indexOf(emoji);
        if (i === -1) favs.push(emoji);
        else favs.splice(i, 1);
        setFavs(favs);
        renderFavorites();
    };

    /* ════════════════════════════════════════
       RECENTS
       ════════════════════════════════════════ */

    const MAX_RECENTS = 14;
    const getRecents = () => {
        try { return JSON.parse(localStorage.getItem(RECENT_KEY) || '[]'); }
        catch (_) { return []; }
    };
    const pushRecent = (emoji) => {
        if (!emoji) return;
        let list = getRecents().filter(e => e !== emoji);
        list.unshift(emoji);
        if (list.length > MAX_RECENTS) list = list.slice(0, MAX_RECENTS);
        try { localStorage.setItem(RECENT_KEY, JSON.stringify(list)); } catch (_) {}
        renderRecents();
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

    const copyText = async (text) => {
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
       RENDER — categories (multi-select)
       ════════════════════════════════════════ */

    const renderCats = () => {
        elCats.innerHTML = '';
        CATEGORIES.forEach(cat => {
            const active = selectedCats.includes(cat.id);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'emoji-cat-card' + (active ? ' active' : '');
            btn.dataset.cat = cat.id;
            btn.setAttribute('role', 'checkbox');
            btn.setAttribute('aria-checked', active ? 'true' : 'false');
            btn.innerHTML = `
                <span class="emoji-cat-check" aria-hidden="true">✓</span>
                <span class="emoji-cat-emoji">${cat.emoji}</span>
                <span class="emoji-cat-name">${cat.name}</span>
            `;
            btn.addEventListener('click', () => toggleCat(cat.id));
            elCats.appendChild(btn);
        });
        updateCatHeaderState();
    };

    const updateCatHeaderState = () => {
        if (!elSelectAll || !elClearCats) return;
        const all = selectedCats.length === CATEGORIES.length;
        elSelectAll.classList.toggle('active', all);
        elClearCats.disabled = selectedCats.length === 0;
    };

    const toggleCat = (id) => {
        const i = selectedCats.indexOf(id);
        if (i === -1) selectedCats.push(id);
        else selectedCats.splice(i, 1);
        renderCats();
        saveSettings();
        if (currentEmojis.length) doGenerate();
    };

    /* ════════════════════════════════════════
       RENDER — results
       ════════════════════════════════════════ */

    const updateCounter = () => {
        if (!elCounter) return;
        const text = formatOutput(currentEmojis, currentFmt);
        const chars = [...text].length;
        const utf16 = text.length;
        const igFit = Math.min(100, Math.round((utf16 / 150) * 100));
        const fits = utf16 <= 150;
        elCounter.innerHTML = `
            <span class="ec-stat"><strong>${currentEmojis.length}</strong> emoji</span>
            <span class="ec-dot">·</span>
            <span class="ec-stat"><strong>${chars}</strong> chars</span>
            <span class="ec-dot">·</span>
            <span class="ec-stat" title="UTF-16 code units — what Instagram's 150-character bio limit actually counts"><strong>${utf16}</strong> units</span>
            <span class="ec-bar ${fits ? 'ok' : 'over'}" title="Instagram bio limit: 150">
                <span class="ec-bar-fill" style="width:${igFit}%"></span>
            </span>
            <span class="ec-fit">${fits ? 'Fits IG bio' : 'Over IG bio limit'}</span>
        `;
    };

    const renderResults = () => {
        elGrid.innerHTML = '';
        currentEmojis.forEach((em, i) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'emoji-tile';
            btn.dataset.emoji = em;
            btn.style.animationDelay = (i * 0.025) + 's';
            btn.innerHTML = `
                <span class="emoji-char">${em}</span>
                <span class="emoji-fav-btn" data-action="toggle-fav" aria-label="Save">★</span>
            `;
            elGrid.appendChild(btn);
        });
        elCombined.textContent = formatOutput(currentEmojis, currentFmt) || 'Generate to see emojis';
        const label = selectedCats.length === 0
            ? 'All'
            : selectedCats.length === 1
                ? CATEGORIES.find(c => c.id === selectedCats[0]).name
                : `Mix · ${selectedCats.length}`;
        if (elCatLabel) elCatLabel.textContent = label;
        if (elCntLabel) elCntLabel.textContent = currentEmojis.length;
        elResults.hidden = false;
        updateCounter();
    };

    /* ════════════════════════════════════════
       RENDER — combos
       ════════════════════════════════════════ */

    const renderComboTabs = () => {
        elComboTabs.innerHTML = '';
        COMBO_TABS.forEach(tab => {
            const count = tab.id === 'all'
                ? COMBOS.length
                : COMBOS.filter(c => c.tags.includes(tab.id)).length;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'combo-tab' + (tab.id === comboTab ? ' active' : '');
            btn.dataset.tab = tab.id;
            btn.innerHTML = `<span>${tab.emoji}</span> ${tab.name} <small>${count}</small>`;
            btn.addEventListener('click', () => {
                comboTab = tab.id;
                renderComboTabs();
                renderCombos();
            });
            elComboTabs.appendChild(btn);
        });
    };

    const filteredCombos = () => {
        const q = comboQuery.trim().toLowerCase();
        return COMBOS.filter(c => {
            if (comboTab !== 'all' && !c.tags.includes(comboTab)) return false;
            if (q && !c.name.toLowerCase().includes(q) && !c.emojis.includes(q)) return false;
            return true;
        });
    };

    const renderCombos = () => {
        elComboGrid.innerHTML = '';
        const list = filteredCombos();
        if (!list.length) {
            elComboGrid.hidden = true;
            elComboEmpty.hidden = false;
            return;
        }
        elComboGrid.hidden = false;
        elComboEmpty.hidden = true;
        list.forEach(combo => {
            const card = document.createElement('button');
            card.type = 'button';
            card.className = 'combo-card';
            card.dataset.combo = combo.emojis;
            card.innerHTML = `
                <div class="combo-emojis">${combo.emojis}</div>
                <div class="combo-name">${combo.name}</div>
            `;
            elComboGrid.appendChild(card);
        });
    };

    /* ════════════════════════════════════════
       RENDER — favorites + recents
       ════════════════════════════════════════ */

    const renderFavorites = () => {
        const favs = getFavs();
        if (!favs.length) { elFavCard.hidden = true; return; }
        elFavCard.hidden = false;
        elFavGrid.innerHTML = '';
        favs.forEach(em => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'emoji-tile fav';
            btn.dataset.emoji = em;
            btn.innerHTML = `
                <span class="emoji-char">${em}</span>
                <span class="emoji-fav-btn" data-action="toggle-fav" aria-label="Remove">★</span>
            `;
            elFavGrid.appendChild(btn);
        });
    };

    const renderRecents = () => {
        if (!elRecentCard || !elRecentGrid) return;
        const list = getRecents();
        if (!list.length) { elRecentCard.hidden = true; return; }
        elRecentCard.hidden = false;
        elRecentGrid.innerHTML = '';
        list.forEach(em => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'emoji-tile';
            btn.dataset.emoji = em;
            btn.innerHTML = `<span class="emoji-char">${em}</span>`;
            elRecentGrid.appendChild(btn);
        });
    };

    /* ════════════════════════════════════════
       GENERATE
       ════════════════════════════════════════ */

    const doGenerate = () => {
        currentEmojis = generate(selectedCats, currentQty, dupeToggle.checked);
        renderResults();
        saveSettings();
    };

    /* ════════════════════════════════════════
       EVENT WIRING
       ════════════════════════════════════════ */

    // Quantity preset pills
    elQty.querySelectorAll('.emoji-qty-pill').forEach(p => {
        p.addEventListener('click', () => {
            elQty.querySelectorAll('.emoji-qty-pill').forEach(x => x.classList.remove('active'));
            p.classList.add('active');
            currentQty = parseInt(p.dataset.qty, 10);
            if (elQtyCustom) elQtyCustom.value = '';
            saveSettings();
            if (currentEmojis.length) doGenerate();
        });
    });

    // Custom quantity input — clamp live so the visible value never exceeds 200
    if (elQtyCustom) {
        const clampQty = () => {
            const v = parseInt(elQtyCustom.value, 10);
            if (!Number.isFinite(v) || v < 1) return null;
            const clamped = Math.min(Math.max(v, 1), 200);
            // If user typed e.g. 500, snap the input back to 200 immediately
            if (clamped !== v) elQtyCustom.value = clamped;
            return clamped;
        };
        elQtyCustom.addEventListener('input', () => {
            const clamped = clampQty();
            if (clamped == null) return;
            currentQty = clamped;
            elQty.querySelectorAll('.emoji-qty-pill').forEach(x => x.classList.remove('active'));
            saveSettings();
            if (currentEmojis.length) doGenerate();
        });
        elQtyCustom.addEventListener('blur', clampQty);
    }

    // Format pills
    if (elFormat) {
        elFormat.querySelectorAll('.fmt-pill').forEach(p => {
            p.classList.toggle('active', p.dataset.fmt === currentFmt);
            p.addEventListener('click', () => {
                elFormat.querySelectorAll('.fmt-pill').forEach(x => x.classList.remove('active'));
                p.classList.add('active');
                currentFmt = p.dataset.fmt;
                saveSettings();
                if (currentEmojis.length) renderResults();
            });
        });
    }

    // Cat header — Select all / Clear
    elSelectAll?.addEventListener('click', () => {
        const all = selectedCats.length === CATEGORIES.length;
        selectedCats = all ? [] : CATEGORIES.map(c => c.id);
        renderCats();
        saveSettings();
        if (currentEmojis.length) doGenerate();
    });
    elClearCats?.addEventListener('click', () => {
        if (!selectedCats.length) return;
        selectedCats = [];
        renderCats();
        saveSettings();
        if (currentEmojis.length) doGenerate();
    });

    // Surprise me
    elSurprise?.addEventListener('click', () => {
        const n = 1 + Math.floor(Math.random() * Math.min(4, CATEGORIES.length));
        const ids = CATEGORIES.map(c => c.id).sort(() => Math.random() - 0.5).slice(0, n);
        selectedCats = ids;
        const presets = [3, 5, 10];
        currentQty = presets[Math.floor(Math.random() * presets.length)];
        if (elQtyCustom) elQtyCustom.value = '';
        elQty.querySelectorAll('.emoji-qty-pill').forEach(x =>
            x.classList.toggle('active', parseInt(x.dataset.qty, 10) === currentQty));
        renderCats();
        saveSettings();
        doGenerate();
        showToast('Surprise! 🎲');
    });

    // Generate buttons
    document.querySelectorAll('[data-action="generate"]').forEach(b =>
        b.addEventListener('click', doGenerate));

    // Combo search
    elComboSearch?.addEventListener('input', () => {
        comboQuery = elComboSearch.value;
        renderCombos();
    });

    // Copy combined
    elCombined.addEventListener('click', async () => {
        if (!currentEmojis.length) return;
        const text = formatOutput(currentEmojis, currentFmt);
        await copyText(text);
        showToast(`Copied ${currentEmojis.length} emojis`);
    });

    // Click on emoji tile or combo card → copy / favorite
    document.body.addEventListener('click', async (e) => {
        const favBtn = e.target.closest('[data-action="toggle-fav"]');
        if (favBtn) {
            e.stopPropagation();
            const tile = favBtn.closest('.emoji-tile');
            const emoji = tile?.dataset.emoji;
            if (!emoji) return;
            toggleFav(emoji);
            showToast(getFavs().includes(emoji) ? 'Saved ⭐' : 'Removed');
            return;
        }
        const tile = e.target.closest('.emoji-tile');
        if (tile) {
            const emoji = tile.dataset.emoji;
            await copyText(emoji);
            tile.classList.add('copied');
            setTimeout(() => tile.classList.remove('copied'), 600);
            pushRecent(emoji);
            showToast('Copied ' + emoji);
            return;
        }
        const combo = e.target.closest('.combo-card');
        if (combo) {
            const text = combo.dataset.combo;
            await copyText(text);
            combo.classList.add('copied');
            setTimeout(() => combo.classList.remove('copied'), 600);
            showToast('Copied ' + text);
        }
    });

    // Copy all
    document.querySelector('[data-action="copy-all"]')?.addEventListener('click', async () => {
        if (!currentEmojis.length) return;
        const text = formatOutput(currentEmojis, currentFmt);
        await copyText(text);
        showToast(`Copied ${currentEmojis.length} emojis`);
    });

    /* ════════════════════════════════════════
       CUSTOM CONFIRM MODAL
       Shared data-modal-* selectors so styling matches
       the bio / TikTok / gamertag tools.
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
            title:       'Remove all saved emojis?',
            body:        "Your favorites will be cleared. This can't be undone.",
            confirmText: 'Yes, clear',
            cancelText:  'Cancel',
        });
        if (!ok) return;
        setFavs([]);
        renderFavorites();
        showToast('Favorites cleared');
    });

    // Clear recents — silent (history, low-stakes)
    document.querySelector('[data-action="clear-recents"]')?.addEventListener('click', () => {
        try { localStorage.removeItem(RECENT_KEY); } catch (_) {}
        renderRecents();
        showToast('History cleared');
    });

    // Reset — clear cats/qty/format/dupes/results back to defaults.
    // Confirm only if there's something to lose.
    document.querySelectorAll('[data-action="reset"]').forEach(btn =>
        btn.addEventListener('click', async () => {
            const hasContent = currentEmojis.length > 0
                || JSON.stringify(selectedCats) !== JSON.stringify(['aesthetic'])
                || currentQty !== 5
                || currentFmt !== 'none'
                || (dupeToggle && dupeToggle.checked);
            if (hasContent) {
                const ok = await showConfirm({
                    title:       'Reset the form?',
                    body:        'Categories, quantity, separator, and generated emojis will go back to defaults. Saved favorites and history will be kept.',
                    confirmText: 'Yes, reset',
                    cancelText:  'Cancel',
                });
                if (!ok) return;
            }
            // Restore defaults
            selectedCats = ['aesthetic'];
            currentQty   = 5;
            currentFmt   = 'none';
            currentEmojis = [];
            if (dupeToggle) dupeToggle.checked = false;
            if (elQtyCustom) elQtyCustom.value = '';
            elQty.querySelectorAll('.emoji-qty-pill').forEach(p =>
                p.classList.toggle('active', parseInt(p.dataset.qty, 10) === currentQty));
            if (elFormat) elFormat.querySelectorAll('.fmt-pill').forEach(p =>
                p.classList.toggle('active', p.dataset.fmt === currentFmt));
            renderCats();
            elGrid.innerHTML = '';
            elResults.hidden = true;
            saveSettings();
            showToast('Reset');
        }));

    // Dupe toggle change
    dupeToggle?.addEventListener('change', () => { saveSettings(); if (currentEmojis.length) doGenerate(); });

    /* ════════════════════════════════════════
       SHARE
       ════════════════════════════════════════ */

    const buildShareText = () => {
        if (!currentEmojis.length) return '';
        const label = selectedCats.length === 1
            ? CATEGORIES.find(c => c.id === selectedCats[0]).name.toLowerCase()
            : selectedCats.length === 0 ? 'random' : 'mix';
        return [
            `✨ My ${label} emojis:`,
            ``,
            formatOutput(currentEmojis, currentFmt),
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
        if (!currentEmojis.length) { showToast('Generate first'); return; }
        const text = buildShareText();
        if (navigator.share) {
            try { await navigator.share({ title: 'Random Emojis', text }); return; }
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
        await copyText(text);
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

    // Sync qty pill state with stored value
    let matchedPreset = false;
    elQty.querySelectorAll('.emoji-qty-pill').forEach(p => {
        const match = parseInt(p.dataset.qty, 10) === currentQty;
        p.classList.toggle('active', match);
        if (match) matchedPreset = true;
    });
    if (!matchedPreset && elQtyCustom) elQtyCustom.value = currentQty;

    renderCats();
    renderComboTabs();
    renderCombos();
    renderFavorites();
    renderRecents();
    doGenerate();
})();
