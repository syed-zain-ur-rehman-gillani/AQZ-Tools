<?php
/**
 * Blog data layer.
 *
 * This file is the single source of truth for categories, subcategories and posts.
 * Designed so that every field maps cleanly to a database column when you migrate
 * to MySQL — at that point this file becomes a thin wrapper around PDO queries
 * and nothing else needs to change.
 *
 * Conventions:
 *   - All slugs are kebab-case, lowercase, URL-safe.
 *   - All dates are ISO-8601 (YYYY-MM-DD).
 *   - `subcategory` is optional — posts can belong to a category without a sub.
 *   - `featured = true` marks posts eligible for the homepage / blog hero spot.
 */

require_once __DIR__ . '/config.php';

/* ════════════════════════════════════════
   CATEGORIES (with nested subcategories)
   ════════════════════════════════════════ */

/* ════════════════════════════════════════
   CURRENCIES (used by all financial tools)
   Add a new entry here → it appears in every
   tool's currency dropdown automatically.
   ════════════════════════════════════════ */

$CURRENCIES = [
    'Common' => [
        'USD' => ['symbol' => '$',     'name' => 'US Dollar'],
        'EUR' => ['symbol' => '€',     'name' => 'Euro'],
        'GBP' => ['symbol' => '£',     'name' => 'British Pound'],
        'CAD' => ['symbol' => 'C$',    'name' => 'Canadian Dollar'],
        'AUD' => ['symbol' => 'A$',    'name' => 'Australian Dollar'],
    ],
    'Middle East & Gulf' => [
        'SAR' => ['symbol' => 'SAR ',  'name' => 'Saudi Riyal'],
        'AED' => ['symbol' => 'AED ',  'name' => 'UAE Dirham'],
        'KWD' => ['symbol' => 'KD ',   'name' => 'Kuwaiti Dinar'],
        'QAR' => ['symbol' => 'QR ',   'name' => 'Qatari Riyal'],
        'OMR' => ['symbol' => 'OMR ',  'name' => 'Omani Rial'],
        'BHD' => ['symbol' => 'BD ',   'name' => 'Bahraini Dinar'],
        'JOD' => ['symbol' => 'JD ',   'name' => 'Jordanian Dinar'],
        'IQD' => ['symbol' => 'IQD ',  'name' => 'Iraqi Dinar'],
        'IRR' => ['symbol' => 'IRR ',  'name' => 'Iranian Rial'],
        'YER' => ['symbol' => 'YER ',  'name' => 'Yemeni Rial'],
        'LBP' => ['symbol' => 'LBP ',  'name' => 'Lebanese Pound'],
        'TRY' => ['symbol' => '₺',     'name' => 'Turkish Lira'],
    ],
    'South Asia' => [
        'PKR' => ['symbol' => 'Rs ',   'name' => 'Pakistani Rupee'],
        'INR' => ['symbol' => '₹',     'name' => 'Indian Rupee'],
        'BDT' => ['symbol' => '৳',     'name' => 'Bangladeshi Taka'],
        'AFN' => ['symbol' => '؋ ',    'name' => 'Afghan Afghani'],
        'LKR' => ['symbol' => 'LKR ',  'name' => 'Sri Lankan Rupee'],
    ],
    'Southeast Asia' => [
        'IDR' => ['symbol' => 'Rp ',   'name' => 'Indonesian Rupiah'],
        'MYR' => ['symbol' => 'RM ',   'name' => 'Malaysian Ringgit'],
        'SGD' => ['symbol' => 'S$',    'name' => 'Singapore Dollar'],
        'BND' => ['symbol' => 'B$',    'name' => 'Brunei Dollar'],
    ],
    'Africa' => [
        'EGP' => ['symbol' => 'E£ ',   'name' => 'Egyptian Pound'],
        'NGN' => ['symbol' => '₦',     'name' => 'Nigerian Naira'],
        'MAD' => ['symbol' => 'MAD ',  'name' => 'Moroccan Dirham'],
        'DZD' => ['symbol' => 'DA ',   'name' => 'Algerian Dinar'],
        'TND' => ['symbol' => 'DT ',   'name' => 'Tunisian Dinar'],
        'LYD' => ['symbol' => 'LD ',   'name' => 'Libyan Dinar'],
        'SDG' => ['symbol' => 'SDG ',  'name' => 'Sudanese Pound'],
        'SOS' => ['symbol' => 'SOS ',  'name' => 'Somali Shilling'],
        'ZAR' => ['symbol' => 'R ',    'name' => 'South African Rand'],
    ],
    'Central Asia' => [
        'KZT' => ['symbol' => '₸',     'name' => 'Kazakhstani Tenge'],
        'UZS' => ['symbol' => 'UZS ',  'name' => 'Uzbekistani Som'],
        'AZN' => ['symbol' => '₼',     'name' => 'Azerbaijani Manat'],
    ],
];


