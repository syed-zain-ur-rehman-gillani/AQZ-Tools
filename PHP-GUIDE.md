# ================================================================
#  AQZTOOLS.COM — PHP IMPLEMENTATION GUIDE
#  For: Existing PHP Site on Hostinger (hPanel)
#  Purpose: Apply ALL 36 SEO factors to existing site
#  Use with: VS Code Claude Code / Cursor
# ================================================================

# TABLE OF CONTENTS
#
#  SECTION A → Files to CREATE (new files)
#  SECTION B → Files to EDIT (existing files)
#  SECTION C → Hostinger hPanel Settings (manual)
#  SECTION D → Google/Bing Setup (manual)
#  SECTION E → AdSense Setup (manual)
#  SECTION F → Implementation Order (step by step)

---

## IMPORTANT CONTEXT FOR AI ASSISTANT:

```
TECH_STACK = "PHP (plain/custom)"
HOSTING = "Hostinger hPanel"
DOMAIN = "https://aqztools.com"
SITE_STATUS = "Already built and live"
GOAL = "Add all SEO factors to existing site without breaking anything"
```

This is an EXISTING live site. DO NOT rebuild from scratch.
Instead, ADD SEO layers on top of existing code.
Always create BACKUP before making any changes.

---

## SECTION A: NEW FILES TO CREATE

### A1. Create: /includes/seo-head.php
This file will be included in EVERY page's <head> section.

```php
<?php
/**
 * SEO Head Tags — Include in every page
 * Usage: <?php include 'includes/seo-head.php'; ?>
 * 
 * Required variables (set before including):
 * $seo_title        = "Page Title – 50-60 chars"
 * $seo_description  = "Meta description – 150-160 chars"  
 * $seo_url          = "https://aqztools.com/page-slug/"
 * $seo_image        = "https://aqztools.com/images/og/page-slug.png"
 * $seo_type         = "website" or "article"
 * $seo_keywords     = "keyword1, keyword2" (for Bing)
 * $seo_robots       = "index, follow" (default)
 * $seo_canonical    = $seo_url (default, override if needed)
 * $seo_author       = "AQZTools Team" (default)
 * $seo_date_published = "2026-01-15" (for blog posts)
 * $seo_date_modified  = "2026-05-07" (for blog posts)
 */

// Defaults
if (!isset($seo_robots)) $seo_robots = "index, follow";
if (!isset($seo_canonical)) $seo_canonical = $seo_url;
if (!isset($seo_author)) $seo_author = "AQZTools Team";
if (!isset($seo_type)) $seo_type = "website";
if (!isset($seo_image)) $seo_image = "https://aqztools.com/images/og/default.png";
if (!isset($seo_keywords)) $seo_keywords = "";
?>

<!-- Primary Meta Tags -->
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($seo_title); ?></title>
<meta name="description" content="<?php echo htmlspecialchars($seo_description); ?>">
<meta name="robots" content="<?php echo $seo_robots; ?>">
<meta name="author" content="<?php echo htmlspecialchars($seo_author); ?>">
<link rel="canonical" href="<?php echo $seo_canonical; ?>">
<meta name="theme-color" content="#4F46E5">

<!-- Bing Meta Keywords (Google ignores, Bing reads) -->
<?php if (!empty($seo_keywords)): ?>
<meta name="keywords" content="<?php echo htmlspecialchars($seo_keywords); ?>">
<?php endif; ?>

<!-- Open Graph / Facebook / WhatsApp / LinkedIn -->
<meta property="og:type" content="<?php echo $seo_type; ?>">
<meta property="og:url" content="<?php echo $seo_url; ?>">
<meta property="og:title" content="<?php echo htmlspecialchars($seo_title); ?>">
<meta property="og:description" content="<?php echo htmlspecialchars($seo_description); ?>">
<meta property="og:image" content="<?php echo $seo_image; ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:site_name" content="AQZTools">
<meta property="og:locale" content="en_US">

<!-- Twitter Card -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@aqztools">
<meta name="twitter:url" content="<?php echo $seo_url; ?>">
<meta name="twitter:title" content="<?php echo htmlspecialchars($seo_title); ?>">
<meta name="twitter:description" content="<?php echo htmlspecialchars($seo_description); ?>">
<meta name="twitter:image" content="<?php echo $seo_image; ?>">

<!-- Favicon -->
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">

<!-- Preconnect for Performance -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://pagead2.googlesyndication.com">

<!-- RSS Feed -->
<link rel="alternate" type="application/rss+xml" title="AQZTools Blog" href="https://aqztools.com/blog/feed.xml">
```

