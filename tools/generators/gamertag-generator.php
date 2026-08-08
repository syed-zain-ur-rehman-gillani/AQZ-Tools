<?php
require_once __DIR__ . '/../../includes/functions.php';

$SEO = seo_defaults(tool_seo_defaults('gamertag-generator', [
    'breadcrumbs' => [
        ['name' => 'Home',                  'url' => url('/index.php')],
        ['name' => 'Tools',                 'url' => url('/generator-tools/')],
        ['name' => 'Gamertag Generator',    'url' => null],
    ],
    'jsonld' => schema_tool('gamertag-generator'),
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
                <span>6 styles · Free · No signup</span>
            </div>
            <h1>Gamertag <span class="gradient-text">Generator.</span></h1>
            <p class="hero-sub">Generate unique gaming usernames in seconds. Pick your style, weave in your name, copy with one tap. Works on Xbox, PSN, Steam, Discord — anywhere.</p>
        </div>
    </section>

    <div class="container breadcrumbs-wrap">
        <?= breadcrumbs_render($SEO['breadcrumbs']) ?>
    </div>

    <!-- GENERATOR -->
    <section class="section gen-section">
        <div class="container">

            <!-- Settings card -->
            <div class="zakat-card">
                <div class="zakat-card-head">
                    <h2><span class="zakat-card-num">1</span> 🎮 Pick a style</h2>
                    <p>Each style draws from a different word bank. Pick one — or "Random" to mix them all.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="style-grid" role="radiogroup" aria-label="Gamertag style">
                        <button type="button" class="style-card active" data-style="cool" role="radio" aria-checked="true">
                            <span class="style-emoji">🌑</span>
                            <span class="style-name">Cool</span>
                            <span class="style-meta">Dark · Edgy</span>
                            <span class="style-example">ShadowReaper47</span>
                        </button>
                        <button type="button" class="style-card" data-style="funny" role="radio" aria-checked="false">
                            <span class="style-emoji">🤣</span>
                            <span class="style-name">Funny</span>
                            <span class="style-meta">Silly · Goofy</span>
                            <span class="style-example">PotatoLlama42</span>
                        </button>
                        <button type="button" class="style-card" data-style="pro" role="radio" aria-checked="false">
                            <span class="style-emoji">🎯</span>
                            <span class="style-name">Pro</span>
                            <span class="style-meta">Tactical · Elite</span>
                            <span class="style-example">AlphaSniper</span>
                        </button>
                        <button type="button" class="style-card" data-style="cute" role="radio" aria-checked="false">
                            <span class="style-emoji">🌸</span>
                            <span class="style-name">Cute</span>
                            <span class="style-meta">Aesthetic · Soft</span>
                            <span class="style-example">DreamyPetal</span>
                        </button>
                        <button type="button" class="style-card" data-style="mythical" role="radio" aria-checked="false">
                            <span class="style-emoji">🐉</span>
                            <span class="style-name">Mythical</span>
                            <span class="style-meta">Legendary · Epic</span>
                            <span class="style-example">DragonOracle</span>
                        </button>
                        <button type="button" class="style-card" data-style="classic" role="radio" aria-checked="false">
                            <span class="style-emoji">🕹️</span>
                            <span class="style-name">Classic</span>
                            <span class="style-meta">xX_Xx · Old-school</span>
                            <span class="style-example">xXShadowXx</span>
                        </button>
                        <button type="button" class="style-card" data-style="random" role="radio" aria-checked="false">
                            <span class="style-emoji">🎲</span>
                            <span class="style-name">Random</span>
                            <span class="style-meta">Mix all styles</span>
                            <span class="style-example">Mixed surprise</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Options card -->
            <div class="zakat-card">
                <div class="zakat-card-head">
                    <h2><span class="zakat-card-num">2</span> ⚙️ Options</h2>
                    <p>Tweak how the names look. Defaults are usually fine.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="zakat-row zakat-row-2">
                        <div class="form-field">
                            <label for="gt-length">Length</label>
                            <select id="gt-length" name="length">
                                <option value="short">Short — single word</option>
                                <option value="medium" selected>Medium — adjective + noun</option>
                                <option value="long">Long — adjective + noun + extras</option>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="gt-quantity">How many?</label>
                            <select id="gt-quantity" name="quantity">
                                <option value="6">6 names</option>
                                <option value="12" selected>12 names</option>
                                <option value="24">24 names</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="gt-name">Your name (optional) <span class="muted-label">— we'll weave it into some of the tags</span></label>
                        <input id="gt-name" name="name" type="text" placeholder="e.g. Zain" maxlength="20" />
                    </div>

                    <label class="fx-toggle">
                        <input type="checkbox" name="includeNumbers" checked />
                        <span class="fx-toggle-knob" aria-hidden="true"></span>
                        <span class="fx-toggle-text">
                            <strong>Include numbers</strong>
                            <small>Adds digits like 42, 99, 777 to some tags</small>
                        </span>
                    </label>

                    <div class="gen-actions-row">
                        <button type="button" class="btn-primary gen-btn" data-action="generate">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                            Generate names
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
                    <h2>✨ Your gamertags</h2>
                    <div class="gen-results-meta">
                        <span data-style-label>Cool</span> · <span data-count-label>12</span> names · click to copy
                    </div>
                </div>
                <div class="zakat-card-body">
                    <div class="tag-grid" data-tag-grid>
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
                    <p>Tags you've starred. Saved in your browser, no signup.</p>
                </div>
                <div class="zakat-card-body">
                    <div class="tag-grid" data-fav-grid></div>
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
                <h2 class="section-h2">Gamertag tips <span class="gradient">explained.</span></h2>
            </div>
            <?php
            $faqs = [
                ['q' => 'Are these names available on Xbox / PSN / Steam?',
                 'a' => 'We can\'t check availability live (each platform has its own API and login). Pick a name you like, then check on the platform — Xbox shows availability when you change your gamertag, PSN does the same, Steam usernames are first-come-first-serve. If taken, add numbers or a suffix.'],
                ['q' => 'How long can my gamertag be?',
                 'a' => 'Limits per platform: Xbox 12 chars, PlayStation 16 chars, Steam 32 chars, Discord 32 chars. Use "Short" length for Xbox-friendly tags, "Medium" or "Long" for the others.'],
                ['q' => 'Can I use special characters?',
                 'a' => 'Some platforms allow underscores (_), hyphens (-), or numbers. Most don\'t allow spaces. The "Classic" style uses underscores and the xX_Xx wrapper that\'s popular on Xbox/PSN.'],
                ['q' => 'How do I make a unique tag?',
                 'a' => 'Three tips: (1) include numbers — your birth year, jersey number, or just lucky digits, (2) mix two unrelated words, (3) add your initials. The Generator does all three automatically.'],
                ['q' => 'What style should I pick?',
                 'a' => '"Cool" for FPS / battle-royale games (CoD, Fortnite, Apex). "Pro" for esports / tactical games. "Cute" for casual / cosy games (Stardew, Animal Crossing). "Funny" for streaming / TikTok. "Mythical" for RPGs (WoW, FF14). "Classic" for retro vibes.'],
                ['q' => 'Can I use my real name?',
                 'a' => 'Yes — type your name in the box. About a third of the generated tags will weave it in (e.g. "Zain" + "Shadow" → "ZainShadow" or "TheZain42"). Skip if you prefer fully anonymous tags.'],
                ['q' => 'Are my favorites private?',
                 'a' => 'Completely. They\'re saved in your browser only — never sent to a server, never shared with anyone. Clearing your browser data wipes them.'],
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
<div class="wf-modal" data-modal hidden role="dialog" aria-modal="true" aria-labelledby="gt-modal-title" aria-describedby="gt-modal-body">
    <div class="wf-modal-backdrop" data-modal-backdrop></div>
    <div class="wf-modal-card">
        <div class="wf-modal-icon" aria-hidden="true">⭐</div>
        <h3 class="wf-modal-title" id="gt-modal-title" data-modal-title>Remove all favorites?</h3>
        <p class="wf-modal-body" id="gt-modal-body" data-modal-body>
            Your saved gamertags will be cleared. This can't be undone.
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
            <div class="share-modal-icon">🎮</div>
            <h3 id="share-title">Share your gamertags</h3>
            <p>Send the list to your group chat or post on socials.</p>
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

<script src="<?= e(asset_url('/assets/js/gamertag.js')) ?>" defer></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
