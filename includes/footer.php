<?php
/**
 * Shared footer — every page includes this.
 *
 * Pulls dynamic data from two registries:
 *   - $trending  → most recent / popular blog posts (when present)
 *   - $popular_tools → curated 4 popular tools (always present, sourced
 *     from the tools registry so it can never render empty)
 *
 * The "Trending Posts" column is replaced with "Popular Tools" when there
 * are no blog posts yet — keeps the layout filled and useful.
 */
require_once __DIR__ . '/functions.php';

$trending = post_query(['sort' => 'popular', 'limit' => 3])['items'];

// Pick a curated list of popular tools (used as a footer column when the
// blog is empty). We hand-pick across categories so the footer surfaces
// breadth of the platform.
$popular_slugs = [
    'zakat-calculator',
    'instagram-bio-generator',
    'tiktok-username-generator',
    'water-fasting-calculator',
];
$popular_tools = [];
foreach ($popular_slugs as $slug) {
    $t = tool_get($slug);
    if ($t && ($t['status'] ?? 'active') === 'active') $popular_tools[] = $t;
}
?>

    <footer>
        <div class="container">
            <div class="footer-top">

                <!-- BRAND COLUMN -->
                <div class="footer-brand">
                    <a class="logo" href="<?= e(url('/index.php')) ?>">
                        <div class="logo-mark">AQZ</div>
                        <span class="logo-text">aqz<span class="em">tools</span></span>
                    </a>
                    <p><strong><?= e(SITE_NAME) ?></strong> is a growing library of <strong>free online tools</strong> — calculators, generators, and everyday utilities. Beautifully designed, instantly usable, no signup required.</p>
                    <?php $__socials = social_links_active(); if (!empty($__socials)): ?>
                    <div class="footer-social">
                        <?php foreach ($__socials as $sl): ?>
                            <a class="<?= e($sl['class']) ?>" href="<?= e($sl['url']) ?>" target="_blank" rel="noopener" aria-label="<?= e($sl['label']) ?>">
                                <?= $sl['svg'] /* trusted inline SVG */ ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- TRENDING column — auto-falls-back to Popular Tools when no posts exist -->
                <?php if (!empty($trending)): ?>
                <div class="footer-trending">
                    <h4 class="footer-h4">Trending Posts</h4>
                    <div class="footer-posts">
                        <?php foreach ($trending as $tp):
                            $tpimg = post_image($tp);
                            $tpalt = !empty($tp['image_alt']) ? $tp['image_alt'] : $tp['title'];
                        ?>
                        <a class="footer-post" href="<?= e(post_url($tp['slug'])) ?>">
                            <div class="footer-post-thumb">
                                <?php if ($tpimg): ?>
                                    <img src="<?= e($tpimg) ?>" alt="<?= e($tpalt) ?>" loading="lazy" />
                                <?php else: ?>
                                    <span class="footer-post-emoji"><?= e($tp['emoji'] ?? '📰') ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="footer-post-content">
                                <div class="footer-post-title"><?= e($tp['title']) ?></div>
                                <div class="footer-post-meta">
                                    <span class="author"><?= e($tp['author']) ?></span>
                                    <span>· <?= e(fmt_date($tp['date'])) ?></span>
                                    <span>· <?= e(fmt_views($tp['views'])) ?> views</span>
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="footer-trending">
                    <h4 class="footer-h4">Popular Tools</h4>
                    <div class="footer-posts">
                        <?php foreach ($popular_tools as $pt):
                            $tu = tool_url($pt['id']);
                        ?>
                        <a class="footer-post" href="<?= e($tu) ?>">
                            <div class="footer-post-thumb"><?= e($pt['emoji']) ?></div>
                            <div class="footer-post-content">
                                <div class="footer-post-title"><?= e($pt['name']) ?></div>
                                <div class="footer-post-meta">
                                    <span><?= e($pt['tagline']) ?></span>
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- NEWSLETTER COLUMN -->
                <div class="footer-newsletter">
                    <h4 class="footer-h4">Newsletter</h4>
                    <p>Get notified when we ship new free tools, guides, and freebies. One email per month, no spam ever.</p>
                    <form class="footer-newsletter-form" onsubmit="handleNewsletter(event)">
                        <label for="footer-email" class="visually-hidden">Email address</label>
                        <input id="footer-email" type="email" placeholder="Email" required />
                        <button type="submit">Subscribe</button>
                    </form>
                </div>

            </div>

            <div class="footer-bottom">
                <span>Copyright © <?= e(date('Y')) ?> <?= e(SITE_NAME) ?> — All Rights Reserved.</span>
                <div class="footer-bottom-links">
                    <a href="<?= e(url('/terms.php')) ?>">Terms &amp; Conditions</a>
                    <a href="<?= e(url('/disclaimer.php')) ?>">Disclaimer</a>
                    <a href="<?= e(url('/privacy.php')) ?>">Privacy Policy</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="<?= e(asset_url('/assets/js/main.js')) ?>" defer></script>

</body>

</html>