---

### A2. Create: /includes/schema-homepage.php
```php
<?php
/**
 * Schema for Homepage — Organization + WebSite + SearchAction
 * Usage: <?php include 'includes/schema-homepage.php'; ?>
 */
?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Organization",
      "@id": "https://aqztools.com/#organization",
      "name": "AQZTools",
      "url": "https://aqztools.com/",
      "logo": {
        "@type": "ImageObject",
        "url": "https://aqztools.com/images/logo.png",
        "width": 512,
        "height": 512
      },
      "description": "Free online tools including Islamic calculators, text generators, and health tools.",
      "sameAs": []
    },
    {
      "@type": "WebSite",
      "@id": "https://aqztools.com/#website",
      "url": "https://aqztools.com/",
      "name": "AQZTools",
      "publisher": {"@id": "https://aqztools.com/#organization"},
      "potentialAction": {
        "@type": "SearchAction",
        "target": "https://aqztools.com/search?q={search_term_string}",
        "query-input": "required name=search_term_string"
      }
    },
    {
      "@type": "BreadcrumbList",
      "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Home", "item": "https://aqztools.com/"}
      ]
    }
  ]
}
</script>
```

---

### A3. Create: /includes/schema-tool.php
```php
<?php
/**
 * Schema for Tool Pages — SoftwareApplication + FAQ + HowTo + Breadcrumb
 * 
 * Required variables:
 * $tool_name, $tool_description, $tool_url
 * $category_name, $category_url
 * $faq_items = [["q" => "Question?", "a" => "Answer"], ...]
 * $how_to_steps = [["name" => "Step 1", "text" => "Do this"], ...]
 */
?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "SoftwareApplication",
      "@id": "<?php echo $tool_url; ?>#software",
      "name": "<?php echo htmlspecialchars($tool_name); ?>",
      "description": "<?php echo htmlspecialchars($tool_description); ?>",
      "url": "<?php echo $tool_url; ?>",
      "applicationCategory": "UtilitiesApplication",
      "operatingSystem": "All",
      "offers": {
        "@type": "Offer",
        "price": "0",
        "priceCurrency": "USD"
      }
    },
    <?php if (!empty($faq_items)): ?>
    {
      "@type": "FAQPage",
      "mainEntity": [
        <?php foreach ($faq_items as $i => $faq): ?>
        {
          "@type": "Question",
          "name": "<?php echo htmlspecialchars($faq['q']); ?>",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "<?php echo htmlspecialchars($faq['a']); ?>"
          }
        }<?php echo ($i < count($faq_items) - 1) ? ',' : ''; ?>
        <?php endforeach; ?>
      ]
    },
    <?php endif; ?>
    <?php if (!empty($how_to_steps)): ?>
    {
      "@type": "HowTo",
      "name": "How to use <?php echo htmlspecialchars($tool_name); ?>",
      "step": [
        <?php foreach ($how_to_steps as $i => $step): ?>
        {
          "@type": "HowToStep",
          "position": <?php echo $i + 1; ?>,
          "name": "<?php echo htmlspecialchars($step['name']); ?>",
          "text": "<?php echo htmlspecialchars($step['text']); ?>"
        }<?php echo ($i < count($how_to_steps) - 1) ? ',' : ''; ?>
        <?php endforeach; ?>
      ]
    },
    <?php endif; ?>
    {
      "@type": "BreadcrumbList",
      "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Home", "item": "https://aqztools.com/"},
        {"@type": "ListItem", "position": 2, "name": "<?php echo htmlspecialchars($category_name); ?>", "item": "<?php echo $category_url; ?>"},
        {"@type": "ListItem", "position": 3, "name": "<?php echo htmlspecialchars($tool_name); ?>", "item": "<?php echo $tool_url; ?>"}
      ]
    }
  ]
}
</script>
```

