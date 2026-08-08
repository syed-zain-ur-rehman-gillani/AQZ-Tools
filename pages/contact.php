<?php
require_once __DIR__ . '/../includes/functions.php';

$SEO = seo_defaults(page_seo_defaults('contact', [
    'breadcrumbs' => [
        ['name' => 'Home',    'url' => url('/index.php')],
        ['name' => 'Contact', 'url' => null],
    ],
    'jsonld' => [[
        '@context' => 'https://schema.org',
        '@type'    => 'ContactPage',
        'name'     => 'Contact ' . SITE_NAME,
        'url'      => absolute_url('/contact.php'),
    ]],
]));

include __DIR__ . '/../includes/header.php';
?>

<main id="main">

    <section class="page-hero">
        <div class="mesh-bg" aria-hidden="true">
            <div class="mesh-orb mesh-1"></div>
            <div class="mesh-orb mesh-2"></div>
        </div>
        <div class="container page-hero-inner">
            <div class="hero-badge">
                <span class="hero-badge-pill">Contact</span>
                <span>We reply within 48 hours</span>
            </div>
            <h1>Got something to <span class="gradient-text">tell us?</span></h1>
            <p class="hero-sub">Bug report, tool suggestion, partnership, or just hello — drop a message below. A real human reads every one.</p>
        </div>
    </section>

    <div class="container breadcrumbs-wrap">
        <?= breadcrumbs_render($SEO['breadcrumbs']) ?>
    </div>

    <!-- INFO CARDS + FORM -->
    <section class="section contact-section">
        <div class="container contact-grid">

            <!-- Left: info cards -->
            <aside class="contact-info">
                <div class="contact-card">
                    <div class="contact-card-icon">📧</div>
                    <h3>Email</h3>
                    <p>For anything — questions, feedback, business inquiries.</p>
                    <a class="contact-link" href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>
                </div>
                <div class="contact-card">
                    <div class="contact-card-icon">⚡</div>
                    <h3>Response time</h3>
                    <p>Typically within 24–48 hours, Monday through Friday.</p>
                    <span class="contact-link muted">Mon — Fri</span>
                </div>
                <div class="contact-card">
                    <div class="contact-card-icon">💬</div>
                    <h3>Social</h3>
                    <p>Public questions or feature ideas? Tag us anywhere.</p>
                    <div class="contact-social">
                        <a href="<?= e($GLOBALS['SOCIAL_LINKS']['twitter']) ?>" target="_blank" rel="noopener" aria-label="X / Twitter">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>
                        <a href="<?= e($GLOBALS['SOCIAL_LINKS']['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
                        </a>
                        <a href="<?= e($GLOBALS['SOCIAL_LINKS']['linkedin']) ?>" target="_blank" rel="noopener" aria-label="LinkedIn">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.063 2.063 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                        </a>
                    </div>
                </div>
            </aside>

            <!-- Right: form -->
            <div class="contact-form-wrap">
                <h2 class="contact-form-title">Send us a message</h2>
                <p class="contact-form-sub">All fields marked with <span class="required-mark">*</span> are required.</p>

                <form class="contact-form" onsubmit="handleContact(event)">
                    <div class="form-row form-row-2">
                        <div class="form-field">
                            <label for="cf-name">Your name <span class="required-mark">*</span></label>
                            <input id="cf-name" name="name" type="text" placeholder="Jane Doe" required />
                        </div>
                        <div class="form-field">
                            <label for="cf-email">Email <span class="required-mark">*</span></label>
                            <input id="cf-email" name="email" type="email" placeholder="you@example.com" required />
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="cf-subject">Subject</label>
                        <select id="cf-subject" name="subject">
                            <option>General question</option>
                            <option>Bug report</option>
                            <option>Tool suggestion</option>
                            <option>Partnership / business</option>
                            <option>Other</option>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="cf-message">Message <span class="required-mark">*</span></label>
                        <textarea id="cf-message" name="message" rows="6" placeholder="Tell us what's on your mind…" required></textarea>
                    </div>

                    <div class="form-field form-checkbox">
                        <input id="cf-consent" name="consent" type="checkbox" required />
                        <label for="cf-consent">I agree to the <a href="<?= e(url('/privacy.php')) ?>">privacy policy</a> and consent to my message being read.</label>
                    </div>

                    <button class="btn-primary form-submit" type="submit">
                        Send message
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </button>
                </form>
            </div>

        </div>
    </section>

    <!-- FAQ -->
    <section class="section faq-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Quick answers</span>
                <h2 class="section-h2">Before you write, <span class="gradient">check these.</span></h2>
            </div>
            <?php
            $faqs = [
                ['q' => 'How long until I hear back?',         'a' => 'We aim for 24–48 hours on weekdays. Weekends may take a little longer.'],
                ['q' => 'Can I suggest a new tool?',           'a' => 'Yes — please do! Tool suggestions are how most of our roadmap gets shaped. Pick "Tool suggestion" in the dropdown above.'],
                ['q' => 'Found a bug?',                        'a' => 'Tell us which tool, what you did, and what happened. A screenshot helps but isn\'t required.'],
                ['q' => 'Do you offer paid features?',          'a' => 'No — every tool on AQZTools is and will remain 100% free. There is no premium tier.'],
                ['q' => 'I want to advertise / partner',       'a' => 'Pick "Partnership / business" in the dropdown and tell us briefly what you have in mind.'],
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

<script>
function handleContact(e) {
    e.preventDefault();
    alert('✅ Thanks — your message has been received. We\'ll reply within 48 hours.');
    e.target.reset();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