$CATEGORIES = [

    'islamic' => [
        'name'        => 'Islamic Guides',
        'short'       => 'Islamic',
        'emoji'       => '🕌',
        'color'       => 'primary',
        'description' => 'Guides on Islamic practices — Zakat, Ramadan, Qurbani, prayer times, and more.',
        'meta_title'  => 'Islamic Guides & Tutorials',
        'meta_desc'   => 'Authoritative guides on Zakat calculation, Ramadan preparation, Qurbani rules, and Islamic finance — written for clarity and correctness.',
        'subcategories' => [
            'zakat'     => ['name' => 'Zakat',     'emoji' => '💰', 'description' => 'Zakat calculation, nisab, and rules.'],
            'ramadan'   => ['name' => 'Ramadan',   'emoji' => '🌙', 'description' => 'Sehri & iftar timings, fasting rules, and preparation.'],
            'qurbani'   => ['name' => 'Qurbani',   'emoji' => '🐑', 'description' => 'Eid ul Adha sacrifice rules, shares, and pricing.'],
            'fitrana'   => ['name' => 'Fitrana',   'emoji' => '🌾', 'description' => 'Zakat ul Fitr — what, when, and how much.'],
            'prayer'    => ['name' => 'Prayer',    'emoji' => '🕋', 'description' => 'Salah times, qibla direction, and prayer guides.'],
        ],
    ],

    'generators' => [
        'name'        => 'Generator Tools',
        'short'       => 'Generators',
        'emoji'       => '🎨',
        'color'       => 'rose',
        'description' => 'Tutorials and inspiration for every generator on AQZTools.',
        'meta_title'  => 'Generator Tool Guides',
        'meta_desc'   => 'Tips and tutorials for gamertag, Instagram bio, weird text, emoji, and TikTok username generators.',
        'subcategories' => [
            'gamertag'   => ['name' => 'Gamertag',   'emoji' => '🎮', 'description' => 'Gaming usernames that stand out.'],
            'instagram'  => ['name' => 'Instagram',  'emoji' => '📸', 'description' => 'Bio templates, captions, and aesthetic ideas.'],
            'tiktok'     => ['name' => 'TikTok',     'emoji' => '🎵', 'description' => 'Username and bio inspiration for creators.'],
            'text-style' => ['name' => 'Text Styles','emoji' => '🔠', 'description' => 'Weird text, old English, fancy fonts.'],
        ],
    ],

    'educational' => [
        'name'        => 'Educational',
        'short'       => 'Educational',
        'emoji'       => '📚',
        'color'       => 'accent',
        'description' => 'Long-form explainers that go deep on the why behind each tool.',
        'meta_title'  => 'Educational Guides',
        'meta_desc'   => 'Deep-dive explainers on the concepts behind our tools — from nisab thresholds to fasting science.',
        'subcategories' => [
            'finance'    => ['name' => 'Islamic Finance', 'emoji' => '⚖️', 'description' => 'Nisab, halal investing, and financial fiqh.'],
            'concepts'   => ['name' => 'Concepts',        'emoji' => '💡', 'description' => 'Foundational knowledge made simple.'],
        ],
    ],

    'tips' => [
        'name'        => 'Tips & Tricks',
        'short'       => 'Tips',
        'emoji'       => '💡',
        'color'       => 'warm',
        'description' => 'Quick wins, shortcuts, and pro tips for power users.',
        'meta_title'  => 'Tips & Tricks',
        'meta_desc'   => 'Short, punchy tips to get more out of every AQZTools utility.',
        'subcategories' => [
            'workflow'   => ['name' => 'Workflow',  'emoji' => '⚡', 'description' => 'Save time with smarter habits.'],
            'mistakes'   => ['name' => 'Mistakes',  'emoji' => '🚫', 'description' => 'Common pitfalls and how to avoid them.'],
        ],
    ],

];


/* ════════════════════════════════════════
   POSTS
   ════════════════════════════════════════ */

