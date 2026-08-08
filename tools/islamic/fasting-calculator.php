<?php
require_once __DIR__ . '/../../includes/functions.php';

$SEO = seo_defaults(tool_seo_defaults('fasting-calculator', [
    'breadcrumbs' => [
        ['name' => 'Home',                'url' => url('/index.php')],
        ['name' => 'Tools',               'url' => url('/islamic-tools/')],
        ['name' => 'Fasting Calculator',  'url' => null],
    ],
    'jsonld' => schema_tool('fasting-calculator'),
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
                <span>Free · Private · No signup</span>
            </div>
            <h1>Fasting <span class="gradient-text">Calculator.</span></h1>
            <p class="hero-sub">Calculate your daily fasting duration, total Ramadan hours, days remaining, and Fidya for missed fasts. Works in any timezone, with any currency.</p>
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
                يَا أَيُّهَا الَّذِينَ آمَنُوا كُتِبَ عَلَيْكُمُ الصِّيَامُ كَمَا كُتِبَ عَلَى الَّذِينَ مِن قَبْلِكُمْ لَعَلَّكُمْ تَتَّقُونَ
            </p>
            <blockquote class="quran-translation">
                "O you who have believed, decreed upon you is fasting as it was decreed upon those before you, that you may become righteous."
            </blockquote>
            <figcaption class="quran-ref">— Surah Al-Baqarah 2:183</figcaption>
        </figure>
    </section>

    <!-- WHAT IS FASTING (collapsible) -->
    <section class="container zakat-intro">
        <details class="zakat-info-card">
            <summary>
                <span class="zakat-info-icon">📖</span>
                <span class="zakat-info-title">New to fasting? Read this first</span>
                <span class="zakat-info-toggle">▾</span>
            </summary>
            <div class="zakat-info-body">
                <p>Fasting (<em>sawm</em>) during Ramadan is one of the five pillars of Islam. Adult Muslims abstain from food, drink, and intimate relations from <strong>Fajr</strong> (true dawn) until <strong>Maghrib</strong> (sunset) for the entire month.</p>
                <div class="zakat-info-grid">
                    <div>
                        <h4>Required to fast</h4>
                        <ul>
                            <li>Adult Muslims of sound mind</li>
                            <li>Physically able</li>
                            <li>Not travelling long distance</li>
                            <li>Women not menstruating or postpartum</li>
                        </ul>
                    </div>
                    <div>
                        <h4>Exempt — must compensate</h4>
                        <ul>
                            <li><strong>Make up later (qada\'):</strong> illness, travel, menstruation, pregnancy</li>
                            <li><strong>Pay Fidya:</strong> chronic illness, old age — feed one needy person per missed day</li>
                            <li><strong>Kaffara:</strong> deliberately broken fast — 60 consecutive fasts OR feed 60 people</li>
                        </ul>
                    </div>
                </div>
                <p class="zakat-info-foot"><strong>Disclaimer:</strong> This calculator is a helper. For specific personal rulings, consult a qualified scholar.</p>
            </div>
        </details>
    </section>

    <!-- CALCULATOR -->
    <section class="section zakat-section">
        <div class="container">
            <div class="zakat-grid">

                <!-- ── LEFT: FORM ─────────────────────────────────── -->
                <form class="zakat-form fasting-form" autocomplete="off" novalidate>

                    <!-- Settings -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">1</span> Settings</h2>
                            <p>Pick your currency (used for Fidya) and how many days are in this Ramadan.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="zakat-row zakat-row-2">
                                <div class="form-field">
                                    <label for="f-currency">Currency (for Fidya)</label>
                                    <?php render_currency_select('f-currency', 'currency', 'USD'); ?>
                                </div>
                                <div class="form-field">
                                    <label for="f-days">Days in Ramadan <span class="hint" title="Islamic months are 29 or 30 days based on moon sighting. Default 30.">?</span></label>
                                    <select id="f-days" name="ramadan_days" data-fast-input>
                                        <option value="30" selected>30 days</option>
                                        <option value="29">29 days</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Today's fast -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">2</span> 🌅 Today's Fast</h2>
                            <p>Enter your local Suhur (pre-dawn) and Iftar (sunset) times.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="zakat-row zakat-row-2">
                                <div class="form-field">
                                    <label for="f-suhur">Suhur time (Sehri)</label>
                                    <div class="input-time">
                                        <span class="it-icon" aria-hidden="true">🌅</span>
                                        <input id="f-suhur" name="suhur" type="time" value="04:30" data-fast-input />
                                    </div>
                                </div>
                                <div class="form-field">
                                    <label for="f-iftar">Iftar time (Maghrib)</label>
                                    <div class="input-time">
                                        <span class="it-icon" aria-hidden="true">🌇</span>
                                        <input id="f-iftar" name="iftar" type="time" value="18:45" data-fast-input />
                                    </div>
                                </div>
                            </div>

                            <!-- Auto-fill today's Suhur/Iftar from the user's location (Aladhan) -->
                            <div class="fast-autofill" data-autofill data-state="idle">
                                <button type="button" class="fast-autofill-btn" data-fill-times>
                                    <span aria-hidden="true">📍</span> Auto-fill today's times from my location
                                </button>
                                <span class="fast-autofill-status" data-fill-status></span>
                            </div>

                            <!-- Inline duration preview + 24h timeline -->
                            <div class="fast-preview" data-fast-preview>
                                <div class="fast-preview-head">
                                    <div>
                                        <div class="fast-preview-label">Today's fasting duration</div>
                                        <div class="fast-preview-duration" data-output="previewDuration">0h 0m</div>
                                    </div>
                                    <div class="fast-preview-times">
                                        <div class="fpt-row">
                                            <span class="fpt-icon">🌅</span>
                                            <span class="fpt-label">Suhur</span>
                                            <strong data-output="previewSuhur">—</strong>
                                        </div>
                                        <div class="fpt-row">
                                            <span class="fpt-icon">🌇</span>
                                            <span class="fpt-label">Iftar</span>
                                            <strong data-output="previewIftar">—</strong>
                                        </div>
                                    </div>
                                </div>
                                <div class="fast-timeline">
                                    <div class="ft-track">
                                        <div class="ft-fill" data-ft-fill style="left:0%; width:0%"></div>
                                        <div class="ft-marker ft-marker-suhur" data-ft-suhur style="left:0%" aria-hidden="true">🌅</div>
                                        <div class="ft-marker ft-marker-iftar" data-ft-iftar style="left:0%" aria-hidden="true">🌇</div>
                                    </div>
                                    <div class="ft-hours">
                                        <span>12 AM</span>
                                        <span>6 AM</span>
                                        <span>12 PM</span>
                                        <span>6 PM</span>
                                        <span>12 AM</span>
                                    </div>
                                </div>
                            </div>

                            <p class="zakat-card-note">💡 Don't know the exact times? Check your local masjid's Ramadan schedule, or use a prayer-time app that calculates from your coordinates.</p>
                        </div>
                    </div>

                    <!-- Progress -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">3</span> 📅 Progress (optional)</h2>
                            <p>How many fasts have you completed so far? Leave 0 if Ramadan hasn't started.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="form-field">
                                <label for="f-completed">Days completed</label>
                                <div class="input-unit">
                                    <input id="f-completed" name="days_completed" type="number" min="0" max="30" step="1" placeholder="0" data-fast-input />
                                    <span class="iu-suffix">days</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Fidya -->
                    <div class="zakat-card zakat-card-debit">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">4</span> 🤲 Fidya for missed fasts</h2>
                            <p>For those genuinely unable to fast (chronic illness, old age) — feed one needy person per missed day. The amount per day varies by region.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="zakat-row zakat-row-2">
                                <div class="form-field">
                                    <label for="f-missed">Missed fasts (cannot make up)</label>
                                    <div class="input-unit">
                                        <input id="f-missed" name="missed_fasts" type="number" min="0" max="60" step="1" placeholder="0" data-fast-input />
                                        <span class="iu-suffix">days</span>
                                    </div>
                                </div>
                                <div class="form-field">
                                    <label for="f-fidya-rate">Fidya per day</label>
                                    <div class="input-currency">
                                        <span class="ic-prefix" data-currency-symbol>$</span>
                                        <input id="f-fidya-rate" name="fidya_rate" type="number" step="0.01" min="0" value="3" data-fast-input />
                                    </div>
                                </div>
                            </div>
                            <p class="zakat-card-note">💡 Fidya = cost of feeding one needy person for a day. Local Islamic centres usually publish a current value (often $3–$10/day depending on country).</p>
                        </div>
                    </div>

                </form>

                <!-- ── RIGHT: SUMMARY ─────────────────────────────── -->
                <aside class="zakat-summary" aria-label="Fasting summary">
                    <div class="zakat-summary-inner">

                        <div class="zakat-status" data-fast-status>
                            <span class="zakat-status-icon">⏰</span>
                            <span class="zakat-status-text">Daily fast duration</span>
                        </div>

                        <div class="zakat-result">
                            <div class="zakat-result-label">Today you fast for</div>
                            <div class="zakat-result-amount" data-output="dailyDuration">0h 0m</div>
                        </div>

                        <ul class="zakat-mini">
                            <li><span>Total Ramadan hours</span><strong data-output="totalHours">0h</strong></li>
                            <li><span>Days remaining</span><strong data-output="daysRemaining">30</strong></li>
                            <li><span>Hours fasted so far</span><strong data-output="hoursFasted">0h</strong></li>
                            <li class="net"><span>Fidya owed</span><strong data-output="fidyaTotal">$0.00</strong></li>
                        </ul>

                        <div class="zakat-actions">
                            <button type="button" class="btn-primary" data-action="share">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                                Share
                            </button>
                            <button type="button" class="btn-secondary" data-action="print" aria-label="Print">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                            </button>
                            <button type="button" class="btn-secondary" data-action="reset">Reset</button>
                        </div>

                        <p class="zakat-summary-note">🔒 Your data stays in your browser. Auto-saved.</p>
                    </div>
                </aside>

            </div>
        </div>
    </section>

    <!-- DETAILED BREAKDOWN -->
    <section class="section zakat-breakdown-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Detailed breakdown</span>
                <h2 class="section-h2">Your <span class="gradient">Ramadan</span> at a glance.</h2>
            </div>
            <div class="zakat-breakdown-card">
                <table class="zakat-breakdown">
                    <tbody>
                        <tr><td>Suhur (Sehri) time</td><td data-output="bd_suhur">—</td></tr>
                        <tr><td>Iftar (Maghrib) time</td><td data-output="bd_iftar">—</td></tr>
                        <tr class="subtotal"><td>Daily fast duration</td><td data-output="bd_daily">0h 0m</td></tr>
                        <tr><td>Days in Ramadan</td><td data-output="bd_ramadanDays">30</td></tr>
                        <tr><td>Days completed</td><td data-output="bd_completed">0</td></tr>
                        <tr><td>Days remaining</td><td data-output="bd_remaining">30</td></tr>
                        <tr class="subtotal"><td>Total Ramadan fasting hours</td><td data-output="bd_totalHours">0h 0m</td></tr>
                        <tr><td>Hours fasted so far</td><td data-output="bd_hoursFasted">0h 0m</td></tr>
                        <tr><td>Hours remaining</td><td data-output="bd_hoursRemaining">0h 0m</td></tr>
                        <tr><td>Missed fasts</td><td data-output="bd_missed">0</td></tr>
                        <tr><td>Fidya per day</td><td data-output="bd_fidyaRate">$0.00</td></tr>
                        <tr class="total"><td>Fidya owed</td><td data-output="bd_fidya">$0.00</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section class="section faq-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Common questions</span>
                <h2 class="section-h2">Fasting <span class="gradient">explained.</span></h2>
                <p class="section-desc">Quick answers to the questions we hear most often.</p>
            </div>
            <?php
            $faqs = [
                ['q' => 'When does the fast start and end each day?',
                 'a' => 'The fast begins at Fajr (true dawn) — typically 60–90 minutes before sunrise — and ends at Maghrib (sunset). Suhur is the pre-dawn meal eaten before Fajr; Iftar is the meal that breaks the fast at sunset. Use your local masjid\'s schedule for exact times.'],
                ['q' => 'How many days are in Ramadan?',
                 'a' => 'Ramadan is 29 or 30 days, depending on the moon sighting. Most years it\'s 30 days, but it can be 29 if the new crescent moon is sighted on the 29th evening. The Islamic month begins and ends with the actual moon sighting in your region.'],
                ['q' => 'I missed a fast. What do I do?',
                 'a' => 'For temporary excuses (illness, travel, menstruation, pregnancy/breastfeeding), make up the missed days (qada\') after Ramadan and before next Ramadan. For chronic conditions where you cannot fast at all, pay Fidya — feed one needy person per missed day.'],
                ['q' => 'What is Fidya?',
                 'a' => 'Fidya is a financial compensation for someone who cannot fast and cannot reasonably make up the fasts (e.g. chronic illness, old age, certain pregnancies). The amount equals one meal\'s cost for a poor person, per missed day. Most scholars suggest $3–$10 per day depending on local food prices.'],
                ['q' => 'What is Kaffara?',
                 'a' => 'Kaffara is a heavier compensation for deliberately breaking a Ramadan fast without a valid excuse (e.g. eating intentionally during fasting hours). The penalty is fasting 60 consecutive days OR feeding 60 needy people. This calculator focuses on Fidya — for Kaffara, please consult a scholar.'],
                ['q' => 'Do I have to fast if I\'m travelling?',
                 'a' => 'Travellers are exempt from fasting and can make up the days later. The travel exemption traditionally applies to journeys long enough to shorten prayers (around 80 km / 50 miles or more). You can still choose to fast if it\'s not difficult.'],
                ['q' => 'Are my fasts valid if I forget and eat?',
                 'a' => 'Yes — accidentally eating or drinking out of forgetfulness does not break the fast. The fast is valid; just stop as soon as you remember.'],
                ['q' => 'When should I pay Fidya?',
                 'a' => 'Fidya can be paid any time during Ramadan, or after Ramadan if you realise you can\'t make up the missed fasts. Many people pay it in the last 10 nights of Ramadan along with Zakat al-Fitr.'],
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
            <div class="share-modal-icon">🤲</div>
            <h3 id="share-title">Share your Ramadan plan</h3>
            <p>Encourage others to track their fasts. Your data stays private — share what you choose.</p>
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
        <p class="share-modal-foot">"Whoever fasts Ramadan out of faith and seeking reward — his past sins are forgiven." — Prophet Muhammad ﷺ (Bukhari)</p>
    </div>
</div>

<!-- Confirm modal — used by Reset. Reusable yes/no prompt. -->
<div class="wf-modal" data-modal hidden role="dialog" aria-modal="true" aria-labelledby="fs-modal-title" aria-describedby="fs-modal-body">
    <div class="wf-modal-backdrop" data-modal-backdrop></div>
    <div class="wf-modal-card">
        <div class="wf-modal-icon" aria-hidden="true">↺</div>
        <h3 class="wf-modal-title" id="fs-modal-title" data-modal-title>Reset the calculator?</h3>
        <p class="wf-modal-body" id="fs-modal-body" data-modal-body>
            All entered values will be cleared. This can't be undone.
        </p>
        <div class="wf-modal-actions">
            <button type="button" class="wf-modal-btn ghost"  data-modal-cancel>Cancel</button>
            <button type="button" class="wf-modal-btn danger" data-modal-confirm>Yes, reset</button>
        </div>
    </div>
</div>

<style>
.fast-autofill{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:12px 0 4px}
.fast-autofill-btn{display:inline-flex;align-items:center;gap:7px;padding:8px 14px;border-radius:9px;
    border:1px solid #cbd5e1;background:#f8fafc;color:#334155;font:inherit;font-size:13px;font-weight:600;
    cursor:pointer;transition:background .15s,border-color .15s}
.fast-autofill-btn:hover{background:#eef2f7;border-color:#94a3b8}
.fast-autofill-btn:disabled{opacity:.6;cursor:default}
.fast-autofill-status{font-size:12.5px;line-height:1.4;color:#64748b}
.fast-autofill[data-state="loading"] .fast-autofill-status{color:#b45309}
.fast-autofill[data-state="done"]    .fast-autofill-status{color:#15803d}
.fast-autofill[data-state="warn"]    .fast-autofill-status{color:#b45309}
</style>
<script src="<?= e(asset_url('/assets/js/fasting.js')) ?>" defer></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
