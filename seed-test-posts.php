<?php
/**
 * One-shot test-data seeder. Run from CLI:
 *   php seed-test-posts.php
 *
 * Creates 8 varied posts across all 4 categories + subcategories, with realistic
 * tags, FAQs, body content, cover images, alt text, and mixed featured/dates so
 * the public site has enough material to exercise every feature.
 *
 * Idempotent — uses post_save() which upserts by slug. Re-running just refreshes.
 */
require_once __DIR__ . '/includes/functions.php';

$posts = [
    [
        'slug'     => 'how-to-calculate-zakat-2026',
        'title'    => 'How to Calculate Zakat in 2026 - A Complete Guide',
        'excerpt'  => 'A step-by-step guide to calculating your annual Zakat, covering Nisab thresholds, eligible wealth, and worked examples for gold, silver, cash and savings.',
        'category' => 'islamic',
        'subcategory' => 'zakat',
        'date'     => '2026-05-26',
        'featured' => true,
        'image'    => 'https://images.unsplash.com/photo-1591622962664-d39a4ccdd34c?w=1200',
        'image_alt'=> 'Stack of gold coins next to a Quran, illustrating Zakat-eligible wealth',
        'tags'     => ['Zakat', 'Ramadan', 'Nisab', 'Islamic Finance', 'Gold', 'Silver'],
        'body'     => '<h2>What is Zakat?</h2><p>Zakat is one of the five pillars of Islam - an obligatory annual charity of 2.5% on eligible wealth above the Nisab threshold.</p><h2>Calculating Your Nisab</h2><p>Nisab equals 87.48g of gold or 612.36g of silver. Whichever is lower in your local currency is the threshold you must exceed.</p><h2>Worked Example</h2><p>If you have $10,000 in savings, you owe $250 in Zakat (2.5%).</p>',
        'faq'      => [
            ['q' => 'When is Zakat due?',                'a' => 'Zakat is due once a full lunar year has passed on wealth above the Nisab threshold.'],
            ['q' => 'Do I pay Zakat on my home?',        'a' => 'No, Zakat is not due on your primary residence or personal-use items.'],
            ['q' => 'Can I pay Zakat in installments?', 'a' => 'Yes, scholars permit splitting Zakat payments throughout the year.'],
        ],
    ],
    [
        'slug'     => 'zakat-calculator-5-common-mistakes',
        'title'    => '5 Common Zakat Calculation Mistakes (and How to Avoid Them)',
        'excerpt'  => 'Even diligent Muslims slip up on Zakat. From forgetting business inventory to double-counting savings, here are the 5 mistakes we see most often.',
        'category' => 'islamic',
        'subcategory' => 'zakat',
        'date'     => '2026-05-18',
        'featured' => false,
        'image'    => 'https://images.unsplash.com/photo-1565514020179-026b92b84bb6?w=1200',
        'image_alt'=> 'Person reviewing notebook with financial calculations',
        'tags'     => ['Zakat', 'Mistakes', 'Islamic Finance', 'Tips'],
        'body'     => '<h2>Mistake 1: Forgetting Business Inventory</h2><p>Stock-in-trade counts toward your Zakatable wealth. Many forget to include retail or wholesale inventory.</p><h2>Mistake 2: Skipping Receivables</h2><p>Money lent to friends or owed to you (and likely to be repaid) is Zakatable.</p><h2>Mistake 3: Using the Gregorian Year</h2><p>Zakat is measured against a full lunar (Hijri) year, not 365 days.</p><h2>Mistake 4: Wrong Nisab Reference</h2><p>Use the lower of gold or silver Nisab in your local currency.</p><h2>Mistake 5: Excluding Investments</h2><p>Stocks, ETFs, and mutual funds typically count - check with a scholar for specifics.</p>',
        'faq'      => [
            ['q' => 'What if I forgot last year\'s Zakat?', 'a' => 'Pay it as soon as you remember - the obligation does not lapse.'],
            ['q' => 'Are retirement accounts Zakatable?',   'a' => 'It depends on accessibility - locked pensions generally are not, but accessible savings are.'],
        ],
    ],
    [
        'slug'     => 'ramadan-2026-sehri-iftar-guide',
        'title'    => 'Ramadan 2026: Complete Sehri & Iftar Times Guide',
        'excerpt'  => 'Find accurate Sehri and Iftar timings for any city worldwide, plus a planning checklist to make the most of every fast in Ramadan 2026.',
        'category' => 'islamic',
        'subcategory' => 'ramadan',
        'date'     => '2026-05-10',
        'featured' => true,
        'image'    => 'https://images.unsplash.com/photo-1583338917496-2c5e8be6e1e2?w=1200',
        'image_alt'=> 'Iftar meal spread on a table with dates and water at sunset',
        'tags'     => ['Ramadan', 'Sehri', 'Iftar', 'Calendar'],
        'body'     => '<h2>When is Ramadan 2026?</h2><p>Ramadan 2026 is expected to begin around February 17, 2026, depending on moon sighting in your region.</p><h2>How to Find Accurate Timings</h2><p>Use our free <a href="/islamic-tools/ramadan-calendar/">Ramadan Calendar</a> for city-specific Sehri and Iftar times.</p><h2>Pre-Ramadan Checklist</h2><p>Stock the pantry, plan meals, set prayer reminders, and review your Zakat status before the month begins.</p>',
        'faq'      => [
            ['q' => 'What time does Sehri end?',  'a' => 'Sehri ends at Fajr (true dawn) - check your local prayer time for the exact minute.'],
            ['q' => 'Can I eat after the Adhan?', 'a' => 'No, eating must stop at the start of Fajr. The Adhan signals the deadline.'],
            ['q' => 'Is the moon sighting global?', 'a' => 'Most countries use local sighting; some follow Saudi Arabia. Check your local mosque.'],
        ],
    ],
    [
        'slug'     => 'what-is-nisab-zakat-threshold-explained',
        'title'    => 'What is Nisab? Understanding the Zakat Threshold',
        'excerpt'  => 'Nisab is the minimum amount of wealth a Muslim must possess before Zakat becomes obligatory. Here is how it is calculated and why it changes every year.',
        'category' => 'educational',
        'subcategory' => 'finance',
        'date'     => '2026-04-22',
        'featured' => false,
        'image'    => 'https://images.unsplash.com/photo-1610375461246-83df859d849d?w=1200',
        'image_alt'=> 'Gold and silver bars representing the two Nisab benchmarks',
        'tags'     => ['Nisab', 'Zakat', 'Islamic Finance', 'Gold', 'Silver'],
        'body'     => '<h2>The Two Nisab Benchmarks</h2><p>Nisab can be measured against gold (87.48g) or silver (612.36g). Most scholars recommend using the lower of the two in your local currency.</p><h2>Why Does Nisab Change?</h2><p>Because gold and silver prices fluctuate daily, the Nisab threshold in dollars (or any currency) changes too. Always check the current price.</p><h2>Calculating Your Nisab</h2><p>Multiply 87.48 by the current gold price per gram (or 612.36 by silver). Whichever is lower is your Nisab.</p>',
        'faq'      => [
            ['q' => 'Why is silver Nisab lower?',           'a' => 'Silver has fallen relative to gold historically, so its Nisab threshold is now much lower in real terms.'],
            ['q' => 'Which Nisab should I use?',             'a' => 'Most contemporary scholars recommend silver Nisab as it captures more Zakat for the poor.'],
        ],
    ],
    [
        'slug'     => 'qurbani-2026-rules-shares-pricing',
        'title'    => 'Qurbani 2026: Rules, Shares, and Animal Pricing',
        'excerpt'  => 'A complete Qurbani guide for Eid al-Adha 2026 - who must perform it, the rules per animal, share splitting, and average pricing across major regions.',
        'category' => 'islamic',
        'subcategory' => 'qurbani',
        'date'     => '2026-05-02',
        'featured' => false,
        'image'    => 'https://images.unsplash.com/photo-1547106634-56dcd53ae883?w=1200',
        'image_alt'=> 'Sheep grazing in a green field representing Qurbani sacrifice',
        'tags'     => ['Qurbani', 'Eid', 'Islamic Finance'],
        'body'     => '<h2>Who Must Perform Qurbani?</h2><p>Every adult Muslim who meets the Nisab threshold on the days of Eid al-Adha is expected to offer Qurbani.</p><h2>Shares Per Animal</h2><p>Sheep and goats count as 1 share. Cows, buffalos, and camels can be split into 7 shares.</p><h2>Average Pricing</h2><p>Pricing varies widely. A goat in Pakistan averages $150-300; a cow share $100-200. Always verify with your local supplier.</p>',
        'faq'      => [
            ['q' => 'When is Eid al-Adha 2026?', 'a' => 'Expected around June 16, 2026 - subject to moon sighting.'],
            ['q' => 'Can I donate my Qurbani share?', 'a' => 'Yes - many charities arrange Qurbani in regions where meat is needed most.'],
            ['q' => 'How many parts are the meat divided into?', 'a' => 'Traditionally three: family, relatives/friends, and the poor.'],
        ],
    ],
    [
        'slug'     => '15-cool-gamertag-ideas-for-streamers',
        'title'    => '15 Cool Gamertag Ideas Every Streamer Should Steal',
        'excerpt'  => 'Stuck on a username? These 15 gamertag patterns - from fierce one-word handles to combo names with numbers - will spark something for your next stream.',
        'category' => 'generators',
        'subcategory' => 'gamertag',
        'date'     => '2026-05-20',
        'featured' => true,
        'image'    => 'https://images.unsplash.com/photo-1542751371-adc38448a05e?w=1200',
        'image_alt'=> 'Gaming setup with RGB lighting and dual monitors',
        'tags'     => ['Gamertag', 'Gaming', 'Username', 'Social Media'],
        'body'     => '<h2>1-3: One-Word Power Names</h2><p>Punchy single words: Reaper, Vortex, Spectre. Memorable, brandable.</p><h2>4-7: Animal + Adjective</h2><p>FrostWolf, CrimsonHawk, ElectricFox. Easy to visualize.</p><h2>8-11: Number Twists</h2><p>X_Phantom_07, Nyx404, GhostMode99. Numbers help availability.</p><h2>12-15: Inside Jokes</h2><p>Lean into your personality - inside jokes make handles stick.</p>',
        'faq'      => [
            ['q' => 'Should I use numbers?',        'a' => 'Numbers help when names are taken - keep them short (2-3 digits).'],
            ['q' => 'Is my real name a bad idea?',   'a' => 'For streaming, prefer a handle - it is brandable and protects privacy.'],
            ['q' => 'How long should a gamertag be?', 'a' => 'Aim for 6-12 characters - long enough to be unique, short enough to type.'],
        ],
    ],
    [
        'slug'     => 'aesthetic-instagram-bio-templates',
        'title'    => '50+ Aesthetic Instagram Bio Templates (Copy & Paste)',
        'excerpt'  => 'From minimalist three-liners to symbol-heavy aesthetic bios - copy any template, swap in your details, and paste it straight to your profile.',
        'category' => 'generators',
        'subcategory' => 'instagram',
        'date'     => '2026-05-15',
        'featured' => false,
        'image'    => 'https://images.unsplash.com/photo-1611162617474-5b21e879e113?w=1200',
        'image_alt'=> 'Phone showing an aesthetic Instagram profile',
        'tags'     => ['Instagram', 'Bio', 'Social Media', 'Tips'],
        'body'     => '<h2>Minimalist Bios</h2><p>Three lines, lots of breathing room: "creating · sharing · living"</p><h2>Symbol-Heavy Aesthetic</h2><p>Mix unicode symbols with line breaks for a moody, design-y feel.</p><h2>Bio Generators</h2><p>Try our <a href="/generator-tools/instagram-bio-generator/">Instagram Bio Generator</a> for 12 vibes including cute, funny, and business.</p>',
        'faq'      => [
            ['q' => 'How long can Instagram bios be?', 'a' => '150 characters max - every character counts.'],
            ['q' => 'Can I use line breaks?',          'a' => 'Yes - paste them in from a notes app since the IG editor strips them.'],
        ],
    ],
    [
        'slug'     => '5-pro-tips-to-boost-productivity',
        'title'    => '5 Pro Tips to Boost Your Daily Productivity',
        'excerpt'  => 'Small workflow shifts compound fast. These 5 evidence-backed tips will reclaim 1-2 hours from your day without changing your tools.',
        'category' => 'tips',
        'subcategory' => 'workflow',
        'date'     => '2026-05-08',
        'featured' => false,
        'image'    => 'https://images.unsplash.com/photo-1499750310107-5fef28a66643?w=1200',
        'image_alt'=> 'Clean desk with notebook and laptop showing focused workspace',
        'tags'     => ['Tips', 'Productivity', 'Workflow'],
        'body'     => '<h2>1. Time-Block Your Calendar</h2><p>Treat focus blocks like meetings. If it is not on the calendar, it does not happen.</p><h2>2. Batch Shallow Work</h2><p>Group email, Slack, and admin into 2-3 windows daily instead of constant context switches.</p><h2>3. End-of-Day Review</h2><p>Spend 5 minutes shutting down: top 3 tomorrow, anything blocked, anything to follow up.</p><h2>4. Single-Tasking</h2><p>One tab, one tool. Multi-tasking is a tax you pay in mistakes.</p><h2>5. Default to Defaults</h2><p>Use your tools the way they shipped before customizing. Less time tweaking, more time doing.</p>',
        'faq'      => [
            ['q' => 'How long should focus blocks be?', 'a' => '60-90 minutes is the sweet spot for most people.'],
            ['q' => 'Is multitasking really that bad?',  'a' => 'Studies show 20-40% productivity loss vs. single-tasking.'],
        ],
    ],
];

$ok = $fail = 0;
foreach ($posts as $p) {
    $p['status'] = 'published';
    $p['author'] = 'AQZ Team';
    $p['_original_slug'] = $p['slug']; // upsert by slug
    $result = post_save($p);
    if ($result === false) {
        echo "✗ failed: {$p['slug']}\n";
        $fail++;
    } else {
        echo "✓ saved:  {$p['slug']}\n";
        $ok++;
    }
}

echo "\nDone — {$ok} saved, {$fail} failed.\n";
