<?php
require_once __DIR__ . '/../../includes/functions.php';

$SEO = seo_defaults(tool_seo_defaults('weird-text-generator', [
    'breadcrumbs' => [
        ['name' => 'Home',                      'url' => url('/index.php')],
        ['name' => 'Tools',                     'url' => url('/generator-tools/')],
        ['name' => 'Weird Text Generator',      'url' => null],
    ],
    'jsonld' => schema_tool('weird-text-generator'),
]));

include __DIR__ . '/../../includes/header.php';
?>

<main id="main">

    <!-- HERO -->
    <section class="page-hero gen-hero">
        <div class="mesh-bg" aria-hidden="true">
            <div class="mesh-orb mesh-1"></div>
            <div class="mesh-orb mesh-2"></div>
        </div>
        <div class="container page-hero-inner">
            <div class="hero-badge">
                <span class="hero-badge-pill">Tool</span>
                <span>15+ styles · Live preview · No signup</span>
            </div>
            <h1>Weird Text <span class="gradient-text">Generator.</span></h1>
            <p class="hero-sub">Type anything — instantly see it in <strong>𝐁𝐨𝐥𝐝</strong>, <em>𝐼𝑡𝑎𝑙𝑖𝑐</em>, 𝓢𝓬𝓻𝓲𝓹𝓽, 𝔉𝔯𝔞𝔨𝔱𝔲𝔯, Ⓑⓤⓑⓑⓛⓔ, ᴉdsdn-uʍop, Z̸̛a̵l̷g̸o̴ and more. Click any style to copy.</p>
        </div>
    </section>

    <div class="container breadcrumbs-wrap">
        <?= breadcrumbs_render($SEO['breadcrumbs']) ?>
    </div>

    <section class="section gen-section">
        <div class="container">

            <!-- Input card -->
            <div class="zakat-card wt-input-card">
                <div class="zakat-card-head">
                    <h2><span class="zakat-card-num">1</span> ✏️ Type your text</h2>
                    <p>Anything you type appears in every style below — instantly. Works for Instagram bios, TikTok captions, Discord usernames, Twitter posts.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="wt-input-wrap">
                        <textarea id="wt-input" name="input" rows="3" maxlength="500"
                            placeholder="Type something cool…"
                            spellcheck="false">Hello World</textarea>
                        <button type="button" class="wt-clear" data-action="clear" aria-label="Clear text" title="Clear">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div class="wt-input-meta">
                        <span><span data-char-count>11</span> / 500 characters</span>
                        <span class="wt-tip">💡 Tip: paste an emoji or longer text — special chars are kept as-is.</span>
                    </div>
                </div>
            </div>

            <!-- Style results grid -->
            <div class="zakat-card">
                <div class="zakat-card-head">
                    <h2><span class="zakat-card-num">2</span> ✨ Pick a style</h2>
                    <p><strong data-style-visible>110+</strong> of <strong data-style-total>110+</strong> styles · click any card to copy.</p>
                </div>
                <div class="zakat-card-body">

                    <!-- Category tabs -->
                    <div class="wt-tabs" role="tablist" data-wt-tabs>
                        <!-- Tabs injected by JS -->
                    </div>

                    <!-- Search box -->
                    <div class="wt-search-wrap">
                        <svg class="wt-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input type="text" class="wt-search" data-wt-search placeholder="Search styles… (e.g. bold, heart, fraktur)" />
                    </div>

                    <div class="wt-results" data-wt-results>
                        <!-- Cards rendered by JS -->
                    </div>

                    <div class="gen-actions-row">
                        <button type="button" class="btn-primary gen-more-btn" data-action="copy-all">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                            Copy all styles
                        </button>
                        <button type="button" class="btn-secondary" data-action="share">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                            Share
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- FAQ -->
    <section class="section faq-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Common questions</span>
                <h2 class="section-h2">Weird text <span class="gradient">explained.</span></h2>
            </div>
            <?php
            $faqs = [
                ['q' => 'How does this work? Are these "fonts"?',
                 'a' => 'Technically no — they\'re Unicode characters that look like styled letters. Bold "𝐀" is the Unicode "Mathematical Bold Capital A" character (U+1D400). Because they\'re real Unicode, you can paste them anywhere — Instagram bio, TikTok name, Discord, Twitter — without needing the platform to support custom fonts.'],
                ['q' => 'Where can I use these?',
                 'a' => 'Anywhere that accepts Unicode text — Instagram bios, TikTok display names, Twitter/X posts, Discord nicknames, YouTube comments, Snapchat, Reddit, Telegram. Some places (LinkedIn, school logins, banking sites) reject special characters — try first.'],
                ['q' => 'Will my friends / readers see the same thing?',
                 'a' => 'Yes — Unicode is universal. As long as their device has a font installed that supports the character (which all modern phones and computers do), they\'ll see exactly what you copied. Some older devices may show boxes for very rare characters.'],
                ['q' => 'Why does Instagram reject some styles?',
                 'a' => 'Instagram\'s search/index doesn\'t always handle every Unicode block. Bold, Italic, Script, Bubble, Wide and Strikethrough usually work everywhere. Avoid Zalgo or very heavy decoration in your @username (people can\'t type it back to find you) — use those only in your bio or captions.'],
                ['q' => 'Is Zalgo / glitch text OK to use?',
                 'a' => 'Looks cool but use sparingly. Zalgo adds combining diacritical marks to letters, which can break some screen readers and accessibility tools. Most platforms allow it but it can hurt readability and reach.'],
                ['q' => 'Can I use this for non-English text?',
                 'a' => 'Letters A-Z / a-z convert in every style, and numbers 0-9 now get styled too in most fonts — mapped to their closest Unicode digit form (bold, sans, filled-bubble, parenthesized, etc.). Punctuation, emojis, and non-Latin scripts (Arabic, Hindi, Chinese, etc.) pass through unchanged. A couple of boxed styles (like Square) have no Unicode digit equivalent, so numbers there stay plain. The styled characters use the Unicode "Mathematical Alphanumeric Symbols" block, which is Latin-only by design.'],
                ['q' => 'Are these characters SEO-friendly?',
                 'a' => 'Mostly no — search engines treat 𝐁𝐨𝐥𝐝 as different from "Bold" because they\'re different Unicode codepoints. Don\'t use weird text in headings or important content meant to be found via search. Use it for personality and decoration only.'],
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

<!-- COPY TOAST -->
<div class="copy-toast" data-copy-toast hidden role="status" aria-live="polite">
    <span class="copy-toast-icon">✓</span>
    <span class="copy-toast-text">Copied!</span>
</div>

<!-- SHARE MODAL -->
<div class="share-modal" data-share-modal hidden aria-hidden="true" role="dialog" aria-labelledby="share-title" aria-modal="true">
    <div class="share-modal-overlay" data-share-close></div>
    <div class="share-modal-card" role="document">
        <button class="share-modal-close" data-share-close aria-label="Close">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="18" height="18"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <div class="share-modal-head">
            <div class="share-modal-icon">✨</div>
            <h3 id="share-title">Share weird text</h3>
            <p>Send your styled text to anyone.</p>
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
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 018.413 3.488 11.824 11.824 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892z"/></svg>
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
    </div>
</div>

<script src="<?= e(asset_url('/assets/js/weird-text.js')) ?>" defer></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
