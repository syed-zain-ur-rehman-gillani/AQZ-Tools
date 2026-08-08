<?php
require_once __DIR__ . '/../../includes/functions.php';

$SEO = seo_defaults(tool_seo_defaults('instagram-bio-generator', [
    'breadcrumbs' => [
        ['name' => 'Home',                       'url' => url('/index.php')],
        ['name' => 'Tools',                      'url' => url('/generator-tools/')],
        ['name' => 'Instagram Bio Generator',    'url' => null],
    ],
    'jsonld' => schema_tool('instagram-bio-generator'),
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
                <span>12 vibes · Live IG preview · Free</span>
            </div>
            <h1>Instagram Bio <span class="gradient-text">Generator.</span></h1>
            <p class="hero-sub">Whip up a stylish IG bio in seconds. Pick a vibe, customise the lines, watch the live preview update — then copy. Aesthetic, cute, funny, pro — we've got 12 vibes covered.</p>
        </div>
    </section>

    <div class="container breadcrumbs-wrap">
        <?= breadcrumbs_render($SEO['breadcrumbs']) ?>
    </div>

    <!-- GENERATOR -->
    <section class="section gen-section">
        <div class="container">

            <!-- Vibe picker -->
            <div class="zakat-card">
                <div class="zakat-card-head">
                    <h2><span class="zakat-card-num">1</span> 🎨 Pick a vibe</h2>
                    <p>Each vibe has its own line templates, emoji set and tone of voice.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="vibe-grid" role="radiogroup" aria-label="Bio vibe">
                        <button type="button" class="vibe-card active" data-vibe="aesthetic" role="radio" aria-checked="true">
                            <span class="vibe-emoji">✨</span>
                            <span class="vibe-name">Aesthetic</span>
                            <span class="vibe-meta">Soft · Dreamy</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="cute" role="radio" aria-checked="false">
                            <span class="vibe-emoji">🌸</span>
                            <span class="vibe-name">Cute</span>
                            <span class="vibe-meta">Girly · Sweet</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="funny" role="radio" aria-checked="false">
                            <span class="vibe-emoji">🤣</span>
                            <span class="vibe-name">Funny</span>
                            <span class="vibe-meta">Witty · Meme</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="quotes" role="radio" aria-checked="false">
                            <span class="vibe-emoji">📜</span>
                            <span class="vibe-name">Quotes</span>
                            <span class="vibe-meta">Inspirational</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="business" role="radio" aria-checked="false">
                            <span class="vibe-emoji">💼</span>
                            <span class="vibe-name">Business</span>
                            <span class="vibe-meta">Brand · Pro</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="influencer" role="radio" aria-checked="false">
                            <span class="vibe-emoji">📸</span>
                            <span class="vibe-name">Influencer</span>
                            <span class="vibe-meta">Creator · Daily</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="fitness" role="radio" aria-checked="false">
                            <span class="vibe-emoji">💪</span>
                            <span class="vibe-name">Fitness</span>
                            <span class="vibe-meta">Gym · Coach</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="foodie" role="radio" aria-checked="false">
                            <span class="vibe-emoji">🍕</span>
                            <span class="vibe-name">Foodie</span>
                            <span class="vibe-meta">Recipes · Reviews</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="travel" role="radio" aria-checked="false">
                            <span class="vibe-emoji">✈️</span>
                            <span class="vibe-name">Travel</span>
                            <span class="vibe-meta">Wanderer · Maps</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="beauty" role="radio" aria-checked="false">
                            <span class="vibe-emoji">💄</span>
                            <span class="vibe-name">Beauty</span>
                            <span class="vibe-meta">Makeup · Skin</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="music" role="radio" aria-checked="false">
                            <span class="vibe-emoji">🎵</span>
                            <span class="vibe-name">Music</span>
                            <span class="vibe-meta">Singer · Producer</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="gamer" role="radio" aria-checked="false">
                            <span class="vibe-emoji">🎮</span>
                            <span class="vibe-name">Gamer</span>
                            <span class="vibe-meta">Streamer · Esports</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Options -->
            <div class="zakat-card ig-customize-card">
                <div class="zakat-card-head">
                    <h2><span class="zakat-card-num">2</span> ⚙️ Customize</h2>
                    <p>Optionally weave in your name, age, city or interests — leave any of these blank.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="zakat-row zakat-row-2">
                        <div class="form-field ig-field">
                            <label for="ig-name"><span class="ig-field-icon" aria-hidden="true">👤</span> Your name <span class="muted-label">(optional)</span></label>
                            <input id="ig-name" type="text" placeholder="e.g. Luna" maxlength="20" autocomplete="off" />
                        </div>
                        <div class="form-field ig-field">
                            <label for="ig-city"><span class="ig-field-icon" aria-hidden="true">📍</span> City <span class="muted-label">(optional)</span></label>
                            <input id="ig-city" type="text" placeholder="e.g. New York" maxlength="24" autocomplete="off" />
                        </div>
                    </div>
                    <div class="zakat-row zakat-row-2">
                        <div class="form-field ig-field">
                            <label for="ig-age"><span class="ig-field-icon" aria-hidden="true">🎂</span> Age <span class="muted-label">(optional)</span></label>
                            <input id="ig-age" type="number" min="13" max="99" placeholder="e.g. 22" inputmode="numeric" />
                        </div>
                        <div class="form-field ig-field">
                            <label for="ig-interest"><span class="ig-field-icon" aria-hidden="true">💡</span> Interest / niche <span class="muted-label">(optional)</span></label>
                            <input id="ig-interest" type="text" placeholder="e.g. coffee, photography" maxlength="32" autocomplete="off" />
                        </div>
                    </div>

                    <div class="form-field">
                        <label>Bio length</label>
                        <div class="ig-length-pills" data-length-pills>
                            <button type="button" class="ig-length-pill" data-length="2">Short <small>2 lines</small></button>
                            <button type="button" class="ig-length-pill active" data-length="3">Medium <small>3 lines</small></button>
                            <button type="button" class="ig-length-pill" data-length="4">Long <small>4 lines</small></button>
                            <button type="button" class="ig-length-pill" data-length="5">Extra <small>5 lines</small></button>
                        </div>
                    </div>

                    <div class="form-field">
                        <label>How many bios?</label>
                        <div class="ig-length-pills" data-quantity-pills>
                            <button type="button" class="ig-length-pill" data-qty="1">1</button>
                            <button type="button" class="ig-length-pill active" data-qty="3">3</button>
                            <button type="button" class="ig-length-pill" data-qty="6">6</button>
                            <button type="button" class="ig-length-pill" data-qty="9">9</button>
                        </div>
                    </div>

                    <div class="gen-actions-row" style="margin-top: 4px;">
                        <button type="button" class="btn-primary gen-btn" data-action="generate">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                            Generate bios
                        </button>
                        <button type="button" class="btn-secondary" data-action="reset">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- Live IG-style preview -->
            <div class="zakat-card ig-preview-card" data-preview-card hidden>
                <div class="zakat-card-head">
                    <h2>📱 Live preview</h2>
                    <p>This is roughly how your top bio will look on Instagram. Tap any other bio below to swap.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="ig-preview" data-preview>
                        <div class="ig-preview-header">
                            <div class="ig-preview-avatar" aria-hidden="true">
                                <div class="ig-preview-avatar-inner"></div>
                            </div>
                            <div class="ig-preview-stats">
                                <div><strong>1.2k</strong><span>posts</span></div>
                                <div><strong>54.3k</strong><span>followers</span></div>
                                <div><strong>421</strong><span>following</span></div>
                            </div>
                        </div>
                        <div class="ig-preview-body">
                            <div class="ig-preview-name" data-preview-name>Luna</div>
                            <div class="ig-preview-handle" data-preview-handle>@luna</div>
                            <div class="ig-preview-bio" data-preview-bio>
                                Generate a bio to see the live preview here.
                            </div>
                            <div class="ig-preview-link">
                                <span class="ig-preview-link-icon" aria-hidden="true">🔗</span>
                                <span>linkinbio.example</span>
                            </div>
                        </div>
                        <div class="ig-preview-actions">
                            <button type="button" class="ig-preview-btn primary" disabled>Following ▾</button>
                            <button type="button" class="ig-preview-btn" disabled>Message</button>
                            <button type="button" class="ig-preview-btn icon" aria-label="More" disabled>⋯</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Results -->
            <div class="zakat-card gen-results-card" data-results hidden>
                <div class="zakat-card-head gen-results-head">
                    <h2>✨ Your bios</h2>
                    <div class="gen-results-meta">
                        <span data-vibe-label>Aesthetic</span> · <span data-count-label>3</span> bios · click any line to regenerate
                    </div>
                </div>
                <div class="zakat-card-body">
                    <div class="ig-bio-grid" data-bio-grid>
                        <!-- Bio cards injected by JS -->
                    </div>
                    <div class="gen-actions-row">
                        <button type="button" class="btn-primary gen-more-btn" data-action="generate">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="23 4 23 10 17 10"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10"/></svg>
                            Generate more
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
                    <h2>⭐ Saved bios</h2>
                    <p>Bios you've starred. Saved in your browser only.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="ig-bio-grid" data-fav-grid></div>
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
                <h2 class="section-h2">IG bio tips <span class="gradient">explained.</span></h2>
            </div>
            <?php
            $faqs = [
                ['q' => 'What\'s the Instagram bio character limit?',
                 'a' => 'Instagram bios are limited to 150 characters. Line breaks count as one character each — so a 4-line bio gives you ~4 characters of "free" formatting space. Each result shows a live counter so you can stay under the limit.'],
                ['q' => 'How do I add line breaks in my Instagram bio?',
                 'a' => 'On the IG app, tap "Edit profile" → "Bio" → tap the keyboard\'s return/enter key to add a new line. Don\'t paste line breaks into the website browser — IG often strips them. Edit on the mobile app for clean line breaks.'],
                ['q' => 'Can I copy and paste these bios directly into Instagram?',
                 'a' => 'Yes. Hit "Copy bio" on any card, open Instagram → Edit profile → paste into the Bio field. If line breaks disappear (common in browser), try editing in the mobile app instead.'],
                ['q' => 'What makes a good Instagram bio?',
                 'a' => 'Three things: (1) tell people who you are (job, niche, or vibe) in line 1, (2) add personality with one specific detail (city, age, hobby), (3) end with a link or CTA so visitors know what to do next. This generator follows that structure.'],
                ['q' => 'Why are bios with emojis at the start so popular?',
                 'a' => 'Emojis act as visual punctuation — they break up text, make the bio scannable, and add personality without using characters that count toward the 150 limit much. Most aesthetic IG bios lead each line with an emoji.'],
                ['q' => 'Should I use special fonts in my IG bio?',
                 'a' => 'Sparingly. IG supports unicode "fancy" fonts (𝓒𝓾𝓻𝓼𝓲𝓿𝓮 etc.) — try our Weird Text Generator to make your name fancy, then paste it into the bio. But too much fancy text hurts readability and screen-reader access.'],
                ['q' => 'Are my saved bios private?',
                 'a' => 'Yes — saved only in your browser via localStorage, never sent anywhere. Clearing your browser data wipes them.'],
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

<!-- Confirm modal (used by clear-favorites + reset; reusable for any yes/no prompt) -->
<div class="wf-modal" data-modal hidden role="dialog" aria-modal="true" aria-labelledby="ig-modal-title" aria-describedby="ig-modal-body">
    <div class="wf-modal-backdrop" data-modal-backdrop></div>
    <div class="wf-modal-card">
        <div class="wf-modal-icon" aria-hidden="true">⭐</div>
        <h3 class="wf-modal-title" id="ig-modal-title" data-modal-title>Remove all saved bios?</h3>
        <p class="wf-modal-body" id="ig-modal-body" data-modal-body>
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
            <div class="share-modal-icon">📸</div>
            <h3 id="share-title">Share your bio ideas</h3>
            <p>Send the list to friends or post on socials.</p>
        </div>
        <label for="share-text" class="share-modal-label">Message (edit before sharing)</label>
        <textarea id="share-text" class="share-modal-text" rows="10"></textarea>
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

<script src="<?= e(asset_url('/assets/js/instagram-bio.js')) ?>" defer></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
