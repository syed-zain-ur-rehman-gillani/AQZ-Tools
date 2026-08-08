<?php
require_once __DIR__ . '/../../includes/functions.php';

/**
 * Estimated Gregorian start dates for upcoming Ramadan months.
 * These are based on lunar-calendar projections — the actual first day
 * of Ramadan is determined by local moon sighting and may differ by ±1 day.
 */
$RAMADAN_DATES = [
    1448 => '2027-02-17',
    1449 => '2028-02-06',
    1450 => '2029-01-26',
    1451 => '2030-01-15',
    1452 => '2031-01-05',
    1453 => '2031-12-25',
    1454 => '2032-12-14',
    1455 => '2033-12-03',
    1456 => '2034-11-23',
    1457 => '2035-11-12',
];

// Pick the nearest upcoming Ramadan as the default target.
$today = date('Y-m-d');
$default_hijri = array_key_first($RAMADAN_DATES);
foreach ($RAMADAN_DATES as $h => $g) {
    // Default target = first Ramadan whose start is still ahead of today + 30 days
    // (so we keep showing the current one through the whole month, then roll over).
    if (strtotime($g) + (30 * 86400) >= strtotime($today)) {
        $default_hijri = $h;
        break;
    }
}

$SEO = seo_defaults(tool_seo_defaults('ramadan-countdown', [
    'breadcrumbs' => [
        ['name' => 'Home',                'url' => url('/index.php')],
        ['name' => 'Tools',               'url' => url('/islamic-tools/')],
        ['name' => 'Ramadan Countdown',   'url' => null],
    ],
    'jsonld' => schema_tool('ramadan-countdown'),
]));

include __DIR__ . '/../../includes/header.php';
?>

