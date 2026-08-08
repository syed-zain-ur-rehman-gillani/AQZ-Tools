<?php
require_once __DIR__ . '/../../includes/functions.php';

$SEO = seo_defaults(tool_seo_defaults('tiktok-username-generator', [
    'breadcrumbs' => [
        ['name' => 'Home',                        'url' => url('/index.php')],
        ['name' => 'Tools',                       'url' => url('/generator-tools/')],
        ['name' => 'TikTok Username Generator',   'url' => null],
    ],
    'jsonld' => schema_tool('tiktok-username-generator'),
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
                <span>11 vibes · Free · Tap to check on TikTok</span>
            </div>
            <h1>TikTok Username <span class="gradient-text">Generator.</span></h1>
            <p class="hero-sub">Cook up a TikTok handle that actually sounds like you — aesthetic, cute, edgy, foodie, gamer, whatever. Pick a vibe, tweak the format (dots, underscores, numbers), and tap any name to copy or check if it's free on TikTok.</p>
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
                    <h2><span class="zakat-card-num">1</span> 🎬 Pick a vibe</h2>
                    <p>Each vibe pulls from a curated word bank with its own connector style.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="vibe-grid" role="radiogroup" aria-label="TikTok vibe">
                        <button type="button" class="vibe-card active" data-vibe="aesthetic" role="radio" aria-checked="true">
                            <span class="vibe-emoji">✨</span>
                            <span class="vibe-name">Aesthetic</span>
                            <span class="vibe-meta">Soft · Dreamy</span>
                            <span class="vibe-example">moonlight.diary</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="cute" role="radio" aria-checked="false">
                            <span class="vibe-emoji">🌸</span>
                            <span class="vibe-name">Cute</span>
                            <span class="vibe-meta">Girly · Sweet</span>
                            <span class="vibe-example">cherry.angelxo</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="vibey" role="radio" aria-checked="false">
                            <span class="vibe-emoji">🌊</span>
                            <span class="vibe-name">Vibey</span>
                            <span class="vibe-meta">Chill · Coastal</span>
                            <span class="vibe-example">ocean.daze</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="edgy" role="radio" aria-checked="false">
                            <span class="vibe-emoji">🖤</span>
                            <span class="vibe-name">Edgy</span>
                            <span class="vibe-meta">Dark · Alt</span>
                            <span class="vibe-example">voidchild_</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="funny" role="radio" aria-checked="false">
                            <span class="vibe-emoji">🤣</span>
                            <span class="vibe-name">Funny</span>
                            <span class="vibe-meta">Goofy · Meme</span>
                            <span class="vibe-example">crispy.toast.tv</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="foodie" role="radio" aria-checked="false">
                            <span class="vibe-emoji">🍕</span>
                            <span class="vibe-name">Foodie</span>
                            <span class="vibe-meta">Recipes · Reviews</span>
                            <span class="vibe-example">matcha.wrld</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="fitness" role="radio" aria-checked="false">
                            <span class="vibe-emoji">💪</span>
                            <span class="vibe-name">Fitness</span>
                            <span class="vibe-meta">Gym · Health</span>
                            <span class="vibe-example">iron.kai.fit</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="influencer" role="radio" aria-checked="false">
                            <span class="vibe-emoji">📸</span>
                            <span class="vibe-name">Influencer</span>
                            <span class="vibe-meta">Creator · Daily</span>
                            <span class="vibe-example">leo.daily</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="gaming" role="radio" aria-checked="false">
                            <span class="vibe-emoji">🎮</span>
                            <span class="vibe-name">Gaming</span>
                            <span class="vibe-meta">Streamer · Esports</span>
                            <span class="vibe-example">stryker.exe</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="beauty" role="radio" aria-checked="false">
                            <span class="vibe-emoji">💄</span>
                            <span class="vibe-name">Beauty</span>
                            <span class="vibe-meta">Makeup · Skin</span>
                            <span class="vibe-example">glam.aura</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="music" role="radio" aria-checked="false">
                            <span class="vibe-emoji">🎵</span>
                            <span class="vibe-name">Music</span>
                            <span class="vibe-meta">Singer · Producer</span>
                            <span class="vibe-example">indie.kid.07</span>
                        </button>
                        <button type="button" class="vibe-card" data-vibe="random" role="radio" aria-checked="false">
                            <span class="vibe-emoji">🎲</span>
                            <span class="vibe-name">Random</span>
                            <span class="vibe-meta">Mix all vibes</span>
                            <span class="vibe-example">Mixed surprise</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Options -->
            <div class="zakat-card">
                <div class="zakat-card-head">
                    <h2><span class="zakat-card-num">2</span> ⚙️ Customize</h2>
                    <p>Style your handle — dots, underscores, numbers — and weave in your name.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="zakat-row zakat-row-2">
                        <div class="form-field">
                            <label for="tt-length">Length</label>
                            <select id="tt-length" name="length">
                                <option value="short">Short — single word</option>
                                <option value="medium" selected>Medium — adjective + noun</option>
                                <option value="long">Long — adjective + noun + extras</option>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="tt-quantity">How many?</label>
                            <select id="tt-quantity" name="quantity">
                                <option value="6">6 names</option>
                                <option value="12" selected>12 names</option>
                                <option value="24">24 names</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="tt-name">Your name (optional) <span class="muted-label">— we'll weave it into some of the handles</span></label>
                        <input id="tt-name" name="name" type="text" placeholder="e.g. Zain" maxlength="20" autocomplete="off" />
                    </div>

                    <div class="tt-toggle-row">
                        <label class="fx-toggle">
                            <input type="checkbox" name="useDots" checked />
                            <span class="fx-toggle-knob" aria-hidden="true"></span>
                            <span class="fx-toggle-text">
                                <strong>Use dots <span class="tt-mono">.</span></strong>
                                <small>The TikTok-classic <span class="tt-mono">name.aesthetic</span> style</small>
                            </span>
                        </label>

                        <label class="fx-toggle">
                            <input type="checkbox" name="useUnderscores" />
                            <span class="fx-toggle-knob" aria-hidden="true"></span>
                            <span class="fx-toggle-text">
                                <strong>Use underscores <span class="tt-mono">_</span></strong>
                                <small>Classic <span class="tt-mono">name_official</span> handles</small>
                            </span>
                        </label>

                        <label class="fx-toggle">
                            <input type="checkbox" name="includeNumbers" />
                            <span class="fx-toggle-knob" aria-hidden="true"></span>
                            <span class="fx-toggle-text">
                                <strong>Include numbers</strong>
                                <small>Adds digits like 07, 99, 22 to some handles</small>
                            </span>
                        </label>

                        <label class="fx-toggle">
                            <input type="checkbox" name="lowercase" checked />
                            <span class="fx-toggle-knob" aria-hidden="true"></span>
                            <span class="fx-toggle-text">
                                <strong>Lowercase only</strong>
                                <small>Looks more TikTok-native — recommended</small>
                            </span>
                        </label>
                    </div>

                    <div class="gen-actions-row">
                        <button type="button" class="btn-primary gen-btn" data-action="generate">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                            Generate usernames
                        </button>
                        <button type="button" class="btn-secondary" data-action="reset" title="Clear the form and start over">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 6h18"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- Results -->
            <div class="zakat-card gen-results-card" data-results hidden>
                <div class="zakat-card-head gen-results-head">
                    <h2>✨ Your usernames</h2>
                    <div class="gen-results-meta">
                        <span data-vibe-label>Aesthetic</span> · <span data-count-label>12</span> handles · click to copy · <span class="tt-arrow">↗</span> to check on TikTok
                    </div>
                </div>
                <div class="zakat-card-body">
                    <div class="tt-grid" data-tag-grid>
                        <!-- Tag cards injected by JS -->
                    </div>
                    <div class="gen-actions-row">
                        <button type="button" class="btn-primary gen-more-btn" data-action="generate">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="23 4 23 10 17 10"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10"/></svg>
                            Generate more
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

            <!-- Favorites -->
            <div class="zakat-card gen-favorites-card" data-fav-card hidden>
                <div class="zakat-card-head">
                    <h2>⭐ Your favorites</h2>
                    <p>Handles you've starred. Saved in your browser, no signup.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="tt-grid" data-fav-grid></div>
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
                <h2 class="section-h2">TikTok username tips <span class="gradient">explained.</span></h2>
            </div>
            <?php
            $faqs = [
                ['q' => 'What are TikTok\'s username rules?',
                 'a' => 'TikTok handles can be 4–24 characters long. Allowed characters: letters (a–z), numbers (0–9), underscores (_) and periods (.). They can\'t start or end with a period, and you can\'t have two periods in a row. The generator follows all these rules automatically.'],
                ['q' => 'How can I check if a username is available?',
                 'a' => 'Tap the ↗ arrow on any generated username — it opens "https://www.tiktok.com/@<name>" in a new tab. If TikTok shows "Couldn\'t find this account", it\'s free for you to grab.'],
                ['q' => 'Why do TikTok handles use dots so much?',
                 'a' => 'When your first-choice name is taken, dots let you keep the name readable while making it unique — "luna" → "luna.daily" or "miss.luna". They\'re visually clean and have become a TikTok aesthetic in themselves.'],
                ['q' => 'What\'s the difference between username and display name?',
                 'a' => 'The username (handle) is your @name — what people type to find you, lowercase, no spaces, only letters/numbers/dots/underscores. The display name is the bigger name shown on your profile — you can use any characters there, including emoji and capital letters. This generator creates usernames.'],
                ['q' => 'How often can I change my TikTok username?',
                 'a' => 'TikTok lets you change your handle once every 30 days. So pick something you\'ll actually like for a month — "Save to favorites" any candidates you\'re unsure about and sleep on them.'],
                ['q' => 'Will the same username work on Instagram?',
                 'a' => 'Often yes — Instagram has similar rules (3–30 chars, letters/numbers/dots/underscores). If your TikTok handle is free, check Instagram too: "https://www.instagram.com/<name>". Many creators grab both at once.'],
                ['q' => 'Are my favorites private?',
                 'a' => 'Completely. They\'re saved only in your browser — never sent anywhere, never shared. Clearing your browser data wipes them.'],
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
<div class="wf-modal" data-modal hidden role="dialog" aria-modal="true" aria-labelledby="tt-modal-title" aria-describedby="tt-modal-body">
    <div class="wf-modal-backdrop" data-modal-backdrop></div>
    <div class="wf-modal-card">
        <div class="wf-modal-icon" aria-hidden="true">⭐</div>
        <h3 class="wf-modal-title" id="tt-modal-title" data-modal-title>Remove all favorites?</h3>
        <p class="wf-modal-body" id="tt-modal-body" data-modal-body>
            Your saved handles will be cleared. This can't be undone.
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
            <div class="share-modal-icon">🎵</div>
            <h3 id="share-title">Share your TikTok handles</h3>
            <p>Send the list to friends or post on socials.</p>
        </div>
        <label for="share-text" class="share-modal-label">Message (edit before sharing)</label>
        <textarea id="share-text" class="share-modal-text" rows="8"></textarea>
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

<script src="<?= e(asset_url('/assets/js/tiktok-username.js')) ?>" defer></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
