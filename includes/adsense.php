<?php
/**
 * AdSense ad unit — CLS-safe placeholder.
 *
 * Usage: <?php include __DIR__ . '/../includes/adsense.php'; ?>
 *
 * Behavior:
 *   - When admin has set `ads.adsense_client` AND `ads.enabled=true`,
 *     this emits a real Google AdSense ad slot.
 *   - Otherwise it renders an empty CLS-stable container so layout
 *     doesn't shift when ads activate later.
 *
 * Placement rules (per Google's policy):
 *   ✓ After the "How to use" section on tool pages
 *   ✓ After the FAQ section on tool pages
 *   ✓ Between paragraphs 2 and 3 in blog posts
 *   ✗ NEVER above the fold
 *   ✗ NEVER inside the actual tool/calculator interface
 *   ✗ NEVER on /privacy, /terms, /disclaimer, /404, /search
 */

$ads_client  = trim((string) (function_exists('setting') ? setting('ads.adsense_client', '') : ''));
$ads_slot    = trim((string) (function_exists('setting') ? setting('ads.default_slot', '')   : ''));
$ads_enabled = (bool)         (function_exists('setting') ? setting('ads.enabled', false)    : false);

// Safety: never show ads on legal/error pages
$req = $_SERVER['REQUEST_URI'] ?? '';
$noads_paths = ['/privacy', '/terms', '/disclaimer', '/404', '/search'];
foreach ($noads_paths as $p) {
    if (strpos($req, $p) !== false) { $ads_enabled = false; break; }
}
?>
<div class="ad-container" aria-hidden="true">
    <?php if ($ads_enabled && $ads_client && $ads_slot): ?>
    <ins class="adsbygoogle"
         style="display:block"
         data-ad-client="<?= e($ads_client) ?>"
         data-ad-slot="<?= e($ads_slot) ?>"
         data-ad-format="auto"
         data-full-width-responsive="true"></ins>
    <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
    <?php else: ?>
    <!-- Ad slot reserved (CLS-stable). Activates when admin sets ads.adsense_client + ads.enabled. -->
    <?php endif; ?>
</div>