$POSTS = [

    [
        'slug'        => 'how-to-calculate-zakat-2026',
        'title'       => 'How to Calculate Zakat: The Complete Step-by-Step Guide for 2026',
        'excerpt'     => 'Everything you need to know about calculating Zakat correctly — from nisab thresholds (gold vs silver) to handling cash, savings, gold jewelry, business assets, and investments. Includes worked examples and pitfalls to avoid.',
        'category'    => 'islamic',
        'subcategory' => 'zakat',
        'author'      => 'AQZ Team',
        'date'        => '2026-04-15',
        'updated'     => '2026-04-22',
        'read_time'   => 12,
        'word_count'  => 2400,
        'emoji'       => '🕌',
        'image'       => 'https://picsum.photos/seed/zakat-2026/1200/675',
        'thumb_variant' => 1,
        'featured'    => true,
        'tags'        => ['zakat', 'nisab', 'islamic finance', 'gold', 'silver'],
        'views'       => 1240,
        'comments'    => 24,
        'faq'         => [
            ['q' => 'When is Zakat due?',
             'a' => 'Zakat becomes due when your wealth reaches or exceeds the nisab threshold and a full lunar (Hijri) year passes while you continuously hold that wealth. Many Muslims pay during Ramadan to maximise reward, but any time of year is valid.'],
            ['q' => 'Should I use the gold or silver nisab?',
             'a' => 'The silver nisab (~612g) is lower, so it makes more people liable for Zakat — many scholars recommend it for that reason. Some prefer gold (~87.48g) for individual wealth. Pick one and apply it consistently.'],
            ['q' => 'Do I pay Zakat on my gold jewelry?',
             'a' => 'Most schools say yes — if its weight exceeds the nisab. The Hanafi school includes all gold jewelry; some other schools exempt items in regular personal use. When in doubt, include it.'],
            ['q' => 'Can I split my Zakat across multiple recipients?',
             'a' => 'Yes — there is no rule requiring a single recipient. You can divide your Zakat across as many eligible people or causes as you wish, as long as the recipients fall within the eight categories described in Surah At-Tawbah 9:60.'],
            ['q' => 'What if I miss paying Zakat from previous years?',
             'a' => 'You should calculate and pay the Zakat owed for each missed year retroactively. Estimate as accurately as possible based on what you held at the time, and pay it as soon as you can. Sincere intention to make up missed Zakat is essential.'],
        ],
    ],
    [
        'slug'        => 'what-is-nisab-gold-vs-silver',
        'title'       => 'What is Nisab? Gold vs Silver Threshold Explained',
        'excerpt'     => 'Learn the difference between gold and silver nisab and which one to use for your Zakat calculation — with the reasoning behind both schools of thought.',
        'category'    => 'educational',
        'subcategory' => 'finance',
        'author'      => 'AQZ Team',
        'date'        => '2026-04-10',
        'updated'     => '2026-04-10',
        'read_time'   => 5,
        'word_count'  => 1100,
        'emoji'       => '⚖️',
        'image'       => 'https://picsum.photos/seed/nisab-gold/800/450',
        'thumb_variant' => 1,
        'featured'    => false,
        'tags'        => ['nisab', 'zakat', 'gold', 'silver'],
        'views'       => 820,
        'comments'    => 11,
    ],
    [
        'slug'        => '5-common-mistakes-calculating-zakat',
        'title'       => '5 Common Mistakes While Calculating Zakat',
        'excerpt'     => 'Avoid these common errors that many Muslims make when calculating their annual Zakat — including the most frequent miscalculation we see.',
        'category'    => 'tips',
        'subcategory' => 'mistakes',
        'author'      => 'AQZ Team',
        'date'        => '2026-04-08',
        'updated'     => '2026-04-08',
        'read_time'   => 6,
        'word_count'  => 1300,
        'emoji'       => '💡',
        'image'       => 'https://picsum.photos/seed/zakat-mistakes/800/450',
        'thumb_variant' => 2,
        'featured'    => false,
        'tags'        => ['zakat', 'mistakes', 'tips'],
        'views'       => 640,
        'comments'    => 8,
    ],
    [
        'slug'        => 'ramadan-2027-calendar-worldwide',
        'title'       => 'Ramadan 2027 Calendar: Sehri & Iftar Times Worldwide',
        'excerpt'     => 'Complete sehri and iftar timings for major cities worldwide, plus a printable calendar and preparation checklist.',
        'category'    => 'islamic',
        'subcategory' => 'ramadan',
        'author'      => 'AQZ Team',
        'date'        => '2026-04-05',
        'updated'     => '2026-04-25',
        'read_time'   => 10,
        'word_count'  => 2000,
        'emoji'       => '🌙',
        'image'       => 'https://picsum.photos/seed/ramadan-2027/800/450',
        'thumb_variant' => 3,
        'featured'    => false,
        'tags'        => ['ramadan', 'sehri', 'iftar', 'calendar'],
        'views'       => 980,
        'comments'    => 17,
    ],
    [
        'slug'        => 'perfect-gamertag-2026-tips',
        'title'       => 'How to Create the Perfect Gamertag in 2026: Tips & Ideas',
        'excerpt'     => 'From short and snappy to legendary names — learn the science behind a memorable gamertag and how to check availability across platforms.',
        'category'    => 'generators',
        'subcategory' => 'gamertag',
        'author'      => 'AQZ Team',
        'date'        => '2026-04-02',
        'updated'     => '2026-04-02',
        'read_time'   => 7,
        'word_count'  => 1500,
        'emoji'       => '🎮',
        'image'       => 'https://picsum.photos/seed/gamertag-2026/800/450',
        'thumb_variant' => 1,
        'featured'    => false,
        'tags'        => ['gamertag', 'gaming', 'username'],
        'views'       => 720,
        'comments'    => 6,
    ],
    [
        'slug'        => '15-aesthetic-instagram-bio-ideas',
        'title'       => '15 Aesthetic Instagram Bio Ideas That Actually Convert',
        'excerpt'     => 'Stand out with these tested bio templates designed to grow followers and engagement — for creators, brands, and personal accounts.',
        'category'    => 'generators',
        'subcategory' => 'instagram',
        'author'      => 'AQZ Team',
        'date'        => '2026-03-28',
        'updated'     => '2026-03-28',
        'read_time'   => 4,
        'word_count'  => 900,
        'emoji'       => '📸',
        'image'       => 'https://picsum.photos/seed/insta-bio/800/450',
        'thumb_variant' => 2,
        'featured'    => false,
        'tags'        => ['instagram', 'bio', 'social media'],
        'views'       => 1530,
        'comments'    => 31,
    ],
    [
        'slug'        => 'qurbani-2026-rules-shares-cost',
        'title'       => 'Qurbani 2026: Rules, Shares & How to Calculate Cost',
        'excerpt'     => 'A complete guide to Qurbani — eligibility, animal selection, sharing rules, and budgeting for Eid ul Adha.',
        'category'    => 'islamic',
        'subcategory' => 'qurbani',
        'author'      => 'AQZ Team',
        'date'        => '2026-03-25',
        'updated'     => '2026-03-25',
        'read_time'   => 8,
        'word_count'  => 1700,
        'emoji'       => '🐑',
        'image'       => 'https://picsum.photos/seed/qurbani-2026/800/450',
        'thumb_variant' => 3,
        'featured'    => false,
        'tags'        => ['qurbani', 'eid', 'islamic'],
        'views'       => 410,
        'comments'    => 4,
    ],
    [
        'slug'        => 'why-random-emojis-stop-the-scroll',
        'title'       => 'Why Random Emojis Make Your Captions Stop the Scroll',
        'excerpt'     => 'A short read on emoji psychology and how randomness adds personality to your posts.',
        'category'    => 'tips',
        'subcategory' => 'workflow',
        'author'      => 'AQZ Team',
        'date'        => '2026-03-20',
        'updated'     => '2026-03-20',
        'read_time'   => 3,
        'word_count'  => 700,
        'emoji'       => '🎨',
        'image'       => 'https://picsum.photos/seed/random-emojis/800/450',
        'thumb_variant' => 1,
        'featured'    => false,
        'tags'        => ['emoji', 'social media', 'tips'],
        'views'       => 290,
        'comments'    => 2,
    ],
    [
        'slug'        => 'fitrana-vs-zakat-difference',
        'title'       => 'Fitrana vs Zakat: Understanding the Difference',
        'excerpt'     => 'Two essential charitable obligations explained — when, how much, and to whom. Includes a side-by-side comparison.',
        'category'    => 'educational',
        'subcategory' => 'finance',
        'author'      => 'AQZ Team',
        'date'        => '2026-03-15',
        'updated'     => '2026-03-15',
        'read_time'   => 9,
        'word_count'  => 1900,
        'emoji'       => '💰',
        'image'       => 'https://picsum.photos/seed/fitrana-zakat/800/450',
        'thumb_variant' => 2,
        'featured'    => false,
        'tags'        => ['fitrana', 'zakat', 'islamic finance'],
        'views'       => 510,
        'comments'    => 9,
    ],
    [
        'slug'        => 'old-english-text-where-to-use',
        'title'       => 'Old English Text: Where to Use It (and Where Not To)',
        'excerpt'     => 'Tasteful ways to use medieval-style fonts in your bios, headings, and brand names — without looking dated.',
        'category'    => 'generators',
        'subcategory' => 'text-style',
        'author'      => 'AQZ Team',
        'date'        => '2026-03-10',
        'updated'     => '2026-03-10',
        'read_time'   => 5,
        'word_count'  => 1100,
        'emoji'       => '🏰',
        'image'       => 'https://picsum.photos/seed/old-english/800/450',
        'thumb_variant' => 3,
        'featured'    => false,
        'tags'        => ['old english', 'fonts', 'design'],
        'views'       => 230,
        'comments'    => 1,
    ],

];

