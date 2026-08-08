<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login(); // enforce login before any output/mutation (security)

$id   = trim((string) ($_GET['id'] ?? ''));
$page = $id !== '' ? page_get($id) : null;

if (!$page) {
    $_SESSION['aqz_flash'] = ['type' => 'error', 'message' => "Page '{$id}' not found."];
    header('Location: ' . url('/admin/pages.php'));
    exit;
}

$values = $page;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['_csrf'] ?? '')) {
        $errors[] = 'Session expired. Please try again.';
    } else {
        $title          = trim((string) ($_POST['title']      ?? ''));
        $slug           = slugify(trim((string) ($_POST['slug'] ?? '')));
        $status         = (string) ($_POST['status'] ?? 'active');
        if (!in_array($status, ['active','inactive'], true)) $status = 'active';
        $sort_order     = max(0, (int) ($_POST['sort_order'] ?? 100));
        $show_in_footer = !empty($_POST['show_in_footer']);
        $meta_title     = mb_substr(trim((string) ($_POST['meta_title'] ?? '')), 0, 255);
        $meta_desc      = mb_substr(trim((string) ($_POST['meta_desc']  ?? '')), 0, 320);
        $meta_keys      = mb_substr(trim((string) ($_POST['meta_keys']  ?? '')), 0, 255);

        if ($title === '') $errors[] = 'Title is required.';
        if ($slug  === '') $errors[] = 'Slug cannot be empty.';

        if (!$errors) {
            $payload = [
                '_original_id'   => $page['id'],
                'id'             => $page['id'],   // id is stable
                'title'          => $title,
                'slug'           => $slug,
                'status'         => $status,
                'sort_order'     => $sort_order,
                'show_in_footer' => $show_in_footer,
                'meta_title'     => $meta_title,
                'meta_desc'      => $meta_desc,
                'meta_keys'      => $meta_keys,
            ];
            $r = page_save($payload);
            if ($r === true) {
                $_SESSION['aqz_flash'] = ['type' => 'success', 'message' => 'Page updated. .htaccess routes regenerated.'];
                header('Location: ' . url('/admin/page-edit.php') . '?id=' . urlencode($page['id']));
                exit;
            }
            $errors[] = is_string($r) ? $r : 'Failed to save page.';
        }

        $values = array_merge($values, [
            'title'          => $title,
            'slug'           => $slug,
            'status'         => $status,
            'sort_order'     => $sort_order,
            'show_in_footer' => $show_in_footer,
            'meta_title'     => $meta_title,
            'meta_desc'      => $meta_desc,
            'meta_keys'      => $meta_keys,
        ]);
    }
}

$admin_page  = 'pages';
$admin_title = 'Edit Page — ' . ($values['title'] ?? $id);
$admin_crumbs = [
    ['name' => 'Home',  'url' => url('/admin/')],
    ['name' => 'Pages', 'url' => url('/admin/pages.php')],
    ['name' => $values['title'] ?? $id, 'url' => null],
];

include __DIR__ . '/includes/admin-header.php';
?>