<main id="main">

    <!-- HERO -->
    <section class="page-hero ramadan-hero">
        <div class="ramadan-stars" aria-hidden="true"></div>
        <div class="container page-hero-inner">
            <div class="hero-badge">
                <span class="hero-badge-pill">Tool</span>
                <span>Live · Updates every second</span>
            </div>
            <h1>Ramadan <span class="gradient-text">Countdown.</span></h1>
            <p class="hero-sub">Live countdown to the holy month of Ramadan — see days, hours, minutes, and seconds remaining.</p>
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
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                </svg>
            </div>
            <p class="quran-arabic" lang="ar" dir="rtl">
                شَهْرُ رَمَضَانَ الَّذِي أُنزِلَ فِيهِ الْقُرْآنُ هُدًى لِّلنَّاسِ وَبَيِّنَاتٍ مِّنَ الْهُدَىٰ وَالْفُرْقَانِ
            </p>
            <blockquote class="quran-translation">
                "The month of Ramadan in which was revealed the Qur'an, a guidance for the people and clear proofs of guidance and criterion."
            </blockquote>
            <figcaption class="quran-ref">— Surah Al-Baqarah 2:185</figcaption>
        </figure>
    </section>

    <!-- LIVE COUNTDOWN -->
    <section class="container countdown-section"
             data-ramadan-dates='<?= e(json_encode($RAMADAN_DATES, JSON_UNESCAPED_SLASHES)) ?>'
             data-default-hijri="<?= (int) $default_hijri ?>">

        <div class="countdown-card" data-countdown-card>

            <div class="countdown-status" data-countdown-status>
                <span class="cd-status-icon">🌙</span>
                <span class="cd-status-text">Ramadan begins in</span>
            </div>

            <div class="countdown-digits" aria-live="polite">
                <div class="cd-cell">
                    <span class="cd-num" data-cd="days">000</span>
                    <span class="cd-lbl">Days</span>
                </div>
                <span class="cd-sep">:</span>
                <div class="cd-cell">
                    <span class="cd-num" data-cd="hours">00</span>
                    <span class="cd-lbl">Hours</span>
                </div>
                <span class="cd-sep">:</span>
                <div class="cd-cell">
                    <span class="cd-num" data-cd="minutes">00</span>
                    <span class="cd-lbl">Minutes</span>
                </div>
                <span class="cd-sep">:</span>
                <div class="cd-cell">
                    <span class="cd-num" data-cd="seconds">00</span>
                    <span class="cd-lbl">Seconds</span>
                </div>
            </div>

            <div class="countdown-target">
                <div class="cd-target-label">Ramadan <strong data-cd="hijri"><?= (int) $default_hijri ?></strong> AH</div>
                <div class="cd-target-date">~ <strong data-cd="targetDate">—</strong></div>
                <div class="cd-target-note">Exact start depends on local moon sighting.</div>
            </div>

            <div class="countdown-controls">
                <label for="cd-year">Show countdown to</label>
                <select id="cd-year" data-cd-year>
                    <?php foreach ($RAMADAN_DATES as $h => $g): ?>
                        <option value="<?= (int) $h ?>"<?= $h === $default_hijri ? ' selected' : '' ?>>
                            Ramadan <?= (int) $h ?> AH (<?= date('M Y', strtotime($g)) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="countdown-actions">
                <button type="button" class="btn-primary" data-action="share">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                    Share
                </button>
                <button type="button" class="btn-secondary" data-action="ics">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    Add to calendar
                </button>
            </div>
        </div>
    </section>

    <!-- KEY DATES TIMELINE -->
    <section class="section keydates-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Key dates</span>
                <h2 class="section-h2">Important nights of <span class="gradient">Ramadan.</span></h2>
                <p class="section-desc">All dates relative to your selected Ramadan. Move with the moon — actual start may shift ±1 day.</p>
            </div>

            <div class="keydates-grid" data-keydates>
                <div class="keydate-card keydate-1">
                    <div class="keydate-emoji">🌙</div>
                    <div class="keydate-name">Day 1 — First fast</div>
                    <div class="keydate-date" data-keydate="day1">—</div>
                    <div class="keydate-desc">First day of Ramadan, first sehri and iftar.</div>
                </div>
                <div class="keydate-card keydate-2">
                    <div class="keydate-emoji">✨</div>
                    <div class="keydate-name">Last 10 nights begin</div>
                    <div class="keydate-date" data-keydate="last10">—</div>
                    <div class="keydate-desc">Heightened worship — Laylatul Qadr is in these nights.</div>
                </div>
                <div class="keydate-card keydate-3">
                    <div class="keydate-emoji">⭐</div>
                    <div class="keydate-name">27th Night — Laylatul Qadr</div>
                    <div class="keydate-date" data-keydate="laylat">—</div>
                    <div class="keydate-desc">The most likely night for the Night of Power, "better than 1,000 months".</div>
                </div>
                <div class="keydate-card keydate-4">
                    <div class="keydate-emoji">🕌</div>
                    <div class="keydate-name">Eid al-Fitr</div>
                    <div class="keydate-date" data-keydate="eid">—</div>
                    <div class="keydate-desc">First day of Shawwal — celebration after the month of fasting.</div>
                </div>
            </div>
        </div>
    </section>

    <!-- ABOUT RAMADAN -->
    <section class="container zakat-intro">
        <details class="zakat-info-card">
            <summary>
                <span class="zakat-info-icon">📖</span>
                <span class="zakat-info-title">What is Ramadan?</span>
                <span class="zakat-info-toggle">▾</span>
            </summary>
            <div class="zakat-info-body">
                <p>Ramadan is the 9th month of the Islamic (Hijri) calendar — the month in which the Qur'an was first revealed. Adult Muslims fast from <strong>Fajr (dawn)</strong> to <strong>Maghrib (sunset)</strong> for the entire month, abstaining from food, drink, and intimate relations during daylight hours.</p>
                <div class="zakat-info-grid">
                    <div>
                        <h4>Why Ramadan matters</h4>
                        <ul>
                            <li>One of the five pillars of Islam</li>
                            <li>The Qur'an was revealed in this month</li>
                            <li>Includes <em>Laylatul Qadr</em> — the Night of Power</li>
                            <li>Time of heightened worship, charity, reflection</li>
                            <li>Ends with the celebration of Eid al-Fitr</li>
                        </ul>
                    </div>
                    <div>
                        <h4>Common practices</h4>
                        <ul>
                            <li><strong>Suhur</strong> — pre-dawn meal before Fajr</li>
                            <li><strong>Iftar</strong> — meal that breaks the fast at Maghrib</li>
                            <li><strong>Taraweeh</strong> — special nightly prayers</li>
                            <li><strong>Itikaf</strong> — spiritual retreat in last 10 days</li>
                            <li><strong>Zakat al-Fitr</strong> — charity before Eid prayer</li>
                        </ul>
                    </div>
                </div>
                <p class="zakat-info-foot"><strong>Note:</strong> Dates here are calculated estimates. The actual first day of Ramadan is announced after the new crescent moon is sighted in your local region.</p>
            </div>
        </details>
    </section>

    <!-- FAQ -->
    <section class="section faq-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Common questions</span>
                <h2 class="section-h2">Ramadan <span class="gradient">explained.</span></h2>
            </div>
            <?php
            $faqs = [
                ['q' => 'When does Ramadan start?',
                 'a' => 'Ramadan begins on the first day of the 9th Hijri month, determined by the sighting of the new crescent moon. Calculated estimates can be off by ±1 day depending on local sightings — the dates shown above are based on lunar projections, not confirmed sightings.'],
                ['q' => 'Why does Ramadan move earlier each year?',
                 'a' => 'The Islamic calendar is purely lunar, so each Hijri year is about 354 days — roughly 11 days shorter than the Gregorian year. As a result, Ramadan moves about 11 days earlier each Gregorian year and rotates through all four seasons over a 33-year cycle.'],
                ['q' => 'How long does Ramadan last?',
                 'a' => 'Ramadan is 29 or 30 days long, depending on when the next new moon (the start of Shawwal, signalling Eid al-Fitr) is sighted. Most years it\'s 30 days; sometimes 29.'],
                ['q' => 'What is Laylatul Qadr?',
                 'a' => 'Laylatul Qadr (the "Night of Power" or "Night of Decree") is the night the Qur\'an began to be revealed. It is "better than a thousand months" of worship (97:3). Believers are encouraged to seek it especially in the odd-numbered nights of the last 10 days of Ramadan — most commonly the 27th night.'],
                ['q' => 'When is Eid al-Fitr?',
                 'a' => 'Eid al-Fitr is the first day of Shawwal — the day after the last day of Ramadan, marked by the sighting of the new crescent moon. It begins with the special Eid prayer and is celebrated with family, food, and gifts.'],
                ['q' => 'Are these dates 100% accurate?',
                 'a' => 'No — and we don\'t pretend they are. Islamic months begin with actual moon sighting, which depends on weather and visibility in your region. Treat the dates above as ± 1 day estimates. Consult your local Islamic centre or moon-sighting committee for confirmed dates closer to the time.'],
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
            <div class="share-modal-icon">🌙</div>
            <h3 id="share-title">Share the countdown</h3>
            <p>Let friends and family know how soon Ramadan is.</p>
        </div>
        <label for="share-text" class="share-modal-label">Message (edit before sharing)</label>
        <textarea id="share-text" class="share-modal-text" rows="6"></textarea>
        <div class="share-modal-actions">
            <button type="button" class="btn-primary share-copy-btn" data-share-copy>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                <span data-copy-label>Copy text</span>
            </button>
        </div>
        <div class="share-modal-divider"><span>or share via</span></div>
        <div class="share-modal-socials">
            <a href="#" data-share-platform="whatsapp" class="share-social-btn share-wa" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 018.413 3.488 11.824 11.824 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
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
        <p class="share-modal-foot">"O you who have believed, decreed upon you is fasting…" — Qur'an 2:183</p>
    </div>
</div>

<script src="<?= e(asset_url('/assets/js/ramadan-countdown.js')) ?>" defer></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
