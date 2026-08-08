# ================================================================
#  COMPLETE SEO IMPLEMENTATION GUIDE — GENERIC & FUTURE-PROOF
#  For VS Code Claude / Cursor / Cline / Any AI Coding Assistant
#  Based on: Google Search Central + March 2026 Core Update
#  + E-E-A-T Guidelines + Core Web Vitals + Schema.org 2026
# ================================================================

# TABLE OF CONTENTS
#
#  PART 1  → PROJECT CONTEXT (Edit this section for your site)
#  PART 2  → URL STRUCTURE RULES
#  PART 3  → URL PATTERN TEMPLATES
#  PART 4  → META TAGS (Title + Description + All Head Tags)
#  PART 5  → OPEN GRAPH + TWITTER CARDS + SOCIAL META
#  PART 6  → SCHEMA MARKUP (JSON-LD) — All Page Types
#  PART 7  → HTML SEMANTIC STRUCTURE (H1, H2, Alt Tags, etc.)
#  PART 8  → E-E-A-T IMPLEMENTATION (Google March 2026 Update)
#  PART 9  → CORE WEB VITALS + PERFORMANCE
#  PART 10 → INTERNAL LINKING STRATEGY
#  PART 11 → BREADCRUMB NAVIGATION
#  PART 12 → SITEMAP + ROBOTS.TXT
#  PART 13 → MOBILE-FIRST + ACCESSIBILITY
#  PART 14 → AI SEARCH OPTIMIZATION (SGE / AI Overviews)
#  PART 15 → CONTENT QUALITY RULES
#  PART 16 → SECURITY + TRUST SIGNALS
#  PART 17 → TABLE OF CONTENTS COMPONENT
#  PART 18 → REDIRECT RULES
#  PART 19 → ANALYTICS + TRACKING
#  PART 20 → PRE-PUBLISH CHECKLIST

---

## PART 1: PROJECT CONTEXT
## ★ EDIT THIS SECTION FOR YOUR SPECIFIC SITE ★

```
SITE_NAME = "AQZTools"
DOMAIN = "https://aqztools.com"
SITE_TYPE = "tools"  # options: tools, blog, ecommerce, saas, agency, portfolio
LANGUAGE = "en"
LOCALE = "en_US"
THEME_COLOR = "#4F46E5"
DEFAULT_OG_IMAGE = "/images/og/default.png"
AUTHOR_NAME = "AQZTools Team"
AUTHOR_URL = "/about/"
TWITTER_HANDLE = "@aqztools"

# Define your categories here. Add/remove as needed.
CATEGORIES = [
  { slug: "islamic-tools", name: "Islamic Tools", description: "Zakat, Ramadan & Qurbani Calculators" },
  { slug: "generator-tools", name: "Generator Tools", description: "Gamertag, Text & Username Generators" },
  { slug: "health-tools", name: "Health Tools", description: "BMI, Calorie & Fasting Calculators" },
  # Add more categories:
  # { slug: "seo-tools", name: "SEO Tools", description: "Keyword & Site Analysis Tools" },
  # { slug: "text-tools", name: "Text Tools", description: "Word Counter & Text Converters" },
  # { slug: "developer-tools", name: "Developer Tools", description: "JSON, CSS & Code Formatters" },
]

# Define your tools here. Add/remove as needed.
TOOLS = [
  { slug: "zakat-calculator", category: "islamic-tools", name: "Zakat Calculator" },
  { slug: "ramadan-calendar", category: "islamic-tools", name: "Ramadan Calendar" },
  { slug: "fasting-calculator", category: "islamic-tools", name: "Fasting Calculator" },
  { slug: "ramadan-countdown", category: "islamic-tools", name: "Ramadan Countdown" },
  { slug: "fitrana-calculator", category: "islamic-tools", name: "Fitrana Calculator" },
  { slug: "qurbani-calculator", category: "islamic-tools", name: "Qurbani Calculator" },
  { slug: "gamertag-generator", category: "generator-tools", name: "Gamertag Generator" },
  { slug: "weird-text-generator", category: "generator-tools", name: "Weird Text Generator" },
  { slug: "random-emoji-generator", category: "generator-tools", name: "Random Emoji Generator" },
  { slug: "tiktok-username-generator", category: "generator-tools", name: "TikTok Username Generator" },
  { slug: "instagram-bio-generator", category: "generator-tools", name: "Instagram Bio Generator" },
  { slug: "old-english-text-generator", category: "generator-tools", name: "Old English Text Generator" },
  { slug: "water-fasting-calculator", category: "health-tools", name: "Water Fasting Calculator" },
  { slug: "bmi-calculator", category: "health-tools", name: "BMI Calculator" },
  { slug: "calorie-calculator", category: "health-tools", name: "Calorie Calculator" },
  # Add more tools as you build them
]
```

---

## PART 2: URL STRUCTURE RULES

FOLLOW THESE 15 RULES FOR EVERY URL. NEVER BREAK ANY OF THEM.

1. All URLs must be lowercase only
2. Use hyphens (-) between words — NEVER underscores (_)
3. Maximum 2 folder levels deep → /category/page/
4. Slug must be 3-5 words maximum
5. Total URL path must be under 60 characters
6. No dates in URLs (no /2026/, no /05/, no /may/)
7. No numbers unless they are part of the tool name
8. No file extensions (.html, .php, .aspx)
9. No stop words (the, a, an, and, of, for, in, on, to, with, is)
10. Always use trailing slash consistently → /page-name/
11. No keyword stuffing or keyword repetition
12. HTTPS required on all pages
13. No URL parameters for content pages (?id=123 is BAD)
14. No uppercase letters anywhere in the URL
15. Every URL must be unique — no two pages share the same URL

---

## PART 3: URL PATTERN TEMPLATES

### Use these patterns for EVERY page type:

```
# Homepage
{DOMAIN}/

# Category page
{DOMAIN}/{category-slug}/
Example: https://aqztools.com/islamic-tools/

# Tool/Product page (under category)
{DOMAIN}/{category-slug}/{tool-slug}/
Example: https://aqztools.com/islamic-tools/zakat-calculator/

# Blog landing page
{DOMAIN}/blog/

# Blog post (FLAT under /blog/ — no category subfolder)
{DOMAIN}/blog/{post-slug}/
Example: https://aqztools.com/blog/how-to-calculate-zakat/
NOTE: NEVER use /blog/category/post-slug/ — always flat

# Static pages
{DOMAIN}/about/
{DOMAIN}/contact/
{DOMAIN}/privacy-policy/
{DOMAIN}/terms/
{DOMAIN}/sitemap/

# Author page (for E-E-A-T)
{DOMAIN}/author/{author-slug}/
Example: https://aqztools.com/author/aqztools-team/

# Search results page (noindex)
{DOMAIN}/search?q={query}

# 404 page
{DOMAIN}/404/
```

### When adding NEW categories or tools in the future:
1. Create the category page first: /{new-category-slug}/
2. Create tool pages under it: /{new-category-slug}/{tool-slug}/
3. Add to sitemap.xml
4. Add internal links from homepage and related pages
5. NEVER exceed 2 folder levels

---

## PART 4: META TAGS

### Rules for Meta Title:
- Length: 50-60 characters (under 600px width)
- Primary keyword at the BEGINNING
- Use dash (–) as separator, NOT pipe (|)
- Each page MUST have a UNIQUE title
- Brand name only on homepage
- Use action words: Calculate, Generate, Create, Find, Check, Track
- No keyword stuffing

### Rules for Meta Description:
- Length: 150-160 characters (120 chars visible on mobile)
- Include primary keyword naturally
- Include a Call-to-Action (CTA): "Free", "No signup", "Instant", "Try now"
- Each page MUST have a UNIQUE description
- Write like ad copy — make people WANT to click
- Front-load important info in first 120 characters (mobile safe)

### Meta Title & Description Formulas:

```
# Homepage
Title: {SITE_NAME} – Free Online {SITE_TYPE} for Everyone
Desc: Free online {SITE_TYPE} including {category1}, {category2}, {category3} and more. Fast, accurate, and easy to use. No signup required.

# Category Page
Title: {Category Name} – {Tool1}, {Tool2} & {Tool3}
Desc: Free {category name} including {tool1}, {tool2}, {tool3}. Accurate and easy to use online.

# Tool/Product Page
Title: {Tool Name} – {Primary Benefit or Feature}
Desc: {What the tool does} + {Key feature} + {CTA: Free/No signup/Instant}

# Blog Post
Title: {Primary Keyword} – {Modifier: Guide/Tips/Ideas/Explained}
Desc: {What reader will learn} + {Unique angle} + {CTA}

# Static Pages
Title: {Page Purpose} – {SITE_NAME}
Desc: {What the page is about in one compelling sentence}
```

