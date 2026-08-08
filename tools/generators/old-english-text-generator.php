<?php
require_once __DIR__ . '/../../includes/functions.php';

$SEO = seo_defaults(tool_seo_defaults('old-english-text-generator', [
    'breadcrumbs' => [
        ['name' => 'Home',                          'url' => url('/index.php')],
        ['name' => 'Tools',                         'url' => url('/generator-tools/')],
        ['name' => 'Old English Text Generator',    'url' => null],
    ],
    'jsonld' => schema_tool('old-english-text-generator'),
]));

include __DIR__ . '/../../includes/header.php';
?>

<main id="main">

    <!-- HERO -->
    <section class="page-hero gen-hero oe-hero">
        <div class="mesh-bg" aria-hidden="true">
            <div class="mesh-orb mesh-1"></div>
            <div class="mesh-orb mesh-2"></div>
        </div>
        <div class="container page-hero-inner">
            <div class="hero-badge">
                <span class="hero-badge-pill">Tool</span>
                <span>28 medieval styles · Free · Live preview</span>
            </div>
            <h1>Old English Text <span class="gradient-text">Generator.</span></h1>
            <p class="hero-sub">Type anything — see it instantly in <strong>𝔅𝔩𝔞𝔠𝔨𝔩𝔢𝔱𝔱𝔢𝔯</strong>, <strong>𝕲𝖔𝖙𝖍𝖎𝖈</strong>, 𝓒𝓪𝓵𝓵𝓲𝓰𝓻𝓪𝓹𝓱𝔂, ᚱᚢᚾᛁᚲ and 24 other medieval styles. Tap any card to copy. Looks regal in IG bios, TikTok captions, tattoo references and Discord names.</p>
        </div>
    </section>

    <div class="container breadcrumbs-wrap">
        <?= breadcrumbs_render($SEO['breadcrumbs']) ?>
    </div>

    <section class="section gen-section">
        <div class="container">

            <!-- Input card with parchment styling -->
            <div class="zakat-card oe-input-card">
                <div class="zakat-card-head">
                    <h2><span class="zakat-card-num">1</span> 📜 Type your text</h2>
                    <p>Anything you write appears below in every medieval style — instantly. Letters A–Z and a–z are converted, and numbers 0–9 are styled to match; punctuation and emoji pass through unchanged.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="oe-input-wrap">
                        <span class="oe-flourish oe-flourish-l" aria-hidden="true">⚜</span>
                        <span class="oe-flourish oe-flourish-r" aria-hidden="true">⚜</span>
                        <textarea id="oe-input" name="input" rows="3" maxlength="500"
                            placeholder="Hark! Type something noble…"
                            spellcheck="false">Old English</textarea>
                        <button type="button" class="wt-clear" data-action="clear" aria-label="Clear text" title="Clear">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div class="wt-input-meta">
                        <span><span data-char-count>11</span> / 500 characters</span>
                        <span class="wt-tip">⚜ Tip: short phrases (1–4 words) read best in blackletter styles.</span>
                    </div>
                </div>
            </div>

            <!-- Style results -->
            <div class="zakat-card">
                <div class="zakat-card-head">
                    <h2><span class="zakat-card-num">2</span> 🏰 Pick a style</h2>
                    <p><strong data-style-visible>28</strong> of <strong data-style-total>28</strong> medieval styles · click any card to copy.</p>
                </div>
                <div class="zakat-card-body">

                    <!-- Search box -->
                    <div class="wt-search-wrap">
                        <svg class="wt-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input type="text" class="wt-search" data-oe-search placeholder="Search styles… (e.g. fraktur, royal, runic)" />
                        <button type="button" class="wt-search-clear" data-oe-search-clear aria-label="Clear search" hidden>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>

                    <div class="wt-results" data-oe-results>
                        <!-- Pre-hydration loading state — replaced by JS once styles render -->
                        <div class="oe-loading" data-oe-loading>
                            <div class="oe-loading-spinner" aria-hidden="true"></div>
                            <p>Loading styles…</p>
                        </div>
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

            <!-- Favorites -->
            <div class="zakat-card gen-favorites-card" data-fav-card hidden>
                <div class="zakat-card-head">
                    <h2>⭐ Saved styles</h2>
                    <p>Your starred styles. Saved in your browser only.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="wt-results" data-fav-grid></div>
                    <button type="button" class="btn-secondary" data-action="clear-favorites">Clear all favorites</button>
                </div>
            </div>

        </div>
    </section>

    <!-- FAQ -->
    <section class="section faq-section">
        <div class="container">
            <div class="section-head">
                <span class="section-eyebrow">Common questions</span>
                <h2 class="section-h2">Old English text <span class="gradient">explained.</span></h2>
            </div>
            <?php
            $faqs = [
                ['q' => 'What is "Old English" in this context?',
                 'a' => 'Visually — it\'s the blackletter / Gothic / Fraktur style of typeface popularised in medieval Europe and still used on certificates, newspaper mastheads (The New York Times, The Daily Telegraph) and tattoos. The actual Old English language (Anglo-Saxon spoken before ~1100) is a separate thing — this tool styles modern English letters to look medieval.'],
                ['q' => 'How does this work? Are these real fonts?',
                 'a' => 'They\'re Unicode characters that look like styled letters — not "fonts" in the install-on-your-system sense. Blackletter "𝔄" is the Unicode "Mathematical Fraktur Capital A" character. Because they\'re real Unicode codepoints, you can paste them anywhere — Instagram, TikTok, Discord, Twitter — without any custom font support.'],
                ['q' => 'Where can I use these?',
                 'a' => 'Anywhere that accepts Unicode: Instagram bios, TikTok display names, Discord nicknames, YouTube comments, Twitter, Telegram, Reddit. Some platforms (LinkedIn, banking sites) reject special characters — try first. They look especially regal in tattoo references and band/clothing logos.'],
                ['q' => 'Can I use this for a tattoo?',
                 'a' => 'Many people use Old English text generators as a starting reference for tattoos — it gives a tattoo artist a clear sense of the style. The actual tattoo would be hand-drawn or vectorised by the artist for clean linework, but this tool is great for getting the look right before your appointment.'],
                ['q' => 'Why does Instagram show my username differently after I paste?',
                 'a' => 'Instagram\'s @username field rejects most Unicode "fancy" characters — only basic letters, numbers, dots and underscores are allowed. Use Old English text in your **display name** (above the username) and **bio**, not the @handle.'],
                ['q' => 'Will my friends see the same characters?',
                 'a' => 'Yes — Unicode is universal. As long as their device has a system font that supports the Mathematical Alphanumeric Symbols block (every modern phone and computer does), they\'ll see exactly what you copied. Older devices may show empty boxes for runes — that\'s a font issue on their device, not your text.'],
                ['q' => 'What\'s the difference between Blackletter, Fraktur and Gothic?',
                 'a' => '"Blackletter" is the umbrella term for medieval European script-style fonts. "Fraktur" is the most common subtype (used in German printing into the 1940s). "Gothic" is sometimes used loosely for blackletter, sometimes specifically for sans-serif fonts (confusing!). All three look medieval. This tool calls them by their Unicode names where applicable.'],
                ['q' => 'Do numbers convert too?',
                 'a' => 'Yes. Unicode has no native digits for blackletter, script or italic, so we render numbers in matching bold-styled digits (𝟎–𝟗) to keep them cohesive with the letters. Every style now carries styled numbers — the only exception is Runic, which stays as 0-9 because Younger Futhark has no numerals.'],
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

<!-- Confirm modal (reused for any yes/no prompt — currently clear-favorites) -->
<div class="wf-modal" data-modal hidden role="dialog" aria-modal="true" aria-labelledby="oe-modal-title" aria-describedby="oe-modal-body">
    <div class="wf-modal-backdrop" data-modal-backdrop></div>
    <div class="wf-modal-card">
        <div class="wf-modal-icon" aria-hidden="true">⭐</div>
        <h3 class="wf-modal-title" id="oe-modal-title" data-modal-title>Remove all saved styles?</h3>
        <p class="wf-modal-body" id="oe-modal-body" data-modal-body>
            Your favorites list will be cleared. This can't be undone.
        </p>
        <div class="wf-modal-actions">
            <button type="button" class="wf-modal-btn ghost"  data-modal-cancel>Cancel</button>
            <button type="button" class="wf-modal-btn danger" data-modal-confirm>Yes, clear</button>
        </div>
    </div>
</div>

<!-- SHARE MODAL -->
<div class="share-modal" data-share-modal hidden aria-hidden="true" role="dialog" aria-labelledby="share-title" aria-modal="true">
    <div class="share-modal-overlay" data-share-close></div>
    <div class="share-modal-card" role="document">
        <button class="share-modal-close" data-share-close aria-label="Close">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="18" height="18"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <div class="share-modal-head">
            <div class="share-modal-icon">⚜</div>
            <h3 id="share-title">Share medieval text</h3>
            <p>Send your styled text to friends or post on socials.</p>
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
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 018.413 3.488 11.824 11.824 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24z"/></svg>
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

<script src="<?= e(asset_url('/assets/js/old-english.js')) ?>" defer></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