/*
 * To use a real uploaded image instead of a Picsum placeholder:
 *   1. Drop the image into /uploads/posts/ (e.g. /uploads/posts/zakat.jpg)
 *   2. Set 'image' => '/uploads/posts/zakat.jpg' on the post
 * The post_image() helper will detect local paths and serve them via url().
 */


/* ════════════════════════════════════════
   TOOLS REGISTRY — seed for database/tools.json

   Each entry holds everything the public site + admin need to render and
   serve a tool: display name, tile copy, SEO meta, URL slug, file path,
   category, status. Slug + file together define routing — when slug
   changes in admin, .htaccess is auto-regenerated.

   Keys:
     id            machine name (initially same as slug)
     name          card / page heading
     tagline       short copy on the homepage tile
     emoji         display emoji
     category      islamic | generators | health
     file          path under /tools/<category>/ (without leading slash)
     slug          URL slug (without .php) — admin-editable
     meta_title    page <title>
     meta_desc     meta description
     meta_keys     meta keywords (comma separated)
     body_class    body element class (controls theme)
     pill          'hot' | 'pop' | 'new' | null
     status        'active' | 'inactive'
     sort_order    integer for display order within category
   ════════════════════════════════════════ */

$TOOLS = [

    // ── ISLAMIC ───────────────────────────────────────────
    'zakat-calculator' => [
        'id'         => 'zakat-calculator',
        'name'       => 'Zakat Calculator',
        'tagline'    => 'Calculate annual zakat on gold, silver, cash & savings.',
        'emoji'      => '💰',
        'category'   => 'islamic',
        'file'       => 'islamic/zakat-calculator.php',
        'slug'       => 'zakat-calculator',
        'meta_title' => 'Zakat Calculator 2026 — Calculate Your Annual Zakat',
        'meta_desc'  => 'Free online Zakat calculator. Calculate Zakat on cash, gold, silver, investments, and business assets. Supports gold/silver nisab, multiple currencies, and saves your data privately in your browser.',
        'meta_keys'  => 'zakat calculator, calculate zakat, nisab calculator, zakat on gold, zakat on silver, zakat 2026, islamic finance calculator',
        'body_class' => 'zakat-page',
        'pill'       => 'hot',
        'status'     => 'active',
        'sort_order' => 10,
    ],
    'ramadan-calendar' => [
        'id'         => 'ramadan-calendar',
        'name'       => 'Ramadan Calendar',
        'tagline'    => 'Sehri & Iftar timings for the holy month worldwide.',
        'emoji'      => '📆',
        'category'   => 'islamic',
        'file'       => 'islamic/ramadan-calendar.php',
        'slug'       => 'ramadan-calendar',
        'meta_title' => 'Ramadan Calendar — Sehri & Iftar Times for Any City',
        'meta_desc'  => 'Free Ramadan calendar with daily Sehri (Suhur) and Iftar (Maghrib) times for any city worldwide. Multiple calculation methods, Hijri dates, printable & shareable.',
        'meta_keys'  => 'ramadan calendar, sehri iftar times, ramadan timing, suhur iftar, prayer times ramadan, ramadan 2027, ramadan 1448',
        'body_class' => 'islamic-tool ramadan-calendar-page',
        'pill'       => 'pop',
        'status'     => 'active',
        'sort_order' => 20,
    ],
    'fasting-calculator' => [
        'id'         => 'fasting-calculator',
        'name'       => 'Fasting Calculator',
        'tagline'    => 'Calculate your fasting hours, minutes & total days.',
        'emoji'      => '🌙',
        'category'   => 'islamic',
        'file'       => 'islamic/fasting-calculator.php',
        'slug'       => 'fasting-calculator',
        'meta_title' => 'Fasting Calculator — Daily Hours, Ramadan Total & Fidya',
        'meta_desc'  => 'Calculate your daily fasting duration (Suhur to Iftar), total Ramadan fasting hours, days remaining, and Fidya for missed fasts. Free, private, works in any timezone.',
        'meta_keys'  => 'fasting calculator, ramadan hours, suhur to iftar, fidya calculator, fasting duration, ramadan 2026, ramadan 2027',
        'body_class' => 'islamic-tool fasting-page',
        'pill'       => 'new',
        'status'     => 'active',
        'sort_order' => 30,
    ],
    'ramadan-countdown' => [
        'id'         => 'ramadan-countdown',
        'name'       => 'Ramadan Countdown',
        'tagline'    => 'Days, hours & minutes remaining until next Ramadan.',
        'emoji'      => '⏳',
        'category'   => 'islamic',
        'file'       => 'islamic/ramadan-countdown.php',
        'slug'       => 'ramadan-countdown',
        'meta_title' => 'Ramadan Countdown 2027 — Days Until Ramadan',
        'meta_desc'  => 'Live countdown to the next Ramadan — days, hours, minutes, and seconds remaining. Free, accurate, with key dates of the holy month and add-to-calendar.',
        'meta_keys'  => 'ramadan countdown, days until ramadan, ramadan 2027, ramadan 1448, ramadan timer, when is ramadan',
        'body_class' => 'islamic-tool ramadan-page',
        'pill'       => null,
        'status'     => 'active',
        'sort_order' => 40,
    ],
    'fitrana-calculator' => [
        'id'         => 'fitrana-calculator',
        'name'       => 'Fitrana Calculator',
        'tagline'    => 'Calculate Zakat ul Fitr for your family before Eid.',
        'emoji'      => '🌙',
        'category'   => 'islamic',
        'file'       => 'islamic/fitrana-calculator.php',
        'slug'       => 'fitrana-calculator',
        'meta_title' => 'Fitrana Calculator — Zakat al-Fitr for Your Family',
        'meta_desc'  => 'Calculate Zakat al-Fitr (Fitrana) for your entire household before Eid prayer. Free, private, supports any currency. Includes regional rate guidance.',
        'meta_keys'  => 'fitrana calculator, zakat al fitr, sadaqat al fitr, fitrana 2026, eid charity, fitrana rate, zakat fitr per person',
        'body_class' => 'islamic-tool fitrana-page',
        'pill'       => null,
        'status'     => 'active',
        'sort_order' => 50,
    ],
    'qurbani-calculator' => [
        'id'         => 'qurbani-calculator',
        'name'       => 'Qurbani Calculator',
        'tagline'    => 'Calculate Qurbani share & cost for Eid ul Adha.',
        'emoji'      => '🐑',
        'category'   => 'islamic',
        'file'       => 'islamic/qurbani-calculator.php',
        'slug'       => 'qurbani-calculator',
        'meta_title' => 'Qurbani Calculator — Sheep, Goat, Cow & Camel Shares',
        'meta_desc'  => 'Calculate Qurbani / Udhiyah cost for Eid al-Adha. Mix sheep, goat, cow shares, camel and buffalo. Free, private, with realistic per-country prices and live currency conversion.',
        'meta_keys'  => 'qurbani calculator, udhiyah calculator, eid al adha sacrifice, qurbani 2026, cow share, sheep qurbani, goat qurbani, sacrifice cost',
        'body_class' => 'islamic-tool qurbani-page',
        'pill'       => null,
        'status'     => 'active',
        'sort_order' => 60,
    ],

    // ── GENERATORS ────────────────────────────────────────
    'gamertag-generator' => [
        'id'         => 'gamertag-generator',
        'name'       => 'Gamertag Generator',
        'tagline'    => 'Create unique gaming usernames for any platform.',
        'emoji'      => '🎮',
        'category'   => 'generators',
        'file'       => 'generators/gamertag-generator.php',
        'slug'       => 'gamertag-generator',
        'meta_title' => 'Gamertag Generator — Cool, Funny, Pro & Cute Names',
        'meta_desc'  => 'Free gamertag generator with 6 styles — Cool, Funny, Pro, Cute, Mythical and Classic. Customise length, numbers, and your name. Copy, favorite, share. Works on Xbox, PSN, Steam, Discord.',
        'meta_keys'  => 'gamertag generator, gaming username, xbox username, psn name, steam username, discord name, cool gamertag, funny gamertag, gamer name generator',
        'body_class' => 'generator-tool gamertag-page',
        'pill'       => 'hot',
        'status'     => 'active',
        'sort_order' => 10,
    ],
    'weird-text-generator' => [
        'id'         => 'weird-text-generator',
        'name'       => 'Weird Text Generator',
        'tagline'    => 'Generate weird, glitchy text for social media posts.',
        'emoji'      => '👽',
        'category'   => 'generators',
        'file'       => 'generators/weird-text-generator.php',
        'slug'       => 'weird-text-generator',
        'meta_title' => 'Weird Text Generator — 𝐁𝐨𝐥𝐝, 𝓢𝓬𝓻𝓲𝓹𝓽, Z̷a̷l̷g̷o̷ & 12+ Styles',
        'meta_desc'  => 'Free weird-text generator. Convert any text into 15+ Unicode styles — Bold, Italic, Script, Fraktur, Bubble, Square, Upside-down, Zalgo, Vaporwave & more. Click any style to copy.',
        'meta_keys'  => 'weird text generator, fancy text generator, unicode text, bold italic generator, zalgo text, upside down text, instagram fonts, tiktok fonts, discord fonts',
        'body_class' => 'generator-tool weird-text-page',
        'pill'       => 'pop',
        'status'     => 'active',
        'sort_order' => 20,
    ],
    'random-emoji-generator' => [
        'id'         => 'random-emoji-generator',
        'name'       => 'Random Emoji Generator',
        'tagline'    => 'Generate random emojis for posts, stories & captions.',
        'emoji'      => '🎨',
        'category'   => 'generators',
        'file'       => 'generators/random-emoji-generator.php',
        'slug'       => 'random-emoji-generator',
        'meta_title' => 'Random Emoji Generator — Faces, Hearts, Animals & 12 Categories',
        'meta_desc'  => 'Free random emoji generator. Pick a category — Faces, Hearts, Hands, Animals, Food, Nature, Aesthetic — and generate any quantity. Copy with one tap. Aesthetic combos included.',
        'meta_keys'  => 'random emoji generator, emoji picker, aesthetic emoji combos, instagram emoji, tiktok emoji, emoji bundle',
        'body_class' => 'generator-tool emoji-page',
        'pill'       => null,
        'status'     => 'active',
        'sort_order' => 30,
    ],
    'tiktok-username-generator' => [
        'id'         => 'tiktok-username-generator',
        'name'       => 'TikTok Username Generator',
        'tagline'    => 'Create catchy and unique TikTok usernames instantly.',
        'emoji'      => '🎵',
        'category'   => 'generators',
        'file'       => 'generators/tiktok-username-generator.php',
        'slug'       => 'tiktok-username-generator',
        'meta_title' => 'TikTok Username Generator — Aesthetic, Cute, Edgy & 11 Vibes',
        'meta_desc'  => 'Free TikTok username generator. 11 vibes — Aesthetic, Cute, Edgy, Funny, Gaming and more. Dots, underscores, numbers — fully customisable. Tap to check availability.',
        'meta_keys'  => 'tiktok username generator, tiktok name generator, aesthetic tiktok username, cute tiktok name, edgy tiktok handle, tiktok bio name, instagram username',
        'body_class' => 'generator-tool tiktok-page',
        'pill'       => 'new',
        'status'     => 'active',
        'sort_order' => 40,
    ],
    'instagram-bio-generator' => [
        'id'         => 'instagram-bio-generator',
        'name'       => 'Instagram Bio Generator',
        'tagline'    => 'Create stylish, attractive Instagram bios in seconds.',
        'emoji'      => '📸',
        'category'   => 'generators',
        'file'       => 'generators/instagram-bio-generator.php',
        'slug'       => 'instagram-bio-generator',
        'meta_title' => 'Instagram Bio Generator — Aesthetic, Cute, Funny & 12 Vibes',
        'meta_desc'  => 'Free Instagram bio generator. 12 vibes — aesthetic, cute, funny, business, influencer, fitness, foodie, travel, quotes, beauty, music, gamer. Live IG preview, character counter, copy with one tap.',
        'meta_keys'  => 'instagram bio generator, aesthetic ig bio, cute instagram bio, funny ig bio, instagram bio ideas, ig bio for girls, ig bio for boys, instagram bio with emojis',
        'body_class' => 'generator-tool ig-bio-page',
        'pill'       => 'new',
        'status'     => 'active',
        'sort_order' => 50,
    ],
    'old-english-text-generator' => [
        'id'         => 'old-english-text-generator',
        'name'       => 'Old English Text Generator',
        'tagline'    => 'Convert text to medieval old English style fonts.',
        'emoji'      => '🏰',
        'category'   => 'generators',
        'file'       => 'generators/old-english-text-generator.php',
        'slug'       => 'old-english-text-generator',
        'meta_title' => 'Old English Text Generator — 𝔅𝔩𝔞𝔠𝔨𝔩𝔢𝔱𝔱𝔢𝔯, 𝕲𝖔𝖙𝖍𝖎𝖈 & Medieval Fonts',
        'meta_desc'  => 'Free Old English text generator. Convert any text into Blackletter, Gothic Fraktur, Calligraphy and 25+ medieval styles. Live preview, click to copy.',
        'meta_keys'  => 'old english text generator, blackletter generator, gothic font, medieval text, fraktur generator, runic text, calligraphy text, tattoo font, gothic font generator',
        'body_class' => 'generator-tool old-english-page',
        'pill'       => 'new',
        'status'     => 'active',
        'sort_order' => 60,
    ],

    // ── HEALTH ────────────────────────────────────────────
    'water-fasting-calculator' => [
        'id'         => 'water-fasting-calculator',
        'name'       => 'Water Fasting Calculator',
        'tagline'    => 'Live tracker for 16:8, OMAD, 24h, 48h, 72h fasts & phases.',
        'emoji'      => '💧',
        'category'   => 'health',
        'file'       => 'health/water-fasting-calculator.php',
        'slug'       => 'water-fasting-calculator',
        'meta_title' => 'Water Fasting Calculator — 16:8, OMAD, 24h, 48h, 72h Live Tracker',
        'meta_desc'  => 'Free water fasting calculator. Live tracker for 16:8, OMAD, 24h, 48h, 72h fasts. Shows current phase (ketosis, autophagy), calories burned and water intake.',
        'meta_keys'  => 'water fasting calculator, intermittent fasting tracker, 16:8 calculator, OMAD timer, 48 hour fast, 72 hour fast, autophagy calculator, ketosis timer, fasting phases',
        'body_class' => 'health-tool water-fasting-page',
        'pill'       => 'new',
        'status'     => 'active',
        'sort_order' => 10,
    ],

];