---

## PART 5: OPEN GRAPH + TWITTER + SOCIAL META

### Every page MUST include these in <head>:

```html
<head>
  <!-- ===== PRIMARY META ===== -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{UNIQUE_TITLE}</title>
  <meta name="description" content="{UNIQUE_DESCRIPTION}">
  <meta name="robots" content="index, follow">
  <link rel="canonical" href="{EXACT_FULL_URL_WITH_TRAILING_SLASH}">
  <meta name="author" content="{AUTHOR_NAME}">
  <meta name="theme-color" content="{THEME_COLOR}">

  <!-- ===== OPEN GRAPH (Facebook, LinkedIn, WhatsApp) ===== -->
  <meta property="og:type" content="website"> <!-- Use "article" for blog posts -->
  <meta property="og:url" content="{EXACT_FULL_URL}">
  <meta property="og:title" content="{SAME_AS_META_TITLE}">
  <meta property="og:description" content="{SAME_AS_META_DESCRIPTION}">
  <meta property="og:image" content="{DOMAIN}/images/og/{page-slug}.png">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:site_name" content="{SITE_NAME}">
  <meta property="og:locale" content="{LOCALE}">

  <!-- ===== TWITTER CARD ===== -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:site" content="{TWITTER_HANDLE}">
  <meta name="twitter:url" content="{EXACT_FULL_URL}">
  <meta name="twitter:title" content="{SAME_AS_META_TITLE}">
  <meta name="twitter:description" content="{SAME_AS_META_DESCRIPTION}">
  <meta name="twitter:image" content="{DOMAIN}/images/og/{page-slug}.png">

  <!-- ===== FAVICON ===== -->
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
  <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
  <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
  <link rel="manifest" href="/site.webmanifest">

  <!-- ===== PRECONNECT (Performance) ===== -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <!-- ===== LANGUAGE ===== -->
  <html lang="{LANGUAGE}">

  <!-- ===== JSON-LD SCHEMA (See Part 6) ===== -->
</head>
```

### OG Image Requirements:
- Size: 1200 x 630px (Facebook/LinkedIn/WhatsApp)
- Format: PNG or JPG
- Max file size: 300KB
- Each page MUST have a unique OG image
- Store at: /images/og/{page-slug}.png
- Google Rich Results minimum: 1200 x 675px

---

## PART 6: SCHEMA MARKUP (JSON-LD)

### RULES:
- Use JSON-LD format ONLY (Google recommended)
- Place inside <head> OR before </body>
- Use @graph to combine multiple schemas on one page
- Validate at: https://search.google.com/test/rich-results
- Every page MUST have BreadcrumbList schema
- aggregateRating ONLY if you have REAL ratings — never fake

### 6A. HOMEPAGE → Organization + WebSite + SearchAction
```json
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Organization",
      "@id": "{DOMAIN}/#organization",
      "name": "{SITE_NAME}",
      "url": "{DOMAIN}/",
      "logo": {
        "@type": "ImageObject",
        "url": "{DOMAIN}/images/logo.png",
        "width": 512,
        "height": 512
      },
      "description": "{SITE_DESCRIPTION}",
      "sameAs": [
        "https://twitter.com/{handle}",
        "https://facebook.com/{handle}",
        "https://youtube.com/@{handle}"
      ],
      "contactPoint": {
        "@type": "ContactPoint",
        "contactType": "customer support",
        "url": "{DOMAIN}/contact/"
      }
    },
    {
      "@type": "WebSite",
      "@id": "{DOMAIN}/#website",
      "url": "{DOMAIN}/",
      "name": "{SITE_NAME}",
      "publisher": { "@id": "{DOMAIN}/#organization" },
      "potentialAction": {
        "@type": "SearchAction",
        "target": "{DOMAIN}/search?q={search_term_string}",
        "query-input": "required name=search_term_string"
      }
    },
    {
      "@type": "BreadcrumbList",
      "itemListElement": [
        {
          "@type": "ListItem",
          "position": 1,
          "name": "Home",
          "item": "{DOMAIN}/"
        }
      ]
    }
  ]
}
</script>
```

### 6B. CATEGORY PAGE → CollectionPage + BreadcrumbList + ItemList
```json
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "CollectionPage",
      "@id": "{DOMAIN}/{category-slug}/#webpage",
      "url": "{DOMAIN}/{category-slug}/",
      "name": "{Category Title}",
      "description": "{Category Description}",
      "isPartOf": { "@id": "{DOMAIN}/#website" },
      "about": { "@type": "Thing", "name": "{Category Name}" }
    },
    {
      "@type": "ItemList",
      "name": "{Category Name}",
      "itemListElement": [
        {
          "@type": "ListItem",
          "position": 1,
          "name": "{Tool 1 Name}",
          "url": "{DOMAIN}/{category-slug}/{tool-1-slug}/"
        },
        {
          "@type": "ListItem",
          "position": 2,
          "name": "{Tool 2 Name}",
          "url": "{DOMAIN}/{category-slug}/{tool-2-slug}/"
        }
      ]
    },
    {
      "@type": "BreadcrumbList",
      "itemListElement": [
        { "@type": "ListItem", "position": 1, "name": "Home", "item": "{DOMAIN}/" },
        { "@type": "ListItem", "position": 2, "name": "{Category Name}", "item": "{DOMAIN}/{category-slug}/" }
      ]
    }
  ]
}
</script>
```

### 6C. TOOL/PRODUCT PAGE → SoftwareApplication + FAQPage + BreadcrumbList + HowTo
```json
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "SoftwareApplication",
      "@id": "{DOMAIN}/{category-slug}/{tool-slug}/#software",
      "name": "{Tool Name}",
      "description": "{Tool Description}",
      "url": "{DOMAIN}/{category-slug}/{tool-slug}/",
      "applicationCategory": "UtilitiesApplication",
      "operatingSystem": "All",
      "offers": {
        "@type": "Offer",
        "price": "0",
        "priceCurrency": "USD"
      }
    },
    {
      "@type": "FAQPage",
      "mainEntity": [
        {
          "@type": "Question",
          "name": "{FAQ Question 1}",
          "acceptedAnswer": { "@type": "Answer", "text": "{FAQ Answer 1}" }
        },
        {
          "@type": "Question",
          "name": "{FAQ Question 2}",
          "acceptedAnswer": { "@type": "Answer", "text": "{FAQ Answer 2}" }
        },
        {
          "@type": "Question",
          "name": "{FAQ Question 3}",
          "acceptedAnswer": { "@type": "Answer", "text": "{FAQ Answer 3}" }
        }
      ]
    },
    {
      "@type": "HowTo",
      "name": "How to use {Tool Name}",
      "step": [
        { "@type": "HowToStep", "position": 1, "name": "Step 1", "text": "{Step 1 instruction}" },
        { "@type": "HowToStep", "position": 2, "name": "Step 2", "text": "{Step 2 instruction}" },
        { "@type": "HowToStep", "position": 3, "name": "Step 3", "text": "{Step 3 instruction}" }
      ]
    },
    {
      "@type": "BreadcrumbList",
      "itemListElement": [
        { "@type": "ListItem", "position": 1, "name": "Home", "item": "{DOMAIN}/" },
        { "@type": "ListItem", "position": 2, "name": "{Category Name}", "item": "{DOMAIN}/{category-slug}/" },
        { "@type": "ListItem", "position": 3, "name": "{Tool Name}", "item": "{DOMAIN}/{category-slug}/{tool-slug}/" }
      ]
    }
  ]
}
</script>
```

### 6D. BLOG POST → Article + Person + BreadcrumbList
```json
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Article",
      "@id": "{DOMAIN}/blog/{post-slug}/#article",
      "headline": "{Blog Post Title — same as H1}",
      "description": "{Meta Description}",
      "url": "{DOMAIN}/blog/{post-slug}/",
      "datePublished": "{YYYY-MM-DDTHH:MM:SS+05:00}",
      "dateModified": "{YYYY-MM-DDTHH:MM:SS+05:00}",
      "wordCount": "{actual word count}",
      "author": {
        "@type": "Person",
        "name": "{AUTHOR_NAME}",
        "url": "{DOMAIN}{AUTHOR_URL}",
        "jobTitle": "{Author Job Title}",
        "sameAs": ["{social links}"]
      },
      "publisher": { "@id": "{DOMAIN}/#organization" },
      "image": {
        "@type": "ImageObject",
        "url": "{DOMAIN}/images/blog/{post-slug}.png",
        "width": 1200,
        "height": 630
      },
      "mainEntityOfPage": {
        "@type": "WebPage",
        "@id": "{DOMAIN}/blog/{post-slug}/"
      }
    },
    {
      "@type": "BreadcrumbList",
      "itemListElement": [
        { "@type": "ListItem", "position": 1, "name": "Home", "item": "{DOMAIN}/" },
        { "@type": "ListItem", "position": 2, "name": "Blog", "item": "{DOMAIN}/blog/" },
        { "@type": "ListItem", "position": 3, "name": "{Post Title}", "item": "{DOMAIN}/blog/{post-slug}/" }
      ]
    }
  ]
}
</script>
```

