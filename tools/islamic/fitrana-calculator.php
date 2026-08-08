<?php
require_once __DIR__ . '/../../includes/functions.php';

$SEO = seo_defaults(tool_seo_defaults('fitrana-calculator', [
    'breadcrumbs' => [
        ['name' => 'Home',                'url' => url('/index.php')],
        ['name' => 'Tools',               'url' => url('/islamic-tools/')],
        ['name' => 'Fitrana Calculator',  'url' => null],
    ],
    'jsonld' => schema_tool('fitrana-calculator'),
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
            <h1>Fitrana <span class="gradient-text">Calculator.</span></h1>
            <p class="hero-sub">Calculate <em>Zakat al-Fitr</em> for every member of your household — to be paid before the Eid prayer. Simple, accurate, and respectful of the obligation.</p>
        </div>
    </section>

    <div class="container breadcrumbs-wrap">
        <?= breadcrumbs_render($SEO['breadcrumbs']) ?>
    </div>

    <!-- HADITH -->
    <section class="container quran-verse-wrap">
        <figure class="quran-verse">
            <div class="quran-verse-deco" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M12 2L9 9l-7 .8 5.3 5.1L6.1 22 12 18l5.9 4-1.2-7.1L22 9.8 15 9z"/>
                </svg>
            </div>
            <p class="quran-arabic" lang="ar" dir="rtl">
                فَرَضَ رَسُولُ اللَّهِ ﷺ زَكَاةَ الْفِطْرِ صَاعًا مِنْ تَمْرٍ أَوْ صَاعًا مِنْ شَعِيرٍ عَلَى الْعَبْدِ وَالْحُرِّ وَالذَّكَرِ وَالْأُنْثَى وَالصَّغِيرِ وَالْكَبِيرِ مِنَ الْمُسْلِمِينَ
            </p>
            <blockquote class="quran-translation">
                "The Messenger of Allah ﷺ made <em>Zakat al-Fitr</em> obligatory — one saa' of dates or barley — upon the slave and the free, the male and the female, the young and the old of the Muslims."
            </blockquote>
            <figcaption class="quran-ref">— Hadith · Sahih al-Bukhari 1503 (Ibn Umar RA)</figcaption>
        </figure>
    </section>

    <!-- WHAT IS FITRANA (collapsible) -->
    <section class="container zakat-intro">
        <details class="zakat-info-card">
            <summary>
                <span class="zakat-info-icon">📖</span>
                <span class="zakat-info-title">New to Fitrana? Read this first</span>
                <span class="zakat-info-toggle">▾</span>
            </summary>
            <div class="zakat-info-body">
                <p><strong>Fitrana</strong> (also called <em>Zakat al-Fitr</em> or <em>Sadaqat al-Fitr</em>) is a small charity every Muslim must give before the Eid prayer at the end of Ramadan. It's <strong>not</strong> the same as the annual Zakat — Fitrana is much simpler:</p>
                <div class="zakat-info-grid">
                    <div>
                        <h4>What it is</h4>
                        <ul>
                            <li>One <em>saa'</em> (~2.5–3 kg) of staple food per person</li>
                            <li>Or its monetary value</li>
                            <li>Paid <strong>before Eid prayer</strong></li>
                            <li>Purifies the fast and feeds the poor on Eid day</li>
                        </ul>
                    </div>
                    <div>
                        <h4>Who must pay</h4>
                        <ul>
                            <li><strong>Every Muslim</strong> — adult, child, male, female</li>
                            <li>Head of household pays for all dependents</li>
                            <li>Even infants who were born or accepted Islam before sunset of the last day of Ramadan</li>
                            <li>No nisab — every household pays</li>
                        </ul>
                    </div>
                </div>
                <p class="zakat-info-foot"><strong>Disclaimer:</strong> This calculator is a helper. Local mosques publish current Fitrana rates each Ramadan — always check yours.</p>
            </div>
        </details>
    </section>

    <!-- CALCULATOR -->
    <section class="section zakat-section">
        <div class="container">
            <div class="zakat-grid">

                <!-- ── LEFT: FORM ─────────────────────────────────── -->
                <form class="zakat-form fitrana-form" autocomplete="off" novalidate>

                    <!-- 1. Who are you paying for? -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">1</span> 👨‍👩‍👧 Who are you paying for?</h2>
                            <p>Count yourself plus every dependent in your household. Tap + and − to adjust.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="people-list">
                                <div class="people-row people-row-locked">
                                    <div class="people-info">
                                        <span class="people-emoji">👤</span>
                                        <div>
                                            <div class="people-name">Yourself</div>
                                            <div class="people-meta">Always counted</div>
                                        </div>
                                    </div>
                                    <div class="people-count people-count-locked">1</div>
                                </div>

                                <div class="people-row">
                                    <div class="people-info">
                                        <span class="people-emoji">💍</span>
                                        <div>
                                            <div class="people-name">Spouse</div>
                                            <div class="people-meta">If married</div>
                                        </div>
                                    </div>
                                    <div class="stepper" data-stepper-for="spouse">
                                        <button type="button" data-stepper="-" aria-label="Decrease spouse">−</button>
                                        <input id="ft-spouse" name="spouse" type="number" value="0" min="0" max="1" step="1" data-fit-input />
                                        <button type="button" data-stepper="+" aria-label="Increase spouse">+</button>
                                    </div>
                                </div>

                                <div class="people-row">
                                    <div class="people-info">
                                        <span class="people-emoji">🧒</span>
                                        <div>
                                            <div class="people-name">Children</div>
                                            <div class="people-meta">All ages, including infants</div>
                                        </div>
                                    </div>
                                    <div class="stepper" data-stepper-for="children">
                                        <button type="button" data-stepper="-" aria-label="Decrease children">−</button>
                                        <input id="ft-children" name="children" type="number" value="0" min="0" max="20" step="1" data-fit-input />
                                        <button type="button" data-stepper="+" aria-label="Increase children">+</button>
                                    </div>
                                </div>

                                <div class="people-row">
                                    <div class="people-info">
                                        <span class="people-emoji">👵</span>
                                        <div>
                                            <div class="people-name">Other dependents</div>
                                            <div class="people-meta">Parents, relatives in your care</div>
                                        </div>
                                    </div>
                                    <div class="stepper" data-stepper-for="other">
                                        <button type="button" data-stepper="-" aria-label="Decrease others">−</button>
                                        <input id="ft-other" name="other" type="number" value="0" min="0" max="20" step="1" data-fit-input />
                                        <button type="button" data-stepper="+" aria-label="Increase others">+</button>
                                    </div>
                                </div>

                                <div class="people-total">
                                    <span class="people-total-label">Total household</span>
                                    <span class="people-total-value"><strong data-output="totalPeople">1</strong> <span data-output="peopleWord">person</span></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Choose staple food (sets the per-person rate) -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">2</span> 🌾 Which food are you paying in?</h2>
                            <p>Fitrana is one <em>saa'</em> of a staple food per person. Pick the food you'd like to pay in — the rate auto-fills with a typical value for your currency.</p>
                        </div>
                        <div class="zakat-card-body">

                            <div class="form-field">
                                <label for="ft-currency">Currency</label>
                                <?php render_currency_select('ft-currency', 'currency', 'USD'); ?>
                            </div>

                            <!-- Live FX toggle (opt-in, off by default) -->
                            <label class="fx-toggle" data-fx-toggle>
                                <input type="checkbox" name="useLiveFx" data-fit-input />
                                <span class="fx-toggle-knob" aria-hidden="true"></span>
                                <span class="fx-toggle-text">
                                    <strong>Use live exchange rate</strong>
                                    <small>Convert from USD using today's FX (rough estimate — not your mosque's rate)</small>
                                </span>
                            </label>

                            <!-- Warning banner appears only when toggle is on -->
                            <div class="fx-warning" data-fx-warning hidden>
                                <span class="fx-warning-icon">⚠️</span>
                                <div class="fx-warning-text">
                                    <strong>Heads up:</strong> Live exchange rates are <em>not</em> what your mosque actually charges.
                                    Mosques set Fitrana by local food prices, not currency conversion. Use this for rough estimates only —
                                    confirm the real figure with your local mosque.
                                </div>
                            </div>

                            <!-- Food-type selector grid -->
                            <div class="food-grid" role="radiogroup" aria-label="Staple food">
                                <button type="button" class="food-card active" data-food="wheat" role="radio" aria-checked="true">
                                    <span class="food-emoji">🌾</span>
                                    <span class="food-name">Wheat</span>
                                    <span class="food-meta">Gehun · Qamh</span>
                                    <span class="food-weight">~1.6 kg / person</span>
                                    <span class="food-rate" data-food-rate>$10</span>
                                </button>
                                <button type="button" class="food-card" data-food="flour" role="radio" aria-checked="false">
                                    <span class="food-emoji">🍞</span>
                                    <span class="food-name">Wheat Flour</span>
                                    <span class="food-meta">Atta · Maida</span>
                                    <span class="food-weight">~1.6 kg / person</span>
                                    <span class="food-rate" data-food-rate>$10</span>
                                </button>
                                <button type="button" class="food-card" data-food="barley" role="radio" aria-checked="false">
                                    <span class="food-emoji">🌾</span>
                                    <span class="food-name">Barley</span>
                                    <span class="food-meta">Jau · Sha'eer</span>
                                    <span class="food-weight">~2.5 kg / person</span>
                                    <span class="food-rate" data-food-rate>$12</span>
                                </button>
                                <button type="button" class="food-card" data-food="dates" role="radio" aria-checked="false">
                                    <span class="food-emoji">🌴</span>
                                    <span class="food-name">Dates</span>
                                    <span class="food-meta">Khajoor · Tamr</span>
                                    <span class="food-weight">~2.5 kg / person</span>
                                    <span class="food-rate" data-food-rate>$15</span>
                                </button>
                                <button type="button" class="food-card" data-food="raisins" role="radio" aria-checked="false">
                                    <span class="food-emoji">🍇</span>
                                    <span class="food-name">Raisins</span>
                                    <span class="food-meta">Kishmish · Zabeeb</span>
                                    <span class="food-weight">~2.5 kg / person</span>
                                    <span class="food-rate" data-food-rate>$15</span>
                                </button>
                                <button type="button" class="food-card" data-food="rice" role="radio" aria-checked="false">
                                    <span class="food-emoji">🍚</span>
                                    <span class="food-name">Rice</span>
                                    <span class="food-meta">Chawal · Aruz</span>
                                    <span class="food-weight">~2.5 kg / person</span>
                                    <span class="food-rate" data-food-rate>$10</span>
                                </button>
                            </div>

                            <div class="form-field">
                                <label for="ft-rate">Rate per person <span class="muted-label">(auto-filled — edit if your mosque publishes a different rate)</span></label>
                                <div class="input-currency">
                                    <span class="ic-prefix" data-currency-symbol>$</span>
                                    <input id="ft-rate" name="rate" type="number" step="0.01" min="0" value="10" data-fit-input />
                                </div>
                            </div>

                            <p class="zakat-card-note">💡 <strong>About these rates:</strong> Currency is auto-picked from your browser timezone. The per-food values are <strong>typical starting points</strong> based on what mosques and Islamic charities announce each Ramadan — not live exchange rates (Fitrana is set by local food prices, not FX). Always confirm the exact figure with your local mosque before paying.</p>
                        </div>
                    </div>

                    <!-- 3. When to pay -->
                    <div class="zakat-card zakat-card-confirm">
                        <div class="zakat-card-body">
                            <div class="when-to-pay">
                                <div class="wtp-icon">⏰</div>
                                <div>
                                    <div class="wtp-label">When to pay</div>
                                    <p class="wtp-text">Pay your Fitrana <strong>before Eid prayer</strong> on the morning of Eid al-Fitr. Many people pay it during the last 10 days of Ramadan to make sure it reaches the needy in time for Eid.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                </form>

                <!-- ── RIGHT: SUMMARY ─────────────────────────────── -->
                <aside class="zakat-summary" aria-label="Fitrana summary">
                    <div class="zakat-summary-inner">

                        <div class="zakat-status" data-fit-status>
                            <span class="zakat-status-icon">🤲</span>
                            <span class="zakat-status-text">Pay before Eid prayer</span>
                        </div>

                        <div class="zakat-result">
                            <div class="zakat-result-label">Total Fitrana for your household</div>
                            <div class="zakat-result-amount" data-output="totalFitrana">$10.00</div>
                        </div>

                        <ul class="zakat-mini">
                            <li><span>Household members</span><strong data-output="totalPeople2">1</strong></li>
                            <li><span>Per person</span><strong data-output="ratePerPerson">$10.00</strong></li>
                            <li class="net"><span>Total to pay</span><strong data-output="totalFitrana2">$10.00</strong></li>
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
                <h2 class="section-h2">Your <span class="gradient">Fitrana</span> at a glance.</h2>
            </div>
            <div class="zakat-breakdown-card">
                <table class="zakat-breakdown">
                    <tbody>
                        <tr><td>👤 Yourself</td><td data-output="bd_self">1</td></tr>
                        <tr><td>💍 Spouse</td><td data-output="bd_spouse">0</td></tr>
                        <tr><td>🧒 Children</td><td data-output="bd_children">0</td></tr>
                        <tr><td>👵 Other dependents</td><td data-output="bd_other">0</td></tr>
                        <tr class="subtotal"><td>Total household</td><td data-output="bd_total_people">1 person</td></tr>
                        <tr><td>Rate per person</td><td data-output="bd_rate">$10.00</td></tr>
                        <tr class="total"><td>Fitrana to pay (before Eid prayer)</td><td data-output="bd_total">$10.00</td></tr>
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
                <h2 class="section-h2">Fitrana <span class="gradient">explained.</span></h2>
            </div>
            <?php
            $faqs = [
                ['q' => 'What\'s the difference between Zakat and Fitrana?',
                 'a' => 'Zakat (annual zakat on wealth) is 2.5% of your wealth above nisab once a lunar year. Fitrana (Zakat al-Fitr) is a small fixed amount per person paid before Eid prayer — every Muslim pays, not just those above nisab. They\'re separate obligations and you pay both if applicable.'],
                ['q' => 'Do I pay for my children too?',
                 'a' => 'Yes. The head of the household pays Fitrana for every dependent — spouse, children of all ages (including infants), and any relatives in your care. One saa\' (or its monetary value) per person.'],
                ['q' => 'When exactly should it be paid?',
                 'a' => 'Fitrana becomes obligatory at sunset on the last day of Ramadan. It must be paid before the Eid prayer the next morning. Most people pay it during the last 10 days of Ramadan to ensure it reaches the needy in time for them to enjoy Eid.'],
                ['q' => 'How much is one saa\' in money?',
                 'a' => 'One saa\' is roughly 2.5–3 kg of staple food (dates, wheat, barley, rice, raisins). The monetary equivalent varies by region and food prices. Local mosques and Islamic centres publish a current rate each Ramadan — typically $5–15 in the West, Rs 250–400 in Pakistan, etc.'],
                ['q' => 'Can I pay in money instead of food?',
                 'a' => 'The Hanafi school explicitly permits paying the monetary equivalent, which is the most practical for needy people today. Other schools traditionally preferred food but most contemporary scholars accept money for ease of distribution. Follow your local mosque\'s guidance.'],
                ['q' => 'Who should receive Fitrana?',
                 'a' => 'Fitrana is given to the same eight categories of recipients as regular Zakat (Qur\'an 9:60), with priority for the poor and needy. The most reliable way to give it is through your local mosque or a trusted Zakat-distributing charity.'],
                ['q' => 'What if I forget and miss the Eid prayer?',
                 'a' => 'If you genuinely forgot, pay it as soon as you remember — it\'s still considered Fitrana, not regular charity. Avoid intentional delay; the whole purpose is for the poor to receive it before Eid.'],
                ['q' => 'Do I pay Fitrana for an unborn child?',
                 'a' => 'Most scholars say it\'s not obligatory for an unborn child but is recommended (mustahabb) if the soul has been breathed in (after 120 days). Some scholars do require it. Check your local scholar.'],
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
            <h3 id="share-title">Share your Fitrana plan</h3>
            <p>Remind friends and family — Fitrana is due before Eid prayer.</p>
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
        <p class="share-modal-foot">"The fast remains suspended between the heavens and the earth until Fitrana is paid." — Anas (RA), as narrated</p>
    </div>
</div>

<!-- Confirm modal — used by Reset. Reusable yes/no prompt. -->
<div class="wf-modal" data-modal hidden role="dialog" aria-modal="true" aria-labelledby="ft-modal-title" aria-describedby="ft-modal-body">
    <div class="wf-modal-backdrop" data-modal-backdrop></div>
    <div class="wf-modal-card">
        <div class="wf-modal-icon" aria-hidden="true">↺</div>
        <h3 class="wf-modal-title" id="ft-modal-title" data-modal-title>Reset the calculator?</h3>
        <p class="wf-modal-body" id="ft-modal-body" data-modal-body>
            All entered values will be cleared. This can't be undone.
        </p>
        <div class="wf-modal-actions">
            <button type="button" class="wf-modal-btn ghost"  data-modal-cancel>Cancel</button>
            <button type="button" class="wf-modal-btn danger" data-modal-confirm>Yes, reset</button>
        </div>
    </div>
</div>

<script src="<?= e(asset_url('/assets/js/fitrana.js')) ?>" defer></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