/* ════════════════════════════════════════
   STATIC PAGES REGISTRY — seed for database/pages.json
   Same admin contract as $TOOLS: admin edits SEO + slug + visibility,
   the underlying PHP file stays in code (so each page keeps its layout).
   ════════════════════════════════════════ */

$PAGES = [
    'about' => [
        'id'         => 'about',
        'title'      => 'About',
        'emoji'      => '👋',
        'file'       => 'about.php',
        'slug'       => 'about',
        'meta_title' => 'About — ' . SITE_NAME,
        'meta_desc'  => 'Meet the team behind ' . SITE_NAME . ' — building free, beautifully simple online tools for everyday life. Our story, mission, and values.',
        'meta_keys'  => 'about aqztools, our story, mission, values, team',
        'status'     => 'active',
        'sort_order' => 10,
        'show_in_footer' => true,
    ],
    'contact' => [
        'id'         => 'contact',
        'title'      => 'Contact Us',
        'emoji'      => '📬',
        'file'       => 'contact.php',
        'slug'       => 'contact',
        'meta_title' => 'Contact Us — ' . SITE_NAME,
        'meta_desc'  => 'Get in touch with the ' . SITE_NAME . ' team. Suggest a tool, report a bug, or just say hi. We read every message.',
        'meta_keys'  => 'contact aqztools, support, feedback, suggest a tool',
        'status'     => 'active',
        'sort_order' => 20,
        'show_in_footer' => true,
    ],
    'privacy' => [
        'id'         => 'privacy',
        'title'      => 'Privacy Policy',
        'emoji'      => '🔒',
        'file'       => 'privacy.php',
        'slug'       => 'privacy',
        'meta_title' => 'Privacy Policy — ' . SITE_NAME,
        'meta_desc'  => 'How ' . SITE_NAME . ' collects, uses, and protects your information. No accounts, no tracking, no data sales — written in plain English.',
        'meta_keys'  => 'privacy policy, data protection, gdpr, cookies',
        'status'     => 'active',
        'sort_order' => 30,
        'show_in_footer' => true,
    ],
    'terms' => [
        'id'         => 'terms',
        'title'      => 'Terms & Conditions',
        'emoji'      => '📜',
        'file'       => 'terms.php',
        'slug'       => 'terms',
        'meta_title' => 'Terms & Conditions — ' . SITE_NAME,
        'meta_desc'  => 'The terms governing your use of ' . SITE_NAME . '. Plain-language rules covering acceptable use, intellectual property, liability and changes.',
        'meta_keys'  => 'terms and conditions, terms of service, tos, legal',
        'status'     => 'active',
        'sort_order' => 40,
        'show_in_footer' => true,
    ],
    'disclaimer' => [
        'id'         => 'disclaimer',
        'title'      => 'Disclaimer',
        'emoji'      => '⚠️',
        'file'       => 'disclaimer.php',
        'slug'       => 'disclaimer',
        'meta_title' => 'Disclaimer — ' . SITE_NAME,
        'meta_desc'  => 'Information on ' . SITE_NAME . ' is provided for general guidance. This page outlines what we do and do not guarantee — especially for tools related to finance and religion.',
        'meta_keys'  => 'disclaimer, not financial advice, not religious ruling',
        'status'     => 'active',
        'sort_order' => 50,
        'show_in_footer' => true,
    ],
];
