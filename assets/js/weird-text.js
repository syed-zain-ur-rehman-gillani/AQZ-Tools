/* ─────────────────────────────────────────────
   Weird Text Generator — 110+ styles
   Organized into 9 categories with tab + search filter.
   - All transformations run client-side.
   - Live preview updates as the user types.
   - Click any result to copy.
   ───────────────────────────────────────────── */

(() => {
    // Guard on a data attribute that actually exists in the markup. Body
    // classes aren't currently emitted (DB legacy schema doesn't carry
    // body_class), so anchoring to a body-class selector silently bricks
    // the tool.
    const root = document.querySelector('[data-wt-results]');
    if (!root) return;

    /* ════════════════════════════════════════
       SHARED HELPERS
       ════════════════════════════════════════ */

    // Map A-Z / a-z / 0-9 against per-style tables. Tables are arrays so each
    // entry can be a multi-codepoint character (surrogate pair).
    const mapWith = (upper, lower, digit) => (text) => {
        let out = '';
        for (const ch of text) {
            const code = ch.charCodeAt(0);
            if (code >= 65 && code <= 90)        out += upper[code - 65] ?? ch;
            else if (code >= 97 && code <= 122)  out += lower[code - 97] ?? ch;
            else if (digit && code >= 48 && code <= 57) out += digit[code - 48] ?? ch;
            else out += ch;
        }
        return out;
    };

    // Build a contiguous Unicode range with optional exceptions (for letter holes).
    const range = (start, count = 26, exceptions = {}) => {
        const arr = [];
        for (let i = 0; i < count; i++) {
            arr.push(exceptions[i] ?? String.fromCodePoint(start + i));
        }
        return arr;
    };

    // Wrap text with a left and (optional) right decoration: "✨ {text} ✨"
    const W = (l, r) => (t) => `${l} ${t} ${r ?? l}`;

    // Insert a separator character between every input character: "H·e·l·l·o"
    const S = (sep) => (t) => [...t].join(sep);

    // Append a combining diacritical mark to every non-space character.
    const combine = (mark) => (text) => {
        let out = '';
        for (const ch of text) out += ch + (ch !== ' ' ? mark : '');
        return out;
    };

    /* ════════════════════════════════════════
       FONT MAPS (Mathematical Alphanumeric Symbols block)
       ════════════════════════════════════════ */

    const BOLD_U  = range(0x1D400);
    const BOLD_L  = range(0x1D41A);
    const BOLD_D  = range(0x1D7CE, 10);

    const ITAL_U  = range(0x1D434);
    const ITAL_L  = range(0x1D44E, 26, { 7: 'ℎ' });

    const BITAL_U = range(0x1D468);
    const BITAL_L = range(0x1D482);

    const SCRIPT_U = range(0x1D49C, 26, {
        1: 'ℬ', 4: 'ℰ', 5: 'ℱ', 7: 'ℋ', 8: 'ℐ',
        11: 'ℒ', 12: 'ℳ', 17: 'ℛ',
    });
    const SCRIPT_L = range(0x1D4B6, 26, { 4: 'ℯ', 6: 'ℊ', 14: 'ℴ' });

    const BSCRIPT_U = range(0x1D4D0);
    const BSCRIPT_L = range(0x1D4EA);

    const FRAK_U = range(0x1D504, 26, {
        2: 'ℭ', 7: 'ℌ', 8: 'ℑ', 17: 'ℜ', 25: 'ℨ',
    });
    const FRAK_L = range(0x1D51E);

    const BFRAK_U = range(0x1D56C);
    const BFRAK_L = range(0x1D586);

    const DSTRK_U = range(0x1D538, 26, {
        2: 'ℂ', 7: 'ℍ', 13: 'ℕ', 15: 'ℙ', 16: 'ℚ', 17: 'ℝ', 25: 'ℤ',
    });
    const DSTRK_L = range(0x1D552);
    const DSTRK_D = range(0x1D7D8, 10);

    const MONO_U  = range(0x1D670);
    const MONO_L  = range(0x1D68A);
    const MONO_D  = range(0x1D7F6, 10);

    const SANS_U  = range(0x1D5A0);
    const SANS_L  = range(0x1D5BA);
    const SANS_D  = range(0x1D7E2, 10);

    const SANSB_U = range(0x1D5D4);
    const SANSB_L = range(0x1D5EE);
    const SANSB_D = range(0x1D7EC, 10);

    const SANSI_U = range(0x1D608);
    const SANSI_L = range(0x1D622);

    const SANSBI_U = range(0x1D63C);
    const SANSBI_L = range(0x1D656);

    /* ════════════════════════════════════════
       BOXED MAPS
       ════════════════════════════════════════ */

    const BUBBLE_U = [..."ⒶⒷⒸⒹⒺⒻⒼⒽⒾⒿⓀⓁⓂⓃⓄⓅⓆⓇⓈⓉⓊⓋⓌⓍⓎⓏ"];
    const BUBBLE_L = [..."ⓐⓑⓒⓓⓔⓕⓖⓗⓘⓙⓚⓛⓜⓝⓞⓟⓠⓡⓢⓣⓤⓥⓦⓧⓨⓩ"];
    const BUBBLE_D = [..."⓪①②③④⑤⑥⑦⑧⑨"];

    const NEGCIRC_U = [..."🅐🅑🅒🅓🅔🅕🅖🅗🅘🅙🅚🅛🅜🅝🅞🅟🅠🅡🅢🅣🅤🅥🅦🅧🅨🅩"];

    const SQUARE_U  = [..."🄰🄱🄲🄳🄴🄵🄶🄷🄸🄹🄺🄻🄼🄽🄾🄿🅀🅁🅂🅃🅄🅅🅆🅇🅈🅉"];
    const NEGSQ_U   = [..."🅰🅱🅲🅳🅴🅵🅶🅷🅸🅹🅺🅻🅼🅽🅾🅿🆀🆁🆂🆃🆄🆅🆆🆇🆈🆉"];

    const PAREN_U   = [..."⒜⒝⒞⒟⒠⒡⒢⒣⒤⒥⒦⒧⒨⒩⒪⒫⒬⒭⒮⒯⒰⒱⒲⒳⒴⒵"];
    const PAREN_L   = PAREN_U;  // parenthesized only has one case

    // Digit tables for boxed styles that have matching Unicode digit forms,
    // so numbers get styled instead of dropping to plain ASCII.
    const NEGCIRC_D = [..."⓿❶❷❸❹❺❻❼❽❾"];            // dingbat negative circled 0-9
    const PAREN_D   = ['0', ..."⑴⑵⑶⑷⑸⑹⑺⑻⑼"];       // parenthesized 1-9 (Unicode has no paren-zero)

    /* ════════════════════════════════════════
       FULLWIDTH / VAPORWAVE
       ════════════════════════════════════════ */

    const fullwidth = (text) => {
        let out = '';
        for (const ch of text) {
            const c = ch.charCodeAt(0);
            if (c === 32) out += '　';
            else if (c >= 33 && c <= 126) out += String.fromCodePoint(c + 0xFEE0);
            else out += ch;
        }
        return out;
    };

    /* ════════════════════════════════════════
       UPSIDE-DOWN / MIRROR / REVERSED
       ════════════════════════════════════════ */

    const FLIP_MAP = {
        'a':'ɐ','b':'q','c':'ɔ','d':'p','e':'ǝ','f':'ɟ','g':'ƃ','h':'ɥ','i':'ᴉ',
        'j':'ɾ','k':'ʞ','l':'l','m':'ɯ','n':'u','o':'o','p':'d','q':'b','r':'ɹ',
        's':'s','t':'ʇ','u':'n','v':'ʌ','w':'ʍ','x':'x','y':'ʎ','z':'z',
        'A':'∀','B':'B','C':'Ɔ','D':'D','E':'Ǝ','F':'Ⅎ','G':'פ','H':'H','I':'I',
        'J':'ſ','K':'K','L':'˥','M':'W','N':'N','O':'O','P':'Ԁ','Q':'Q','R':'R',
        'S':'S','T':'⊥','U':'∩','V':'Λ','W':'M','X':'X','Y':'⅄','Z':'Z',
        '0':'0','1':'Ɩ','2':'ᄅ','3':'Ɛ','4':'ㄣ','5':'ϛ','6':'9','7':'ㄥ','8':'8','9':'6',
        '.':'˙', ',':'\'', '?':'¿', '!':'¡', '\'':',', '"':',,',
        '(':')', ')':'(', '[':']', ']':'[', '{':'}', '}':'{', '<':'>', '>':'<',
        '_':'‾', '&':'⅋',
    };
    const upsideDown = (text) => {
        const arr = [];
        for (const ch of text) arr.push(FLIP_MAP[ch] ?? ch);
        return arr.reverse().join('');
    };

    // Mirror: same as upside down but NOT reversed (just the char flipped)
    const mirror = (text) => {
        let out = '';
        for (const ch of text) out += FLIP_MAP[ch] ?? ch;
        return out;
    };

    const reversed = (text) => [...text].reverse().join('');

    /* ════════════════════════════════════════
       TINY / SUBSCRIPT
       ════════════════════════════════════════ */

    const TINY_MAP = {
        'a':'ᵃ','b':'ᵇ','c':'ᶜ','d':'ᵈ','e':'ᵉ','f':'ᶠ','g':'ᵍ','h':'ʰ','i':'ⁱ',
        'j':'ʲ','k':'ᵏ','l':'ˡ','m':'ᵐ','n':'ⁿ','o':'ᵒ','p':'ᵖ','q':'q','r':'ʳ',
        's':'ˢ','t':'ᵗ','u':'ᵘ','v':'ᵛ','w':'ʷ','x':'ˣ','y':'ʸ','z':'ᶻ',
        '0':'⁰','1':'¹','2':'²','3':'³','4':'⁴','5':'⁵','6':'⁶','7':'⁷','8':'⁸','9':'⁹',
        '+':'⁺','-':'⁻','=':'⁼','(':'⁽',')':'⁾',
    };
    const tiny = (text) => {
        let out = '';
        for (const ch of text) out += TINY_MAP[ch.toLowerCase()] ?? ch;
        return out;
    };

    const SUB_MAP = {
        'a':'ₐ','e':'ₑ','h':'ₕ','i':'ᵢ','j':'ⱼ','k':'ₖ','l':'ₗ','m':'ₘ','n':'ₙ',
        'o':'ₒ','p':'ₚ','r':'ᵣ','s':'ₛ','t':'ₜ','u':'ᵤ','v':'ᵥ','x':'ₓ',
        '0':'₀','1':'₁','2':'₂','3':'₃','4':'₄','5':'₅','6':'₆','7':'₇','8':'₈','9':'₉',
        '+':'₊','-':'₋','=':'₌','(':'₍',')':'₎',
    };
    const subscript = (text) => {
        let out = '';
        for (const ch of text) out += SUB_MAP[ch.toLowerCase()] ?? ch;
        return out;
    };

    /* ════════════════════════════════════════
       ZALGO (combining diacritical marks)
       ════════════════════════════════════════ */

    const ZALGO_UP = ['̍','̎','̄','̅','̿','̑','̆','̐','͒','͗','͑','̇','̈','̊','͂','̓','̈́','͊','͋','͌','̃','̂','̌','͐','̀','́','̋','̏','̒','̓','̔','̽','̉','ͣ','ͤ','ͥ','ͦ','ͧ','ͨ','ͩ','ͪ','ͫ','ͬ','ͭ','ͮ','ͯ','̾','͛','͆','̚'];
    const ZALGO_DN = ['̖','̗','̘','̙','̜','̝','̞','̟','̠','̤','̥','̦','̩','̪','̫','̬','̭','̮','̯','̰','̱','̲','̳','̹','̺','̻','̼','ͅ','͇','͈','͉','͍','͎','͓','͔','͕','͖','͙','͚','̣'];
    const ZALGO_MD = ['̕','̛','̀','́','͘','̡','̢','̧','̨','̴','̵','̶','͏','͜','͝','͞','͟','͠','͢','̸','̷','͡','҉'];

    const pickN = (arr, n) => {
        let s = '';
        for (let i = 0; i < n; i++) s += arr[Math.floor(Math.random() * arr.length)];
        return s;
    };

    const zalgo = (text, intensity = 'medium') => {
        const ranges = {
            light:  [0, 2, 0, 1, 0, 1],
            medium: [1, 4, 1, 2, 1, 2],
            heavy:  [3, 7, 3, 5, 2, 4],
        };
        const [u1, u2, d1, d2, m1, m2] = ranges[intensity] || ranges.medium;
        let out = '';
        for (const ch of text) {
            out += ch;
            if (ch === ' ' || ch === '\n') continue;
            out += pickN(ZALGO_UP, u1 + Math.floor(Math.random() * (u2 - u1 + 1)));
            out += pickN(ZALGO_DN, d1 + Math.floor(Math.random() * (d2 - d1 + 1)));
            out += pickN(ZALGO_MD, m1 + Math.floor(Math.random() * (m2 - m1 + 1)));
        }
        return out;
    };

    /* ════════════════════════════════════════
       CASE TRANSFORMS
       ════════════════════════════════════════ */

    const upper = (t) => t.toUpperCase();
    const lower = (t) => t.toLowerCase();
    const titleCase = (t) => t.toLowerCase().replace(/\b\w/g, c => c.toUpperCase());
    const altCase = (t) => [...t].map((c, i) => i % 2 ? c.toUpperCase() : c.toLowerCase()).join('');
    const altCaseR = (t) => [...t].map((c, i) => i % 2 ? c.toLowerCase() : c.toUpperCase()).join('');
    const randomCase = (t) => [...t].map(c => Math.random() < 0.5 ? c.toUpperCase() : c.toLowerCase()).join('');
    const inverseCase = (t) => [...t].map(c => c === c.toUpperCase() && c !== c.toLowerCase() ? c.toLowerCase() : c.toUpperCase()).join('');
    const snakeCase = (t) => t.toLowerCase().trim().replace(/\s+/g, '_');
    const kebabCase = (t) => t.toLowerCase().trim().replace(/\s+/g, '-');
    const dotCase   = (t) => t.toLowerCase().trim().replace(/\s+/g, '.');
    const screamingSnake = (t) => t.toUpperCase().trim().replace(/\s+/g, '_');

    /* ════════════════════════════════════════
       STYLE REGISTRY (110+ styles, 9 categories)
       ════════════════════════════════════════ */

    const STYLES = [
        // ═══ Fonts (13) ═══════════════════════════════════
        { id: 'bold',         cat: 'fonts',      name: 'Bold',              fn: mapWith(BOLD_U,    BOLD_L,    BOLD_D) },
        { id: 'italic',       cat: 'fonts',      name: 'Italic',            fn: mapWith(ITAL_U,    ITAL_L,    BOLD_D) },
        { id: 'bolditalic',   cat: 'fonts',      name: 'Bold Italic',       fn: mapWith(BITAL_U,   BITAL_L,   BOLD_D) },
        { id: 'sans',         cat: 'fonts',      name: 'Sans-serif',        fn: mapWith(SANS_U,    SANS_L,    SANS_D) },
        { id: 'sansbold',     cat: 'fonts',      name: 'Sans Bold',         fn: mapWith(SANSB_U,   SANSB_L,   SANSB_D) },
        { id: 'sansitalic',   cat: 'fonts',      name: 'Sans Italic',       fn: mapWith(SANSI_U,   SANSI_L,   SANS_D) },
        { id: 'sansbi',       cat: 'fonts',      name: 'Sans Bold Italic',  fn: mapWith(SANSBI_U,  SANSBI_L,  SANSB_D) },
        { id: 'script',       cat: 'fonts',      name: 'Script',            fn: mapWith(SCRIPT_U,  SCRIPT_L,  BOLD_D) },
        { id: 'boldscript',   cat: 'fonts',      name: 'Bold Script',       fn: mapWith(BSCRIPT_U, BSCRIPT_L, BOLD_D) },
        { id: 'fraktur',      cat: 'fonts',      name: 'Fraktur',           fn: mapWith(FRAK_U,    FRAK_L,    BOLD_D) },
        { id: 'boldfraktur',  cat: 'fonts',      name: 'Bold Fraktur',      fn: mapWith(BFRAK_U,   BFRAK_L,   BOLD_D) },
        { id: 'doublestruck', cat: 'fonts',      name: 'Double-struck',     fn: mapWith(DSTRK_U,   DSTRK_L,   DSTRK_D) },
        { id: 'monospace',    cat: 'fonts',      name: 'Monospace',         fn: mapWith(MONO_U,    MONO_L,    MONO_D) },

        // ═══ Boxed (5) ════════════════════════════════════
        { id: 'bubble',       cat: 'boxed',      name: 'Bubble',            fn: mapWith(BUBBLE_U,  BUBBLE_L,  BUBBLE_D) },
        { id: 'negcircle',    cat: 'boxed',      name: 'Filled Bubble',     fn: mapWith(NEGCIRC_U, NEGCIRC_U, NEGCIRC_D) },
        { id: 'square',       cat: 'boxed',      name: 'Square',            fn: mapWith(SQUARE_U,  SQUARE_U) },
        { id: 'negsquare',    cat: 'boxed',      name: 'Negative Square',   fn: mapWith(NEGSQ_U,   NEGSQ_U) },
        { id: 'parenthesized',cat: 'boxed',      name: 'Parenthesized',     fn: mapWith(PAREN_U,   PAREN_L,   PAREN_D) },

        // ═══ Wide & Compact (3) ══════════════════════════
        { id: 'wide',         cat: 'wide',       name: 'Wide / Vaporwave',  fn: fullwidth },
        { id: 'tiny',         cat: 'wide',       name: 'Tiny',              fn: tiny },
        { id: 'subscript',    cat: 'wide',       name: 'Subscript',         fn: subscript },

        // ═══ Flipped (3) ═════════════════════════════════
        { id: 'upsidedown',   cat: 'flipped',    name: 'Upside Down',       fn: upsideDown },
        { id: 'mirror',       cat: 'flipped',    name: 'Flipped in Place',  fn: mirror },
        { id: 'reversed',     cat: 'flipped',    name: 'Reversed',          fn: reversed },

        // ═══ Decorated (8) ══════════════════════════════
        { id: 'strike',       cat: 'decorated',  name: 'Strikethrough',     fn: combine('̶') },
        { id: 'doublestrike', cat: 'decorated',  name: 'Double Strike',     fn: combine('̿') },
        { id: 'slashthrough', cat: 'decorated',  name: 'Slash through',     fn: combine('̸') },
        { id: 'underline',    cat: 'decorated',  name: 'Underline',         fn: combine('̲') },
        { id: 'doubleunder',  cat: 'decorated',  name: 'Double Underline',  fn: combine('̳') },
        { id: 'overline',     cat: 'decorated',  name: 'Overline',          fn: combine('̅') },
        { id: 'tildeover',    cat: 'decorated',  name: 'Tilde Over',        fn: combine('̃') },
        { id: 'dotunder',     cat: 'decorated',  name: 'Dot Under',         fn: combine('̣') },

        // ═══ Glitch (3) ══════════════════════════════════
        { id: 'zalgo-light',  cat: 'glitch',     name: 'Zalgo Light',       fn: (t) => zalgo(t, 'light') },
        { id: 'zalgo-medium', cat: 'glitch',     name: 'Zalgo Medium',      fn: (t) => zalgo(t, 'medium') },
        { id: 'zalgo-heavy',  cat: 'glitch',     name: 'Zalgo Heavy',       fn: (t) => zalgo(t, 'heavy') },

        // ═══ Cases (10) ══════════════════════════════════
        { id: 'upper',        cat: 'cases',      name: 'UPPERCASE',         fn: upper },
        { id: 'lower',        cat: 'cases',      name: 'lowercase',         fn: lower },
        { id: 'title',        cat: 'cases',      name: 'Title Case',        fn: titleCase },
        { id: 'alt',          cat: 'cases',      name: 'aLtErNaTiNg',       fn: altCase },
        { id: 'altR',         cat: 'cases',      name: 'AlTeRnAtInG (R)',   fn: altCaseR },
        { id: 'random-case',  cat: 'cases',      name: 'RaNdOm cAsE',       fn: randomCase },
        { id: 'inverse',      cat: 'cases',      name: 'iNvErSe cAsE',      fn: inverseCase },
        { id: 'snake',        cat: 'cases',      name: 'snake_case',        fn: snakeCase },
        { id: 'kebab',        cat: 'cases',      name: 'kebab-case',        fn: kebabCase },
        { id: 'dotcase',      cat: 'cases',      name: 'dot.case',          fn: dotCase },
        { id: 'screamsnake',  cat: 'cases',      name: 'SCREAMING_SNAKE',   fn: screamingSnake },

        // ═══ Separators (15) ═════════════════════════════
        ...[
            ['sep-space',    'Spaced',          ' '],
            ['sep-em',       'Wide Spaced',     '　'],
            ['sep-dot',      'Dotted',          '·'],
            ['sep-bullet',   'Bulleted',        '•'],
            ['sep-period',   'Period sep',      '.'],
            ['sep-dash',     'Dashed',          '-'],
            ['sep-under',    'Underscore sep',  '_'],
            ['sep-tilde',    'Tilde sep',       '~'],
            ['sep-pipe',     'Pipe sep',        '|'],
            ['sep-equal',    'Equal sep',       '='],
            ['sep-star',     'Star sep ★',      '★'],
            ['sep-heart',    'Heart sep ♥',     '♥'],
            ['sep-sparkle',  'Sparkle sep ✨',   '✨'],
            ['sep-diamond',  'Diamond sep ♦',   '♦'],
            ['sep-arrow',    'Arrow sep ➤',     '➤'],
        ].map(([id, name, c]) => ({ id, cat: 'separators', name, fn: S(c) })),

        // ═══ Wrappers (44 — decorative bookends) ═════════
        ...[
            ['wrap-sparkle',   '✨ Sparkles ✨',         '✨', '✨'],
            ['wrap-heart',     '♥ Heart ♥',             '♥', '♥'],
            ['wrap-blackheart','❤ Red Heart ❤',         '❤', '❤'],
            ['wrap-loveheart', '♡ Soft Heart ♡',        '♡', '♡'],
            ['wrap-star',      '★ Star ★',              '★', '★'],
            ['wrap-starlight', '☆ Light Star ☆',        '☆', '☆'],
            ['wrap-pointstar', '✦ Pointed ✦',           '✦', '✦'],
            ['wrap-rotstar',   '✯ Rotating ✯',          '✯', '✯'],
            ['wrap-circstar',  '✰ Bordered ✰',          '✰', '✰'],
            ['wrap-eightstar', '✷ 8-Point ✷',           '✷', '✷'],
            ['wrap-fire',      '🔥 Fire 🔥',             '🔥', '🔥'],
            ['wrap-skull',     '💀 Skull 💀',            '💀', '💀'],
            ['wrap-lightning', '⚡ Lightning ⚡',          '⚡', '⚡'],
            ['wrap-flower',    '🌸 Cherry 🌸',           '🌸', '🌸'],
            ['wrap-rose',      '🌹 Rose 🌹',             '🌹', '🌹'],
            ['wrap-blossom',   '🌺 Blossom 🌺',          '🌺', '🌺'],
            ['wrap-moon',      '🌙 Moon 🌙',             '🌙', '🌙'],
            ['wrap-saturn',    '🪐 Saturn 🪐',           '🪐', '🪐'],
            ['wrap-galaxy',    '🌌 Galaxy 🌌',           '🌌', '🌌'],
            ['wrap-glowstar',  '🌟 Glow ★',              '🌟', '🌟'],
            ['wrap-ribbon',    '🎀 Ribbon 🎀',           '🎀', '🎀'],
            ['wrap-crown',     '👑 Crown 👑',            '👑', '👑'],
            ['wrap-crystal',   '🔮 Crystal 🔮',          '🔮', '🔮'],
            ['wrap-gem',       '💎 Gem 💎',              '💎', '💎'],
            ['wrap-cross',     '† Cross †',              '†', '†'],
            ['wrap-orncross',  '✟ Ornate Cross ✟',       '✟', '✟'],
            ['wrap-asterisk',  '⋆ Soft asterisk ⋆',      '⋆', '⋆'],
            ['wrap-pinwheel',  '❉ Pinwheel ❉',          '❉', '❉'],
            ['wrap-petals',    '❀ White Petal ❀',       '❀', '❀'],
            ['wrap-bloom',     '✿ Black Petal ✿',       '✿', '✿'],
            ['wrap-six',       '❃ Six-petal ❃',          '❃', '❃'],
            ['wrap-fleur',     '⚜ Fleur-de-lis ⚜',       '⚜', '⚜'],
            ['wrap-diamond',   '◆ Diamond ◆',            '◆', '◆'],
            ['wrap-emptydiam', '◇ Empty Diamond ◇',      '◇', '◇'],
            ['wrap-bullseye',  '◉ Bullseye ◉',           '◉', '◉'],
            ['wrap-jp',        '「 Japanese 」',          '「', '」'],
            ['wrap-jpdouble',  '『 Double JP 』',         '『', '』'],
            ['wrap-jpheavy',   '【 Heavy JP 】',          '【', '】'],
            ['wrap-paren',     '⟨ Angle ⟩',              '⟨', '⟩'],
            ['wrap-trib',      '⫷ Triple ⫸',             '⫷', '⫸'],
            ['wrap-curly',     '⊰ Curly ⊱',              '⊰', '⊱'],
            ['wrap-arrowhead', '➢ Arrow ➢',              '➢', '➢'],
            ['wrap-tridarrow', '─➤ {} ⩹─',               '─➤', '⩹─'],
            ['wrap-aesthetic', '⋆˚｡⋆ {} ⋆｡˚⋆',          '⋆˚｡⋆', '⋆｡˚⋆'],
            ['wrap-sparkle2',  '✧･ﾟ {} ﾟ･✧',            '✧･ﾟ', 'ﾟ･✧'],
            ['wrap-tribang',   '◢◤ {} ◥◣',              '◢◤', '◥◣'],
            ['wrap-crescent',  '☾ Moon ☽',               '☾', '☽'],
            ['wrap-snowflake', '❄ Snow ❄',               '❄', '❄'],
            ['wrap-cherry',    '🍒 Cherry 🍒',           '🍒', '🍒'],
            ['wrap-butterfly', '🦋 Butterfly 🦋',        '🦋', '🦋'],
        ].map(([id, name, l, r]) => ({ id, cat: 'wrappers', name, fn: W(l, r) })),
    ];

    /* ════════════════════════════════════════
       CATEGORIES (for tab filter)
       ════════════════════════════════════════ */

    const CATEGORIES = [
        { id: 'all',        name: 'All',        emoji: '✨' },
        { id: 'fonts',      name: 'Fonts',      emoji: '𝐀' },
        { id: 'boxed',      name: 'Boxed',      emoji: 'Ⓐ' },
        { id: 'wide',       name: 'Wide / Tiny', emoji: 'Ｗ' },
        { id: 'flipped',    name: 'Flipped',    emoji: '↺' },
        { id: 'decorated',  name: 'Decorated',  emoji: 'A̲' },
        { id: 'glitch',     name: 'Glitch',     emoji: 'Z̷' },
        { id: 'cases',      name: 'Cases',      emoji: 'aA' },
        { id: 'separators', name: 'Separators', emoji: 'a·b' },
        { id: 'wrappers',   name: 'Wrappers',   emoji: '✨' },
    ];

    /* ════════════════════════════════════════
       RENDER + UI
       ════════════════════════════════════════ */

    const input    = document.getElementById('wt-input');
    const charCnt  = document.querySelector('[data-char-count]');
    const grid     = document.querySelector('[data-wt-results]');
    const toastEl  = document.querySelector('[data-copy-toast]');
    const tabsEl   = document.querySelector('[data-wt-tabs]');
    const searchEl = document.querySelector('[data-wt-search]');
    const totalEl  = document.querySelector('[data-style-total]');
    const visibleEl= document.querySelector('[data-style-visible]');

    const cardEls = new Map();
    let activeCat = 'all';
    let searchTerm = '';

    const buildTabs = () => {
        if (!tabsEl) return;
        tabsEl.innerHTML = '';
        CATEGORIES.forEach(cat => {
            const count = cat.id === 'all' ? STYLES.length : STYLES.filter(s => s.cat === cat.id).length;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'wt-tab' + (cat.id === activeCat ? ' active' : '');
            btn.dataset.cat = cat.id;
            btn.innerHTML = `<span class="wt-tab-em">${cat.emoji}</span><span>${cat.name}</span><span class="wt-tab-count">${count}</span>`;
            btn.addEventListener('click', () => {
                activeCat = cat.id;
                tabsEl.querySelectorAll('.wt-tab').forEach(t => t.classList.remove('active'));
                btn.classList.add('active');
                applyFilter();
            });
            tabsEl.appendChild(btn);
        });
    };

    const buildCards = () => {
        grid.innerHTML = '';
        STYLES.forEach(style => {
            const card = document.createElement('button');
            card.type = 'button';
            card.className = 'wt-card';
            card.dataset.styleId = style.id;
            card.dataset.cat = style.cat;
            card.dataset.searchName = style.name.toLowerCase();
            card.innerHTML = `
                <div class="wt-card-head">
                    <span class="wt-style-name">${style.name}</span>
                    <span class="wt-copy-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    </span>
                </div>
                <div class="wt-preview" data-preview></div>
            `;
            grid.appendChild(card);
            cardEls.set(style.id, { card, preview: card.querySelector('[data-preview]') });
        });
        if (totalEl) totalEl.textContent = STYLES.length;
    };

    const applyFilter = () => {
        let visible = 0;
        STYLES.forEach(style => {
            const refs = cardEls.get(style.id);
            if (!refs) return;
            const inCat   = activeCat === 'all' || style.cat === activeCat;
            const inSearch = !searchTerm || refs.card.dataset.searchName.includes(searchTerm);
            const show = inCat && inSearch;
            refs.card.hidden = !show;
            if (show) visible++;
        });
        if (visibleEl) visibleEl.textContent = visible;
    };

    const update = () => {
        const text = input.value;
        charCnt.textContent = text.length;
        STYLES.forEach(style => {
            const refs = cardEls.get(style.id);
            if (!refs) return;
            try {
                refs.preview.textContent = style.fn(text || '') || '​';
            } catch (_) {
                refs.preview.textContent = text;
            }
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

    grid.addEventListener('click', async (e) => {
        const card = e.target.closest('.wt-card');
        if (!card) return;
        const style = STYLES.find(s => s.id === card.dataset.styleId);
        if (!style) return;
        const text = style.fn(input.value || '');
        await copyText(text);
        card.classList.add('copied');
        setTimeout(() => card.classList.remove('copied'), 700);
        showToast(`✓ ${style.name} copied`);
    });

    input.addEventListener('input', update);

    document.querySelector('[data-action="clear"]')?.addEventListener('click', () => {
        input.value = '';
        update();
        input.focus();
    });

    searchEl?.addEventListener('input', () => {
        searchTerm = searchEl.value.trim().toLowerCase();
        applyFilter();
    });

    document.querySelector('[data-action="copy-all"]')?.addEventListener('click', async () => {
        // Copy only the currently-visible styles
        const visibleStyles = STYLES.filter(s => {
            const c = cardEls.get(s.id);
            return c && !c.card.hidden;
        });
        if (!visibleStyles.length) return;
        const text = visibleStyles.map(s => `${s.name}: ${s.fn(input.value || '')}`).join('\n');
        await copyText(text);
        showToast(`Copied ${visibleStyles.length} styles`);
    });

    /* ════════════════════════════════════════
       SHARE
       ════════════════════════════════════════ */

    const buildShareText = () => {
        const original = input.value || '';
        if (!original) return '';
        const picks = ['bold','italic','script','fraktur','doublestruck','bubble','wide','upsidedown'];
        const lines = picks.map(id => {
            const s = STYLES.find(x => x.id === id);
            return s ? `${s.name}: ${s.fn(original)}` : '';
        }).filter(Boolean);
        return [
            `✨ Weird text:`, ``, ...lines, ``,
            `Make yours: ${window.location.href.split('?')[0]}`,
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
        if (!input.value.trim()) {
            showToast('Type something first');
            return;
        }
        const text = buildShareText();
        if (navigator.share) {
            try { await navigator.share({ title: 'Weird Text', text }); return; }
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

    buildTabs();
    buildCards();
    update();
    applyFilter();
})();
