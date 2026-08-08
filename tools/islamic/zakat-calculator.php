<?php
require_once __DIR__ . '/../../includes/functions.php';

$SEO = seo_defaults(tool_seo_defaults('zakat-calculator', [
    'breadcrumbs' => [
        ['name' => 'Home',             'url' => url('/index.php')],
        ['name' => 'Tools',            'url' => url('/islamic-tools/')],
        ['name' => 'Zakat Calculator', 'url' => null],
    ],
    // Full graph: Organization + SoftwareApplication (FAQPage emits separately
    // from the FAQ section's existing jsonld_render call below)
    'jsonld' => schema_tool('zakat-calculator'),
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
            <h1>Zakat <span class="gradient-text">Calculator.</span></h1>
            <p class="hero-sub">Calculate your annual Zakat in minutes. Works for cash, gold, silver, investments, and business assets — in any currency. Your data stays in your browser.</p>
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
                    <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/>
                </svg>
            </div>
            <p class="quran-arabic" lang="ar" dir="rtl">
                خُذْ مِنْ أَمْوَالِهِمْ صَدَقَةً تُطَهِّرُهُمْ وَتُزَكِّيهِم بِهَا
            </p>
            <blockquote class="quran-translation">
                "Take from their wealth a charity by which you purify them and cause them to increase in goodness."
            </blockquote>
            <figcaption class="quran-ref">— Surah At-Tawbah 9:103</figcaption>
        </figure>
    </section>

    <!-- WHAT IS ZAKAT (collapsible) -->
    <section class="container zakat-intro">
        <details class="zakat-info-card">
            <summary>
                <span class="zakat-info-icon">📖</span>
                <span class="zakat-info-title">New to Zakat? Read this first</span>
                <span class="zakat-info-toggle">▾</span>
            </summary>
            <div class="zakat-info-body">
                <p><strong>Zakat</strong> is one of the five pillars of Islam — an annual obligatory charity of <strong>2.5%</strong> of your zakatable wealth, paid once your wealth has stayed above a threshold (the <em>nisab</em>) for one full lunar year (the <em>hawl</em>).</p>
                <div class="zakat-info-grid">
                    <div>
                        <h4>What's zakatable?</h4>
                        <ul>
                            <li>Cash, savings, and bank balances</li>
                            <li>Gold and silver (jewelry included)</li>
                            <li>Investments — stocks, mutual funds, crypto</li>
                            <li>Business inventory at market value</li>
                            <li>Money owed to you (likely to be paid)</li>
                        </ul>
                    </div>
                    <div>
                        <h4>What's NOT zakatable?</h4>
                        <ul>
                            <li>Your home (primary residence)</li>
                            <li>Your personal car</li>
                            <li>Furniture and personal belongings</li>
                            <li>Tools you use to work</li>
                            <li>Money you owe to others (deductible)</li>
                        </ul>
                    </div>
                </div>
                <p class="zakat-info-foot"><strong>Disclaimer:</strong> This calculator is an educational aid. For complex situations (business shares, pension funds, inheritance), please consult a qualified scholar.</p>
            </div>
        </details>
    </section>

    <!-- CALCULATOR -->
    <section class="section zakat-section">
        <div class="container">
            <div class="zakat-grid">

                <!-- ── LEFT: FORM ─────────────────────────────────── -->
                <form class="zakat-form" autocomplete="off" novalidate>

                    <!-- Settings card -->
                    <div class="zakat-card zakat-settings">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">1</span> Settings</h2>
                            <p>Pick your currency and nisab basis. Update gold/silver prices to today's rates if you want precise figures.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="zakat-row zakat-row-3">
                                <div class="form-field">
                                    <label for="z-currency">Currency</label>
                                    <?php render_currency_select('z-currency', 'currency', 'USD'); ?>
                                </div>

                                <div class="form-field">
                                    <label for="z-nisab-basis">Nisab basis <span class="hint" title="Silver gives a lower threshold (more inclusive) — recommended by most contemporary scholars.">?</span></label>
                                    <select id="z-nisab-basis" name="nisab_basis">
                                        <option value="silver" selected>Silver (recommended)</option>
                                        <option value="gold">Gold</option>
                                    </select>
                                </div>

                                <div class="form-field">
                                    <label for="z-unit">Weight unit</label>
                                    <select id="z-unit" name="unit">
                                        <option value="g" selected>Grams (g)</option>
                                        <option value="tola">Tola</option>
                                    </select>
                                </div>
                            </div>

                            <div class="zakat-row zakat-row-2">
                                <div class="form-field">
                                    <label for="z-gold-price">Gold price <span class="muted-label">(per gram, 24k pure)</span></label>
                                    <div class="input-currency">
                                        <span class="ic-prefix" data-currency-symbol>$</span>
                                        <input id="z-gold-price" name="gold_price" type="number" step="0.01" min="0" value="80" data-zakat-input />
                                    </div>
                                </div>
                                <div class="form-field">
                                    <label for="z-silver-price">Silver price <span class="muted-label">(per gram)</span></label>
                                    <div class="input-currency">
                                        <span class="ic-prefix" data-currency-symbol>$</span>
                                        <input id="z-silver-price" name="silver_price" type="number" step="0.01" min="0" value="1" data-zakat-input />
                                    </div>
                                </div>
                            </div>
                            <div class="zakat-live" data-live-rates data-mode="auto" data-state="loading">
                                <span class="zakat-live-dot" aria-hidden="true"></span>
                                <span class="zakat-live-status" data-live-status>Loading live gold &amp; silver rates…</span>
                            </div>
                            <p class="zakat-card-note">
                                Prices auto-update from live gold &amp; silver spot rates in your selected currency.
                                Prefer your local jeweller's rate? Just type over them — your value is kept.
                                Source: <a href="https://www.gold-api.com/" rel="noopener noreferrer" target="_blank">gold-api.com</a> spot price.
                            </p>
                        </div>
                    </div>

                    <!-- Cash & Bank -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">2</span> 💵 Cash &amp; Bank</h2>
                            <p>All money you hold — physical cash, current accounts, savings, investment cash, money in digital wallets.</p>
                        </div>
                        <div class="zakat-card-body">
                            <?php
                            $cash_fields = [
                                'cash_hand' => 'Cash in hand',
                                'cash_bank' => 'Bank accounts (savings + current)',
                                'cash_other' => 'Other cash (PayPal, wallets, etc.)',
                            ];
                            foreach ($cash_fields as $name => $label): ?>
                                <div class="form-field">
                                    <label for="z-<?= $name ?>"><?= $label ?></label>
                                    <div class="input-currency">
                                        <span class="ic-prefix" data-currency-symbol>$</span>
                                        <input id="z-<?= $name ?>" name="<?= $name ?>" type="number" step="0.01" min="0" placeholder="0.00" data-zakat-input data-asset="cash" />
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Gold -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">3</span> 🪙 Gold</h2>
                            <p>Total weight of gold you own (jewelry, coins, bars). Karat purity is applied automatically.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="zakat-row zakat-row-2">
                                <div class="form-field">
                                    <label for="z-gold-weight">Gold weight <span class="muted-label" data-unit-label>(grams)</span></label>
                                    <div class="input-unit">
                                        <input id="z-gold-weight" name="gold_weight" type="number" step="0.01" min="0" placeholder="0.00" data-zakat-input />
                                        <span class="iu-suffix" data-unit-suffix>g</span>
                                    </div>
                                </div>
                                <div class="form-field">
                                    <label for="z-gold-karat">Karat (purity)</label>
                                    <select id="z-gold-karat" name="gold_karat" data-zakat-input>
                                        <option value="24">24k (pure)</option>
                                        <option value="22" selected>22k (most jewelry)</option>
                                        <option value="21">21k</option>
                                        <option value="18">18k</option>
                                        <option value="14">14k</option>
                                    </select>
                                </div>
                            </div>
                            <p class="zakat-card-note">If you own gold of multiple karats, run the calculation in batches or convert manually.</p>
                        </div>
                    </div>

                    <!-- Silver -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">4</span> 🥈 Silver</h2>
                            <p>Total weight of silver you own.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="form-field">
                                <label for="z-silver-weight">Silver weight <span class="muted-label" data-unit-label>(grams)</span></label>
                                <div class="input-unit">
                                    <input id="z-silver-weight" name="silver_weight" type="number" step="0.01" min="0" placeholder="0.00" data-zakat-input />
                                    <span class="iu-suffix" data-unit-suffix>g</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Investments -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">5</span> 📈 Investments</h2>
                            <p>Current market value of your investments. Use today's price.</p>
                        </div>
                        <div class="zakat-card-body">
                            <?php
                            $inv_fields = [
                                'inv_stocks' => 'Stocks &amp; mutual funds',
                                'inv_crypto' => 'Cryptocurrency',
                                'inv_pension' => 'Pension (accessible portion only)',
                                'inv_other' => 'Other investments',
                            ];
                            foreach ($inv_fields as $name => $label): ?>
                                <div class="form-field">
                                    <label for="z-<?= $name ?>"><?= $label ?></label>
                                    <div class="input-currency">
                                        <span class="ic-prefix" data-currency-symbol>$</span>
                                        <input id="z-<?= $name ?>" name="<?= $name ?>" type="number" step="0.01" min="0" placeholder="0.00" data-zakat-input data-asset="investments" />
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Business -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">6</span> 🏢 Business Assets</h2>
                            <p>Skip if you don't run a business. Tools/equipment used for work are not zakatable.</p>
                        </div>
                        <div class="zakat-card-body">
                            <?php
                            $biz_fields = [
                                'biz_inventory' => 'Inventory at market value',
                                'biz_receivables' => 'Money owed to your business (likely to receive)',
                                'biz_cash' => 'Cash held by the business',
                            ];
                            foreach ($biz_fields as $name => $label): ?>
                                <div class="form-field">
                                    <label for="z-<?= $name ?>"><?= $label ?></label>
                                    <div class="input-currency">
                                        <span class="ic-prefix" data-currency-symbol>$</span>
                                        <input id="z-<?= $name ?>" name="<?= $name ?>" type="number" step="0.01" min="0" placeholder="0.00" data-zakat-input data-asset="business" />
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Liabilities -->
                    <div class="zakat-card zakat-card-debit">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">7</span> ➖ Liabilities (deductible)</h2>
                            <p>Debts and bills you owe. These reduce your net wealth.</p>
                        </div>
                        <div class="zakat-card-body">
                            <?php
                            $liab_fields = [
                                'liab_short' => 'Short-term debts due within 12 months',
                                'liab_bills' => 'Bills due (rent, utilities)',
                                'liab_other' => 'Wages owed, taxes due, other',
                            ];
                            foreach ($liab_fields as $name => $label): ?>
                                <div class="form-field">
                                    <label for="z-<?= $name ?>"><?= $label ?></label>
                                    <div class="input-currency">
                                        <span class="ic-prefix" data-currency-symbol>$</span>
                                        <input id="z-<?= $name ?>" name="<?= $name ?>" type="number" step="0.01" min="0" placeholder="0.00" data-zakat-input data-asset="liability" />
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <p class="zakat-card-note">For long-term loans (mortgage, multi-year debt), most scholars suggest deducting only the next 12 months' worth.</p>
                        </div>
                    </div>

                    <!-- Hawl confirmation -->
                    <div class="zakat-card zakat-card-confirm">
                        <div class="zakat-card-body">
                            <div class="form-field form-checkbox">
                                <input id="z-hawl" name="hawl_confirmed" type="checkbox" data-zakat-input />
                                <label for="z-hawl"><strong>I confirm my wealth has stayed above the nisab threshold for one full lunar year (hawl).</strong> If you only just reached the nisab, set a reminder for one Islamic year from today and recalculate then.</label>
                            </div>
                        </div>
                    </div>

                </form>

                <!-- ── RIGHT: SUMMARY ─────────────────────────────── -->
                <aside class="zakat-summary" aria-label="Zakat summary">
                    <div class="zakat-summary-inner">

                        <!-- Status banner -->
                        <div class="zakat-status" data-zakat-status>
                            <span class="zakat-status-icon">⏳</span>
                            <span class="zakat-status-text">Enter your assets to see your Zakat</span>
                        </div>

                        <!-- Live result -->
                        <div class="zakat-result">
                            <div class="zakat-result-label">Zakat due (2.5%)</div>
                            <div class="zakat-result-amount" data-output="zakatDue">$0.00</div>
                        </div>

                        <!-- Nisab progress -->
                        <div class="zakat-progress-wrap">
                            <div class="zakat-progress-meta">
                                <span>Net wealth</span>
                                <span><strong data-output="nisabProgress">0%</strong> of nisab</span>
                            </div>
                            <div class="zakat-progress-bar">
                                <div class="zakat-progress-fill" data-output="progressFill" style="width:0%"></div>
                            </div>
                            <div class="zakat-progress-meta">
                                <span data-output="netWealth">$0.00</span>
                                <span>Nisab: <span data-output="nisabValue">$0.00</span></span>
                            </div>
                        </div>

                        <!-- Mini breakdown -->
                        <ul class="zakat-mini">
                            <li><span>Total assets</span><strong data-output="totalAssets">$0.00</strong></li>
                            <li><span>Liabilities</span><strong data-output="totalLiab">$0.00</strong></li>
                            <li class="net"><span>Net wealth</span><strong data-output="netWealth2">$0.00</strong></li>
                        </ul>

                        <!-- Actions -->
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

                        <p class="zakat-summary-note">🔒 Your data stays in your browser. Auto-saved so you can come back later.</p>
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
                <h2 class="section-h2">How your Zakat is <span class="gradient">calculated.</span></h2>
            </div>
            <div class="zakat-breakdown-card">
                <table class="zakat-breakdown">
                    <tbody>
                        <tr><td>💵 Cash &amp; Bank</td><td data-output="bd_cash">$0.00</td></tr>
                        <tr><td>🪙 Gold (after karat purity)</td><td data-output="bd_gold">$0.00</td></tr>
                        <tr><td>🥈 Silver</td><td data-output="bd_silver">$0.00</td></tr>
                        <tr><td>📈 Investments</td><td data-output="bd_investments">$0.00</td></tr>
                        <tr><td>🏢 Business assets</td><td data-output="bd_business">$0.00</td></tr>
                        <tr class="subtotal"><td>Total assets</td><td data-output="bd_totalAssets">$0.00</td></tr>
                        <tr class="negative"><td>− Liabilities</td><td data-output="bd_liabilities">$0.00</td></tr>
                        <tr class="subtotal"><td>Net wealth</td><td data-output="bd_netWealth">$0.00</td></tr>
                        <tr><td>Nisab threshold (<span data-output="bd_nisabBasis">silver</span>)</td><td data-output="bd_nisab">$0.00</td></tr>
                        <tr><td>Above nisab?</td><td data-output="bd_aboveNisab">—</td></tr>
                        <tr><td>Hawl confirmed?</td><td data-output="bd_hawl">—</td></tr>
                        <tr class="total"><td>Zakat due (2.5%)</td><td data-output="bd_zakat">$0.00</td></tr>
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
                <h2 class="section-h2">Zakat <span class="gradient">explained.</span></h2>
                <p class="section-desc">Quick answers to the questions we hear most often.</p>
            </div>
            <?php
            $faqs = [
                ['q' => 'What exactly is nisab?',
                 'a' => 'Nisab is the minimum wealth threshold below which Zakat is not obligatory. It\'s defined by the Prophet ﷺ as the value of 87.48 grams of gold OR 612.36 grams of silver. Most contemporary scholars recommend using the silver nisab because it gives a lower threshold, meaning more wealth qualifies for Zakat — and more deserving people receive it.'],
                ['q' => 'What is hawl?',
                 'a' => 'Hawl is the requirement that your wealth must stay above the nisab for one full Islamic (lunar) year — roughly 354 days. If your wealth dips below nisab during the year, the clock resets when it goes back above.'],
                ['q' => 'Should I use gold or silver nisab?',
                 'a' => 'Most scholars today recommend silver nisab — it leads to a lower threshold and thus more Zakat being paid to those in need, which aligns with the spirit of the obligation. Some scholars (particularly Hanafi) accept gold nisab for someone who has no silver. Use what your trusted local scholar advises.'],
                ['q' => 'Is jewelry zakatable?',
                 'a' => 'There is scholarly disagreement. The majority view (Maliki, Shafi\'i, Hanbali) is that gold/silver jewelry above personal-use quantity is zakatable. The Hanafi view is that all gold and silver — including all jewelry — is zakatable. This calculator includes all gold/silver weight you enter.'],
                ['q' => 'Is my house or car zakatable?',
                 'a' => 'No. Your primary residence, personal car, furniture, clothing, and tools you use to earn a living are not zakatable. Property held with the intention to sell, however, is zakatable at its market value.'],
                ['q' => 'What about money owed to me?',
                 'a' => 'If the debt is likely to be repaid (a friend\'s loan, an invoice from a reliable client), it is zakatable now. Bad debts (unlikely to be recovered) are not — pay Zakat when received.'],
                ['q' => 'Can I deduct my mortgage?',
                 'a' => 'Most contemporary scholars allow you to deduct the next 12 months\' worth of mortgage payments — not the full outstanding balance. Use that as the figure for "long-term debts" in this calculator.'],
                ['q' => 'Are stocks and crypto zakatable?',
                 'a' => 'Yes. For long-term investments, Zakat is on the current market value. For short-term trading, treat it like business inventory — also at market value. The same applies to cryptocurrency.'],
                ['q' => 'Is pension money zakatable?',
                 'a' => 'Only the portion you can actually access. If your pension is locked until retirement, most scholars say no Zakat until you can withdraw. If you can access it now (with penalty), it is zakatable.'],
                ['q' => 'When should I pay Zakat?',
                 'a' => 'Once your wealth has stayed above nisab for one full lunar year. Many people pick a fixed Islamic date (e.g. 1st Ramadan) each year to make tracking simpler.'],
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
            $faq_jsonld = [
                '@context' => 'https://schema.org', '@type' => 'FAQPage',
                'mainEntity' => array_map(fn($f) => [
                    '@type' => 'Question', 'name' => $f['q'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                ], $faqs),
            ];
            jsonld_render($faq_jsonld);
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
            <h3 id="share-title">Share your Zakat calculation</h3>
            <p>Encourage others to fulfil this beautiful obligation. Your data stays private — share what you choose.</p>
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
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 018.413 3.488 11.824 11.824 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.711.306 1.265.489 1.697.626.713.226 1.362.194 1.875.118.572-.085 1.758-.719 2.006-1.413.247-.694.247-1.289.173-1.413z"/></svg>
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

        <p class="share-modal-foot">"Wealth never decreases by giving charity." — Prophet Muhammad ﷺ (Sahih Muslim)</p>
    </div>
</div>

<!-- Confirm modal — used by Reset. Reusable yes/no prompt. -->
<div class="wf-modal" data-modal hidden role="dialog" aria-modal="true" aria-labelledby="zk-modal-title" aria-describedby="zk-modal-body">
    <div class="wf-modal-backdrop" data-modal-backdrop></div>
    <div class="wf-modal-card">
        <div class="wf-modal-icon" aria-hidden="true">↺</div>
        <h3 class="wf-modal-title" id="zk-modal-title" data-modal-title>Reset the calculator?</h3>
        <p class="wf-modal-body" id="zk-modal-body" data-modal-body>
            All entered values will be cleared. This can't be undone.
        </p>
        <div class="wf-modal-actions">
            <button type="button" class="wf-modal-btn ghost"  data-modal-cancel>Cancel</button>
            <button type="button" class="wf-modal-btn danger" data-modal-confirm>Yes, reset</button>
        </div>
    </div>
</div>

<style>
.zakat-live{display:flex;align-items:center;gap:9px;margin:4px 0 8px;padding:9px 13px;border-radius:10px;
    font-size:13px;line-height:1.45;background:#f1f5f9;border:1px solid #e2e8f0;color:#334155}
.zakat-live-dot{flex:none;width:9px;height:9px;border-radius:50%;background:#94a3b8;transition:background .2s}
.zakat-live[data-state="live"]{background:rgba(22,163,74,.08);border-color:rgba(22,163,74,.25);color:#15803d}
.zakat-live[data-state="live"] .zakat-live-dot{background:#16a34a;box-shadow:0 0 0 3px rgba(22,163,74,.18)}
.zakat-live[data-state="loading"] .zakat-live-dot{background:#f59e0b;animation:zakatPulse 1s ease-in-out infinite}
.zakat-live[data-state="warn"]{background:rgba(245,158,11,.09);border-color:rgba(245,158,11,.28);color:#b45309}
.zakat-live[data-state="warn"] .zakat-live-dot{background:#f59e0b}
.zakat-live[data-state="idle"] .zakat-live-dot{background:#6366f1}
.zakat-live-status b{font-weight:700}
.zakat-live-btn{background:none;border:0;padding:0;margin:0;font:inherit;color:#4f46e5;font-weight:600;
    cursor:pointer;text-decoration:underline;text-underline-offset:2px}
.zakat-live-btn:hover{opacity:.8}
@keyframes zakatPulse{0%,100%{opacity:1}50%{opacity:.35}}
</style>
<script src="<?= e(asset_url('/assets/js/zakat.js')) ?>" defer></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