---

### A4. Create: /includes/schema-blog.php
```php
<?php
/**
 * Schema for Blog Posts — Article + Person + Breadcrumb
 * 
 * Required variables:
 * $post_title, $post_description, $post_url
 * $post_image, $post_date_published, $post_date_modified
 * $post_author = "AQZTools Team"
 * $post_word_count = 1500
 */
if (!isset($post_author)) $post_author = "AQZTools Team";
?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Article",
      "@id": "<?php echo $post_url; ?>#article",
      "headline": "<?php echo htmlspecialchars($post_title); ?>",
      "description": "<?php echo htmlspecialchars($post_description); ?>",
      "url": "<?php echo $post_url; ?>",
      "datePublished": "<?php echo $post_date_published; ?>T08:00:00+05:00",
      "dateModified": "<?php echo $post_date_modified; ?>T08:00:00+05:00",
      "wordCount": <?php echo $post_word_count; ?>,
      "author": {
        "@type": "Person",
        "name": "<?php echo htmlspecialchars($post_author); ?>",
        "url": "https://aqztools.com/about/"
      },
      "publisher": {"@id": "https://aqztools.com/#organization"},
      "image": {
        "@type": "ImageObject",
        "url": "<?php echo $post_image; ?>",
        "width": 1200,
        "height": 630
      },
      "mainEntityOfPage": {
        "@type": "WebPage",
        "@id": "<?php echo $post_url; ?>"
      }
    },
    {
      "@type": "BreadcrumbList",
      "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Home", "item": "https://aqztools.com/"},
        {"@type": "ListItem", "position": 2, "name": "Blog", "item": "https://aqztools.com/blog/"},
        {"@type": "ListItem", "position": 3, "name": "<?php echo htmlspecialchars($post_title); ?>", "item": "<?php echo $post_url; ?>"}
      ]
    }
  ]
}
</script>
```

---

### A5. Create: /includes/schema-category.php
```php
<?php
/**
 * Schema for Category Pages — CollectionPage + ItemList + Breadcrumb
 * 
 * Required variables:
 * $cat_name, $cat_description, $cat_url
 * $cat_tools = [["name" => "Tool Name", "url" => "full url"], ...]
 */
?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "CollectionPage",
      "@id": "<?php echo $cat_url; ?>#webpage",
      "url": "<?php echo $cat_url; ?>",
      "name": "<?php echo htmlspecialchars($cat_name); ?>",
      "description": "<?php echo htmlspecialchars($cat_description); ?>",
      "isPartOf": {"@id": "https://aqztools.com/#website"}
    },
    {
      "@type": "ItemList",
      "name": "<?php echo htmlspecialchars($cat_name); ?>",
      "itemListElement": [
        <?php foreach ($cat_tools as $i => $tool): ?>
        {
          "@type": "ListItem",
          "position": <?php echo $i + 1; ?>,
          "name": "<?php echo htmlspecialchars($tool['name']); ?>",
          "url": "<?php echo $tool['url']; ?>"
        }<?php echo ($i < count($cat_tools) - 1) ? ',' : ''; ?>
        <?php endforeach; ?>
      ]
    },
    {
      "@type": "BreadcrumbList",
      "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Home", "item": "https://aqztools.com/"},
        {"@type": "ListItem", "position": 2, "name": "<?php echo htmlspecialchars($cat_name); ?>", "item": "<?php echo $cat_url; ?>"}
      ]
    }
  ]
}
</script>
```

---

