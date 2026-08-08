<?php
require_once __DIR__ . '/../../includes/functions.php';

/**
 * Hijri years → estimated Gregorian start dates for Ramadan.
 * Same list as the Ramadan Countdown tool.
 * Actual first day depends on local moon sighting.
 */
$RAMADAN_YEARS = [
    1448 => '2027-02-17',
    1449 => '2028-02-06',
    1450 => '2029-01-26',
    1451 => '2030-01-15',
    1452 => '2031-01-05',
];

/**
 * Aladhan calculation methods — dropdown options.
 * https://aladhan.com/calculation-methods
 */
$CALC_METHODS = [
    1  => 'University of Islamic Sciences, Karachi',
    2  => 'Islamic Society of North America (ISNA)',
    3  => 'Muslim World League',
    4  => 'Umm Al-Qura University, Makkah',
    5  => 'Egyptian General Authority of Survey',
    7  => 'Institute of Geophysics, University of Tehran',
    8  => 'Gulf Region',
    9  => 'Kuwait',
    10 => 'Qatar',
    11 => 'Majlis Ugama Islam Singapura, Singapore',
    12 => 'Union Organization Islamic de France',
    13 => 'Diyanet İşleri Başkanlığı (Turkey)',
    15 => 'Moonsighting Committee Worldwide',
];

/**
 * Countries — UN member states + common territories.
 * Used for the Country <datalist> autocomplete on the Ramadan Calendar form.
 * Sorted alphabetically; user can still type a custom value (datalist allows free-form).
 */
$COUNTRIES = [
    'Afghanistan','Albania','Algeria','Andorra','Angola','Argentina','Armenia','Australia','Austria','Azerbaijan',
    'Bahamas','Bahrain','Bangladesh','Barbados','Belarus','Belgium','Belize','Benin','Bhutan','Bolivia',
    'Bosnia and Herzegovina','Botswana','Brazil','Brunei','Bulgaria','Burkina Faso','Burundi',
    'Cambodia','Cameroon','Canada','Cape Verde','Central African Republic','Chad','Chile','China','Colombia',
    'Comoros','Congo','Costa Rica','Croatia','Cuba','Cyprus','Czech Republic',
    'Denmark','Djibouti','Dominica','Dominican Republic',
    'Ecuador','Egypt','El Salvador','Equatorial Guinea','Eritrea','Estonia','Eswatini','Ethiopia',
    'Fiji','Finland','France',
    'Gabon','Gambia','Georgia','Germany','Ghana','Greece','Grenada','Guatemala','Guinea','Guinea-Bissau','Guyana',
    'Haiti','Honduras','Hong Kong','Hungary',
    'Iceland','India','Indonesia','Iran','Iraq','Ireland','Israel','Italy','Ivory Coast',
    'Jamaica','Japan','Jordan',
    'Kazakhstan','Kenya','Kiribati','Kuwait','Kyrgyzstan',
    'Laos','Latvia','Lebanon','Lesotho','Liberia','Libya','Liechtenstein','Lithuania','Luxembourg',
    'Madagascar','Malawi','Malaysia','Maldives','Mali','Malta','Marshall Islands','Mauritania','Mauritius','Mexico',
    'Micronesia','Moldova','Monaco','Mongolia','Montenegro','Morocco','Mozambique','Myanmar',
    'Namibia','Nauru','Nepal','Netherlands','New Zealand','Nicaragua','Niger','Nigeria','North Korea','North Macedonia','Norway',
    'Oman',
    'Pakistan','Palau','Palestine','Panama','Papua New Guinea','Paraguay','Peru','Philippines','Poland','Portugal',
    'Qatar',
    'Romania','Russia','Rwanda',
    'Saint Kitts and Nevis','Saint Lucia','Saint Vincent and the Grenadines','Samoa','San Marino','Sao Tome and Principe',
    'Saudi Arabia','Senegal','Serbia','Seychelles','Sierra Leone','Singapore','Slovakia','Slovenia',
    'Solomon Islands','Somalia','South Africa','South Korea','South Sudan','Spain','Sri Lanka','Sudan','Suriname','Sweden','Switzerland','Syria',
    'Taiwan','Tajikistan','Tanzania','Thailand','Timor-Leste','Togo','Tonga','Trinidad and Tobago','Tunisia','Turkey','Turkmenistan','Tuvalu',
    'Uganda','Ukraine','United Arab Emirates','United Kingdom','United States','Uruguay','Uzbekistan',
    'Vanuatu','Vatican City','Venezuela','Vietnam',
    'Yemen',
    'Zambia','Zimbabwe',
];