### 6E. ABOUT PAGE → AboutPage + Person/Organization + BreadcrumbList
### 6F. CONTACT PAGE → ContactPage + BreadcrumbList

### Schema Quick Reference:
| Page Type | Required Schema |
|-----------|----------------|
| Homepage | Organization + WebSite + SearchAction + BreadcrumbList |
| Category | CollectionPage + ItemList + BreadcrumbList |
| Tool Page | SoftwareApplication + FAQPage + HowTo + BreadcrumbList |
| Blog Post | Article + Person + BreadcrumbList |
| About | AboutPage + Person/Organization + BreadcrumbList |
| Contact | ContactPage + BreadcrumbList |
| Author | ProfilePage + Person + BreadcrumbList |

---

## PART 7: HTML SEMANTIC STRUCTURE

### Heading Hierarchy (EVERY page):
```html
<!-- ONE H1 per page — unique — contains primary keyword -->
<h1>{Primary Keyword} – {Benefit or Feature}</h1>

<!-- H2 for main sections -->
<h2>How Does {Tool Name} Work?</h2>
<h2>{Feature or Benefit Section}</h2>
<h2>Frequently Asked Questions</h2>
<h2>Related Tools</h2>

<!-- H3 for subsections inside H2 -->
<h3>{Sub-topic}</h3>

<!-- NEVER skip heading levels (H1 → H3 is WRONG) -->
<!-- NEVER use headings for styling — use CSS -->
```

### Image Optimization:
```html
<img
  src="/images/{descriptive-name}.webp"
  alt="{Descriptive alt text with keyword — max 125 chars}"
  width="800"
  height="450"
  loading="lazy"
  decoding="async"
>
```
- Format: WebP (with JPEG/PNG fallback)
- Always include width + height (prevents CLS)
- Always include loading="lazy" (except above-the-fold images)
- Alt text: describe the image, include keyword naturally
- File name: descriptive with hyphens (zakat-calculator-result.webp)

### Link Best Practices:
```html
<!-- Internal links — descriptive anchor text -->
<a href="/{category-slug}/{tool-slug}/">{Tool Name}</a>

<!-- External links -->
<a href="https://example.com" rel="noopener noreferrer" target="_blank">{Source Name}</a>

<!-- NEVER use "click here" or "read more" as anchor text -->
```

---

## PART 8: E-E-A-T IMPLEMENTATION (Google March 2026 Core Update)

### Why this matters:
Google's March 2026 Core Update made E-E-A-T (Experience, Expertise, Authoritativeness, Trustworthiness) the PRIMARY ranking differentiator. Sites without these signals saw massive ranking drops.

### E-E-A-T Checklist — Implement ALL of these:

### 8A. EXPERIENCE (The most important E in 2026):
- [ ] Show first-hand experience with each tool (screenshots, real results)
- [ ] Include original data or calculations, not just copied formulas
- [ ] Add "How We Built This" or "Our Testing Process" sections
- [ ] Use original images/screenshots, not stock photos
- [ ] Include specific details that only come from real usage

### 8B. EXPERTISE:
- [ ] Create an Author Page at /author/{name}/ with:
  - Full name and photo
  - Bio with credentials/experience
  - Links to social profiles
  - List of articles/tools they created
- [ ] Implement Person schema on author page
- [ ] Add author byline on every blog post and tool page
- [ ] Show "Last Updated" dates on all content pages
- [ ] Cite primary sources (official docs, studies, data)

### 8C. AUTHORITATIVENESS:
- [ ] Build quality backlinks from relevant sites
- [ ] Get mentioned on authority sites in your niche
- [ ] Create detailed, comprehensive content (not thin pages)
- [ ] Show total tool count and user engagement
- [ ] Add testimonials/reviews from real users

### 8D. TRUSTWORTHINESS:
- [ ] Use HTTPS everywhere
- [ ] Display clear contact information
- [ ] Have a real About page with team info
- [ ] Include Privacy Policy and Terms of Service
- [ ] Show "Last Updated" or "Last Reviewed" dates
- [ ] Add clear sources and citations
- [ ] No misleading titles or clickbait
- [ ] Disclose if using AI-generated content

---

## PART 9: CORE WEB VITALS + PERFORMANCE

### Google 2026 Targets:
| Metric | Target | What It Measures |
|--------|--------|-----------------|
| LCP (Largest Contentful Paint) | < 2.5 seconds | How fast main content loads |
| INP (Interaction to Next Paint) | < 200ms | How fast page responds to clicks |
| CLS (Cumulative Layout Shift) | < 0.1 | Visual stability (no jumping) |

### Implementation Checklist:
- [ ] All images in WebP format with width/height attributes
- [ ] Lazy load all below-the-fold images
- [ ] Preload critical CSS and fonts
- [ ] Minify and compress all CSS/JS
- [ ] Use CDN for static assets
- [ ] Enable Gzip/Brotli compression
- [ ] Inline critical CSS for above-the-fold content
- [ ] Defer non-critical JavaScript
- [ ] Use font-display: swap for web fonts
- [ ] No render-blocking resources
- [ ] Preconnect to third-party origins
- [ ] Cache static assets (set long cache headers)
- [ ] Test with: https://pagespeed.web.dev/

---

## PART 10: INTERNAL LINKING STRATEGY

### Rules:
1. Every tool page links back to its category page
2. Every tool page links to 2-3 related tools in same or different categories
3. Every blog post links to the relevant tool page (and vice versa)
4. Every category page links to ALL its tools
5. Homepage links to ALL category pages
6. Footer has links to all categories + static pages
7. Use descriptive anchor text — NEVER "click here" or "read more"
8. Every page should be reachable within 3 clicks from homepage
9. Add "Related Tools" section at the bottom of every tool page
10. Add "You Might Also Like" section on blog posts

### Internal Link Template (Bottom of Tool Page):
```html
<section>
  <h2>Related Tools</h2>
  <ul>
    <li><a href="/{category}/{related-tool-1}/">{Related Tool 1 Name}</a></li>
    <li><a href="/{category}/{related-tool-2}/">{Related Tool 2 Name}</a></li>
    <li><a href="/{other-category}/{cross-tool}/">{Cross-Category Tool}</a></li>
  </ul>
</section>
```

---

## PART 11: BREADCRUMB NAVIGATION

### Every page must have visible breadcrumbs + BreadcrumbList schema.

```html
<nav aria-label="Breadcrumb">
  <ol itemscope itemtype="https://schema.org/BreadcrumbList">
    <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
      <a itemprop="item" href="/"><span itemprop="name">Home</span></a>
      <meta itemprop="position" content="1">
    </li>
    <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
      <a itemprop="item" href="/{category-slug}/"><span itemprop="name">{Category}</span></a>
      <meta itemprop="position" content="2">
    </li>
    <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
      <span itemprop="name">{Current Page}</span>
      <meta itemprop="position" content="3">
    </li>
  </ol>
</nav>
```

---

## PART 12: SITEMAP + ROBOTS.TXT

### robots.txt
```
User-agent: *
Allow: /
Disallow: /api/
Disallow: /admin/
Disallow: /search?
Disallow: /_next/
Disallow: /private/

# AI Crawlers (allow for AI search visibility)
User-agent: GPTBot
Allow: /

User-agent: Google-Extended
Allow: /

User-agent: ClaudeBot
Allow: /

Sitemap: {DOMAIN}/sitemap.xml
```

### XML Sitemap Structure:
```xml
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <!-- Homepage — priority 1.0 -->
  <url>
    <loc>{DOMAIN}/</loc>
    <lastmod>{YYYY-MM-DD}</lastmod>
    <changefreq>weekly</changefreq>
    <priority>1.0</priority>
  </url>

  <!-- Category pages — priority 0.9 -->
  <url>
    <loc>{DOMAIN}/{category-slug}/</loc>
    <lastmod>{YYYY-MM-DD}</lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.9</priority>
  </url>

  <!-- Tool pages — priority 0.8 -->
  <url>
    <loc>{DOMAIN}/{category-slug}/{tool-slug}/</loc>
    <lastmod>{YYYY-MM-DD}</lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.8</priority>
  </url>

  <!-- Blog posts — priority 0.7 -->
  <url>
    <loc>{DOMAIN}/blog/{post-slug}/</loc>
    <lastmod>{YYYY-MM-DD}</lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.7</priority>
  </url>

  <!-- Static pages — priority 0.5 -->
  <url>
    <loc>{DOMAIN}/about/</loc>
    <lastmod>{YYYY-MM-DD}</lastmod>
    <changefreq>yearly</changefreq>
    <priority>0.5</priority>
  </url>
</urlset>
```

