# AQZTools

Free, fast, beautifully simple online tools — calculators, generators, and utilities. No accounts, no paywalls, no spam.

**Live:** https://aqztools.com
**Stack:** Plain PHP 8+, vanilla JS, hand-written CSS. No build step, no framework.

---

## Quick start

```bash
# Clone into your XAMPP htdocs (or any PHP-capable web root)
cd /xampp/htdocs
git clone <repo> aqz-tools
# Open in browser
http://localhost/aqz-tools/
```

Requirements: PHP 8.0+, Apache with `mod_rewrite` enabled (default in XAMPP).

---

## Folder structure

```
aqz-tools/
├── index.php              ← Homepage
├── blog.php               ← Blog index (handles cat/sub/search/pagination)
├── post.php               ← Single blog post
├── sitemap.php            ← Dynamic XML sitemap
├── .htaccess              ← URL rewrites + security
├── robots.txt
│
├── includes/              ← Shared PHP partials (DENIED direct access)
│   ├── config.php           Site-wide constants + BASE_PATH detection
│   ├── data.php             Categories, subcategories, posts (DB substitute)
│   ├── functions.php        Helpers — url(), blog_url(), JSON-LD, breadcrumbs
│   ├── header.php           Topbar, nav, dynamic SEO meta
│   ├── footer.php           Footer with data-driven trending posts
│   ├── legal-page.php       Shared template for terms/privacy/disclaimer
│   └── db.php               (Stub) Future PDO connection
│
├── pages/                 ← Static content pages
│   ├── about.php
│   ├── contact.php
│   ├── terms.php
│   ├── privacy.php
│   └── disclaimer.php
│
├── tools/                 ← Categorised tools
│   ├── islamic/
│   │   └── zakat-calculator.php
│   └── generators/        (placeholder — tools added one at a time)
│
├── blog-posts/            ← Article bodies (DENIED direct access)
│   ├── _placeholder.php     Default body for unwritten posts
│   └── how-to-calculate-zakat-2026.php
│
├── admin/                 ← (Stub) Admin panel
├── api/                   ← (Stub) AJAX endpoints
├── database/              ← (Stub) SQL schema
├── uploads/posts/         ← (Stub) Future user-uploaded media
│
└── assets/
    ├── css/style.css
    ├── js/main.js
    ├── js/zakat.js          Browser-side Zakat calculator logic
    └── images/
```

### File-system vs URL paths

Files moved into `pages/` and `tools/` keep **clean public URLs** via `.htaccess` rewrites:

| User sees                         | Server serves                                  |
| --------------------------------- | ---------------------------------------------- |
| `/about.php`                      | `pages/about.php`                              |
| `/zakat-calculator.php`           | `tools/islamic/zakat-calculator.php`           |
| `/sitemap.xml`                    | `sitemap.php` (dynamically generated)          |
| `/blog.php?cat=islamic&sub=zakat` | `blog.php` (handles all blog routes)           |

Internal folders (`includes/`, `blog-posts/`, `database/`) are blocked from direct access.

---

## How to add things

### Add a category or subcategory
Edit `includes/data.php` → `$CATEGORIES`. New entries automatically appear in:
- Blog filter pills (with their own landing page)
- Sitemap
- Breadcrumbs

### Add a blog post
1. Add a metadata entry to `$POSTS` in `includes/data.php`.
2. Create `blog-posts/{slug}.php` with the article body (HTML).
   If the file is missing, the post falls back to `_placeholder.php`.

### Add a tool
1. Create the file under `tools/<category>/<tool-name>.php`.
2. Add a rewrite line in root `.htaccess` so the public URL is `/<tool-name>.php`.
3. Update the tool tile on the homepage (`index.php`).

---

## Architecture decisions

- **No framework** — readable, debuggable, zero dependencies.
- **`url()` helper** auto-detects subfolder deployment, so the same code runs at `localhost/aqz-tools/` and `aqztools.com/` without config.
- **Canonicals always use production URL** (`SITE_URL` in config) regardless of dev environment.
- **JSON-LD on every page** — Organization, WebSite, plus per-page BlogPosting / FAQPage / BreadcrumbList / WebApplication where applicable.
- **Privacy-first tools** — calculators run entirely in the browser, data stored only in localStorage with explicit user consent.
- **Pagination strategy** — page 1 of any filter is indexable; page 2+ is `noindex, follow` to avoid thin-content penalties.

---

## Production checklist

Before deploying:

1. Update `SITE_URL` in `includes/config.php` to your real domain.
2. Replace `assets/img/og-default.jpg` and `assets/img/logo.png`.
3. Verify `.htaccess` rewrites work on your host (test `/about.php` and `/sitemap.xml`).
4. Submit `https://yourdomain.com/sitemap.xml` to Google Search Console.
5. (Optional) Wire up real newsletter / contact form backends.
6. (Optional) Set up the database when migrating off the static `data.php` array.

---

## License

All rights reserved.
