<?php
require_once __DIR__ . '/../includes/functions.php';

$SEO = seo_defaults(page_seo_defaults('about', [
    'breadcrumbs' => [
        ['name' => 'Home',  'url' => url('/index.php')],
        ['name' => 'About', 'url' => null],
    ],
    'jsonld' => [[
        '@context' => 'https://schema.org',
        '@type'    => 'AboutPage',
        'name'     => 'About ' . SITE_NAME,
        'url'      => absolute_url('/about.php'),
    ]],
]));

include __DIR__ . '/../includes/header.php';
?>

<main id="main">

    <!-- HERO -->
    <section class="page-hero">
        <div class="mesh-bg" aria-hidden="true">
            <div class="mesh-orb mesh-1"></div>
            <div class="mesh-orb mesh-2"></div>
        </div>
        <div class="container page-hero-inner">
            <div class="hero-badge">
                <span class="hero-badge-pill">Our Story</span>
                <span>Free tools, made with care</span>
            </div>
            <h1>Built for the people who<br/><span class="gradient-text">just want it to work.</span></h1>
            <p class="hero-sub">We make free online tools that load fast, do one thing well, and never ask for your email. No accounts, no subscriptions, no dark patterns.</p>
        </div>
    </section>

    <div class="container breadcrumbs-wrap">
        <?= breadcrumbs_render($SEO['breadcrumbs']) ?>
    </div>

    <!-- STATS -->
    <section class="section about-stats-section">
        <div class="container">
            <div class="about-stats">
                <div class="about-stat">
                    <div class="about-stat-num">12<span>+</span></div>
                    <div class="about-stat-label">Free tools</div>
                </div>
                <div class="about-stat">
                    <div class="about-stat-num"><?= count(cat_all()) ?></div>
                    <div class="about-stat-label">Categories</div>
                </div>
                <div class="about-stat">
                    <div class="about-stat-num"><?= post_query()['total'] ?><span>+</span></div>
                    <div class="about-stat-label">Articles published</div>
                </div>
                <div class="about-stat">
                    <div class="about-stat-num">100<span>%</span></div>
                    <div class="about-stat-label">Free forever</div>
                </div>
            </div>
        </div>
    </section>

    <!-- MISSION -->
    <section class="section about-mission-section">
        <div class="container">
            <div class="about-mission">
                <div class="about-mission-text">
                    <span class="section-eyebrow">Our mission</span>
                    <h2>Useful tools shouldn't cost you<br/>your <span class="gradient">attention or data.</span></h2>
                    <p>Most "free" online tools today come with a price — pop-ups, signup walls, hidden trackers, or paywalls behind every useful feature. We built <?= e(SITE_NAME) ?> as the alternative: a place where calculators, generators, and utilities just work, the moment you open them.</p>
                    <p>Every tool is processed in your browser whenever possible. Nothing leaves your device unless you choose to share it. No accounts. No spam. No "Pro" tier. Forever.</p>
                </div>
                <div class="about-mission-visual">
                    <div class="mission-card mission-card-1">
                        <div class="mission-emoji">⚡</div>
                        <div class="mission-card-text">Instant load</div>
                    </div>
                    <div class="mission-card mission-card-2">
                        <div class="mission-emoji">🔒</div>
                        <div class="mission-card-text">Private by default</div>
                    </div>
                    <div class="mission-card mission-card-3">
                        <div class="mission-emoji">🎁</div>
                        <div class="mission-card-text">Always free</div>
                    </div>
                    <div class="mission-card mission-card-4">
                        <div class="mission-emoji">📱</div>
                        <div class="mission-card-text">Works everywhere</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- VALUES -->
    <section class="section about-values-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">What we believe</span>
                <h2 class="section-h2">Six principles, <span class="gradient-accent">no compromises.</span></h2>
                <p class="section-desc">Everything we build, write, and ship is measured against these.</p>
            </div>
            <div class="values-grid">
                <div class="value-card">
                    <div class="value-num">01</div>
                    <h3>Open by default</h3>
                    <p>If a tool can run in the browser, it should. Your data stays on your device.</p>
                </div>
                <div class="value-card">
                    <div class="value-num">02</div>
                    <h3>No friction</h3>
                    <p>No accounts, no email walls, no permission prompts. Click. Use. Done.</p>
                </div>
                <div class="value-card">
                    <div class="value-num">03</div>
                    <h3>Honest design</h3>
                    <p>No upsells, no fake "limited offer" timers, no manipulation. Calm, clear interfaces.</p>
                </div>
                <div class="value-card">
                    <div class="value-num">04</div>
                    <h3>Speed first</h3>
                    <p>If a page takes more than a second to load, we treat it as a bug.</p>
                </div>
                <div class="value-card">
                    <div class="value-num">05</div>
                    <h3>Built to last</h3>
                    <p>No abandoned tools. Anything we ship, we maintain — or take down honestly.</p>
                </div>
                <div class="value-card">
                    <div class="value-num">06</div>
                    <h3>Useful over clever</h3>
                    <p>We pick boring, proven solutions over trendy ones. Reliability beats novelty.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- TEAM -->
    <section class="section about-team-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Made by</span>
                <h2 class="section-h2">A small team. <span class="gradient">Big ambitions.</span></h2>
                <p class="section-desc">We're a tiny crew building tools we wish existed. Want to help? <a href="<?= e(url('/contact.php')) ?>">Get in touch</a>.</p>
            </div>
            <div class="team-grid">
                <div class="team-card">
                    <div class="team-avatar">AQ</div>
                    <h3 class="team-name">AQZ Team</h3>
                    <p class="team-role">Engineering &amp; Editorial</p>
                    <p class="team-bio">The team behind every tool, every article, and every line of code on <?= e(SITE_NAME) ?>.</p>
                    <div class="team-social">
                        <a href="<?= e($GLOBALS['SOCIAL_LINKS']['twitter']) ?>" target="_blank" rel="noopener" aria-label="Twitter">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>
                        <a href="<?= e($GLOBALS['SOCIAL_LINKS']['linkedin']) ?>" target="_blank" rel="noopener" aria-label="LinkedIn">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.063 2.063 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="section about-cta-section">
        <div class="container">
            <div class="about-cta">
                <h2>Got an idea for a tool?</h2>
                <p>We're always open to suggestions. If something would make your life easier, tell us — chances are it'd help others too.</p>
                <div class="about-cta-actions">
                    <a class="btn-primary" href="<?= e(url('/contact.php')) ?>">
                        Suggest a tool
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                    </a>
                    <a class="btn-secondary" href="<?= e(url('/blog.php')) ?>">Read the blog</a>
                </div>
            </div>
        </div>
    </section>

</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