### A6. Create: /includes/adsense.php
```php
<?php
/**
 * AdSense Ad Unit — SEO-Safe Implementation
 * Usage: <?php include 'includes/adsense.php'; ?>
 * 
 * Place ONLY at these positions:
 * - After paragraph 2 in blog posts
 * - After "How to Use" section in tool pages
 * - After FAQ section in tool pages
 * - NEVER above the fold
 * - NEVER inside tool interface
 */
?>
<!-- AdSense Ad — CLS-Safe Container -->
<div class="ad-container" style="min-height:250px; width:100%; overflow:hidden; margin:20px 0; text-align:center;">
  <ins class="adsbygoogle"
    style="display:block"
    data-ad-client="ca-pub-XXXXXXXXXXXXXXXX"
    data-ad-slot="XXXXXXXXXX"
    data-ad-format="auto"
    data-full-width-responsive="true">
  </ins>
  <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
</div>
```

---

### A7. Create: /includes/breadcrumb.php
```php
<?php
/**
 * Breadcrumb Navigation — Visual + Accessible
 * 
 * Required variable:
 * $breadcrumbs = [
 *   ["name" => "Home", "url" => "/"],
 *   ["name" => "Islamic Tools", "url" => "/islamic-tools/"],
 *   ["name" => "Zakat Calculator", "url" => ""]  // empty url = current page
 * ];
 */
?>
<nav aria-label="Breadcrumb" class="breadcrumb-nav">
  <ol class="breadcrumb" style="list-style:none; display:flex; gap:8px; padding:0; font-size:14px;">
    <?php foreach ($breadcrumbs as $i => $crumb): ?>
      <li>
        <?php if (!empty($crumb['url']) && $i < count($breadcrumbs) - 1): ?>
          <a href="<?php echo $crumb['url']; ?>"><?php echo htmlspecialchars($crumb['name']); ?></a>
          <span aria-hidden="true"> › </span>
        <?php else: ?>
          <span aria-current="page"><?php echo htmlspecialchars($crumb['name']); ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
</nav>
```

---

### A8. Create: /includes/cookie-consent.php
```php
<?php
/**
 * Cookie Consent Banner — Required for AdSense + GDPR
 * Include before </body> on every page
 */
?>
<div id="cookie-consent" style="position:fixed; bottom:0; left:0; right:0; background:#1a1a2e; color:#fff; padding:16px 24px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; z-index:9999; font-size:14px;">
  <p style="margin:0; flex:1;">
    We use cookies to improve your experience and show relevant ads.
    <a href="/privacy-policy/" style="color:#818cf8; text-decoration:underline;">Privacy Policy</a>
  </p>
  <div style="display:flex; gap:8px;">
    <button onclick="acceptCookies()" style="background:#4F46E5; color:#fff; border:none; padding:8px 20px; border-radius:6px; cursor:pointer; font-size:14px;">Accept</button>
    <button onclick="rejectCookies()" style="background:transparent; color:#fff; border:1px solid #fff; padding:8px 20px; border-radius:6px; cursor:pointer; font-size:14px;">Reject</button>
  </div>
</div>
<script>
if (localStorage.getItem('cookie_consent')) {
  document.getElementById('cookie-consent').style.display = 'none';
}
function acceptCookies() {
  localStorage.setItem('cookie_consent', 'accepted');
  document.getElementById('cookie-consent').style.display = 'none';
}
function rejectCookies() {
  localStorage.setItem('cookie_consent', 'rejected');
  document.getElementById('cookie-consent').style.display = 'none';
}
</script>
```

---