### Sitemap Rules:
- Auto-generate sitemap on every build/deploy
- Only include indexable (canonical) URLs
- Update lastmod when content actually changes
- Submit to Google Search Console
- Max 50,000 URLs per sitemap file
- Use sitemap index for larger sites

---

## PART 13: MOBILE-FIRST + ACCESSIBILITY

### Mobile-First (Google uses mobile version for ranking):
- [ ] Responsive design — works on all screen sizes
- [ ] Touch-friendly buttons — minimum 44x44px tap targets
- [ ] No horizontal scrolling
- [ ] Readable font size — minimum 16px body text
- [ ] No intrusive interstitials (pop-ups) on mobile
- [ ] Test: https://search.google.com/test/mobile-friendly

### Accessibility (a11y):
- [ ] All images have descriptive alt text
- [ ] Proper heading hierarchy (H1 → H2 → H3)
- [ ] Color contrast ratio minimum 4.5:1
- [ ] Keyboard navigable — all interactive elements focusable
- [ ] ARIA labels on icons and interactive elements
- [ ] Skip-to-content link at top of page
- [ ] Form labels properly associated with inputs
- [ ] Focus indicators visible on all interactive elements

---

## PART 14: AI SEARCH OPTIMIZATION (SGE / AI Overviews / Perplexity / ChatGPT)

### Why this matters in 2026:
Google AI Overviews, ChatGPT, and Perplexity now cite web content. Your tools site must be structured for AI citation.

### Implementation:
- [ ] Answer the core question IMMEDIATELY in the first paragraph
- [ ] Use clear, factual language — avoid fluff and filler
- [ ] Structure with FAQ schema (Question + Answer format)
- [ ] Add HowTo schema for step-by-step instructions
- [ ] Use structured data for all content types
- [ ] Make content scannable: short paragraphs, clear headings
- [ ] Include specific numbers, data, and facts
- [ ] Cite primary sources for claims
- [ ] Keep URLs clean and descriptive (AI systems evaluate URLs)
- [ ] Allow GPTBot and ClaudeBot in robots.txt

---

## PART 15: CONTENT QUALITY RULES

### For Tool Pages (minimum requirements):
- [ ] H1 with tool name + primary benefit
- [ ] 200-400 word introduction explaining the tool
- [ ] The actual working tool/calculator
- [ ] "How to Use" section with 3-5 steps
- [ ] "How It Works" section explaining the formula/logic
- [ ] FAQ section with 3-5 questions (with FAQPage schema)
- [ ] "Related Tools" section with 2-3 internal links
- [ ] "Last Updated" date visible on page

### For Blog Posts (minimum requirements):
- [ ] H1 with primary keyword
- [ ] Table of Contents for posts > 1000 words
- [ ] 1000-2000 words minimum for ranking topics
- [ ] Author byline with link to author page
- [ ] Published date and Last Updated date
- [ ] Internal links to relevant tools (minimum 2)
- [ ] Internal links to related blog posts (minimum 2)
- [ ] Original images or screenshots
- [ ] Sources cited with outbound links
- [ ] Conclusion or summary section

### For Category Pages:
- [ ] H1 with category name
- [ ] 150-300 word intro describing the category
- [ ] Grid/list of all tools in the category
- [ ] Each tool card: icon + name + short description + link
- [ ] "View All" link if more tools than shown

---

## PART 16: SECURITY + TRUST SIGNALS

- [ ] HTTPS on all pages (SSL certificate)
- [ ] Security headers configured:
  ```
  Strict-Transport-Security: max-age=31536000; includeSubDomains
  X-Content-Type-Options: nosniff
  X-Frame-Options: DENY
  X-XSS-Protection: 1; mode=block
  Referrer-Policy: strict-origin-when-cross-origin
  Content-Security-Policy: default-src 'self'
  Permissions-Policy: camera=(), microphone=(), geolocation=()
  ```
- [ ] About page with real team/company info
- [ ] Contact page with working contact form or email
- [ ] Privacy Policy page (link in footer)
- [ ] Terms of Service page (link in footer)
- [ ] Cookie consent banner if using analytics
- [ ] No deceptive ads or misleading UI patterns

---

## PART 17: TABLE OF CONTENTS COMPONENT

### Add to all blog posts with 1000+ words.
### Add to tool pages with 3+ sections.

```html
<!-- React/Next.js Component -->
<nav aria-label="Table of Contents" className="toc">
  <h2>Table of Contents</h2>
  <ol>
    <li><a href="#section-1">{Section 1 Title}</a></li>
    <li><a href="#section-2">{Section 2 Title}</a></li>
    <li><a href="#section-3">{Section 3 Title}</a></li>
    <li><a href="#faq">Frequently Asked Questions</a></li>
  </ol>
</nav>

<!-- Each section needs matching ID -->
<h2 id="section-1">{Section 1 Title}</h2>
<h2 id="section-2">{Section 2 Title}</h2>
```

