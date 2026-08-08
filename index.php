<?php
/**
 * Homepage.
 */
require_once __DIR__ . '/includes/functions.php';

// Pull latest 3 posts for the blog teaser section
$blog_teasers = post_query(['limit' => 3])['items'];

$SEO = seo_defaults([
    'title'       => SITE_NAME . ' — ' . SITE_TAGLINE,
    'description' => SITE_DESCRIPTION,
    'canonical'   => absolute_url('/'),
    'active_nav'  => 'home',
    // Full homepage schema bundle: Organization + WebSite + WebPage
    // (BreadcrumbList auto-emits when $SEO['breadcrumbs'] is populated)
    'jsonld'      => schema_homepage(),
]);

include __DIR__ . '/includes/header.php';
?>

    <main id="main">

    <section class="hero">
        <div class="mesh-bg" aria-hidden="true">
            <div class="mesh-orb mesh-1"></div>
            <div class="mesh-orb mesh-2"></div>
            <div class="mesh-orb mesh-3"></div>
        </div>

        <div class="container hero-inner">
            <div class="hero-badge">
                <span class="hero-badge-pill">New</span>
                <span><strong><?= (int) tools_count() ?>+</strong> free tools · No signup · No ads</span>
            </div>
            <h1>
                Free Online Tools, <span class="gradient-text">beautifully simple.</span>
            </h1>
            <p class="hero-sub">
                A growing library of free online calculators, generators, and everyday utilities — fast, instant, and thoughtfully designed. No signup, no fees, no fuss.
            </p>
            <div class="hero-cta">
                <a class="btn-primary" href="#islamic-tools">
                    Explore all tools
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                </a>
                <a class="btn-secondary" href="<?= e(url('/blog.php')) ?>">Read our blog</a>
            </div>

            <!-- SEO-rich anchor chips: keyword-loaded, visual interest, deep links -->
            <div class="hero-chips" aria-label="Popular tools">
                <span class="hero-chips-label">Popular:</span>
                <a class="hero-chip" href="<?= e(tool_url('zakat-calculator')) ?>">🕌 Zakat Calculator</a>
                <a class="hero-chip" href="<?= e(tool_url('ramadan-calendar')) ?>">📅 Ramadan Calendar</a>
                <a class="hero-chip" href="<?= e(tool_url('instagram-bio-generator')) ?>">📸 Instagram Bio</a>
                <a class="hero-chip" href="<?= e(tool_url('tiktok-username-generator')) ?>">🎵 TikTok Username</a>
                <a class="hero-chip" href="<?= e(tool_url('gamertag-generator')) ?>">🎮 Gamertag</a>
                <a class="hero-chip" href="<?= e(tool_url('weird-text-generator')) ?>">✨ Fancy Text</a>
                <a class="hero-chip" href="<?= e(tool_url('water-fasting-calculator')) ?>">💧 Fasting</a>
            </div>

            <div class="hero-trust">
                <div class="trust-item">
                    <span class="trust-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span> 100% Free Forever
                </div>
                <div class="trust-item">
                    <span class="trust-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span> No Sign-up
                </div>
                <div class="trust-item">
                    <span class="trust-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span> Privacy First
                </div>
                <div class="trust-item">
                    <span class="trust-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span> Works Offline
                </div>
            </div>
        </div>
    </section>

    <?php
    // Render tool sections from the registry instead of hard-coding markup.
    // Each section gets a premium, consistent header (eyebrow + h2 + sub) plus
    // the standard tools grid below. Per-category tone is set in $sections_meta
    // — keep the copy generic and confident; the chips on the hero already
    // do the keyword work for SEO.
    $sections_meta = [
        'islamic' => [
            // id + hash use the URL-slug form so they match the .htaccess
            // category-landing redirect target (/islamic-tools/ → #islamic-tools).
            'id'           => 'islamic-tools',
            'title'        => 'Islamic Tools',
            'emoji'        => '🕌',
            'card_prefix'  => 'tool-card-',
            'bg_soft'      => false,
            'hash'         => 'islamic-tools',
            // Generic but SEO-rich (keeps the exact "Islamic Tools" phrase
            // — the high-volume search query users actually type).
            'eyebrow'      => 'Islamic',
            'h2_lead'      => 'Free',
            'h2_accent'    => 'Islamic Tools',
            'h2_tail'      => 'for everyday practice.',
            'gradient'     => 'gradient-accent', // green
            'sub'          => 'Beautifully designed Islamic tools to help you stay consistent with prayer, fasting, and giving. Fast, accurate, and free for everyone.',
        ],
        'generators' => [
            'id'           => 'generator-tools',
            'title'        => 'Generator Tools',
            'emoji'        => '🎨',
            'card_prefix'  => 'text-tool-',
            'bg_soft'      => true,
            'hash'         => 'generator-tools',
            'eyebrow'      => 'Generators',
            'h2_lead'      => 'Free',
            'h2_accent'    => 'Online Generators',
            'h2_tail'      => 'for creators.',
            'gradient'     => 'gradient', // purple/indigo
            'sub'          => 'Powerful, on-trend generators for creators, gamers, and everyday users — fast, modern results in a single click. No signup, no limits.',
        ],
        'health' => [
            'id'           => 'health-tools',
            'title'        => 'Health Tools',
            'emoji'        => '💧',
            'card_prefix'  => 'health-tool-',
            'bg_soft'      => false,
            'hash'         => 'health-tools',
            'eyebrow'      => 'Health',
            'h2_lead'      => 'Free',
            'h2_accent'    => 'Health Tools',
            'h2_tail'      => 'you can trust.',
            'gradient'     => 'gradient-teal',
            'sub'          => 'Simple, science-backed health calculators to help you stay on top of your wellness goals — fast, accurate, and 100% free.',
        ],
    ];

    foreach ($sections_meta as $cat_key => $meta):
        $section_tools = tools_in_category($cat_key, 'active');
        $count         = count($section_tools);
        if ($count === 0) continue;
    ?>
    <section class="section tools-section <?= $cat_key === 'generators' ? 'text-tools-section' : '' ?> <?= $cat_key === 'health' ? 'health-tools-section' : '' ?>"
             id="<?= e($meta['id']) ?>"
             <?= $meta['bg_soft'] ? 'style="background: var(--bg-soft);"' : '' ?>>
        <div class="container">

            <div class="section-head section-head-<?= e($cat_key) ?>">
                <span class="section-eyebrow"><?= e($meta['eyebrow']) ?></span>
                <h2 class="section-h2">
                    <?= e($meta['h2_lead']) ?>
                    <span class="<?= e($meta['gradient']) ?>"><?= e($meta['h2_accent']) ?></span><?php
                    if (!empty($meta['h2_tail'])): ?> <?= e($meta['h2_tail']) ?><?php endif; ?>
                </h2>
                <p class="section-desc"><?= $meta['sub'] /* may contain intentional entities */ ?></p>
            </div>

            <div class="tools-block-head">
                <div class="tools-block-head-left">
                    <div class="tools-block-emoji <?= $cat_key === 'generators' ? 'text-emoji' : '' ?> <?= $cat_key === 'health' ? 'health-emoji' : '' ?>"><?= e($meta['emoji']) ?></div>
                    <div>
                        <h2><?= e($meta['title']) ?></h2>
                        <div class="tools-block-sub"><?= (int) $count ?> tool<?= $count === 1 ? '' : 's' ?> available<?= $cat_key === 'health' ? ' · more soon' : '' ?></div>
                    </div>
                </div>
            </div>

            <div class="tools-grid" <?= $cat_key === 'generators' ? 'id="textToolsGrid"' : '' ?>>
                <?php
                $pill_labels = ['hot' => 'Hot', 'pop' => 'Popular', 'new' => 'New', 'soon' => 'Soon'];
                foreach ($section_tools as $i => $t):
                    $tool_url = tool_url($t['id']);
                    $card_idx = $i + 1;
                    $pill     = $t['pill'] ?? null;
                ?>
                <a class="tool <?= e($meta['card_prefix']) . $card_idx ?>" href="<?= e($tool_url) ?>">
                    <div class="tool-emoji"><?= e($t['emoji']) ?></div>
                    <div class="tool-name"><?= e($t['name']) ?>
                        <?php if ($pill && isset($pill_labels[$pill])): ?>
                            <span class="tool-pill pill-<?= e($pill) ?>"><?= e($pill_labels[$pill]) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="tool-desc"><?= e($t['tagline']) ?></div>
                </a>
                <?php endforeach; ?>

                <?php if ($cat_key === 'health'): ?>
                <a class="tool health-tool-99 tool-disabled" href="#">
                    <div class="tool-emoji">⚖️</div>
                    <div class="tool-name">BMI Calculator <span class="tool-pill pill-soon">Soon</span></div>
                    <div class="tool-desc">Body mass index, healthy range &amp; weight goals.</div>
                </a>
                <a class="tool health-tool-100 tool-disabled" href="#">
                    <div class="tool-emoji">🔥</div>
                    <div class="tool-name">Calorie Calculator <span class="tool-pill pill-soon">Soon</span></div>
                    <div class="tool-desc">Daily calorie needs based on activity &amp; goals.</div>
                </a>
                <?php endif; ?>
            </div>

            <?php if ($cat_key !== 'health'): ?>
            <div class="show-more-wrap">
                <a class="show-more-btn" href="#<?= e($meta['hash']) ?>">
                    <span>View all <?= e($meta['title']) ?></span>
                    <span class="count"><?= (int) $count ?></span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
            <?php endif; ?>

        </div>
    </section>
    <?php endforeach; ?>

    <section class="coming-soon-section">
        <div class="container">
            <div class="coming-soon-inner">
                <span class="coming-soon-eyebrow">More Categories</span>
                <h2>More tools <span class="gradient">coming soon</span></h2>
                <p class="subtitle">We're constantly working on new categories to help you save time and get things done. Here's a sneak peek at what's coming next.</p>

                <div class="coming-soon-grid">
                    <div class="coming-card">
                        <div class="coming-emoji">🔢</div>
                        <div class="coming-name">Calculators</div>
                        <div class="coming-tag">Coming Soon</div>
                    </div>
                    <div class="coming-card">
                        <div class="coming-emoji">🔄</div>
                        <div class="coming-name">Converters</div>
                        <div class="coming-tag">Coming Soon</div>
                    </div>
                    <div class="coming-card">
                        <div class="coming-emoji">🎨</div>
                        <div class="coming-name">Image Tools</div>
                        <div class="coming-tag">Coming Soon</div>
                    </div>
                    <div class="coming-card">
                        <div class="coming-emoji">📝</div>
                        <div class="coming-name">Text Tools</div>
                        <div class="coming-tag">Coming Soon</div>
                    </div>
                </div>

                <a class="coming-soon-cta" href="#newsletter">
                    <span class="pulse-dot"></span>
                    <span>Get notified when new tools launch</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
        </div>
    </section>

    <section class="section feats-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Our promise</span>
                <h2 class="section-h2">Built different. <span class="gradient">On purpose.</span></h2>
                <p class="section-desc">No tricks. No paywalls. No spam. Just useful tools, beautifully made.</p>
            </div>
            <div class="feats-grid">
                <div class="feat feat-1">
                    <div class="feat-emoji">⚡</div>
                    <h3>Lightning Fast</h3>
                    <p>Tools run instantly in your browser with zero delays.</p>
                </div>
                <div class="feat feat-2">
                    <div class="feat-emoji">🔒</div>
                    <h3>Privacy First</h3>
                    <p>Your data never leaves your device. Always processed locally.</p>
                </div>
                <div class="feat feat-3">
                    <div class="feat-emoji">🎁</div>
                    <h3>Always Free</h3>
                    <p>No premium plans, no hidden charges. Free forever.</p>
                </div>
                <div class="feat feat-4">
                    <div class="feat-emoji">📱</div>
                    <h3>Works Everywhere</h3>
                    <p>Mobile, tablet, desktop — perfectly responsive on any device.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section steps-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">How it works</span>
                <h2 class="section-h2">Three simple <span class="gradient">steps.</span></h2>
                <p class="section-desc">From idea to result in seconds. No registration, no friction.</p>
            </div>
            <div class="steps-grid">
                <div class="step step-1">
                    <div class="step-num">1</div>
                    <h3>Pick a Tool</h3>
                    <p>Browse our growing collection. Find what you need in seconds.</p>
                </div>
                <div class="step step-2">
                    <div class="step-num">2</div>
                    <h3>Enter Your Data</h3>
                    <p>Fill in the fields. No registration or sign-up needed.</p>
                </div>
                <div class="step step-3">
                    <div class="step-num">3</div>
                    <h3>Get Results</h3>
                    <p>Instant results. Print, share, or download — your choice.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section blog-section" id="blog">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">From the blog</span>
                <h2 class="section-h2">Helpful <span class="gradient">guides</span> &amp; insights</h2>
                <p class="section-desc">Detailed tutorials and articles to help you get the most out of our tools.</p>
            </div>
            <div class="blog-grid">
                <?php foreach ($blog_teasers as $i => $bp): render_blog_card($bp, ($i % 3) + 1); endforeach; ?>
            </div>
            <div class="blog-cta-wrap">
                <a class="btn-secondary" href="<?= e(url('/blog.php')) ?>">
                    View all articles
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </section>

    <section class="section faq-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">FAQ</span>
                <h2 class="section-h2">Got <span class="gradient">questions?</span></h2>
                <p class="section-desc">Everything you need to know about <?= e(SITE_NAME) ?>.</p>
            </div>
            <?php
            $faqs = [
                ['q' => 'Are all tools really free?',     'a' => 'Yes! 100% free, no hidden charges, no premium plans, no subscriptions ever. We believe powerful tools should be accessible to everyone.'],
                ['q' => 'Do I need to sign up?',          'a' => 'No account required. Just open any tool and start using it immediately. We don\'t collect any personal information.'],
                ['q' => 'Is my data safe and private?',   'a' => 'Absolutely. Tools process data locally in your browser. We don\'t store or transmit your personal information.'],
                ['q' => 'Does it work on mobile?',        'a' => 'Yes! All tools are fully responsive and work great on phones, tablets, and desktops.'],
                ['q' => 'Will more tools be added?',      'a' => 'Yes! We\'re constantly adding new tools based on user feedback. Subscribe below to get notified about new launches.'],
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
            // Inline FAQPage schema for FAQ rich result eligibility
            $faq_jsonld = [
                '@context' => 'https://schema.org',
                '@type'    => 'FAQPage',
                'mainEntity' => array_map(fn($f) => [
                    '@type' => 'Question',
                    'name'  => $f['q'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                ], $faqs),
            ];
            jsonld_render($faq_jsonld);
            ?>
        </div>
    </section>

    <?php
    // Distinct tool category count for the stats row. cat_all() returns
    // BLOG categories (not tool ones) — we want the real number of tool
    // sections on the homepage, computed from the tools registry.
    $tool_category_count = count(array_unique(array_filter(
        array_column(tools_load(), 'category')
    )));
    ?>
    <section class="cta-section" id="newsletter">
        <div class="cta-shape cta-shape-1"></div>
        <div class="cta-shape cta-shape-2"></div>
        <div class="cta-shape cta-shape-3"></div>
        <div class="container cta-inner">

            <div class="cta-left">
                <span class="cta-eyebrow">Stay updated</span>
                <h2>Get new <span class="highlight">free tools</span> first.</h2>
                <p class="cta-desc">Join our newsletter for early access to every new free tool we ship, helpful guides, and one-click freebies. One short email per month — no spam, no fluff.</p>

                <div class="cta-stats">
                    <div class="cta-stat">
                        <div class="cta-stat-num"><?= (int) tools_count() ?>+</div>
                        <div class="cta-stat-label">Free Tools</div>
                    </div>
                    <div class="cta-stat-divider"></div>
                    <div class="cta-stat">
                        <div class="cta-stat-num"><?= (int) $tool_category_count ?></div>
                        <div class="cta-stat-label">Categories</div>
                    </div>
                    <div class="cta-stat-divider"></div>
                    <div class="cta-stat">
                        <div class="cta-stat-num">100%</div>
                        <div class="cta-stat-label">Free Forever</div>
                    </div>
                </div>

                <form class="cta-form" onsubmit="handleNewsletter(event)">
                    <label for="cta-email" class="visually-hidden">Email address</label>
                    <input id="cta-email" type="email" placeholder="Enter your email address" required />
                    <button type="submit">
                        Subscribe
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </button>
                </form>

                <div class="cta-trust">
                    <div class="cta-trust-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        <span>No spam</span>
                    </div>
                    <div class="cta-trust-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        <span>Unsubscribe anytime</span>
                    </div>
                    <div class="cta-trust-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        <span>Privacy protected</span>
                    </div>
                </div>
            </div>

            <div class="cta-right">
                <div class="cta-mock cta-mock-1">
                    <div class="cta-mock-head">
                        <div class="cta-mock-icon">📸</div>
                        <div class="cta-mock-meta">
                            <span class="cta-mock-tag">New Tool</span>
                            <div class="cta-mock-title">AI Instagram Bio Generator</div>
                        </div>
                    </div>
                    <div class="cta-mock-body">Premium AI-generated bios across 12 vibes — aesthetic, funny, business and more. Free forever.</div>
                    <div class="cta-mock-foot">
                        <span class="cta-mock-date">Just released</span>
                        <span class="cta-mock-time">📬 Email</span>
                    </div>
                </div>

                <div class="cta-mock cta-mock-2">
                    <div class="cta-mock-head">
                        <div class="cta-mock-icon">⚖️</div>
                        <div class="cta-mock-meta">
                            <span class="cta-mock-tag">Coming Soon</span>
                            <div class="cta-mock-title">BMI &amp; Calorie Calculators</div>
                        </div>
                    </div>
                    <div class="cta-mock-body">Track your wellness goals with simple, science-backed calculators — landing on AQZTools next.</div>
                    <div class="cta-mock-foot">
                        <span class="cta-mock-date">In development</span>
                        <span class="cta-mock-time">📬 Email</span>
                    </div>
                </div>

                <div class="cta-mock cta-mock-3">
                    <div class="cta-mock-head">
                        <div class="cta-mock-icon">🎁</div>
                        <div class="cta-mock-meta">
                            <span class="cta-mock-tag">Subscriber Perk</span>
                            <div class="cta-mock-title">Free monthly cheat sheets</div>
                        </div>
                    </div>
                    <div class="cta-mock-body">Printable guides, prompt packs, and pro tips — delivered straight to your inbox, never paywalled.</div>
                    <div class="cta-mock-foot">
                        <span class="cta-mock-date">Members only</span>
                        <span class="cta-mock-time">📬 Email</span>
                    </div>
                </div>
            </div>

        </div>
    </section>

    </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