### A9. Create: /includes/related-tools.php
```php
<?php
/**
 * Related Tools Section — Internal Linking
 * 
 * Required variable:
 * $related_tools = [
 *   ["name" => "Fitrana Calculator", "url" => "/islamic-tools/fitrana-calculator/", "desc" => "Calculate Zakat ul Fitr"],
 *   ["name" => "Qurbani Calculator", "url" => "/islamic-tools/qurbani-calculator/", "desc" => "Calculate Qurbani shares"],
 * ];
 */
?>
<section class="related-tools" style="margin-top:40px; padding-top:30px; border-top:1px solid #e5e7eb;">
  <h2>Related Tools</h2>
  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(250px, 1fr)); gap:16px;">
    <?php foreach ($related_tools as $tool): ?>
    <a href="<?php echo $tool['url']; ?>" style="display:block; padding:16px; border:1px solid #e5e7eb; border-radius:8px; text-decoration:none; color:inherit;">
      <strong><?php echo htmlspecialchars($tool['name']); ?></strong>
      <p style="margin:8px 0 0; font-size:14px; color:#6b7280;"><?php echo htmlspecialchars($tool['desc']); ?></p>
    </a>
    <?php endforeach; ?>
  </div>
</section>
```

---

### A10. Create: /includes/last-updated.php
```php
<?php
/**
 * Last Updated Badge — Freshness Signal
 * Required variable: $last_updated = "May 7, 2026"
 */
?>
<div style="font-size:13px; color:#6b7280; margin-bottom:16px;">
  <time datetime="<?php echo date('Y-m-d', strtotime($last_updated)); ?>">
    Last Updated: <?php echo htmlspecialchars($last_updated); ?>
  </time>
</div>
```

---

### A11. Create: /.htaccess (Root — Hostinger Apache)
```apache
# ================================================
# AQZTOOLS.COM — SEO .htaccess for Hostinger
# ================================================

# Force HTTPS
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Force non-www (pick ONE: www or non-www)
RewriteCond %{HTTP_HOST} ^www\.(.*)$ [NC]
RewriteRule ^(.*)$ https://%1/$1 [R=301,L]

# Force trailing slash on directories
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_URI} !(.*)/$
RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1/ [L,R=301]

# Remove .php extension (clean URLs)
RewriteCond %{REQUEST_FILENAME} !-d
RewriteCond %{REQUEST_FILENAME}.php -f
RewriteRule ^(.*)/?$ $1.php [L]

# Custom 404
ErrorDocument 404 /404.php

# Security Headers
<IfModule mod_headers.c>
  Header set X-Content-Type-Options "nosniff"
  Header set X-Frame-Options "DENY"
  Header set X-XSS-Protection "1; mode=block"
  Header set Referrer-Policy "strict-origin-when-cross-origin"
  Header set Permissions-Policy "camera=(), microphone=(), geolocation=()"
  Header set Strict-Transport-Security "max-age=31536000; includeSubDomains"
</IfModule>

# GZIP Compression
<IfModule mod_deflate.c>
  AddOutputFilterByType DEFLATE text/html text/plain text/css
  AddOutputFilterByType DEFLATE text/javascript application/javascript
  AddOutputFilterByType DEFLATE application/json application/ld+json
  AddOutputFilterByType DEFLATE image/svg+xml application/xml
</IfModule>

# Browser Caching
<IfModule mod_expires.c>
  ExpiresActive On
  ExpiresByType image/webp "access plus 1 year"
  ExpiresByType image/avif "access plus 1 year"
  ExpiresByType image/jpeg "access plus 1 year"
  ExpiresByType image/png "access plus 1 year"
  ExpiresByType image/svg+xml "access plus 1 year"
  ExpiresByType text/css "access plus 1 month"
  ExpiresByType application/javascript "access plus 1 month"
  ExpiresByType application/json "access plus 1 month"
  ExpiresByType text/html "access plus 1 hour"
</IfModule>
```

---

### A12. Create: /robots.txt
```
User-agent: *
Allow: /
Disallow: /includes/
Disallow: /api/
Disallow: /admin/
Disallow: /search?
Disallow: /private/

# AI Search Crawlers
User-agent: GPTBot
Allow: /

User-agent: ChatGPT-User
Allow: /

User-agent: ClaudeBot
Allow: /

User-agent: PerplexityBot
Allow: /

User-agent: Google-Extended
Allow: /

User-agent: Applebot-Extended
Allow: /

Sitemap: https://aqztools.com/sitemap.xml
```

