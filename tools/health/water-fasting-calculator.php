<?php
require_once __DIR__ . '/../../includes/functions.php';

$SEO = seo_defaults(tool_seo_defaults('water-fasting-calculator', [
    'breadcrumbs' => [
        ['name' => 'Home',                       'url' => url('/index.php')],
        ['name' => 'Tools',                      'url' => url('/health-tools/')],
        ['name' => 'Water Fasting Calculator',   'url' => null],
    ],
    'jsonld' => schema_tool('water-fasting-calculator'),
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
                <span>Live tracker · 9 protocols · Free</span>
            </div>
            <h1>Water Fasting <span class="gradient-text">Calculator.</span></h1>
            <p class="hero-sub">Pick a fasting protocol — 16:8, OMAD, 24h, 48h, 72h, or custom — set when you last ate, and watch live as your body moves through ketosis, autophagy and stem cell regeneration. With water intake and calorie estimates.</p>
        </div>
    </section>

    <div class="container breadcrumbs-wrap">
        <?= breadcrumbs_render($SEO['breadcrumbs']) ?>
    </div>

    <!-- INTRO -->
    <section class="container zakat-intro">
        <details class="zakat-info-card">
            <summary>
                <span class="zakat-info-icon">💧</span>
                <span class="zakat-info-title">New to water fasting? Read this first</span>
                <span class="zakat-info-toggle">▾</span>
            </summary>
            <div class="zakat-info-body">
                <p><strong>Water fasting</strong> means consuming only water (and usually electrolytes) for a defined period. As the fast progresses, your body shifts through several metabolic states — burning glucose, then glycogen, then fat (ketosis), and eventually triggering cellular repair (autophagy) and stem cell renewal.</p>
                <div class="zakat-info-grid">
                    <div>
                        <h4>Generally safe for</h4>
                        <ul>
                            <li>Healthy adults</li>
                            <li>Beginners doing 16:8 or 24h fasts</li>
                            <li>People not on medication</li>
                            <li>Non-pregnant, non-breastfeeding</li>
                        </ul>
                    </div>
                    <div>
                        <h4>Talk to a doctor first if you</h4>
                        <ul>
                            <li>Have diabetes or take blood-sugar meds</li>
                            <li>Are pregnant, breastfeeding, or under 18</li>
                            <li>Have a history of eating disorders</li>
                            <li>Plan a fast longer than 48 hours</li>
                            <li>Take prescription medication</li>
                        </ul>
                    </div>
                </div>
                <p class="zakat-info-foot"><strong>Important:</strong> This calculator is for information only and is not medical advice. Stop fasting and seek help if you feel unwell — dizzy, faint, irregular heartbeat, severe weakness.</p>
            </div>
        </details>
    </section>

    <!-- CALCULATOR -->
    <section class="section zakat-section">
        <div class="container">
            <div class="zakat-grid">

                <!-- ── LEFT: FORM ─────────────────────────────────── -->
                <form class="zakat-form water-fasting-form" autocomplete="off" novalidate>

                    <!-- 1. Protocol -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">1</span> 🎯 Pick a protocol</h2>
                            <p>Each protocol has a target fasting duration. Beginners — start with 16:8.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="wf-proto-grid" role="radiogroup" aria-label="Fasting protocol" data-proto-grid>
                                <button type="button" class="wf-proto-card active" data-proto="16:8" data-hours="16" role="radio" aria-checked="true">
                                    <span class="wf-proto-name">16:8</span>
                                    <span class="wf-proto-meta">16h fast · 8h eat</span>
                                    <span class="wf-proto-tag">Beginner</span>
                                </button>
                                <button type="button" class="wf-proto-card" data-proto="18:6" data-hours="18" role="radio" aria-checked="false">
                                    <span class="wf-proto-name">18:6</span>
                                    <span class="wf-proto-meta">18h fast · 6h eat</span>
                                    <span class="wf-proto-tag">Step up</span>
                                </button>
                                <button type="button" class="wf-proto-card" data-proto="20:4" data-hours="20" role="radio" aria-checked="false">
                                    <span class="wf-proto-name">20:4</span>
                                    <span class="wf-proto-meta">Warrior · 4h window</span>
                                    <span class="wf-proto-tag">Advanced</span>
                                </button>
                                <button type="button" class="wf-proto-card" data-proto="OMAD" data-hours="23" role="radio" aria-checked="false">
                                    <span class="wf-proto-name">OMAD</span>
                                    <span class="wf-proto-meta">23h · 1 meal a day</span>
                                    <span class="wf-proto-tag">Advanced</span>
                                </button>
                                <button type="button" class="wf-proto-card" data-proto="24h" data-hours="24" role="radio" aria-checked="false">
                                    <span class="wf-proto-name">24h</span>
                                    <span class="wf-proto-meta">Full day fast</span>
                                    <span class="wf-proto-tag">Autophagy</span>
                                </button>
                                <button type="button" class="wf-proto-card" data-proto="36h" data-hours="36" role="radio" aria-checked="false">
                                    <span class="wf-proto-name">36h</span>
                                    <span class="wf-proto-meta">Monk fast</span>
                                    <span class="wf-proto-tag">HGH boost</span>
                                </button>
                                <button type="button" class="wf-proto-card" data-proto="48h" data-hours="48" role="radio" aria-checked="false">
                                    <span class="wf-proto-name">48h</span>
                                    <span class="wf-proto-meta">2-day fast</span>
                                    <span class="wf-proto-tag">Deep autophagy</span>
                                </button>
                                <button type="button" class="wf-proto-card" data-proto="72h" data-hours="72" role="radio" aria-checked="false">
                                    <span class="wf-proto-name">72h</span>
                                    <span class="wf-proto-meta">3-day · stem cells</span>
                                    <span class="wf-proto-tag">Expert</span>
                                </button>
                                <button type="button" class="wf-proto-card" data-proto="5-day" data-hours="120" role="radio" aria-checked="false">
                                    <span class="wf-proto-name">5-day</span>
                                    <span class="wf-proto-meta">Extended reset</span>
                                    <span class="wf-proto-tag">Doctor-supervised</span>
                                </button>
                                <button type="button" class="wf-proto-card" data-proto="custom" data-hours="0" role="radio" aria-checked="false">
                                    <span class="wf-proto-name">Custom</span>
                                    <span class="wf-proto-meta">Pick your own</span>
                                    <span class="wf-proto-tag">⚙️</span>
                                </button>
                            </div>

                            <div class="wf-custom-row" data-custom-row hidden>
                                <div class="wf-custom-row-arrow" aria-hidden="true"></div>
                                <div class="wf-custom-row-inner">
                                    <label class="wf-custom-row-label" for="wf-custom-hours">
                                        <span class="wf-custom-row-icon">⚙️</span>
                                        Custom fast length
                                    </label>
                                    <div class="wf-custom-input-wrap">
                                        <input type="number" id="wf-custom-hours" name="customHours"
                                               min="1" max="240" step="1"
                                               placeholder="e.g. 30"
                                               inputmode="numeric" />
                                        <span class="wf-custom-input-suffix">hours</span>
                                    </div>
                                    <small class="wf-custom-row-help">Range 1–240 hours. For fasts over 48h, please consult a doctor first.</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. When did you last eat -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">2</span> ⏱️ When did you last eat?</h2>
                            <p>The clock starts the moment you finished your last meal. Use a quick button or pick a time below.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="wf-quick-row">
                                <button type="button" class="wf-quick wf-quick-primary" data-quick="0">▶ Start fast now</button>
                                <button type="button" class="wf-quick" data-quick="1">1h ago</button>
                                <button type="button" class="wf-quick" data-quick="3">3h ago</button>
                                <button type="button" class="wf-quick" data-quick="6">6h ago</button>
                                <button type="button" class="wf-quick" data-quick="12">12h ago</button>
                                <button type="button" class="wf-quick" data-quick="18">18h ago</button>
                                <button type="button" class="wf-quick" data-quick="24">24h ago</button>
                            </div>

                            <div class="wf-divider"><span>or pick an exact time</span></div>

                            <div class="wf-exact-time">
                                <label class="wf-exact-time-label" for="wf-start">
                                    <span class="wf-exact-time-icon">📅</span>
                                    When did you finish eating?
                                </label>
                                <input type="datetime-local" id="wf-start" name="startTime" class="wf-exact-time-input" />
                                <small class="wf-exact-time-help" data-start-hint>Use this if your last meal was hours or days ago — the timer picks up from that moment.</small>
                            </div>
                        </div>
                    </div>

                    <!-- 3. About you -->
                    <div class="zakat-card">
                        <div class="zakat-card-head">
                            <h2><span class="zakat-card-num">3</span> 👤 About you <span class="zakat-card-optional">— optional</span></h2>
                            <p>Used for water intake, calorie burn and weight loss estimates. Stays in your browser.</p>
                        </div>
                        <div class="zakat-card-body">
                            <div class="zakat-row zakat-row-2">
                                <div class="form-field">
                                    <label for="wf-weight">Your weight</label>
                                    <div class="input-unit">
                                        <input type="number" id="wf-weight" name="weight" min="20" max="400" step="0.1" placeholder="70" inputmode="decimal" />
                                        <div class="iu-suffix wf-unit-toggle" data-unit-toggle>
                                            <button type="button" class="wf-unit-btn active" data-unit="kg">kg</button>
                                            <button type="button" class="wf-unit-btn" data-unit="lb">lb</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-field">
                                    <label for="wf-activity">Activity level</label>
                                    <select id="wf-activity" name="activity">
                                        <option value="sedentary">Sedentary — desk job</option>
                                        <option value="light" selected>Light — some walking</option>
                                        <option value="moderate">Moderate — gym 3-4×/wk</option>
                                        <option value="active">Active — gym 5-6×/wk</option>
                                        <option value="athlete">Athlete — daily intense</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                </form>

                <!-- ── RIGHT: RESULTS ────────────────────────────────── -->
                <aside class="zakat-summary" data-summary>

                    <!-- Live progress -->
                    <!-- `idle` class is set on first paint so the markup matches the
                         idle-state look (greyed numbers, slate pill). JS removes it
                         when an active fast is detected from localStorage. -->
                    <div class="zakat-summary-inner wf-progress-card idle" data-progress-card>
                        <div class="wf-status-pill idle" data-status-pill>
                            <span class="wf-pulse" aria-hidden="true"></span>
                            <span data-status-text>No fast started</span>
                        </div>

                        <div class="wf-ring-wrap">
                            <svg class="wf-ring" viewBox="0 0 200 200" aria-hidden="true">
                                <defs>
                                    <linearGradient id="wf-ring-gradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%"   stop-color="#0891b2" />
                                        <stop offset="50%"  stop-color="#06b6d4" />
                                        <stop offset="100%" stop-color="#22d3ee" />
                                    </linearGradient>
                                </defs>
                                <circle class="wf-ring-bg"   cx="100" cy="100" r="86" />
                                <circle class="wf-ring-fill" cx="100" cy="100" r="86" data-ring-fill />
                            </svg>
                            <div class="wf-ring-center">
                                <div class="wf-ring-pct" data-ring-pct>—</div>
                                <div class="wf-ring-elapsed" data-ring-elapsed>00:00:00</div>
                                <div class="wf-ring-label">elapsed</div>
                            </div>
                        </div>

                        <div class="wf-stats-row">
                            <div class="wf-stat">
                                <div class="wf-stat-label">Remaining</div>
                                <div class="wf-stat-value" data-time-remaining>—</div>
                            </div>
                            <div class="wf-stat">
                                <div class="wf-stat-label">Ends at</div>
                                <div class="wf-stat-value" data-end-time>—</div>
                            </div>
                            <div class="wf-stat">
                                <div class="wf-stat-label">Protocol</div>
                                <div class="wf-stat-value" data-proto-label>16:8</div>
                            </div>
                        </div>

                        <div class="wf-actions">
                            <button type="button" class="wf-action-btn primary" data-action-start hidden>▶ Start fast now</button>
                            <button type="button" class="wf-action-btn ghost"   data-action-reset>↺ Reset</button>
                        </div>
                    </div>

                    <!-- Current phase -->
                    <div class="zakat-summary-inner wf-phase-card">
                        <div class="wf-phase-head">
                            <span class="wf-phase-emoji" data-phase-emoji>🍽️</span>
                            <div>
                                <div class="wf-phase-eyebrow">You're in</div>
                                <div class="wf-phase-name" data-phase-name>Digestion</div>
                            </div>
                        </div>
                        <p class="wf-phase-desc" data-phase-desc>Your body is processing your last meal — insulin is high and energy is being stored.</p>
                        <div class="wf-phase-next" data-phase-next-row>
                            <span class="wf-phase-next-icon">→</span>
                            <span><strong data-phase-next-name>Glycogen burn</strong> in <span data-phase-next-time>4h 0m</span></span>
                        </div>
                    </div>

                    <!-- Phase timeline -->
                    <div class="zakat-summary-inner wf-timeline-card">
                        <div class="wf-timeline-head">
                            <h3>Fasting phases</h3>
                            <p>What's happening at each stage</p>
                        </div>
                        <ol class="wf-timeline" data-timeline></ol>
                    </div>

                    <!-- Estimated stats -->
                    <div class="zakat-summary-inner wf-est-card">
                        <div class="wf-est-head">
                            <h3>📊 Estimates</h3>
                            <p>Based on your weight, activity and time fasted so far.</p>
                        </div>
                        <div class="wf-est-grid">
                            <div class="wf-est-item">
                                <div class="wf-est-icon">🔥</div>
                                <div>
                                    <div class="wf-est-label">Calories burned</div>
                                    <div class="wf-est-value"><span data-est-cal>—</span> <small>kcal</small></div>
                                </div>
                            </div>
                            <div class="wf-est-item">
                                <div class="wf-est-icon">⚖️</div>
                                <div>
                                    <div class="wf-est-label">Fat loss</div>
                                    <div class="wf-est-value"><span data-est-fat>—</span> <small>kg</small></div>
                                    <div class="wf-est-note">Most early weight loss is water — real fat loss kicks in after 24h.</div>
                                </div>
                            </div>
                            <div class="wf-est-item">
                                <div class="wf-est-icon">💧</div>
                                <div>
                                    <div class="wf-est-label">Water target today</div>
                                    <div class="wf-est-value"><span data-est-water>—</span> <small>ml</small> · <span data-est-water-oz>—</span> <small>fl oz</small></div>
                                    <div class="wf-est-note">Add a pinch of salt + electrolytes if fasting &gt;18h.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Disclaimer -->
                    <div class="wf-disclaimer">
                        <strong>⚠️ Not medical advice.</strong> Estimates are rough and based on averages. Stop fasting and seek help if you feel dizzy, weak, or unwell. Consult a doctor before fasts over 48 hours, or any fast if you have medical conditions or take medication.
                    </div>

                </aside>

            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section class="section faq-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Common questions</span>
                <h2 class="section-h2">Water fasting <span class="gradient">explained.</span></h2>
            </div>
            <?php
            $faqs = [
                ['q' => 'What is autophagy and when does it start?',
                 'a' => 'Autophagy is the body\'s cellular cleanup process — old, damaged proteins are broken down and recycled. Research suggests it begins ramping up around 16–18 hours into a fast, becomes significant by 24 hours, and peaks during 48–72 hours. The process slows again once you eat.'],
                ['q' => 'When does ketosis start during a water fast?',
                 'a' => 'For most people, mild ketosis begins around 12–16 hours of fasting (faster if you\'re already low-carb). Deeper ketosis with stable energy and mental clarity tends to set in at 18–24 hours. Blood ketone meters or urine strips can confirm it.'],
                ['q' => 'Can I drink coffee or tea during a water fast?',
                 'a' => 'Strict water fasts are water-only. "Clean" intermittent fasts often allow black coffee, plain tea and electrolytes — these have negligible calories and don\'t spike insulin meaningfully. Avoid milk, sugar, juice and anything with calories. This calculator assumes a water-only or "clean" fast.'],
                ['q' => 'How much water should I drink while fasting?',
                 'a' => 'A common guideline is 30–35 ml per kg of body weight per day, which the calculator estimates for you. During longer fasts you also need electrolytes — sodium, potassium and magnesium — because you\'re not getting them from food. A pinch of pink salt and an electrolyte mix go a long way.'],
                ['q' => 'Will I lose weight during a water fast?',
                 'a' => 'Yes — but most weight lost in the first 24–48 hours is water and stored glycogen, not fat. Real fat loss begins around 24h and accelerates from 48h onward. Expect ~0.3–0.5 kg of true fat per day during extended fasts. Some weight returns once you eat and rehydrate.'],
                ['q' => 'Is fasting safe?',
                 'a' => 'For most healthy adults, short fasts (up to 24h) are well-tolerated. Risks rise with duration. Common side effects: hunger, fatigue, headaches, irritability, cold hands. Stop fasting and seek help if you feel faint, have heart palpitations, severe dizziness, or significant weakness. Don\'t fast if pregnant, breastfeeding, under 18, or with diabetes/eating-disorder history without medical supervision.'],
                ['q' => 'How do I break a long fast safely?',
                 'a' => 'Start small — bone broth, a few berries, a small handful of nuts, or a bit of cooked vegetables. Wait 30–60 minutes, then a slightly larger meal. Avoid sugar, processed carbs, big portions and alcohol for the first meal. The longer the fast, the slower you should refeed — refeeding syndrome is real after 5+ day fasts.'],
                ['q' => 'How does this calculator work?',
                 'a' => 'It takes your protocol\'s target hours and your last-meal time, computes elapsed and remaining time, identifies your current metabolic phase based on standard physiology references, and estimates calories burned (your weight × activity × hours fasted), fat loss (calories ÷ 7700 kcal/kg) and water needs (~30 ml/kg). Everything runs in your browser — no data is sent anywhere.'],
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

    <!-- Confirm modal (used by Reset; reusable for any yes/no prompt) -->
    <div class="wf-modal" data-modal hidden role="dialog" aria-modal="true" aria-labelledby="wf-modal-title" aria-describedby="wf-modal-body">
        <div class="wf-modal-backdrop" data-modal-backdrop></div>
        <div class="wf-modal-card">
            <div class="wf-modal-icon" aria-hidden="true">↺</div>
            <h3 class="wf-modal-title" id="wf-modal-title" data-modal-title>Reset the calculator?</h3>
            <p class="wf-modal-body" id="wf-modal-body" data-modal-body>
                Your current fast and saved preferences will be cleared. This can't be undone.
            </p>
            <div class="wf-modal-actions">
                <button type="button" class="wf-modal-btn ghost"  data-modal-cancel>Cancel</button>
                <button type="button" class="wf-modal-btn danger" data-modal-confirm>Yes, reset</button>
            </div>
        </div>
    </div>

</main>

<script src="<?= e(asset_url('/assets/js/water-fasting.js')) ?>" defer></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