<form class="ad-post-form" method="post" action="">
    <?php csrf_field(); ?>

    <?php if ($errors): ?>
    <div class="ad-flash ad-flash-error" style="margin:0 0 18px;">
        <span><?= htmlspecialchars(implode(' · ', $errors)) ?></span>
    </div>
    <?php endif; ?>

    <div class="ad-post-edit-grid">

        <!-- ════ MAIN COLUMN ════ -->
        <div class="ad-post-edit-main">

            <div class="ad-panel">
                <header class="ad-panel-head">
                    <h2>Page Details</h2>
                    <p>Display title shown in the admin list.</p>
                </header>
                <div class="ad-form" style="padding: 24px 28px;">
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="title">Title <span class="req">*</span></label>
                            <input class="ad-form-input ad-input-xl" type="text" id="title" name="title"
                                   required value="<?= htmlspecialchars($values['title'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slug / URL -->
            <div class="ad-panel">
                <header class="ad-panel-head">
                    <h2>Slug &amp; URL</h2>
                    <p>The URL slug for this page. Changing it auto-rewrites <code>.htaccess</code>.</p>
                </header>
                <div class="ad-form" style="padding: 24px 28px;">
                    <div class="ad-form-row" style="grid-template-columns: 120px 1fr;">
                        <label class="ad-form-label" for="slug">Slug <span class="req">*</span></label>
                        <div class="ad-slug-row">
                            <span class="ad-slug-prefix"><?= htmlspecialchars(rtrim(SITE_URL, '/') . '/') ?></span>
                            <input class="ad-form-input" type="text" id="slug" name="slug"
                                   pattern="[a-z0-9\-]+"
                                   value="<?= htmlspecialchars($values['slug'] ?? '') ?>">
                            <span class="ad-slug-suffix">.php</span>
                        </div>
                    </div>
                    <p class="ad-form-help" style="margin: 0;">
                        ⚠ Old links to the previous slug will <strong>not</strong> redirect — change with care.
                        Underlying file: <code>pages/<?= htmlspecialchars($values['file'] ?? '?') ?></code>
                    </p>
                </div>
            </div>

            <!-- SEO -->
            <div class="ad-panel">
                <header class="ad-panel-head">
                    <h2>SEO &amp; Meta</h2>
                    <p>What Google and social platforms show for this page. Leave blank to fall back to the built-in defaults.</p>
                </header>
                <div class="ad-form" style="padding: 24px 28px;">
                    <?php
                        $mt  = (string) ($values['meta_title'] ?? '');
                        $md  = (string) ($values['meta_desc']  ?? '');
                        $mk  = (string) ($values['meta_keys']  ?? '');
                        $mtl = mb_strlen($mt);
                        $mdl = mb_strlen($md);
                    ?>
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <label class="ad-form-label" for="meta_title">
                            SEO Title <small style="font-weight:400;color:#94a3b8;">(recommended 50–60 chars — you have <?= $mtl ?>)</small>
                        </label>
                        <input class="ad-form-input" type="text" id="meta_title" name="meta_title"
                               maxlength="255" placeholder="<?= htmlspecialchars(($values['title'] ?? '') . ' — AQZTools') ?>"
                               value="<?= htmlspecialchars($mt) ?>">
                        <small class="ad-help">Appears as the clickable blue headline in Google and the browser tab. Front-load the primary keyword.</small>
                    </div>
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <label class="ad-form-label" for="meta_desc">
                            Meta Description <small style="font-weight:400;color:#94a3b8;">(recommended 150–160 chars — you have <?= $mdl ?>)</small>
                        </label>
                        <textarea class="ad-form-input" id="meta_desc" name="meta_desc" rows="3"
                                  maxlength="320" placeholder="One or two sentences describing this page + a call to action."><?= htmlspecialchars($md) ?></textarea>
                        <small class="ad-help">The grey summary under the title in search results. Make it read like ad copy.</small>
                    </div>
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <label class="ad-form-label" for="meta_keys">Keywords / Tags</label>
                        <input class="ad-form-input" type="text" id="meta_keys" name="meta_keys"
                               maxlength="255" placeholder="about aqztools, free online tools"
                               value="<?= htmlspecialchars($mk) ?>">
                        <small class="ad-help">Comma-separated. Google ignores the keywords meta, but Bing still reads it.</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- ════ SIDE COLUMN ════ -->
        <aside class="ad-post-edit-side">

            <div class="ad-panel">
                <header class="ad-panel-head"><h2>Save</h2></header>
                <div class="ad-form" style="padding: 16px 22px 22px; grid-template-columns: 1fr;">
                    <div class="ad-form-actions" style="padding-top: 4px;">
                        <button type="submit" class="ad-btn primary">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="20 6 9 17 4 12"/></svg>
                            Update Page
                        </button>
                    </div>
                </div>
            </div>

            <div class="ad-panel">
                <header class="ad-panel-head"><h2>Visibility</h2></header>
                <div class="ad-form" style="padding: 16px 22px 22px; grid-template-columns: 1fr;">
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="status">Status</label>
                            <select class="ad-form-input" id="status" name="status">
                                <option value="active"   <?= ($values['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active (visible)</option>
                                <option value="inactive" <?= ($values['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive (hidden)</option>
                            </select>
                            <small class="ad-help">Inactive pages 404 (their .htaccess route is removed).</small>
                        </div>
                    </div>
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <label class="ad-form-toggle" style="margin: 0;">
                            <input type="checkbox" name="show_in_footer" <?= !empty($values['show_in_footer']) ? 'checked' : '' ?>>
                            <span class="ad-form-toggle-knob" aria-hidden="true"></span>
                            <span class="ad-form-toggle-text">
                                <strong>Show in footer</strong>
                                <small>Whether this page is linked from the site footer.</small>
                            </span>
                        </label>
                    </div>
                    <div class="ad-form-row" style="grid-template-columns: 1fr;">
                        <div>
                            <label class="ad-form-label" for="sort_order">Sort order</label>
                            <input class="ad-form-input" type="number" id="sort_order" name="sort_order"
                                   min="0" max="9999"
                                   value="<?= (int) ($values['sort_order'] ?? 100) ?>">
                            <small class="ad-help">Lower = first.</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ad-panel">
                <header class="ad-panel-head"><h2>Reference</h2></header>
                <div class="ad-form" style="padding: 16px 22px 22px; grid-template-columns: 1fr;">
                    <div class="ad-info-card">
                        <strong>Page ID:</strong> <code><?= htmlspecialchars($values['id'] ?? '') ?></code><br>
                        <strong>File:</strong>   <code>pages/<?= htmlspecialchars($values['file'] ?? '') ?></code>
                    </div>
                    <p class="ad-form-help" style="margin: 0;">
                        Page ID and the file path are set in code (<code>includes/data.php</code>) and aren't editable here — those map directly to the underlying PHP file.
                    </p>
                </div>
            </div>

            <?php
                // Effective values Google actually sees when a field is left blank
                // (falls back to the built-in canonical copy, then a computed default).
                $__seo_eff          = page_seo_defaults($page['id']);
                $seo_fallback_title = (string) ($__seo_eff['title']       ?? '');
                $seo_fallback_desc  = (string) ($__seo_eff['description'] ?? '');
                $seo_domain         = rtrim(SITE_URL, '/');
            ?>
            <!-- ════ SEO HEALTH (live) ════ -->
            <div class="ad-panel seo-health">
                <header class="ad-panel-head">
                    <h2>SEO Health</h2>
                    <p>Live preview &amp; checklist. Updates as you edit the SEO fields.</p>
                </header>
                <div style="padding: 16px 20px 20px;">

                    <!-- Score -->
                    <div class="seo-score">
                        <span class="seo-score-num" id="seoScoreNum">0/5</span>
                        <div class="seo-score-bar"><span id="seoScoreFill"></span></div>
                        <span class="seo-score-label" id="seoScoreLabel">—</span>
                    </div>

                    <!-- Google search preview -->
                    <div class="seo-serp">
                        <div class="seo-serp-url" id="seoUrl"></div>
                        <div class="seo-serp-title" id="seoTitle"></div>
                        <div class="seo-serp-desc" id="seoDesc"></div>
                    </div>

                    <!-- Checklist -->
                    <ul class="seo-checks" id="seoChecks">
                        <li data-k="title"><span class="dot"></span><span class="txt"></span></li>
                        <li data-k="desc"><span class="dot"></span><span class="txt"></span></li>
                        <li data-k="keys"><span class="dot"></span><span class="txt"></span></li>
                        <li data-k="slug"><span class="dot"></span><span class="txt"></span></li>
                        <li data-k="index"><span class="dot"></span><span class="txt"></span></li>
                    </ul>
                </div>
            </div>
        </aside>
    </div>
</form>

<style>
.seo-health .seo-score{display:flex;align-items:center;gap:10px;margin-bottom:16px}
.seo-health .seo-score-num{font-weight:800;font-size:15px;color:#0f172a;min-width:34px}
.seo-health .seo-score-bar{flex:1;height:8px;border-radius:99px;background:#e5e7eb;overflow:hidden}
.seo-health .seo-score-bar span{display:block;height:100%;width:0;border-radius:99px;background:#e11d48;transition:width .25s,background .25s}
.seo-health .seo-score-label{font-size:12px;font-weight:600;color:#64748b}
.seo-health .seo-serp{border:1px solid #e5e7eb;border-radius:10px;padding:12px 14px;background:#fff;margin-bottom:16px}
.seo-health .seo-serp-url{font-size:12px;color:#3c4043;line-height:1.3;word-break:break-all}
.seo-health .seo-serp-title{color:#1a0dab;font-size:16px;line-height:1.3;margin:3px 0 2px;overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:1;-webkit-box-orient:vertical}
.seo-health .seo-serp-desc{color:#4d5156;font-size:12.5px;line-height:1.45;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.seo-health .seo-serp .muted{color:#94a3b8;font-style:italic}
.seo-health .seo-checks{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:9px}
.seo-health .seo-checks li{display:flex;align-items:flex-start;gap:9px;font-size:12.5px;color:#334155;line-height:1.4}
.seo-health .seo-checks .dot{flex:none;width:9px;height:9px;border-radius:99px;margin-top:4px;background:#cbd5e1}
.seo-health .seo-checks li.ok  .dot{background:#16a34a}
.seo-health .seo-checks li.warn .dot{background:#f59e0b}
.seo-health .seo-checks li.bad .dot{background:#e11d48}
.seo-health .seo-checks .txt b{font-weight:700}
</style>
<script>
(function(){
  var elT = document.getElementById('meta_title'),
      elD = document.getElementById('meta_desc'),
      elK = document.getElementById('meta_keys'),
      elS = document.getElementById('slug'),
      elStatus = document.getElementById('status');
  if(!elT) return; // SEO panel not present

  var DOMAIN = <?= json_encode($seo_domain) ?>,
      FALLBACK_TITLE = <?= json_encode($seo_fallback_title) ?>,
      FALLBACK_DESC  = <?= json_encode($seo_fallback_desc) ?>;

  function setCheck(k, state, html){
    var li = document.querySelector('#seoChecks li[data-k="'+k+'"]');
    if(!li) return 0;
    li.className = state;
    li.querySelector('.txt').innerHTML = html;
    return state === 'ok' ? 1 : 0;
  }

  function render(){
    var t = (elT.value||'').trim(),
        d = (elD.value||'').trim(),
        k = (elK.value||'').trim(),
        s = (elS.value||'').trim(),
        active = !elStatus || elStatus.value === 'active';

    // --- Search preview (shows effective value, incl. fallback) ---
    var effTitle = t || FALLBACK_TITLE,
        effDesc  = d || FALLBACK_DESC,
        url = DOMAIN + '/' + (s || '') + (s ? '.php' : '');
    document.getElementById('seoUrl').textContent = url;
    var tEl = document.getElementById('seoTitle');
    tEl.textContent = effTitle || '(no title)';
    var dEl = document.getElementById('seoDesc');
    dEl.innerHTML = effDesc ? escapeHtml(effDesc) : '<span class="muted">No description — Google will pull text from the page.</span>';

    // --- Checklist ---
    var score = 0;
    // Title
    var tl = t.length;
    if(!t)            setCheck('title','warn','SEO title empty — using built-in default (<b>'+escapeHtml(cut(FALLBACK_TITLE,40))+'</b>)');
    else if(tl<30)    setCheck('title','warn','SEO title short (<b>'+tl+'</b> chars) — aim for 50–60');
    else if(tl<=60)   score+=setCheck('title','ok','SEO title length good (<b>'+tl+'</b> chars)');
    else              setCheck('title','warn','SEO title long (<b>'+tl+'</b>) — Google truncates near 60');
    // Description
    var dl = d.length;
    if(!d)            setCheck('desc','warn','Meta description empty — using built-in default');
    else if(dl<120)   setCheck('desc','warn','Description short (<b>'+dl+'</b>) — aim for 150–160');
    else if(dl<=160)  score+=setCheck('desc','ok','Description length good (<b>'+dl+'</b> chars)');
    else if(dl<=200)  score+=setCheck('desc','ok','Description fine (<b>'+dl+'</b>) — may clip past ~160');
    else              setCheck('desc','warn','Description long (<b>'+dl+'</b>) — will be truncated');
    // Keywords
    var kn = k ? k.split(',').map(function(x){return x.trim();}).filter(Boolean).length : 0;
    if(kn>=3)         score+=setCheck('keys','ok','<b>'+kn+'</b> keywords set');
    else if(kn>0)     setCheck('keys','warn','Only <b>'+kn+'</b> keyword(s) — add a few more');
    else              setCheck('keys','warn','No keywords — Bing reads these (Google ignores)');
    // Slug
    if(!s)            setCheck('slug','bad','Slug is empty');
    else if(/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(s)) score+=setCheck('slug','ok','Clean slug: <b>/'+escapeHtml(s)+'.php</b>');
    else             setCheck('slug','bad','Slug should be lowercase words with hyphens only');
    // Indexable
    if(active)        score+=setCheck('index','ok','Active — indexable by search engines');
    else              setCheck('index','bad','Inactive — URL 404s, won’t be indexed');

    // Score bar
    var pct = Math.round(score/5*100);
    document.getElementById('seoScoreNum').textContent = score + '/5';
    var fill = document.getElementById('seoScoreFill');
    fill.style.width = pct + '%';
    fill.style.background = score>=4 ? '#16a34a' : (score>=2 ? '#f59e0b' : '#e11d48');
    document.getElementById('seoScoreLabel').textContent =
      score>=5 ? 'Excellent' : score>=4 ? 'Good' : score>=2 ? 'Needs work' : 'Poor';
  }

  function cut(s,n){ s=s||''; return s.length>n ? s.slice(0,n)+'…' : s; }
  function escapeHtml(s){ return (s||'').replace(/[&<>"']/g,function(c){
    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }

  ['input','change','keyup'].forEach(function(ev){
    [elT,elD,elK,elS,elStatus].forEach(function(el){ if(el) el.addEventListener(ev, render); });
  });
  render();
})();
</script>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