---

### A13. Create: /ads.txt
```
google.com, pub-XXXXXXXXXXXXXXXX, DIRECT, f08c47fec0942fa0
```
(Replace pub-XXXX with your actual AdSense publisher ID)

---

### A14. Create: /sitemap.xml
```xml
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc>https://aqztools.com/</loc><changefreq>weekly</changefreq><priority>1.0</priority></url>

  <!-- Categories -->
  <url><loc>https://aqztools.com/islamic-tools/</loc><changefreq>weekly</changefreq><priority>0.9</priority></url>
  <url><loc>https://aqztools.com/generator-tools/</loc><changefreq>weekly</changefreq><priority>0.9</priority></url>
  <url><loc>https://aqztools.com/health-tools/</loc><changefreq>weekly</changefreq><priority>0.9</priority></url>

  <!-- Islamic Tools -->
  <url><loc>https://aqztools.com/islamic-tools/zakat-calculator/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
  <url><loc>https://aqztools.com/islamic-tools/ramadan-calendar/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
  <url><loc>https://aqztools.com/islamic-tools/fasting-calculator/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
  <url><loc>https://aqztools.com/islamic-tools/ramadan-countdown/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
  <url><loc>https://aqztools.com/islamic-tools/fitrana-calculator/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
  <url><loc>https://aqztools.com/islamic-tools/qurbani-calculator/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>

  <!-- Generator Tools -->
  <url><loc>https://aqztools.com/generator-tools/gamertag-generator/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
  <url><loc>https://aqztools.com/generator-tools/weird-text-generator/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
  <url><loc>https://aqztools.com/generator-tools/random-emoji-generator/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
  <url><loc>https://aqztools.com/islamic-tools/tiktok-username-generator/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
  <url><loc>https://aqztools.com/generator-tools/instagram-bio-generator/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
  <url><loc>https://aqztools.com/generator-tools/old-english-text-generator/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>

  <!-- Health Tools -->
  <url><loc>https://aqztools.com/health-tools/water-fasting-calculator/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
  <url><loc>https://aqztools.com/health-tools/bmi-calculator/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
  <url><loc>https://aqztools.com/health-tools/calorie-calculator/</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>

  <!-- Static Pages -->
  <url><loc>https://aqztools.com/about/</loc><changefreq>yearly</changefreq><priority>0.5</priority></url>
  <url><loc>https://aqztools.com/contact/</loc><changefreq>yearly</changefreq><priority>0.5</priority></url>
  <url><loc>https://aqztools.com/privacy-policy/</loc><changefreq>yearly</changefreq><priority>0.3</priority></url>
  <url><loc>https://aqztools.com/terms/</loc><changefreq>yearly</changefreq><priority>0.3</priority></url>

  <!-- Blog Posts (add as you create them) -->
</urlset>
```

---

## SECTION B: HOW TO EDIT EXISTING PAGES

### B1. EVERY Tool Page — Add to <head>:
```php
<?php
// Set these variables BEFORE the <head> tag
$seo_title = "Zakat Calculator – Calculate Zakat on Gold, Silver & Cash";
$seo_description = "Calculate your annual Zakat on gold, silver, cash and savings. Free, accurate Zakat calculator based on current Nisab values.";
$seo_url = "https://aqztools.com/islamic-tools/zakat-calculator/";
$seo_image = "https://aqztools.com/images/og/zakat-calculator.png";
$seo_keywords = "zakat calculator, zakat on gold, zakat on silver, nisab";
?>
<head>
  <?php include 'includes/seo-head.php'; ?>
  <!-- AdSense Script (async — once per page) -->
  <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-XXXXXXXX" crossorigin="anonymous"></script>
</head>
```

