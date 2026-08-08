<?php
require_once __DIR__ . '/../../includes/functions.php';

$SEO = seo_defaults(tool_seo_defaults('qurbani-calculator', [
    'breadcrumbs' => [
        ['name' => 'Home',                'url' => url('/index.php')],
        ['name' => 'Tools',               'url' => url('/islamic-tools/')],
        ['name' => 'Qurbani Calculator',  'url' => null],
    ],
    'jsonld' => schema_tool('qurbani-calculator'),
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
            <h1>Qurbani <span class="gradient-text">Calculator.</span></h1>
            <p class="hero-sub">Plan and budget your Qurbani (<em>Udhiyah</em>) for Eid al-Adha. Mix sheep, goat, cow shares, camel and buffalo — see total cost, total shares, and a clear breakdown.</p>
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
                    <path d="M12 2L9 9l-7 .8 5.3 5.1L6.1 22 12 18l5.9 4-1.2-7.1L22 9.8 15 9z"/>
                </svg>
            </div>
            <p class="quran-arabic" lang="ar" dir="rtl">
                لَن يَنَالَ اللَّهَ لُحُومُهَا وَلَا دِمَاؤُهَا وَلَٰكِن يَنَالُهُ التَّقْوَىٰ مِنكُمْ
            </p>
            <blockquote class="quran-translation">
                "Their flesh will not reach Allah, nor will their blood — but what reaches Him is the piety from you."
            </blockquote>
            <figcaption class="quran-ref">— Surah Al-Hajj 22:37</figcaption>
        </figure>
    </section>

    <!-- WHAT IS QURBANI (collapsible) -->
    <section class="container zakat-intro">
        <details class="zakat-info-card">
            <summary>
                <span class="zakat-info-icon">📖</span>
                <span class="zakat-info-title">New to Qurbani? Read this first</span>
                <span class="zakat-info-toggle">▾</span>
            </summary>
            <div class="zakat-info-body">
                <p><strong>Qurbani</strong> (also called <em>Udhiyah</em>) is the act of sacrificing a livestock animal during the days of Eid al-Adha (10th–13th of Dhul Hijjah). It commemorates Prophet Ibrahim's (AS) willingness to sacrifice his son for Allah's sake.</p>
                <div class="zakat-info-grid">
                    <div>
                        <h4>Eligible animals</h4>
                        <ul>
                            <li><strong>Sheep / Goat:</strong> 1 share = 1 person</li>
                            <li><strong>Cow / Buffalo:</strong> 7 shares (split among up to 7 people)</li>
                            <li><strong>Camel:</strong> 7 shares</li>
                            <li>Animal must be healthy, of the right age (sheep ≥6m, goat ≥1y, cow ≥2y, camel ≥5y)</li>
                        </ul>
                    </div>
                    <div>
                        <h4>Distribution (mustahabb)</h4>
                        <ul>
                            <li><strong>1/3</strong> for your own family</li>
                            <li><strong>1/3</strong> for relatives, neighbours, friends</li>
                            <li><strong>1/3</strong> for the poor and needy</li>
                            <li>Sacrifice must be done <em>after</em> Eid prayer on Eid day</li>
                        </ul>
                    </div>
                </div>
                <p class="zakat-info-foot"><strong>Disclaimer:</strong> This calculator helps with budgeting only. Local prices vary year to year — confirm with a trusted Qurbani service or local butcher. Different schools of fiqh have minor variations on rules; consult a qualified scholar for specifics.</p>
            </div>
        </details>
    </section>

    <!-- CALCULATOR -->
    <section class="section zakat-section">
        <div class="container">
            <div class="zakat-grid">

                <!-- ── LEFT: FORM ─────────────────────────────────── -->
                <form class="zakat-form qurbani-form" autocomplete="off" novalidate>

                    <!-- 1. Currency / FX -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">1</span> 🌍 Where are you?</h2>
                            <p>Pick your currency. Animal prices auto-fill with realistic per-country rates from major Islamic charity Qurbani campaigns.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="form-field">
                                <label for="q-currency">Currency</label>
                                <?php render_currency_select('q-currency', 'currency', 'USD'); ?>
                            </div>

                            <label class="fx-toggle" data-fx-toggle>
                                <input type="checkbox" name="useLiveFx" data-q-input />
                                <span class="fx-toggle-knob" aria-hidden="true"></span>
                                <span class="fx-toggle-text">
                                    <strong>Use live exchange rate</strong>
                                    <small>Convert from USD using today's FX (rough estimate — real prices vary by region)</small>
                                </span>
                            </label>

                            <div class="fx-warning" data-fx-warning hidden>
                                <span class="fx-warning-icon">⚠️</span>
                                <div class="fx-warning-text">
                                    <strong>Heads up:</strong> Live FX is just currency conversion. Real Qurbani prices are set by local butchers and charity partners, not exchange rates. Use this for rough estimates only.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Choose your animals -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">2</span> 🐑 Choose your animals</h2>
                            <p>Tap + and − to pick how many of each. Mix and match — one sheep + a cow share is fine.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="animal-list" data-animal-list>
                                <!-- Animals are rendered by JS so prices stay in sync with currency -->
                                <!-- but we provide a server-rendered fallback for SEO + no-JS -->
                                <?php
                                /* Render an animal row — editable price + stepper.
                                   Defaults below match the USD column of the JS RATES matrix; JS overwrites
                                   them on first paint to whatever currency was auto-detected. */
                                $animals = [
                                    ['id' => 'sheep',    'name' => 'Sheep / Lamb',  'meta' => 'Dunba · Lamb · 1 share = 1 person',     'unit' => 'animal', 'shares' => 1, 'default' => 175, 'qty' => 1, 'max' => 50],
                                    ['id' => 'goat',     'name' => 'Goat',          'meta' => 'Bakri · Bakra · 1 share = 1 person',    'unit' => 'animal', 'shares' => 1, 'default' => 200, 'qty' => 0, 'max' => 50],
                                    ['id' => 'cow_sh',   'name' => 'Cow share',     'meta' => '1/7 of a cow · most popular when sharing','unit' => 'share',  'shares' => 1, 'default' => 80,  'qty' => 0, 'max' => 50],
                                    ['id' => 'cow_whl',  'name' => 'Whole cow',     'meta' => '7 shares · for big families or groups', 'unit' => 'cow',    'shares' => 7, 'default' => 560, 'qty' => 0, 'max' => 20],
                                    ['id' => 'camel_sh', 'name' => 'Camel share',   'meta' => '1/7 of a camel · common in Gulf region', 'unit' => 'share', 'shares' => 1, 'default' => 100, 'qty' => 0, 'max' => 50],
                                    ['id' => 'buffalo',  'name' => 'Buffalo share', 'meta' => '1/7 of a buffalo · common in South Asia','unit' => 'share', 'shares' => 1, 'default' => 80,  'qty' => 0, 'max' => 50],
                                ];
                                $animal_emojis = ['sheep' => '🐑', 'goat' => '🐐', 'cow_sh' => '🐄', 'cow_whl' => '🐄', 'camel_sh' => '🐪', 'buffalo' => '🐃'];
                                foreach ($animals as $a):
                                    $emoji = $animal_emojis[$a['id']];
                                ?>
                                <div class="animal-row" data-animal="<?= e($a['id']) ?>">
                                    <div class="animal-info">
                                        <span class="animal-emoji"><?= $emoji ?></span>
                                        <div>
                                            <div class="animal-name"><?= e($a['name']) ?></div>
                                            <div class="animal-meta"><?= e($a['meta']) ?></div>
                                            <div class="animal-price-control">
                                                <label class="visually-hidden" for="q-price-<?= e($a['id']) ?>">Price per <?= e($a['name']) ?></label>
                                                <div class="input-currency-sm">
                                                    <span class="ic-prefix-sm" data-currency-symbol>$</span>
                                                    <input id="q-price-<?= e($a['id']) ?>"
                                                           type="number"
                                                           name="price_<?= e($a['id']) ?>"
                                                           data-animal-price-input
                                                           value="<?= (int) $a['default'] ?>"
                                                           data-default="<?= (int) $a['default'] ?>"
                                                           step="0.01" min="0" />
                                                </div>
                                                <span class="animal-price-meta">per <?= e($a['unit']) ?> · <strong><?= (int) $a['shares'] ?></strong> share<?= $a['shares'] > 1 ? 's' : '' ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="stepper" data-stepper-for="<?= e($a['id']) ?>">
                                        <button type="button" data-stepper="-" aria-label="Decrease <?= e($a['name']) ?>">−</button>
                                        <input id="q-<?= e($a['id']) ?>" name="<?= e($a['id']) ?>" type="number" value="<?= (int) $a['qty'] ?>" min="0" max="<?= (int) $a['max'] ?>" step="1" data-q-input />
                                        <button type="button" data-stepper="+" aria-label="Increase <?= e($a['name']) ?>">+</button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <p class="zakat-card-note">💡 <strong>About prices:</strong> Defaults are starting points based on what major Islamic charities (Islamic Relief, HHRD, Penny Appeal) publish each year. Real prices vary — confirm with your local charity or butcher.</p>
                        </div>
                    </div>

                    <!-- 3. Additional expenses + receipt date -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">3</span> 💰 Other costs &amp; date</h2>
                            <p>Add butcher fee, animal feed, transport — anything else you'll spend. Set the date for your printed receipt.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="extras-list">
                                <div class="extras-row">
                                    <span class="extras-icon">🔪</span>
                                    <div class="extras-info">
                                        <div class="extras-name">Qasai (butcher fee)</div>
                                        <div class="extras-meta">Slaughter, skinning, cutting the meat</div>
                                    </div>
                                    <div class="input-currency-sm">
                                        <span class="ic-prefix-sm" data-currency-symbol>$</span>
                                        <input id="q-extra-qasai" type="number" name="extra_qasai" value="0" min="0" step="0.01" data-q-input />
                                    </div>
                                </div>

                                <div class="extras-row">
                                    <span class="extras-icon">🌾</span>
                                    <div class="extras-info">
                                        <div class="extras-name">Animal feed</div>
                                        <div class="extras-meta">Grass / chara — for days the animal is kept</div>
                                    </div>
                                    <div class="input-currency-sm">
                                        <span class="ic-prefix-sm" data-currency-symbol>$</span>
                                        <input id="q-extra-feed" type="number" name="extra_feed" value="0" min="0" step="0.01" data-q-input />
                                    </div>
                                </div>

                                <div class="extras-row">
                                    <span class="extras-icon">🚛</span>
                                    <div class="extras-info">
                                        <div class="extras-name">Transportation</div>
                                        <div class="extras-meta">Bringing animal home or to slaughter</div>
                                    </div>
                                    <div class="input-currency-sm">
                                        <span class="ic-prefix-sm" data-currency-symbol>$</span>
                                        <input id="q-extra-transport" type="number" name="extra_transport" value="0" min="0" step="0.01" data-q-input />
                                    </div>
                                </div>

                                <div class="extras-row">
                                    <span class="extras-icon">➕</span>
                                    <div class="extras-info">
                                        <div class="extras-name">Other</div>
                                        <div class="extras-meta">Tip, helper, gifts, anything else</div>
                                    </div>
                                    <div class="input-currency-sm">
                                        <span class="ic-prefix-sm" data-currency-symbol>$</span>
                                        <input id="q-extra-other" type="number" name="extra_other" value="0" min="0" step="0.01" data-q-input />
                                    </div>
                                </div>
                            </div>

                            <div class="form-field date-field">
                                <label for="q-date">📅 Receipt date</label>
                                <input id="q-date" type="date" name="receipt_date" value="<?= date('Y-m-d') ?>" data-q-input />
                            </div>
                        </div>
                    </div>

                    <!-- 4. Distribution reminder -->
                    <div class="zakat-card zakat-card-confirm">
                        <div class="zakat-card-body">
                            <div class="when-to-pay">
                                <div class="wtp-icon">🤝</div>
                                <div>
                                    <div class="wtp-label">Distribution (mustahabb)</div>
                                    <p class="wtp-text">It is recommended to divide the meat into three parts: <strong>one third</strong> for your family, <strong>one third</strong> for relatives, neighbours and friends, and <strong>one third</strong> for the poor and needy. The sacrifice must be performed <strong>after Eid prayer</strong> on Eid day.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                </form>

                <!-- ── RIGHT: SUMMARY ─────────────────────────────── -->
                <aside class="zakat-summary" aria-label="Qurbani summary">
                    <div class="zakat-summary-inner">

                        <div class="zakat-status" data-q-status>
                            <span class="zakat-status-icon">🐑</span>
                            <span class="zakat-status-text">Pick at least one animal</span>
                        </div>

                        <div class="zakat-result">
                            <div class="zakat-result-label">Grand total</div>
                            <div class="zakat-result-amount" data-output="grandTotal">$175.00</div>
                        </div>

                        <ul class="zakat-mini">
                            <li><span>Animals</span><strong data-output="totalAnimals">1</strong></li>
                            <li><span>Shares</span><strong data-output="totalShares">1</strong></li>
                            <li><span>Animals subtotal</span><strong data-output="animalsSubtotal">$175.00</strong></li>
                            <li><span>Other expenses</span><strong data-output="extrasSubtotal">$0.00</strong></li>
                            <li class="net"><span>Grand total</span><strong data-output="grandTotal2">$175.00</strong></li>
                            <li class="date-line"><span>Receipt date</span><strong data-output="receiptDate">—</strong></li>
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
                <h2 class="section-h2">Your <span class="gradient">Qurbani</span> at a glance.</h2>
            </div>
            <div class="zakat-breakdown-card">
                <table class="zakat-breakdown">
                    <tbody>
                        <tr><td>🐑 Sheep / Lamb</td><td data-output="bd_sheep">0 × $0.00 = $0.00</td></tr>
                        <tr><td>🐐 Goat</td><td data-output="bd_goat">0 × $0.00 = $0.00</td></tr>
                        <tr><td>🐄 Cow share</td><td data-output="bd_cow_sh">0 × $0.00 = $0.00</td></tr>
                        <tr><td>🐄 Whole cow</td><td data-output="bd_cow_whl">0 × $0.00 = $0.00</td></tr>
                        <tr><td>🐪 Camel share</td><td data-output="bd_camel_sh">0 × $0.00 = $0.00</td></tr>
                        <tr><td>🐃 Buffalo share</td><td data-output="bd_buffalo">0 × $0.00 = $0.00</td></tr>
                        <tr class="subtotal"><td>Animals subtotal (<span data-output="bd_total_animals">1</span> animals · <span data-output="bd_total_shares">1</span> shares)</td><td data-output="bd_animals_subtotal">$175.00</td></tr>

                        <tr><td>🔪 Qasai (butcher fee)</td><td data-output="bd_qasai">$0.00</td></tr>
                        <tr><td>🌾 Animal feed</td><td data-output="bd_feed">$0.00</td></tr>
                        <tr><td>🚛 Transportation</td><td data-output="bd_transport">$0.00</td></tr>
                        <tr><td>➕ Other</td><td data-output="bd_other_extras">$0.00</td></tr>
                        <tr class="subtotal"><td>Other expenses subtotal</td><td data-output="bd_extras_subtotal">$0.00</td></tr>

                        <tr class="total"><td>Grand total Qurbani cost</td><td data-output="bd_total">$175.00</td></tr>
                        <tr><td>📅 Receipt date</td><td data-output="bd_date">—</td></tr>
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
                <h2 class="section-h2">Qurbani <span class="gradient">explained.</span></h2>
            </div>
            <?php
            $faqs = [
                ['q' => 'Who should perform Qurbani?',
                 'a' => 'Qurbani is wajib (obligatory in the Hanafi school) on every Muslim adult who owns wealth above the Zakat nisab on the days of Eid al-Adha. The Maliki, Shafi\'i and Hanbali schools consider it a strongly recommended sunnah (sunnah mu\'akkadah). Either way, every able family is encouraged to perform it.'],
                ['q' => 'How many shares can a cow, camel or buffalo be split into?',
                 'a' => 'A cow, buffalo or camel can be split into <strong>seven shares</strong> — meaning up to seven people can participate in one animal. Each person\'s intention must be sincerely for Qurbani (not just for meat). A sheep or goat is one share — one whole animal per person.'],
                ['q' => 'When is the Qurbani performed?',
                 'a' => 'Qurbani is performed on the <strong>10th, 11th, 12th and 13th of Dhul Hijjah</strong>, after the Eid prayer on the 10th. Sacrificing before the Eid prayer doesn\'t count — the animal would just be regular meat, and another sacrifice would be needed.'],
                ['q' => 'How should the meat be distributed?',
                 'a' => 'It\'s recommended (mustahabb) to divide the meat into thirds: one third for your family, one third for relatives and friends, and one third for the poor and needy. You can keep more or less depending on need — the spirit is sharing.'],
                ['q' => 'Can I do Qurbani in another country (e.g. through a charity)?',
                 'a' => 'Yes — many Muslims pay charities like Islamic Relief, HHRD, Penny Appeal etc. to perform their Qurbani in countries where the meat is more needed. This is widely accepted, but make sure the charity is reputable and follows correct Islamic procedure.'],
                ['q' => 'What animals are eligible?',
                 'a' => 'Sheep and goats must be at least 1 year old (sheep can be 6+ months if it looks like 1 year). Cows and buffalo at least 2 years. Camels at least 5 years. The animal must be healthy, free of major defects (no blindness, severe lameness, missing more than half horn/ear/teeth, etc.).'],
                ['q' => 'Do I need to perform Qurbani for each family member?',
                 'a' => 'The majority view (Maliki, Shafi\'i, Hanbali) is one Qurbani per household covers everyone. The Hanafi view requires Qurbani from each adult Muslim with wealth above nisab. Follow the position your local scholar advises.'],
                ['q' => 'Can I sell or give away the skin?',
                 'a' => 'Selling the skin for personal profit is not allowed. The skin can be used by the family, given to charity, or donated to charitable institutions. Many Muslims donate it directly to mosques or madrasas.'],
            ];
            ?>
            <div class="faq-list">
                <?php foreach ($faqs as $faq): ?>
                <div class="faq-item">
                    <div class="faq-q"><span><?= e($faq['q']) ?></span><div class="faq-q-icon"></div></div>
                    <div class="faq-a"><?= $faq['a'] /* allow inline <strong> */ ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php
            // For schema.org we need plain text — strip HTML
            jsonld_render([
                '@context' => 'https://schema.org', '@type' => 'FAQPage',
                'mainEntity' => array_map(fn($f) => [
                    '@type' => 'Question', 'name' => $f['q'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f['a'])],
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
            <div class="share-modal-icon">🐑</div>
            <h3 id="share-title">Share your Qurbani plan</h3>
            <p>Coordinate with family or friends. Your data stays private — share only what you choose.</p>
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
        <p class="share-modal-foot">"What reaches Allah is the piety from you." — Qur'an 22:37</p>
    </div>
</div>

<!-- Confirm modal — used by Reset. Reusable yes/no prompt. -->
<div class="wf-modal" data-modal hidden role="dialog" aria-modal="true" aria-labelledby="qb-modal-title" aria-describedby="qb-modal-body">
    <div class="wf-modal-backdrop" data-modal-backdrop></div>
    <div class="wf-modal-card">
        <div class="wf-modal-icon" aria-hidden="true">↺</div>
        <h3 class="wf-modal-title" id="qb-modal-title" data-modal-title>Reset the calculator?</h3>
        <p class="wf-modal-body" id="qb-modal-body" data-modal-body>
            All entered values will be cleared. This can't be undone.
        </p>
        <div class="wf-modal-actions">
            <button type="button" class="wf-modal-btn ghost"  data-modal-cancel>Cancel</button>
            <button type="button" class="wf-modal-btn danger" data-modal-confirm>Yes, reset</button>
        </div>
    </div>
</div>

<script src="<?= e(asset_url('/assets/js/qurbani.js')) ?>" defer></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
