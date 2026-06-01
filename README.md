# CipherQuill

**A lightweight, SEO-friendly, self-hosted blog & CMS with end-to-end encrypted posts.**

CipherQuill is a fast, low-memory PHP + MySQL blogging engine built for people who want a beautiful public blog *and* the ability to publish password-protected, AES-256-GCM–encrypted articles that stay private even if the database is leaked. It ships with four production-ready themes, a clean admin panel, a comment system, ad slots, and a REST API designed for AI agents — and it installs in minutes on any Nginx/Apache host or one-click control panel.

> 中文文档 / Chinese: see **[README.zh-CN.md](README.zh-CN.md)**

---

## Why CipherQuill

- **Truly private posts.** Encrypted articles are stored as AES-256-GCM ciphertext. A single site-wide passphrase (bcrypt-hashed, changeable) gates access. Even with full database access, an attacker cannot recover the plaintext, and no excerpt, title preview, or SEO metadata ever leaks the protected content.
- **Built for search engines.** Clean semantic HTML, canonical URLs, Open Graph tags, an RSS feed, `sitemap.xml`, and `robots.txt` are generated out of the box. Optional pretty-URL rewrites are documented for Nginx and Apache.
- **Lightweight & high-traffic ready.** No heavyweight framework, no background workers, no build step. Plain PHP with PDO and prepared statements — minimal memory footprint and easy horizontal scaling behind a CDN.
- **Hardened by design.** 100% parameterized queries (SQL-injection safe), CSRF tokens on every state-changing request, per-action IP rate limiting, strict HTML sanitization with a tag whitelist, and non-executable code blocks in both posts and comments.
- **Deploys anywhere.** Works on bare Nginx/Apache + PHP-FPM and on popular Linux hosting control panels. A *compatibility mode* means the site never 404s even before you configure URL rewrites.

---

## Features

### Content & editing
- Rich post editor with **image upload and inline insertion**.
- **Media library** to upload, browse, copy URLs, and delete images.
- **Custom per-post URLs (slugs)**, plus *Publish* and *Save as draft*.
- **Paste sanitization** — content copied from other sites is stripped of foreign fonts, colors, and inline styles, then reflowed into the site's own clean typography. Paragraphs and line breaks are preserved; code is displayed, never executed.
- Article body uses a clean, readable serif layout on a pure-white background (font family and size are adjustable from the admin).

### Themes
Four hand-crafted, fully responsive themes, switchable from the admin with one click:

| Theme | Style |
|-------|-------|
| **Starter** | Warm, card-grid magazine layout |
| **Classic** | Two-column blog with sidebar |
| **News** | Dense news-portal list |
| **Minimal** | Clean tag-pill list |

All themes share a unified article-detail view and adapt to desktop, tablet, and mobile.

### Engagement & monetization
- **Comments** open to everyone (nickname + optional website), with admin moderation, deletion, and a global on/off switch. Comments are plain-text and XSS-safe.
- **Three ad slots**: top of article, bottom of article, and homepage footer — each accepts arbitrary ad code.
- **Site-wide notification banner** (link text), dismissible by visitors.

### Administration
- Configure site name, homepage background color, article font family/size/weight, and a third-party analytics snippet.
- Category management, comment moderation, and API key management.
- Default administrator account is created automatically by the installer.

### REST API for AI agents
- Generate and revoke API keys from the admin.
- Publish posts programmatically (Markdown supported), optimized for AI publishing agents such as **[nanobot](https://github.com/HKUDS/nanobot)** and **[openclaw](https://github.com/openclaw/openclaw)**.
- API keys are stored as a prefix + hash, so a database leak never exposes a usable key.

---

## Tech stack

- **PHP 8.x** — PDO (MySQL), OpenSSL (AES-256-GCM), mbstring; DOM-based sanitizer with a regex fallback when `ext-dom` is unavailable.
- **MySQL 5.7+ / 8.0** with `utf8mb4`.
- **Vanilla front end** — no Node build, no runtime dependencies, no daemons.

---

## Quick start

1. Upload all files to your site's web root. Set PHP to 8.1+, files to `755`, owner to your web user (e.g. `www`).
2. Open your domain in a browser — the **install wizard** starts automatically. Enter your MySQL connection details and a site name.
3. After install, sign in at **`/admin/`** with the default administrator account:

   | Username | Password |
   |----------|----------|
   | `niujiazheng` | `niujiazheng2027` |

   The default post-access passphrase is `cipherquillpass`.

> **Security:** change the administrator password and the post-access passphrase immediately after your first login.

CipherQuill runs in **compatibility mode** by default, so it works without any URL-rewrite rules (no 404s). Enable pretty URLs later using the rewrite rules in the deployment docs.

---

## Documentation

- **[README.zh-CN.md](README.zh-CN.md)** — Chinese readme
- **[部署说明书.md](部署说明书.md)** — Full installation & operations guide (Chinese)
- **[宝塔伪静态规则.md](宝塔伪静态规则.md)** — Nginx/Apache pretty-URL (pseudo-static) rules (Chinese)
- **[API使用文档.md](API使用文档.md)** — REST API guide for AI agents (Chinese)
- **[安全审查报告.md](安全审查报告.md)** — Security audit & hardening report (Chinese)

---

## Security at a glance

| Area | Measure |
|------|---------|
| Encrypted posts | AES-256-GCM ciphertext at rest; bcrypt-hashed site passphrase; zero plaintext/metadata leakage |
| SQL injection | PDO prepared statements everywhere |
| XSS | Output escaping + whitelist HTML sanitizer; plain-text comments |
| CSRF | Token validation on all POST requests |
| Brute force | Per-action, per-IP rate limiting |
| Code execution | Post and comment code is rendered inert, never executed |
| API keys | Stored as prefix + hash, never in plaintext |

See the security audit report for the full review.

---

## License

Released for personal and commercial self-hosting. See the repository for details.