### B2. EVERY Tool Page — Add to <body>:
```php
<body>
  <!-- Breadcrumb (top of page, after header) -->
  <?php
  $breadcrumbs = [
    ["name" => "Home", "url" => "/"],
    ["name" => "Islamic Tools", "url" => "/islamic-tools/"],
    ["name" => "Zakat Calculator", "url" => ""]
  ];
  include 'includes/breadcrumb.php';
  ?>

  <!-- Last Updated -->
  <?php $last_updated = "May 7, 2026"; include 'includes/last-updated.php'; ?>

  <!-- H1 (only ONE per page) -->
  <h1>Zakat Calculator – Calculate Zakat on Gold, Silver & Cash</h1>

  <!-- Tool content here... -->

  <!-- How to Use section -->
  <h2>How to Use Zakat Calculator</h2>
  <!-- steps... -->

  <!-- AD PLACEMENT 1 (after How to Use) -->
  <?php include 'includes/adsense.php'; ?>

  <!-- FAQ Section -->
  <h2 id="faq">Frequently Asked Questions</h2>
  <!-- FAQ content... -->

  <!-- AD PLACEMENT 2 (after FAQ) -->
  <?php include 'includes/adsense.php'; ?>

  <!-- Related Tools -->
  <?php
  $related_tools = [
    ["name" => "Fitrana Calculator", "url" => "/islamic-tools/fitrana-calculator/", "desc" => "Calculate Zakat ul Fitr for your family"],
    ["name" => "Qurbani Calculator", "url" => "/islamic-tools/qurbani-calculator/", "desc" => "Calculate Qurbani shares and cost"],
  ];
  include 'includes/related-tools.php';
  ?>

  <!-- Schema (before </body>) -->
  <?php
  $tool_name = "Zakat Calculator";
  $tool_description = "Calculate your annual Zakat on gold, silver, cash and savings.";
  $tool_url = "https://aqztools.com/islamic-tools/zakat-calculator/";
  $category_name = "Islamic Tools";
  $category_url = "https://aqztools.com/islamic-tools/";
  $faq_items = [
    ["q" => "How to calculate Zakat?", "a" => "Zakat is 2.5% of total savings exceeding Nisab threshold, held for one lunar year."],
    ["q" => "What is Nisab for Zakat?", "a" => "Nisab equals 87.48 grams of gold or 612.36 grams of silver."],
    ["q" => "Is Zakat on gold mandatory?", "a" => "Yes, Zakat is mandatory on gold exceeding Nisab that you have owned for one full year."]
  ];
  $how_to_steps = [
    ["name" => "Enter your assets", "text" => "Enter gold, silver, cash and savings amounts."],
    ["name" => "Check Nisab", "text" => "Calculator checks if your wealth exceeds the Nisab threshold."],
    ["name" => "Get your Zakat", "text" => "See your exact Zakat amount calculated at 2.5%."]
  ];
  include 'includes/schema-tool.php';
  ?>

  <!-- Cookie Consent -->
  <?php include 'includes/cookie-consent.php'; ?>
</body>
```

---

## SECTION C: HOSTINGER hPANEL MANUAL SETTINGS

```
DO THESE IN HOSTINGER hPANEL:

1. SSL Certificate:
   → hPanel → Security → SSL → Enable (Free Let's Encrypt)
   → Force HTTPS redirect: ON

2. PHP Version:
   → hPanel → Advanced → PHP Configuration → PHP 8.1+

3. File Manager:
   → Upload robots.txt to root (/)
   → Upload ads.txt to root (/)
   → Upload sitemap.xml to root (/)
   → Upload .htaccess to root (/)

4. Caching:
   → hPanel → Advanced → Cache Manager → Enable

5. CDN (Optional):
   → hPanel → Performance → Cloudflare → Enable

6. Backups:
   → hPanel → Files → Backups → Create backup BEFORE changes
```

---

## SECTION D: GOOGLE + BING SETUP (Manual)