// Default to nearest upcoming Ramadan
$default_year = array_key_first($RAMADAN_YEARS);
$today = date('Y-m-d');
foreach ($RAMADAN_YEARS as $h => $g) {
    if (strtotime($g) + (30 * 86400) >= strtotime($today)) {
        $default_year = $h;
        break;
    }
}

$SEO = seo_defaults(tool_seo_defaults('ramadan-calendar', [
    'breadcrumbs' => [
        ['name' => 'Home',                'url' => url('/index.php')],
        ['name' => 'Tools',               'url' => url('/islamic-tools/')],
        ['name' => 'Ramadan Calendar',    'url' => null],
    ],
    'jsonld' => schema_tool('ramadan-calendar'),
]));

include __DIR__ . '/../../includes/header.php';
?>

<main id="main">

    <!-- HERO -->
    <section class="page-hero zakat-hero">
        <div class="mesh-bg" aria-hidden="true">
            <div class="mesh-orb mesh-1"></div>
            <div class="mesh-orb mesh-2"></div>
        </div>
        <div class="container page-hero-inner">
            <div class="hero-badge">
                <span class="hero-badge-pill">Tool</span>
                <span>Free · 200+ countries · No signup</span>
            </div>
            <h1>Ramadan <span class="gradient-text">Calendar.</span></h1>
            <p class="hero-sub">Daily Sehri and Iftar times for any city worldwide, with Hijri dates and a printable monthly calendar. Pick your city — the rest is automatic.</p>
        </div>
    </section>

    <div class="container breadcrumbs-wrap">
        <?= breadcrumbs_render($SEO['breadcrumbs']) ?>
    </div>

    <!-- QURANIC VERSE -->
    <section class="container quran-verse-wrap">
        <figure class="quran-verse">
            <div class="quran-verse-deco" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M12 2v6M12 16v6M4 12h6M14 12h6M6.34 6.34l4.24 4.24M13.42 13.42l4.24 4.24M17.66 6.34l-4.24 4.24M10.58 13.42l-4.24 4.24"/>
                </svg>
            </div>
            <p class="quran-arabic" lang="ar" dir="rtl">
                وَكُلُوا وَاشْرَبُوا حَتَّىٰ يَتَبَيَّنَ لَكُمُ الْخَيْطُ الْأَبْيَضُ مِنَ الْخَيْطِ الْأَسْوَدِ مِنَ الْفَجْرِ ۖ ثُمَّ أَتِمُّوا الصِّيَامَ إِلَى اللَّيْلِ
            </p>
            <blockquote class="quran-translation">
                "And eat and drink until the white thread of dawn becomes distinct to you from the black thread [of night]. Then complete the fast until the night."
            </blockquote>
            <figcaption class="quran-ref">— Surah Al-Baqarah 2:187</figcaption>
        </figure>
    </section>

    <!-- CALENDAR -->
    <section class="section zakat-section">
        <div class="container">

            <!-- Settings card -->
            <div class="zakat-card cal-settings-card">
                <div class="zakat-card-head">
                    <h2><span class="zakat-card-num">1</span> 🌍 Where &amp; when?</h2>
                    <p>Enter your city and country. Pick the Ramadan year and calculation method your local mosque uses.</p>
                </div>
                <div class="zakat-card-body">
                    <form class="cal-settings-form" autocomplete="off" novalidate>
                        <div class="zakat-row zakat-row-2">
                            <div class="form-field cal-field">
                                <label for="cal-city">📍 City</label>
                                <input id="cal-city" name="city" type="text" placeholder="e.g. Karachi" required />
                            </div>
                            <div class="form-field cal-field">
                                <label for="cal-country">🌐 Country</label>
                                <input id="cal-country" name="country" type="text" placeholder="Start typing — e.g. Pakistan" list="cal-country-list" required autocomplete="off" />
                                <datalist id="cal-country-list">
                                    <?php foreach ($COUNTRIES as $c): ?>
                                        <option value="<?= e($c) ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                        </div>
                        <div class="zakat-row zakat-row-2">
                            <div class="form-field cal-field">
                                <label for="cal-year">🌙 Ramadan year</label>
                                <select id="cal-year" name="year">
                                    <?php foreach ($RAMADAN_YEARS as $h => $g): ?>
                                        <option value="<?= (int) $h ?>"<?= $h === $default_year ? ' selected' : '' ?>>
                                            Ramadan <?= (int) $h ?> AH (<?= date('M Y', strtotime($g)) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-field cal-field">
                                <label for="cal-method">🕌 Calculation method <span class="hint" title="Pick the school your local mosque uses. ISNA is common in North America, Karachi for Pakistan/India, Umm al-Qura for Saudi.">?</span></label>
                                <select id="cal-method" name="method">
                                    <?php foreach ($CALC_METHODS as $code => $name): ?>
                                        <option value="<?= (int) $code ?>"<?= $code === 2 ? ' selected' : '' ?>><?= e($name) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="cal-actions-row">
                            <button type="submit" class="btn-primary cal-fetch-btn">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                Show calendar
                            </button>
                            <button type="button" class="btn-secondary cal-loc-btn" data-action="use-location">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                Use my location
                            </button>
                            <button type="button" class="btn-secondary cal-reset-btn" data-action="reset" title="Clear the form">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 6h18"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                                Reset
                            </button>
                        </div>
                    </form>
                    <p class="zakat-card-note">💡 We <strong>verify your city exists first</strong> using <a href="https://www.openstreetmap.org/about" target="_blank" rel="noopener">OpenStreetMap</a>, then fetch precise prayer times from <a href="https://aladhan.com" target="_blank" rel="noopener">Aladhan</a> using the verified coordinates. Times depend on the chosen calculation method — confirm with your local masjid for the official schedule.</p>
                </div>
            </div>

            <!-- Today's card (shown when current date is within the loaded calendar) -->
            <div class="cal-today-card" data-today-card hidden>
                <div class="cal-today-head">
                    <span class="cal-today-icon">🌙</span>
                    <div>
                        <div class="cal-today-day" data-today-day>Day 1 of Ramadan</div>
                        <div class="cal-today-date" data-today-date>—</div>
                    </div>
                </div>
                <div class="cal-today-times">
                    <div class="cal-today-time">
                        <div class="ctt-label">🌅 Sehri (Fajr)</div>
                        <div class="ctt-value" data-today-sehri>—</div>
                    </div>
                    <div class="cal-today-time">
                        <div class="ctt-label">🌇 Iftar (Maghrib)</div>
                        <div class="ctt-value" data-today-iftar>—</div>
                    </div>
                    <div class="cal-today-time">
                        <div class="ctt-label">⏱ Fast duration</div>
                        <div class="ctt-value" data-today-duration>—</div>
                    </div>
                </div>
            </div>

            <!-- Loading state -->
            <div class="cal-loading" data-loading hidden>
                <div class="cal-spinner" aria-hidden="true"></div>
                <p>Fetching prayer times…</p>
            </div>

            <!-- Error state -->
            <div class="cal-error" data-error hidden>
                <div class="cal-error-icon">😕</div>
                <h3 data-error-title>Couldn't load calendar</h3>
                <p data-error-msg>Check the city and country spelling and try again.</p>
            </div>

            <!-- Calendar table -->
            <div class="cal-results" data-results hidden>
                <div class="cal-result-head">
                    <div>
                        <h3 class="cal-result-title" data-result-title>Ramadan Calendar</h3>
                        <p class="cal-result-sub" data-result-sub>—</p>
                    </div>
                    <div class="cal-result-actions">
                        <button type="button" class="btn-secondary" data-action="ics" aria-label="Download as ICS">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            <span>Save .ics</span>
                        </button>
                        <button type="button" class="btn-secondary" data-action="print" aria-label="Print">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                            <span>Print</span>
                        </button>
                        <button type="button" class="btn-primary" data-action="share">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                            <span>Share</span>
                        </button>
                    </div>
                </div>

                <div class="cal-table-wrap">
                    <table class="cal-table">
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Date</th>
                                <th>Hijri</th>
                                <th>🌅 Sehri</th>
                                <th>🌇 Iftar</th>
                                <th>Hours</th>
                            </tr>
                        </thead>
                        <tbody data-cal-body>
                            <!-- Rows injected by JS -->
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </section>

    <!-- FAQ -->
    <section class="section faq-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Common questions</span>
                <h2 class="section-h2">Ramadan timings <span class="gradient">explained.</span></h2>
            </div>
            <?php
            $faqs = [
                ['q' => 'Where do these times come from?',
                 'a' => 'Times are sourced from the Aladhan prayer-time API, which is widely used by mosques and Islamic apps. The exact minute depends on which calculation method you select — different organisations use slightly different angles for Fajr and Isha. Always confirm with your local mosque.'],
                ['q' => 'Why do different mosques have slightly different times?',
                 'a' => 'Mosques use different calculation methods (e.g. ISNA, Karachi, Umm al-Qura, Egyptian) which differ in the angle below the horizon used for Fajr and Isha. The differences are usually 5–15 minutes. Pick the method your local mosque uses for the closest match.'],
                ['q' => 'What is Sehri / Suhur and Imsak?',
                 'a' => 'Sehri (also spelt Suhur) is the pre-dawn meal eaten before the fast begins at Fajr time. "Imsak" is a precaution time about 10 minutes before Fajr — some prefer to stop eating then to be safe. The fast begins at Fajr.'],
                ['q' => 'What is Iftar?',
                 'a' => 'Iftar is the meal that breaks the fast at Maghrib time (sunset). Many people break their fast with dates and water following the sunnah of the Prophet ﷺ.'],
                ['q' => 'Can I use this calendar offline?',
                 'a' => 'Yes — once loaded, the calendar is cached in your browser. You can also download the .ics file to add the entire month to Google Calendar, Apple Calendar, Outlook, etc., and you\'ll get reminders even offline.'],
                ['q' => 'I see "City not found" — what now?',
                 'a' => 'We verify every city against OpenStreetMap before showing prayer times, so typos and fake city names get rejected. Try: (1) spell the city in English ("Karachi", not "کراچی"), (2) use the nearest large city if yours is a small town, or (3) make sure city and country actually match (e.g. "Paris" + "France", not "Paris" + "Pakistan").'],
                ['q' => 'Are the dates exact?',
                 'a' => 'The first day of Ramadan depends on local moon sighting and may shift ±1 day from the calculated estimate. The prayer times themselves (Fajr, Maghrib) are very accurate and don\'t depend on moon sighting.'],
            ];
            ?>
            <div class="faq-list">
                <?php foreach ($faqs as $faq): ?>
                <div class="faq-item">
                    <div class="faq-q"><span><?= e($faq['q']) ?></span><div class="faq-q-icon"></div></div>
                    <div class="faq-a"><?= e($faq['a']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php
            jsonld_render([
                '@context' => 'https://schema.org', '@type' => 'FAQPage',
                'mainEntity' => array_map(fn($f) => [
                    '@type' => 'Question', 'name' => $f['q'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                ], $faqs),
            ]);
            ?>
        </div>
    </section>

</main>

<!-- SHARE MODAL -->
<div class="share-modal" data-share-modal hidden aria-hidden="true" role="dialog" aria-labelledby="share-title" aria-modal="true">
    <div class="share-modal-overlay" data-share-close></div>
    <div class="share-modal-card" role="document">
        <button class="share-modal-close" data-share-close aria-label="Close">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="18" height="18"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <div class="share-modal-head">
            <div class="share-modal-icon">📅</div>
            <h3 id="share-title">Share the calendar</h3>
            <p>Send the Ramadan timings to family or your group chat.</p>
        </div>
        <label for="share-text" class="share-modal-label">Message (edit before sharing)</label>
        <textarea id="share-text" class="share-modal-text" rows="8"></textarea>
        <div class="share-modal-actions">
            <button type="button" class="btn-primary share-copy-btn" data-share-copy>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                <span data-copy-label>Copy text</span>
            </button>
        </div>
        <div class="share-modal-divider"><span>or share via</span></div>
        <div class="share-modal-socials">
            <a href="#" data-share-platform="whatsapp" class="share-social-btn share-wa" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 018.413 3.488 11.824 11.824 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892z"/></svg>
                <span>WhatsApp</span>
            </a>
            <a href="#" data-share-platform="twitter" class="share-social-btn share-tw" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                <span>Twitter / X</span>
            </a>
            <a href="#" data-share-platform="facebook" class="share-social-btn share-fb" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                <span>Facebook</span>
            </a>
        </div>
        <p class="share-modal-foot">"Eat and drink until the white thread of dawn becomes distinct from the black thread." — Qur'an 2:187</p>
    </div>
</div>

<script src="<?= e(asset_url('/assets/js/ramadan-calendar.js')) ?>" defer></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