### TOC Rules:
- Auto-generate from H2 headings on the page
- Use smooth scroll behavior
- Make it sticky/floating on desktop (sidebar)
- Collapsible on mobile
- Highlight active section while scrolling
- Use anchor links with descriptive IDs (not #1, #2)

---

## PART 18: REDIRECT RULES

### CRITICAL: Never delete a URL without a redirect.

```
# If any URL changes, ALWAYS create 301 redirect:
/old-url/ → /new-url/   (301 Permanent)

# Trailing slash enforcement:
/page → /page/           (301 redirect)

# HTTPS enforcement:
http://domain.com/page/ → https://domain.com/page/  (301 redirect)

# www enforcement (pick one and stick with it):
https://www.domain.com/page/ → https://domain.com/page/  (301 redirect)
```

### Redirect Rules:
- Always use 301 (permanent), not 302 (temporary)
- Maintain redirects for minimum 12 months
- High-traffic pages: maintain redirects PERMANENTLY
- No redirect chains (A → B → C is BAD; A → C is GOOD)
- Update all internal links to point to new URL after redirect
- Monitor redirects in Google Search Console

---

## PART 19: ANALYTICS + TRACKING

### Required Setup:
- [ ] Google Search Console — verify ownership, submit sitemap
- [ ] Google Analytics 4 — track traffic, events, conversions
- [ ] Set up custom events for tool usage (calculate, generate, copy)
- [ ] Track Core Web Vitals in real user data
- [ ] Monitor 404 errors weekly
- [ ] Monitor crawl errors monthly

### Google Search Console Setup:
1. Verify domain ownership
2. Submit sitemap.xml
3. Request indexing for important pages
4. Monitor Coverage report for errors
5. Monitor Core Web Vitals report
6. Check Mobile Usability report
7. Review Search Performance for CTR optimization

---

## PART 20: PRE-PUBLISH CHECKLIST

### Run through this for EVERY page before going live:

**URL & Structure:**
- [ ] URL follows the pattern rules from Part 2-3
- [ ] URL is lowercase, hyphens only, trailing slash
- [ ] URL is under 60 characters
- [ ] Page is within 3 clicks from homepage

**Meta & Head:**
- [ ] Meta title is 50-60 chars with primary keyword first
- [ ] Meta description is 150-160 chars with CTA
- [ ] Canonical tag points to self (exact URL)
- [ ] OG tags set (title, description, image, url)
- [ ] Twitter Card tags set
- [ ] robots meta is "index, follow"
- [ ] Language attribute set on <html>

**Schema:**
- [ ] Correct JSON-LD schema for page type
- [ ] BreadcrumbList schema present
- [ ] Schema validated at Google Rich Results Test
- [ ] No fake ratings or misleading data

**Content & E-E-A-T:**
- [ ] H1 is unique and contains primary keyword
- [ ] Heading hierarchy is correct (H1 → H2 → H3)
- [ ] Content is 200+ words (tools) or 1000+ words (blog)
- [ ] Author byline present (blog posts)
- [ ] Last Updated date visible
- [ ] FAQ section with 3+ questions
- [ ] Internal links to 2-3 related pages
- [ ] Images have alt text, width, height, lazy loading

**Technical:**
- [ ] Page loads under 2.5 seconds (LCP)
- [ ] INP under 200ms
- [ ] CLS under 0.1
- [ ] Mobile responsive
- [ ] No console errors
- [ ] All links working (no 404s)
- [ ] HTTPS active

**Final:**
- [ ] Page added to sitemap.xml
- [ ] Internal links from related pages added
- [ ] Breadcrumb navigation working
- [ ] Tested on mobile device
- [ ] Submitted for indexing in Google Search Console

---

# ★ HOW TO USE THIS PROMPT ★
#
# 1. Copy this entire file
# 2. Paste it as a system prompt or project context in VS Code Claude / Cursor / Cline
# 3. Edit PART 1 with your site's specific details
# 4. When asking AI to create any page, say:
#    "Create the [page name] following the SEO guide in context"
# 5. AI will automatically apply all URL, meta, schema, and structure rules
# 6. For new tools/categories, just add them to PART 1 and follow the patterns
#
# This guide is GENERIC and FUTURE-PROOF:
# - Works for any tools site, blog, SaaS, or content site
# - Based on Google's official documentation + 2026 updates
# - Covers traditional SEO + AI search optimization
# - Update PART 1 variables when your site details change
# - Schema patterns work for any tool/category you add
# ================================================================
#  ADDITIONAL SEO SECTIONS — ADD THESE TO YOUR MAIN GUIDE
#  Append to: ultimate-seo-guide-vscode-claude.md
#  Covers: AMP, AdSense, Ads, INP, Hreflang, Structured Data
#  + Missing SEO factors from latest Google 2026 updates
# ================================================================


---

## PART 21: AMP (ACCELERATED MOBILE PAGES) — 2026 VERDICT

### Status in 2026: AMP IS NOT NEEDED ❌

DO NOT implement AMP pages. Here's why:

- AMP is NOT a ranking factor in 2026
- Google removed AMP requirement from Top Stories in June 2021
- Google removed the AMP lightning bolt badge from search results
- Major publishers (Washington Post, CNN, Vox) have all left AMP
- Core Web Vitals on standard pages is what matters now
- AMP restricts design, JavaScript, and interactive features
- Maintaining two versions (AMP + standard) is unnecessary work

### What to do instead:
- Build fast standard responsive pages
- Pass Core Web Vitals (LCP < 2.5s, INP < 200ms, CLS < 0.1)
- Use modern image formats (WebP/AVIF)
- Lazy load below-the-fold content
- Minimize JavaScript
- Use CDN for static assets

### If site already has AMP pages — how to remove:
1. Set up 301 redirects from /amp/ URLs to canonical pages
2. Ensure canonical pages pass Core Web Vitals
3. Update canonical tags to self-reference (not AMP version)
4. Remove AMP plugin/code
5. Monitor Google Search Console for 4-6 weeks
6. Submit updated sitemap

---

## PART 22: GOOGLE ADSENSE + ADS — SEO-SAFE IMPLEMENTATION

### Key Fact: AdSense does NOT directly help or hurt SEO rankings.
### BUT: Bad ad implementation WILL hurt rankings through poor UX.

### 22A. AdSense Setup Rules for SEO Safety:

```
# GOLDEN RULES — Never break these
1. Content MUST be more visible than ads on every page
2. No more than 3-4 ad units per page (tool pages: max 2)
3. No ads that push main content below the fold
4. No intrusive interstitials or pop-up ads on mobile
5. No ads that cause layout shift (CLS violation)
6. No auto-playing video ads with sound
7. No deceptive ad placements (ads disguised as content/buttons)
8. All ad containers must have fixed height/width reserved
9. Load AdSense script ASYNCHRONOUSLY — never render-blocking
10. No ads on pages with thin content (< 300 words)
```

### 22B. SEO-Safe Ad Placement Strategy:

```
# BEST ad positions (highest revenue + lowest SEO risk):
✅ After first 2 paragraphs of content
✅ Between content sections (after H2 headings)
✅ After the main content ends
✅ Sidebar on desktop (not on mobile)
✅ Inside "Related Tools" section

# WORST ad positions (will hurt SEO):
❌ Above the fold pushing content down
❌ Between the H1 and first paragraph
❌ Inside the tool/calculator interface
❌ Fixed/sticky ads covering content on mobile
❌ Pop-up interstitials on page load
❌ Multiple ads stacked back-to-back with no content between them
```

### 22C. AdSense Code Implementation:

```html
<!-- CORRECT: Async loading — does NOT block page render -->
<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-XXXXXXXX"
  crossorigin="anonymous">
</script>

<!-- Ad container with FIXED height to prevent CLS -->
<div style="min-height: 250px;">
  <ins class="adsbygoogle"
    style="display:block"
    data-ad-client="ca-pub-XXXXXXXX"
    data-ad-slot="XXXXXXXX"
    data-ad-format="auto"
    data-full-width-responsive="true">
  </ins>
  <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
</div>
```

### 22D. CLS Prevention for Ads:

```css
/* ALWAYS reserve space for ad containers */
.ad-container {
  min-height: 250px; /* Match expected ad height */
  width: 100%;
  overflow: hidden;
  background: transparent;
}

/* Mobile ad container */
@media (max-width: 768px) {
  .ad-container {
    min-height: 100px; /* Smaller on mobile */
  }
}
```

### 22E. Ad Placement by Page Type:

```
# Homepage:
- 0-1 ad unit (keep homepage clean for trust)
- If used: below the fold only

# Category Page:
- 1 ad unit maximum
- Position: after the category description, before tool grid

# Tool Page:
- 2 ad units maximum
- Position 1: after "How to Use" section
- Position 2: after FAQ section
- NEVER inside the tool interface itself

# Blog Post:
- 3 ad units maximum
- Position 1: after paragraph 2
- Position 2: middle of content (after an H2)
- Position 3: after content ends, before related posts

# Static Pages (About, Contact, Privacy):
- 0 ads (keep trust pages ad-free)
```

### 22F. Auto Ads Configuration:

```
# If using AdSense Auto Ads, customize these settings:
✅ Enable: In-page ads
✅ Enable: Anchor ads (bottom only, NOT top)
❌ Disable: Vignette ads (full-screen interstitials)
❌ Disable: Side rail ads
✅ Set: Ad load = Standard or Reduced (NOT Maximum)
✅ Set: Page exclusions for /about/, /contact/, /privacy-policy/, /terms/
```

### 22G. ads.txt File (Required for AdSense):

```
# Place at root: {DOMAIN}/ads.txt
# Content:
google.com, pub-XXXXXXXXXXXXXXXX, DIRECT, f08c47fec0942fa0
```

### 22H. AdSense Policy Compliance Checklist:

- [ ] Site has original, valuable content (not auto-generated)
- [ ] No more than 3 ad units per page
- [ ] Content is clearly visible above ads
- [ ] No artificial click encouragement
- [ ] No ads on error pages (404, 500)
- [ ] No ads near interactive elements that cause accidental clicks
- [ ] Privacy policy mentions ads and cookies
- [ ] Cookie consent banner implemented
- [ ] ads.txt file at domain root
- [ ] All pages have substantial content (300+ words)

---

## PART 23: COOKIE CONSENT + PRIVACY (GDPR/AdSense Requirement)

### Required for AdSense approval and EU/international compliance:

```html
<!-- Cookie Consent Banner -->
<div id="cookie-consent" role="dialog" aria-label="Cookie consent">
  <p>We use cookies to improve your experience and show relevant ads.
    <a href="/privacy-policy/">Learn more</a>
  </p>
  <button onclick="acceptCookies()">Accept</button>
  <button onclick="rejectCookies()">Reject</button>
</div>
```

### Privacy Policy MUST include:
- [ ] What data is collected
- [ ] How cookies are used
- [ ] Third-party advertising (Google AdSense)
- [ ] Google's use of cookies for ad personalization
- [ ] Link to Google's privacy policy
- [ ] How users can opt out of personalized ads
- [ ] Contact information for data requests
- [ ] Last updated date

### Google CMP (Consent Management Platform) Integration:
```html
<!-- Google Funding Choices / CMP for AdSense -->
<script async src="https://fundingchoicesmessages.google.com/i/{YOUR-ID}?ers=1"
  nonce="{NONCE}">
</script>
```

---

## PART 24: ADDITIONAL SEO SIGNALS (Often Missed)

### 24A. Favicon (Appears in Google Search Results):
```html
<!-- Google shows favicon in mobile search results -->
<link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png">
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<!-- Requirements: square, 48x48px minimum, clear at small size -->
<!-- MUST be in site root or referenced in HTML -->
```

### 24B. Site Name in Search Results (WebSite schema):
```json
{
  "@type": "WebSite",
  "name": "{SITE_NAME}",
  "alternateName": "{Alternative name if any}",
  "url": "{DOMAIN}/"
}
```

### 24C. Last Modified / Updated Date:
```html
<!-- Show on every content page — Google values freshness -->
<time datetime="2026-05-07T08:00:00+05:00">Last Updated: May 7, 2026</time>

<!-- Also in Article schema -->
"dateModified": "2026-05-07T08:00:00+05:00"
```

### 24D. Content Freshness Strategy:
```
# Pages to update regularly:
- Tool pages: update when logic/data changes
- Blog posts: review every 6 months, update stats/links
- Category pages: update when new tools are added
- About page: update annually

# Show "Last Reviewed" date even if content hasn't changed
# Google's March 2026 update rewards maintained content
```

### 24E. Pagination (If needed):
```html
<!-- For paginated content (blog listing with pages) -->
<link rel="prev" href="/blog/page/2/">
<link rel="next" href="/blog/page/4/">

<!-- Each paginated page needs unique title -->
<title>Blog – Page 3 – {SITE_NAME}</title>
```

### 24F. Hreflang (For Multilingual Sites):
```html
<!-- Only if site has multiple language versions -->
<link rel="alternate" hreflang="en" href="{DOMAIN}/page/">
<link rel="alternate" hreflang="ur" href="{DOMAIN}/ur/page/">
<link rel="alternate" hreflang="x-default" href="{DOMAIN}/page/">
```

### 24G. RSS Feed (For Blog):
```html
<link rel="alternate" type="application/rss+xml" title="{SITE_NAME} Blog" href="{DOMAIN}/blog/feed.xml">
```

### 24H. 404 Page Optimization:
```
# Custom 404 page MUST include:
- [ ] Helpful message (not just "Page not found")
- [ ] Search bar
- [ ] Links to popular tools/categories
- [ ] Link back to homepage
- [ ] Same header/footer as rest of site
- [ ] meta robots: noindex
```

### 24I. Page Depth Rule:
```
# Every important page must be within 3 clicks from homepage:
Homepage (0 clicks)
  → Category page (1 click)
    → Tool page (2 clicks)
  → Blog landing (1 click)
    → Blog post (2 clicks)

# Maximum: 3 clicks. Deeper = less crawl priority.
```

### 24J. Structured Data for Sitelinks Search Box:
```json
{
  "@type": "WebSite",
  "url": "{DOMAIN}/",
  "potentialAction": {
    "@type": "SearchAction",
    "target": "{DOMAIN}/search?q={search_term_string}",
    "query-input": "required name=search_term_string"
  }
}
```

---

## PART 25: LINK BUILDING & OFF-PAGE SEO RULES

### Quality over quantity — 2026 rules:

```
# DO:
✅ Create genuinely useful tools that people naturally link to
✅ Write comprehensive blog posts that become go-to resources
✅ Get listed in relevant tool directories
✅ Guest post on related niche sites
✅ Share tools on social media and forums (Reddit, Facebook groups)
✅ Build relationships with bloggers in your niche
✅ Submit to Product Hunt when launching new tools
✅ Create free resources (infographics, guides, data reports)

# DON'T:
❌ Buy links
❌ Exchange links
❌ Use PBNs (Private Blog Networks)
❌ Spam forums/comments with links
❌ Submit to low-quality directories
❌ Use automated link building tools
❌ Create fake guest posts just for links
```

---

## PART 26: GOOGLE SEARCH CONSOLE MONITORING

### Weekly checks:
- [ ] Check Coverage report for new errors
- [ ] Review Core Web Vitals (mobile + desktop)
- [ ] Monitor top queries and pages
- [ ] Check for manual actions
- [ ] Review Mobile Usability issues

### Monthly checks:
- [ ] Analyze CTR for top pages — rewrite meta if CTR < 3%
- [ ] Check indexed vs submitted pages ratio
- [ ] Review crawl stats
- [ ] Identify pages losing impressions/clicks
- [ ] Check for security issues

### After every deployment:
- [ ] Request indexing for new pages
- [ ] Validate fixes for any flagged issues
- [ ] Check that sitemap.xml is updated
- [ ] Verify no new 404 errors

---

## PART 27: CONTENT THAT GOOGLE PENALIZES IN 2026

### NEVER create these types of content:

```
❌ Thin content (pages with < 200 words and no tool)
❌ Duplicate content (same text on multiple pages)
❌ Auto-generated/AI content without human review
❌ Keyword-stuffed content
❌ Doorway pages (pages made only for SEO, no user value)
❌ Hidden text or hidden links
❌ Cloaking (showing different content to Google vs users)
❌ Scraped/copied content from other sites
❌ Misleading titles that don't match content
❌ Pages with more ads than content
❌ Interstitials that block content on mobile
❌ Content without clear authorship
❌ Outdated content with wrong facts/data
```

---

## PART 28: PERFORMANCE MONITORING TOOLS

### Free tools to use:

```
# Speed & Core Web Vitals:
- Google PageSpeed Insights: https://pagespeed.web.dev/
- Google Lighthouse (Chrome DevTools)
- Web Vitals Chrome Extension

# SEO & Indexing:
- Google Search Console: https://search.google.com/search-console
- Google Rich Results Test: https://search.google.com/test/rich-results
- Google Mobile-Friendly Test: https://search.google.com/test/mobile-friendly

# Schema Validation:
- Schema Markup Validator: https://validator.schema.org/
- Google Rich Results Test (above)

# Analytics:
- Google Analytics 4: https://analytics.google.com/

# Uptime & Status:
- Google Search Status Dashboard: https://status.search.google.com/
```

---

## UPDATED TABLE OF CONTENTS (Full Guide)

```
#  PART 1  → Project Context (Edit for your site)
#  PART 2  → URL Structure Rules (15 rules)
#  PART 3  → URL Pattern Templates
#  PART 4  → Meta Tags (Title + Description formulas)
#  PART 5  → Open Graph + Twitter Cards + Social Meta
#  PART 6  → Schema Markup JSON-LD (All page types)
#  PART 7  → HTML Semantic Structure
#  PART 8  → E-E-A-T Implementation (March 2026 Update)
#  PART 9  → Core Web Vitals + Performance
#  PART 10 → Internal Linking Strategy
#  PART 11 → Breadcrumb Navigation
#  PART 12 → Sitemap + Robots.txt
#  PART 13 → Mobile-First + Accessibility
#  PART 14 → AI Search Optimization (SGE/AI Overviews)
#  PART 15 → Content Quality Rules
#  PART 16 → Security + Trust Signals
#  PART 17 → Table of Contents Component
#  PART 18 → Redirect Rules (301/302)
#  PART 19 → Analytics + Tracking
#  PART 20 → Pre-Publish Checklist
#  PART 21 → AMP — NOT Needed in 2026
#  PART 22 → Google AdSense — SEO-Safe Implementation
#  PART 23 → Cookie Consent + Privacy (GDPR)
#  PART 24 → Additional SEO Signals (Favicon, Freshness, 404, etc.)
#  PART 25 → Link Building & Off-Page SEO
#  PART 26 → Google Search Console Monitoring
#  PART 27 → Content Google Penalizes in 2026
#  PART 28 → Performance Monitoring Tools
#  PART 29 → Bing Webmaster Tools + ChatGPT Visibility
#  PART 30 → External/Outbound Links Strategy
#  PART 31 → Keyword Cannibalization Prevention
#  PART 32 → Third-Party Script Audit
#  PART 33 → Content Update & Maintenance Schedule
#  PART 34 → Crawl Budget Optimization
#  PART 35 → Image SEO (Complete Guide)
#  PART 36 → GEO — Generative Engine Optimization
```

---

## PART 29: BING WEBMASTER TOOLS + CHATGPT VISIBILITY

### Why this is CRITICAL in 2026:
ChatGPT uses Bing as its search layer. If your site is NOT indexed on Bing,
you are invisible to ChatGPT's 900+ million weekly users.

### Setup Steps:
```
1. Go to: https://www.bing.com/webmasters
2. Sign in with Microsoft account
3. Add your site: {DOMAIN}
4. Verify ownership (DNS, meta tag, or file)
5. Submit sitemap: {DOMAIN}/sitemap.xml
6. Wait 1-2 weeks for full indexing
```

### Bing-Specific Optimization:
```
# Bing ranks these signals slightly differently than Google:
- Social signals matter MORE on Bing
- Exact match keywords in title/URL have MORE weight
- Page age/domain age matters MORE on Bing
- Multimedia content (images, video) ranks better on Bing
- Bing respects meta keywords tag (Google ignores it)
```

### Optional: Add meta keywords for Bing (NOT for Google):
```html
<!-- Bing still considers this tag — Google ignores it -->
<meta name="keywords" content="{keyword1}, {keyword2}, {keyword3}">
```

### AI Search Engine Indexing Checklist:
```
- [ ] Google Search Console → sitemap submitted
- [ ] Bing Webmaster Tools → sitemap submitted
- [ ] robots.txt allows GPTBot (ChatGPT crawler)
- [ ] robots.txt allows ClaudeBot (Anthropic crawler)
- [ ] robots.txt allows PerplexityBot
- [ ] robots.txt allows Google-Extended (Gemini)
- [ ] Schema markup on all pages (AI systems parse structured data)
- [ ] Content answers questions directly in first paragraph
- [ ] Clean URLs (AI systems evaluate URL clarity)
```

### Updated robots.txt (add these):
```
# AI Search Crawlers — Allow for visibility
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
```

---

## PART 30: EXTERNAL/OUTBOUND LINKS STRATEGY

### Why this matters:
A controlled SEO experiment showed that websites with outbound links
to authoritative sources ranked HIGHER than identical sites without
outbound links. 100% of sites with external links outperformed those without.

### Rules:
```
# EVERY content page should have 2-3 outbound links to authoritative sources.

# Tool Pages — link to:
✅ Official documentation/sources for the tool's logic
✅ Wikipedia for definitions (e.g., "What is Zakat" → Wikipedia)
✅ Government/official sites for data (e.g., gold prices, tax rates)

# Blog Posts — link to:
✅ Studies, research papers, or official reports you cite
✅ Authoritative sites that support your claims
✅ Official tools or resources you mention

# RULES for outbound links:
✅ Open in new tab: target="_blank"
✅ Add rel="noopener noreferrer" for security
✅ Link to HIGH authority sites (gov, edu, Wikipedia, official sites)
✅ Make sure linked pages are RELEVANT to your content
✅ Use descriptive anchor text (not "click here")
❌ NEVER link to competitors
❌ NEVER link to low-quality or spammy sites
❌ NEVER use rel="sponsored" for editorial links
❌ Don't overdo it — 2-3 per page is ideal, max 5
```

### Example:
```html
<!-- On Zakat Calculator page -->
<p>Zakat is obligatory for Muslims who meet the
<a href="https://en.wikipedia.org/wiki/Nisab"
   rel="noopener noreferrer"
   target="_blank">Nisab threshold</a>.
</p>

<!-- On BMI Calculator page -->
<p>According to the
<a href="https://www.who.int/news-room/fact-sheets/detail/obesity-and-overweight"
   rel="noopener noreferrer"
   target="_blank">World Health Organization</a>,
a BMI between 18.5 and 24.9 is considered healthy.
</p>
```

---

## PART 31: KEYWORD CANNIBALIZATION PREVENTION

### What is it:
When TWO or more pages on your site compete for the SAME keyword,
Google gets confused and may rank NEITHER page well.

### How to prevent it:

```
# RULE 1: Each page targets ONE unique primary keyword
# Map every page to its primary keyword — no overlaps

# Example mapping:
/islamic-tools/zakat-calculator/     → "zakat calculator"
/blog/how-to-calculate-zakat/        → "how to calculate zakat"
/islamic-tools/fitrana-calculator/   → "fitrana calculator"
/blog/fitrana-amount-guide/          → "fitrana amount"

# NOTICE: The tool page and blog post target DIFFERENT keywords
# Tool = transactional intent ("zakat calculator")
# Blog = informational intent ("how to calculate zakat")
```

### Detection:
```
# Check in Google Search Console:
# 1. Go to Performance → Search Results
# 2. Filter by a specific query
# 3. Check "Pages" tab
# 4. If multiple pages appear for same query = CANNIBALIZATION

# Fix options:
# A. Merge weaker page into stronger page (301 redirect)
# B. Re-optimize weaker page for a different keyword
# C. Add canonical tag on weaker page pointing to stronger page
# D. Noindex the weaker page if it has no unique value
```

### Prevention Checklist:
```
- [ ] Create a keyword-to-page map BEFORE creating content
- [ ] Each tool page = transactional keyword (e.g., "zakat calculator")
- [ ] Each blog post = informational keyword (e.g., "how to calculate zakat")
- [ ] Never create two blog posts targeting same keyword
- [ ] Review keyword map quarterly
- [ ] Use internal links from blog → tool (not competing, supporting)
- [ ] Check Search Console monthly for multi-page rankings
```

---

## PART 32: THIRD-PARTY SCRIPT AUDIT

### Why this matters:
Third-party scripts (chat widgets, analytics, ad scripts, social embeds)
are the #1 hidden killer of Core Web Vitals scores in 2026.
Google uses REAL user data (CrUX), not lab scores, for ranking decisions.

### Script Priority Framework:
```
# CRITICAL (load immediately):
- Your own CSS/JS (site functionality)
- Schema JSON-LD (no render impact)

# DEFER (load after page interactive):
- Google Analytics 4 (use async)
- Google AdSense (use async)
- Google Tag Manager

# DELAY UNTIL USER INTERACTION (load on first click/scroll):
- Chat widgets (Tawk.to, Crisp, LiveChat)
- Social media embeds (Facebook, Twitter, Instagram)
- Video embeds (YouTube, Vimeo) — use facade/thumbnail
- Heatmap tools (Hotjar, Microsoft Clarity)
- Push notification scripts
- Social share buttons
- Comment systems (Disqus)
```

### Implementation:
```html
<!-- WRONG: Render-blocking script -->
<script src="https://example.com/widget.js"></script>

<!-- CORRECT: Async loading -->
<script async src="https://example.com/widget.js"></script>

<!-- CORRECT: Defer loading -->
<script defer src="https://example.com/widget.js"></script>

<!-- BEST: Load on user interaction (first click/scroll) -->
<script>
  let loaded = false;
  function loadDelayedScripts() {
    if (loaded) return;
    loaded = true;
    // Load chat widget, social embeds, etc.
    const script = document.createElement('script');
    script.src = 'https://example.com/chat-widget.js';
    document.body.appendChild(script);
  }
  document.addEventListener('click', loadDelayedScripts, { once: true });
  document.addEventListener('scroll', loadDelayedScripts, { once: true });
  document.addEventListener('touchstart', loadDelayedScripts, { once: true });
</script>
```

### YouTube Embed Optimization (Facade Pattern):
```html
<!-- WRONG: Heavy iframe loads immediately -->
<iframe src="https://www.youtube.com/embed/VIDEO_ID"></iframe>

<!-- CORRECT: Lite YouTube embed — loads on click -->
<!-- Use lite-youtube-embed package or show thumbnail first -->
<div class="youtube-facade" data-video-id="VIDEO_ID"
  onclick="loadYouTube(this)"
  style="background-image: url('https://img.youtube.com/vi/VIDEO_ID/hqdefault.jpg');
         cursor: pointer; aspect-ratio: 16/9; background-size: cover;">
  <button aria-label="Play video">▶</button>
</div>
```

### Script Audit Checklist:
```
- [ ] List ALL third-party scripts on your site
- [ ] Categorize each as Critical / Defer / Delay
- [ ] Remove any script you're not actively using
- [ ] Test page speed BEFORE and AFTER changes
- [ ] Use Google PageSpeed Insights with REAL URL (not localhost)
- [ ] Check CrUX data in Search Console (field data, not lab)
- [ ] Repeat audit every 3 months
```

---

## PART 33: CONTENT UPDATE & MAINTENANCE SCHEDULE

### Why freshness matters:
Google's Query Deserves Freshness algorithm rewards updated content.
Studies show updated content gets 106% more organic search views.
Recommended: refresh important content every 9-12 months.

### Weekly Tasks:
```
- [ ] Check Google Search Console for new crawl errors
- [ ] Check for new 404 errors
- [ ] Monitor Core Web Vitals alerts
- [ ] Check site uptime
```

### Monthly Tasks:
```
- [ ] Review top 20 pages — CTR below 3%? Rewrite meta title/description
- [ ] Check indexed pages count vs submitted
- [ ] Review Core Web Vitals (mobile + desktop)
- [ ] Check for manual actions in Search Console
- [ ] Monitor keyword rankings for top pages
- [ ] Fix any broken internal/external links
- [ ] Check AdSense policy compliance (if using ads)
```

### Quarterly Tasks (Every 3 Months):
```
- [ ] Full technical SEO audit
- [ ] Review and update internal linking structure
- [ ] Audit third-party scripts for performance impact
- [ ] Update metadata for underperforming pages
- [ ] Check for keyword cannibalization
- [ ] Review competitor sites for new strategies
- [ ] Update schema markup if page content changed
- [ ] Test all tools/calculators for accuracy
```

### Bi-Annual Tasks (Every 6 Months):
```
- [ ] Content audit — update stats, facts, and outdated info
- [ ] Add "Last Updated" dates to refreshed content
- [ ] Review and update FAQ sections on tool pages
- [ ] Check all outbound links — remove/replace dead links
- [ ] Update OG images if design changed
- [ ] Review Privacy Policy and Terms for accuracy
```

### Annual Tasks:
```
- [ ] Comprehensive content audit (every page)
- [ ] Full competitor analysis
- [ ] Review entire URL structure — any needed changes?
- [ ] Update About page with current info
- [ ] Review all schema for new Google supported types
- [ ] Analyze yearly traffic trends — plan next year's content
- [ ] Check domain renewal and SSL certificate expiry
- [ ] Backup entire site
```

---

## PART 34: CRAWL BUDGET OPTIMIZATION

### What is crawl budget:
The number of pages Google will crawl on your site in a given time period.
Wasting it on wrong pages means important pages don't get crawled.

### Rules:
```
# Pages Google SHOULD crawl (allow):
✅ Homepage
✅ Category pages
✅ Tool pages
✅ Blog posts
✅ Static pages (About, Contact)

# Pages Google should NOT waste crawl budget on (block/noindex):
❌ Search results pages (/search?q=)
❌ Filter/sort variations
❌ Admin/dashboard pages
❌ Staging/test pages
❌ Pagination beyond page 5 (consider noindex)
❌ Tag pages with fewer than 3 posts
❌ Duplicate content variations
❌ Print versions of pages
❌ Calendar infinite scroll pages
```

### Implementation:
```
# In robots.txt:
Disallow: /search?
Disallow: /api/
Disallow: /admin/
Disallow: /_next/
Disallow: /private/
Disallow: /staging/
Disallow: /print/

# On individual pages (meta robots):
<meta name="robots" content="noindex, follow">  ← for pages to hide from index
<meta name="robots" content="index, follow">     ← for pages to index (default)
```

### Crawl Budget Tips:
```
- [ ] Keep sitemap.xml clean — only indexable URLs
- [ ] Fix all 404 errors (they waste crawl budget)
- [ ] Fix redirect chains (A→B→C = bad, A→C = good)
- [ ] Remove/noindex thin content pages
- [ ] Ensure server response time < 500ms
- [ ] Use HTTP 410 (Gone) for permanently deleted pages
- [ ] Monitor crawl stats in Search Console → Settings → Crawl Stats
```

---

## PART 35: IMAGE SEO (Complete Guide)

### Image Format Priority (2026):
```
1st choice: AVIF (50% smaller than WebP, all modern browsers support)
2nd choice: WebP (30% smaller than JPEG)
3rd choice: JPEG (fallback only)
Never: PNG for photos (too large) — PNG only for icons/logos with transparency
```

### Image Optimization Checklist:
```html
<img
  src="/images/tools/zakat-calculator.avif"
  alt="Zakat Calculator showing gold and silver calculation results"
  width="800"
  height="450"
  loading="lazy"
  decoding="async"
  fetchpriority="low"
>

<!-- For ABOVE-THE-FOLD hero image (first visible image): -->
<img
  src="/images/hero.avif"
  alt="AQZTools - Free Online Tools"
  width="1200"
  height="630"
  loading="eager"
  decoding="async"
  fetchpriority="high"
>
```

### Rules:
```
✅ Every image has descriptive alt text (max 125 characters)
✅ Alt text includes keyword naturally (don't stuff)
✅ File name is descriptive: zakat-calculator-result.avif (not IMG_001.jpg)
✅ Width and height attributes always set (prevents CLS)
✅ Lazy load ALL images except first visible (hero) image
✅ Compress images: max 100KB for content images, max 200KB for hero
✅ Use <picture> element for responsive images:
```

```html
<picture>
  <source srcset="/images/tool.avif" type="image/avif">
  <source srcset="/images/tool.webp" type="image/webp">
  <img src="/images/tool.jpg" alt="Description" width="800" height="450" loading="lazy">
</picture>
```

### Image Sitemap (optional but helps Image Search):
```xml
<url>
  <loc>{DOMAIN}/{category}/{tool}/</loc>
  <image:image>
    <image:loc>{DOMAIN}/images/tools/{tool}.avif</image:loc>
    <image:title>{Tool Name}</image:title>
    <image:caption>{Description of what the image shows}</image:caption>
  </image:image>
</url>
```

---

## PART 36: GEO — GENERATIVE ENGINE OPTIMIZATION

### What is GEO:
GEO = Optimizing content so AI answer engines (Google AI Overviews,
ChatGPT, Perplexity, Gemini, Claude) cite YOUR content in their answers.

### Why it matters in 2026:
AI Overviews appear above organic results in Google.
If AI cites your tool, you get traffic even without #1 ranking.
GEO is the NEW frontier alongside traditional SEO.

### GEO Implementation Checklist:
```
# Content Structure for AI Citation:
- [ ] Answer the question in the FIRST 1-2 sentences of content
- [ ] Use clear, factual language — no fluff
- [ ] Include specific numbers, data, facts (AI loves precision)
- [ ] Structure content with clear headings (H2, H3)
- [ ] Use FAQ format — Question + Direct Answer
- [ ] Include HowTo schema with clear steps
- [ ] Add definition-style content: "X is..."
- [ ] Use tables for comparisons (AI can parse tables easily)
- [ ] Cite primary sources (AI checks sources for trust)

# Technical GEO:
- [ ] Schema markup on every page (AI parses structured data)
- [ ] Clean, descriptive URLs (AI evaluates URL for topic clarity)
- [ ] Allow AI crawlers in robots.txt (GPTBot, ClaudeBot, PerplexityBot)
- [ ] Submit to Bing (ChatGPT uses Bing search)
- [ ] Fast page load (AI crawlers prefer fast pages)
- [ ] No JavaScript-only content (AI crawlers may not render JS)

# Content that AI engines cite:
✅ "What is [topic]" definitions
✅ "How to [do something]" step-by-step guides
✅ Comparison tables
✅ FAQ sections with direct answers
✅ Statistics and data with sources
✅ Calculator results with explanations
✅ Lists of best practices

# Content AI engines skip:
❌ Vague, fluffy introductions
❌ Content that doesn't answer the query directly
❌ Walls of text without structure
❌ Pages without schema markup
❌ Pages blocked from AI crawlers
❌ Content hidden behind JavaScript rendering
```

### Example — Optimized for AI Citation:
```html
<!-- BAD: AI can't extract a clear answer -->
<p>Welcome to our amazing Zakat calculator! We've been helping
Muslims for years. Our tool is the best. Keep reading to learn more...</p>

<!-- GOOD: AI can cite this directly -->
<p>Zakat is calculated as 2.5% of your total eligible wealth that
exceeds the Nisab threshold (87.48g gold or 612.36g silver).
Use this free calculator to determine your exact Zakat amount
on gold, silver, cash, and savings.</p>
```

---

## FINAL COMPLETE TABLE OF CONTENTS

```
#  PART 1  → Project Context (Edit for your site)
#  PART 2  → URL Structure Rules (15 rules)
#  PART 3  → URL Pattern Templates
#  PART 4  → Meta Tags (Title + Description formulas)
#  PART 5  → Open Graph + Twitter Cards + Social Meta
#  PART 6  → Schema Markup JSON-LD (All page types)
#  PART 7  → HTML Semantic Structure
#  PART 8  → E-E-A-T Implementation (March 2026 Update)
#  PART 9  → Core Web Vitals + Performance
#  PART 10 → Internal Linking Strategy
#  PART 11 → Breadcrumb Navigation
#  PART 12 → Sitemap + Robots.txt
#  PART 13 → Mobile-First + Accessibility
#  PART 14 → AI Search Optimization (SGE/AI Overviews)
#  PART 15 → Content Quality Rules
#  PART 16 → Security + Trust Signals
#  PART 17 → Table of Contents Component
#  PART 18 → Redirect Rules (301/302)
#  PART 19 → Analytics + Tracking
#  PART 20 → Pre-Publish Checklist
#  PART 21 → AMP — NOT Needed in 2026
#  PART 22 → Google AdSense — SEO-Safe Implementation
#  PART 23 → Cookie Consent + Privacy (GDPR)
#  PART 24 → Additional SEO Signals (Favicon, Freshness, 404, etc.)
#  PART 25 → Link Building & Off-Page SEO
#  PART 26 → Google Search Console Monitoring
#  PART 27 → Content Google Penalizes in 2026
#  PART 28 → Performance Monitoring Tools
#  PART 29 → Bing Webmaster Tools + ChatGPT Visibility ★ NEW
#  PART 30 → External/Outbound Links Strategy ★ NEW
#  PART 31 → Keyword Cannibalization Prevention ★ NEW
#  PART 32 → Third-Party Script Audit ★ NEW
#  PART 33 → Content Update & Maintenance Schedule ★ NEW
#  PART 34 → Crawl Budget Optimization ★ NEW
#  PART 35 → Image SEO (Complete Guide) ★ NEW
#  PART 36 → GEO — Generative Engine Optimization ★ NEW
```

# ================================================================
#  END OF COMPLETE SEO GUIDE
#  Total: 36 Parts | Covers EVERY Google 2026 SEO Factor
#  Use as CLAUDE.md in your project root
#  Last Updated: May 7, 2026
# ================================================================