```
1. Google Search Console:
   → https://search.google.com/search-console
   → Add property: https://aqztools.com
   → Verify via DNS or HTML file
   → Submit sitemap: https://aqztools.com/sitemap.xml

2. Google Analytics 4:
   → https://analytics.google.com
   → Create property for aqztools.com
   → Get tracking ID (G-XXXXXXXXXX)
   → Add to seo-head.php before </head>

3. Bing Webmaster Tools:
   → https://www.bing.com/webmasters
   → Add site: https://aqztools.com
   → Verify ownership
   → Submit sitemap: https://aqztools.com/sitemap.xml

4. Google Rich Results Test:
   → https://search.google.com/test/rich-results
   → Test each page after adding schema
```

---

## SECTION E: ADSENSE SETUP (Manual)

```
1. Apply for AdSense:
   → https://www.google.com/adsense
   → Add site: aqztools.com
   → Requirement: 15-20 pages with quality content
   → Requirement: Privacy Policy + About + Contact pages
   → Wait 2-14 days for review

2. After Approval:
   → Get publisher ID (ca-pub-XXXXXXXX)
   → Update /includes/adsense.php with your ad slot IDs
   → Update /ads.txt with your publisher ID
   → Update AdSense script in seo-head.php

3. Ad Placement Rules:
   → Max 2 ads on tool pages
   → Max 3 ads on blog posts
   → 0 ads on About, Contact, Privacy, Terms pages
   → NEVER above the fold
   → NEVER inside tool interface
```

---

## SECTION F: IMPLEMENTATION ORDER (Step by Step)

```
STEP 1: BACKUP
→ Hostinger hPanel → Backups → Create full backup
→ Download backup to your computer

STEP 2: CREATE INCLUDES FOLDER
→ Create /includes/ folder
→ Upload all include files (seo-head.php, schema files, etc.)

STEP 3: CREATE ROOT FILES
→ Upload .htaccess (CAREFUL — test after upload)
→ Upload robots.txt
→ Upload sitemap.xml
→ Upload ads.txt

STEP 4: EDIT HOMEPAGE
→ Add seo-head.php include
→ Add schema-homepage.php include
→ Add cookie-consent.php include
→ Test: does page still work?

STEP 5: EDIT ONE TOOL PAGE (test first)
→ Pick Zakat Calculator as test
→ Add all SEO includes (head, breadcrumb, schema, etc.)
→ Test in browser
→ Validate schema at Google Rich Results Test
→ If all good → proceed to all other pages

STEP 6: EDIT ALL TOOL PAGES
→ Apply same pattern to ALL 15 tool pages
→ Each page gets unique: title, description, schema, breadcrumbs

STEP 7: EDIT CATEGORY PAGES
→ Apply schema-category.php to each category
→ Add SEO head to each

STEP 8: EDIT STATIC PAGES
→ About, Contact, Privacy, Terms
→ Add SEO head (no ads on these pages)

STEP 9: SSL + HOSTINGER SETTINGS
→ Enable SSL, caching, PHP 8.1+

STEP 10: SUBMIT TO SEARCH ENGINES
→ Google Search Console → submit sitemap
→ Bing Webmaster Tools → submit sitemap
→ Request indexing for homepage + category pages

STEP 11: APPLY FOR ADSENSE
→ Only after steps 1-10 are complete
→ Need 15+ pages with content

STEP 12: MONITOR
→ Check Search Console weekly
→ Fix any errors
→ Track rankings monthly
```

---

## PROMPT FOR CLAUDE CODE (Copy-paste this when editing each page):

```
I have an existing PHP tool page for [TOOL NAME]. 
The file is at [FILE PATH].

Please edit this file to add:
1. SEO head include with correct meta title/description
2. Breadcrumb navigation after header
3. Last Updated badge
4. Unique H1 tag
5. FAQ section with 3 questions (with IDs for TOC)
6. AdSense placement after "How to Use" and after FAQ
7. Related tools section with 2-3 links
8. Schema include (SoftwareApplication + FAQ + HowTo + Breadcrumb)
9. Cookie consent include before </body>
10. 2 outbound links to authoritative sources

Follow the SEO guide in CLAUDE.md for all rules.
Do NOT break any existing functionality.
```