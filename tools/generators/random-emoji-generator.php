<?php
require_once __DIR__ . '/../../includes/functions.php';

$SEO = seo_defaults(tool_seo_defaults('random-emoji-generator', [
    'breadcrumbs' => [
        ['name' => 'Home',                          'url' => url('/index.php')],
        ['name' => 'Tools',                         'url' => url('/generator-tools/')],
        ['name' => 'Random Emoji Generator',        'url' => null],
    ],
    'jsonld' => schema_tool('random-emoji-generator'),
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
                <span>12 categories · Aesthetic combos · Free</span>
            </div>
            <h1>Random Emoji <span class="gradient-text">Generator.</span></h1>
            <p class="hero-sub">Pick a category, hit generate — get instant random emojis for your Instagram bio, TikTok caption, Discord status, or anywhere you need a sprinkle of personality. Click any emoji to copy.</p>
        </div>
    </section>

    <div class="container breadcrumbs-wrap">
        <?= breadcrumbs_render($SEO['breadcrumbs']) ?>
    </div>

    <section class="section gen-section">
        <div class="container">

            <!-- Category picker (multi-select) -->
            <div class="zakat-card">
                <div class="zakat-card-head emoji-cat-head">
                    <div>
                        <h2><span class="zakat-card-num">1</span> 🎨 Pick categories</h2>
                        <p>Tap to toggle — combine multiple to mix pools, or pick just one.</p>
                    </div>
                    <div class="emoji-cat-actions">
                        <button type="button" class="emoji-cat-btn" data-cat-all>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="20 6 9 17 4 12"/></svg>
                            Select all
                        </button>
                        <button type="button" class="emoji-cat-btn" data-cat-clear>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            Clear
                        </button>
                    </div>
                </div>
                <div class="zakat-card-body">
                    <div class="emoji-cat-grid" role="group" data-emoji-cats>
                        <!-- Cat cards injected by JS -->
                    </div>
                </div>
            </div>

            <!-- Options -->
            <div class="zakat-card">
                <div class="zakat-card-head">
                    <h2><span class="zakat-card-num">2</span> ⚙️ Options</h2>
                    <p>Quantity, output format, and a "surprise me" shortcut.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="form-field">
                        <label>Quantity</label>
                        <div class="emoji-qty-row">
                            <div class="emoji-qty-pills" data-qty-pills>
                                <button type="button" class="emoji-qty-pill" data-qty="1">1</button>
                                <button type="button" class="emoji-qty-pill" data-qty="3">3</button>
                                <button type="button" class="emoji-qty-pill active" data-qty="5">5</button>
                                <button type="button" class="emoji-qty-pill" data-qty="10">10</button>
                                <button type="button" class="emoji-qty-pill" data-qty="20">20</button>
                                <button type="button" class="emoji-qty-pill" data-qty="50">50</button>
                            </div>
                            <div class="emoji-qty-custom-wrap">
                                <input type="number" min="1" max="200" placeholder="custom"
                                       class="emoji-qty-custom" data-qty-custom inputmode="numeric" />
                            </div>
                        </div>
                    </div>

                    <div class="form-field">
                        <label>Separator between emojis</label>
                        <div class="emoji-fmt-pills" data-format-pills>
                            <button type="button" class="fmt-pill active" data-fmt="none">None <span>🍕🌸✨</span></button>
                            <button type="button" class="fmt-pill" data-fmt="space">Space <span>🍕 🌸 ✨</span></button>
                            <button type="button" class="fmt-pill" data-fmt="dot">Dot <span>🍕 · 🌸 · ✨</span></button>
                            <button type="button" class="fmt-pill" data-fmt="line">Line <span>🍕↩</span></button>
                        </div>
                    </div>

                    <label class="fx-toggle">
                        <input type="checkbox" name="allowDupes" />
                        <span class="fx-toggle-knob" aria-hidden="true"></span>
                        <span class="fx-toggle-text">
                            <strong>Allow duplicates</strong>
                            <small>If on, the same emoji can appear more than once</small>
                        </span>
                    </label>

                    <div class="emoji-action-row">
                        <button type="button" class="btn-primary gen-btn" data-action="generate">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                            Generate emojis
                        </button>
                        <button type="button" class="btn-secondary surprise-btn" data-action="surprise">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.2" fill="currentColor"/><circle cx="15.5" cy="8.5" r="1.2" fill="currentColor"/><circle cx="12" cy="12" r="1.2" fill="currentColor"/><circle cx="8.5" cy="15.5" r="1.2" fill="currentColor"/><circle cx="15.5" cy="15.5" r="1.2" fill="currentColor"/></svg>
                            Surprise me
                        </button>
                        <button type="button" class="btn-secondary" data-action="reset" title="Clear categories, quantity, format and results back to defaults">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 6h18"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- Results -->
            <div class="zakat-card emoji-results-card" data-results hidden>
                <div class="zakat-card-head gen-results-head">
                    <h2>✨ Your emojis</h2>
                    <div class="gen-results-meta">
                        <span data-cat-label>Faces</span> · <span data-count-label>5</span> emojis · click to copy
                    </div>
                </div>
                <div class="zakat-card-body">
                    <!-- Combined string view -->
                    <button type="button" class="emoji-combined" data-emoji-combined title="Click to copy all">
                        Generate to see emojis
                    </button>

                    <!-- Live counter -->
                    <div class="emoji-counter" data-counter></div>

                    <!-- Individual emoji grid -->
                    <div class="emoji-grid" data-emoji-grid></div>

                    <div class="gen-actions-row">
                        <button type="button" class="btn-primary gen-more-btn" data-action="generate">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="23 4 23 10 17 10"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10"/></svg>
                            Generate again
                        </button>
                        <button type="button" class="btn-secondary" data-action="copy-all">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                            Copy all
                        </button>
                        <button type="button" class="btn-secondary" data-action="share">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                            Share
                        </button>
                    </div>
                </div>
            </div>

            <!-- Aesthetic combos -->
            <div class="zakat-card">
                <div class="zakat-card-head">
                    <h2>💫 Popular aesthetic combos</h2>
                    <p>Hand-picked emoji bundles you can use as-is. Tap any to copy.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="combo-tabs" data-combo-tabs>
                        <!-- Tabs injected by JS -->
                    </div>
                    <div class="combo-search-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16" class="combo-search-icon" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" class="combo-search" data-combo-search
                               placeholder="Search combos — try 'cherry', 'moon', 'cute'…"
                               aria-label="Search combos" />
                    </div>
                    <div class="combo-grid" data-combo-grid>
                        <!-- Injected by JS -->
                    </div>
                    <div class="combo-empty" data-combo-empty hidden>
                        <span class="combo-empty-emoji">🔍</span>
                        <p>No combos match — try a different theme or search term.</p>
                    </div>
                </div>
            </div>

            <!-- Recent copies -->
            <div class="zakat-card" data-recent-card hidden>
                <div class="zakat-card-head">
                    <h2>🕒 Recently copied</h2>
                    <p>Your last 14 copied emojis. Click to copy again.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="emoji-grid recent-grid" data-recent-grid></div>
                    <button type="button" class="btn-secondary" data-action="clear-recents">Clear history</button>
                </div>
            </div>

            <!-- Favorites -->
            <div class="zakat-card" data-fav-card hidden>
                <div class="zakat-card-head">
                    <h2>⭐ Saved emojis</h2>
                    <p>Click any to copy. Saved in your browser only.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="emoji-grid" data-fav-grid></div>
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
                <h2 class="section-h2">Emoji tips <span class="gradient">explained.</span></h2>
            </div>
            <?php
            $faqs = [
                ['q' => 'Why do some emojis look different on my friend\'s phone?',
                 'a' => 'Each platform draws emojis their own way — Apple, Google (Android), Microsoft, Samsung, WhatsApp and Twitter all have slightly different art styles for the same Unicode codepoint. The emoji "means" the same thing everywhere; just looks different.'],
                ['q' => 'Are these emojis free to use?',
                 'a' => 'Emojis are part of the Unicode standard — free for anyone to use anywhere. You don\'t need to credit or pay anyone. They\'re just text characters.'],
                ['q' => 'How many emojis can I put in my Instagram bio?',
                 'a' => 'Instagram bio supports 150 characters total. Each emoji typically counts as 2 characters (because they\'re multi-byte in UTF-16). So roughly 70 emojis max — but use 5–15 for best aesthetic.'],
                ['q' => 'What\'s an "aesthetic combo"?',
                 'a' => 'A bundle of emojis that look good together — like ✨🌸🦋 (cute girly), 🌙⭐💫 (dreamy night), or 🔥💎👑 (luxury). The combos section above has 20+ ready-to-use bundles popular on TikTok and Instagram.'],
                ['q' => 'Why use random emojis?',
                 'a' => 'Discovery! You\'ll find emojis you didn\'t know existed (like 🪐 saturn, 🪷 lotus, 🪻 hyacinth). Great for adding personality to bios, captions, Discord statuses, group chat names, or just for fun.'],
                ['q' => 'Can I use these on TikTok / Discord / Twitter?',
                 'a' => 'Yes — anywhere that supports Unicode (which is everywhere modern). The same emoji you copy here will appear on all platforms (just rendered in their style).'],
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

<!-- Confirm modal — used by clear-favorites and reset. Reusable for any yes/no prompt. -->
<div class="wf-modal" data-modal hidden role="dialog" aria-modal="true" aria-labelledby="em-modal-title" aria-describedby="em-modal-body">
    <div class="wf-modal-backdrop" data-modal-backdrop></div>
    <div class="wf-modal-card">
        <div class="wf-modal-icon" aria-hidden="true">⭐</div>
        <h3 class="wf-modal-title" id="em-modal-title" data-modal-title>Remove all saved emojis?</h3>
        <p class="wf-modal-body" id="em-modal-body" data-modal-body>
            Your favorites will be cleared. This can't be undone.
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
            <div class="share-modal-icon">✨</div>
            <h3 id="share-title">Share your emojis</h3>
            <p>Send the bundle to your group chat or post on socials.</p>
        </div>
        <label for="share-text" class="share-modal-label">Message (edit before sharing)</label>
        <textarea id="share-text" class="share-modal-text" rows="4"></textarea>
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

<script src="<?= e(asset_url('/assets/js/random-emoji.js')) ?>" defer></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
