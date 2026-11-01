<div align="center">

# MASAR · مسار

### From information to opportunity

**An Arabic-first business media platform for Saudi Arabia, published in six languages.**

[![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)](https://php.net)
[![Filament 4](https://img.shields.io/badge/Filament-4-FDAE4B)](https://filamentphp.com)
[![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![Tests](https://img.shields.io/badge/tests-1%2C169_passing-002E24)](#quality)
[![Editions](https://img.shields.io/badge/editions-6-C9A063)](#six-editions)
[![WCAG 2.2](https://img.shields.io/badge/WCAG-2.2_AA-0F4A3B)](#performance-and-accessibility)

<br>

<img src="docs/screenshots/home-hero-ar.jpg" alt="MASAR homepage in Arabic: the big story over the Riyadh skyline, with the market ticker and the three questions" width="100%">

[Overview](#overview) · [Tour](#product-tour) · [Features](#features) · [Architecture](#architecture) · [Getting started](#getting-started) · [Quality](#quality) · [Roadmap](#roadmap)

</div>

---

## Overview

Arab business readers don't lack news. What they lack is **context**. MASAR is built to take a reader from one to the other:

<div align="center">

**Information → Understanding → Opportunity**

</div>

Every significant story answers four questions, in this order:

| | Question | What the reader gets |
|:-:|---|---|
| **01** | **What happened?** | The facts, with a verified source |
| **02** | **Why does it matter?** | The context and the consequences |
| **03** | **Who is affected?** | The sectors, companies and people involved |
| **04** | **Where is the opportunity?** | What an investor or founder can act on now |

These questions are part of the data model. They are **required fields** in the database and they form the structure of the article page. A story with no *"Why does it matter?"* cannot be published.

> MASAR is **not** a breaking-news wire, a blog with categories or a trading dashboard. It is an editorial product: people write, check and approve every story.

<table>
<tr>
<td><b>Focus</b></td><td>Saudi Arabia first, then the Gulf. Global stories run only when they affect the Saudi market.</td>
</tr>
<tr>
<td><b>Sections</b></td><td>Saudi & Markets · Business & Companies · Insights & Opportunities · Startups & Entrepreneurship · Global, through a Saudi lens · Success Stories</td>
</tr>
<tr>
<td><b>Editions</b></td><td>العربية · English · Français · हिन्दी · اردو · 简体中文</td>
</tr>
</table>

---

## Product tour

### The homepage

An edited front page with nineteen sections. It opens on **the big story**, a slow-moving photographic hero that answers the first three questions on the page itself.

<img src="docs/screenshots/home-explore.jpg" alt="Explore MASAR: six section cards with photography, followed by three top stories" width="100%">

<table>
<tr>
<td width="50%"><img src="docs/screenshots/home-saudi.jpg" alt="Saudi section: a featured story with a ranked list beside it"></td>
<td width="50%"><img src="docs/screenshots/home-markets.jpg" alt="Markets section: a dated, sourced index chart with four instrument tiles and market reads"></td>
</tr>
<tr>
<td><b>Saudi Arabia</b>: a feature and a ranked list</td>
<td><b>Markets</b>: every figure is dated, sourced and labelled</td>
</tr>
<tr>
<td><img src="docs/screenshots/home-opportunities.jpg" alt="Opportunities: tenders, licences and funding rounds as photo cards"></td>
<td><img src="docs/screenshots/home-intelligence.jpg" alt="MASAR Intelligence: an opportunity feature with a market pulse panel"></td>
</tr>
<tr>
<td><b>Opportunities</b>: tenders, licences, funding rounds</td>
<td><b>MASAR Intelligence</b>: opportunity of the week, market pulse</td>
</tr>
<tr>
<td><img src="docs/screenshots/home-business.jpg" alt="Business and companies section with three story cards"></td>
<td><img src="docs/screenshots/home-success.jpg" alt="Success stories section"></td>
</tr>
<tr>
<td><b>Business & Companies</b></td>
<td><b>Success Stories</b></td>
</tr>
<tr>
<td><img src="docs/screenshots/home-video.jpg" alt="MASAR video section with a featured clip"></td>
<td><img src="docs/screenshots/home-reports.jpg" alt="Reports section"></td>
</tr>
<tr>
<td><b>Video</b>: self-hosted, poster-first</td>
<td><b>Reports</b></td>
</tr>
</table>

### The article: the four questions as its structure

<img src="docs/screenshots/article-top-ar.jpg" alt="Article page: headline over the hero photograph, sponsor disclosure, byline and the 30-second summary" width="100%">

The article page opens with a **30-second summary**. The body follows the four questions, and each section starts with its editorial answer before the supporting material.

<img src="docs/screenshots/article-body.jpg" alt="Article body: What happened, Why does it matter and Who is affected, each with an icon, kicker and subhead, plus an inline photograph and pull quote" width="100%">

<table>
<tr>
<td width="50%"><img src="docs/screenshots/article-numbers.jpg" alt="Key numbers band with a source and date for each figure, related companies, and a verified sources panel"></td>
<td width="50%"><img src="docs/screenshots/article-top-en.jpg" alt="The same article in the English edition"></td>
</tr>
<tr>
<td><b>Key numbers</b> with a source and a date for each figure, <b>related companies</b> from the entity graph, and a <b>fact-checked</b> seal with the source list</td>
<td>The same story in the <b>English edition</b></td>
</tr>
</table>

### Listings and entity pages

<table>
<tr>
<td width="50%"><img src="docs/screenshots/markets.jpg" alt="Markets page: lead story, tracked indices and latest market coverage"></td>
<td width="50%"><img src="docs/screenshots/category.jpg" alt="Saudi & Markets category page"></td>
</tr>
<tr>
<td><b>Markets</b>: reads on market direction, with no price board</td>
<td><b>Category pages</b>: the layout adapts to how much is published</td>
</tr>
<tr>
<td><img src="docs/screenshots/company.jpg" alt="Company page collecting all MASAR coverage of one company"></td>
<td><img src="docs/screenshots/opportunities.jpg" alt="Opportunities index"></td>
</tr>
<tr>
<td><b>Company pages</b>: all coverage of a company in one place</td>
<td><b>Opportunities</b>: with deadlines and sectors</td>
</tr>
</table>

### Mobile first

<table>
<tr>
<td width="33%" align="center"><img src="docs/screenshots/mobile-home.jpg" alt="Homepage on a phone, Arabic" width="260"></td>
<td width="33%" align="center"><img src="docs/screenshots/mobile-article.jpg" alt="Article on a phone, Arabic" width="260"></td>
<td width="33%" align="center"><img src="docs/screenshots/mobile-home-en.jpg" alt="Homepage on a phone, English" width="260"></td>
</tr>
</table>

### Six editions

Arabic is the source edition, and all six are live. Each has its own URL prefix (`/ar`, `/en`, `/fr`, `/hi`, `/ur-pk`, `/zh-hans`), its own text direction and the right typeface for its script: Nastaliq for Urdu, Devanagari for Hindi, Han for Chinese.

<table>
<tr>
<td width="50%"><img src="docs/screenshots/home-hero-en.jpg" alt="English edition homepage"></td>
<td width="50%"><img src="docs/screenshots/home-hero-ur-pk.jpg" alt="Urdu edition homepage, right-to-left in Nastaliq"></td>
</tr>
<tr><td>English</td><td>اردو: right-to-left, Nastaliq</td></tr>
<tr>
<td><img src="docs/screenshots/home-hero-fr.jpg" alt="French edition homepage"></td>
<td><img src="docs/screenshots/home-hero-zh-hans.jpg" alt="Simplified Chinese edition homepage"></td>
</tr>
<tr><td>Français</td><td>简体中文</td></tr>
<tr>
<td><img src="docs/screenshots/home-hero-hi.jpg" alt="Hindi edition homepage in Devanagari"></td>
<td><img src="docs/screenshots/editorial-standards.jpg" alt="Editorial standards page in English"></td>
</tr>
<tr><td>हिन्दी</td><td>Editorial standards, published to readers</td></tr>
</table>

### The newsroom

A Filament admin panel with the MASAR brand, right-to-left in Arabic and fully translated into all six languages. Each editor picks their own language.

<img src="docs/screenshots/admin-dashboard.jpg" alt="Editorial dashboard: story counts per pipeline stage and a table of stories blocked by the publish gate, each with the reason in plain language" width="100%">

<table>
<tr>
<td width="50%"><img src="docs/screenshots/admin-pipeline.jpg" alt="Editorial pipeline kanban: Idea, Assigned, Research, Writing columns"></td>
<td width="50%"><img src="docs/screenshots/admin-editor.jpg" alt="Story editor: tabs for Story, Body, Differentiation, Entities, Sources, Distribution; a live panel listing incomplete publishing requirements"></td>
</tr>
<tr>
<td><b>Editorial pipeline</b>: every story on one board, by stage</td>
<td><b>Story editor</b>: the publish gate checks the story as it is written</td>
</tr>
</table>

---

## Features

### Reader experience
- **Nineteen-section homepage** built in an admin composer. When an editor pins a story, that choice always wins over the automatic rules.
- **Seven distinct card weights** (`card-article`, `card-story`, `card-lead`, `card-row`, `card-rank`, `card-overlay` and the big story), so pages look edited rather than generated.
- **Pages** for articles, categories, topics, companies, people, authors, opportunities, video, markets, issues, search, newsletter and editorial standards, plus the legal pages.
- **Content graph.** A polymorphic `entity_mentions` table links every piece of content to every entity it mentions (company, person, country, industry, market, topic). A single query builds `/ar/companies/aramco`.
- **Arabic-aware search** that folds hamza forms, tāʾ marbūṭa and alif maqṣūra on both the query and the stored text.
- **SEO**:
  - XML and Google News sitemaps, plus an RSS feed for each edition.
  - JSON-LD for `NewsArticle` and breadcrumbs.
  - hreflang that only points at translations that exist.
  - JPEG social cards, because some scrapers reject WebP.
- **Video.** Self-hosted video loads nothing until it is needed and shows a real poster frame. A clip with no audio track tells the reader it is silent. YouTube sits behind a click-to-load facade, so the reader's browser makes no third-party request until they click.

### Newsroom
- **A 14-state editorial workflow**: idea → assigned → research → writing → fact-check → editor review → SEO → ready → scheduled → published. Stories can also move to needs revision, on hold, rejected or archived. Every transition goes through one action, `TransitionArticleStatus`, which checks the allowed transitions and the user's permission, fires a domain event and writes to the audit log.
- **A publish gate driven by configuration.** A story cannot go live without all of these:
  - a 2–5 point summary
  - a source with a URL
  - a hero image with alt text
  - a completed fact-check
  - a *"Why does it matter?"* answer
  - a named sponsor, if the story is paid content
- **Roles and policies** for editor-in-chief, editor, writer and fact-checker, with a policy on every resource. **Two-factor authentication** is required for anyone who can publish.
- **Intelligence inbox.**
  - Monitors source feeds, removes duplicates and scores each item for importance.
  - Raw source text stays internal and never reaches the public site.
- **Translation workflow** with a hash-based "outdated" flag and a review state recorded separately for each language.
- **Media library** on S3-compatible storage (Cloudflare R2). Every image is generated as both WebP and JPEG, and uploads are checked by their real MIME type and re-encoded.
- **Newsletter** with double opt-in and a safe unsubscribe link.

### Editorial integrity, enforced in code
- **Market figures are typed in by an editor**, each with a source and an "as of" date. If the date is missing, the whole set disappears rather than looking live. A test fails if a figure is ever hardcoded in a template.
- **Charts don't exaggerate.** Each series is scaled against its own level, so a stable instrument looks stable and the drawn line passes through the values that were entered.
- **Sponsored content is labelled everywhere it appears.** The build fails if a new card template is added without the disclosure badge.
- **Generated illustrations are flagged in the database.** They can't be attached to a story as if they were reportage.
- **Every photograph is credited** to its photographer.

### Performance and accessibility
- **Server-rendered** with Blade and Alpine.js. There is no SPA and no client-side rendering.
- **One eager image per page**, the LCP candidate. Every other image is lazy, and each `srcset` only lists the sizes its box can use.
- **`content-visibility: auto`** on the sections below the fold. The homepage's first load dropped from 30 images and 2 MB to 5 images and 560 KB.
- **Self-hosted, subset fonts** (Readex Pro and IBM Plex Sans Arabic), with `font-display` chosen face by face.
- **Measured colour contrast.** Every brand token's ratio is re-measured by the test suite.
- **WCAG 2.2 targets of at least 24×24**, a visible focus ring on every control, `prefers-reduced-motion` respected, and Western Arabic numerals (0–9) throughout.

---

## Architecture

```mermaid
flowchart LR
    R[Route] --> M[Middleware] --> FR[Form Request] --> C[Thin controller]
    C --> A[Action<br/>one business operation]
    A --> Q[Model / Query object]
    A --> E((Domain event))
    E --> L1[Cache flush]
    E --> L2[Search reindex]
    E --> L3[Audit log]
    E --> L4[Newsletter queue]
    Q --> V[Blade view]
```

- **Action-oriented.** One action per business operation, for example `PublishArticle`, `TransitionArticleStatus` and `IngestSourceItem`. Controllers stay under ~30 lines.
- **Events** handle the side effects of publishing. **Queued jobs** handle anything slow, on Redis with Horizon.
- **Translation by design.**
  - Editorial content: one row per language, linked by `translation_group_id`. A story in another language is often a different story, not a literal translation.
  - Structured data (companies, topics, menus): translation tables, which keep the entity graph intact.
- **Query objects** in `app/Queries` hold complex reads, so models stay small.

### Tech stack

| Layer | Technology |
|---|---|
| Framework | Laravel 12 · PHP 8.4 |
| Public site | Blade · Tailwind CSS 4 · Alpine.js · Vite |
| Admin | Filament 4 (Livewire), custom MASAR theme, RTL |
| Database | MySQL 8 |
| Cache · queue · sessions | Redis · Laravel Horizon |
| Media | Spatie Media Library · Cloudflare R2 |
| Permissions · audit | Spatie Permission · Spatie Activitylog |
| Testing | Pest |
| Hosting target | Ubuntu 24.04 · Nginx · PHP-FPM 8.4 · Supervisor |

### By the numbers

| Actions | Models | Migrations | Blade components | Test files | Tests |
|:-:|:-:|:-:|:-:|:-:|:-:|
| 33 | 39 | 75 | 83 | 116 | **1,169** |

---

## Getting started

**Requirements:** PHP 8.4+ · Composer · Node 20+ · MySQL 8 · Redis with `phpredis`. `ffmpeg` is optional and only needed for the demo video.

```bash
git clone https://github.com/m77mdabdo/masar.git
cd masar

composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate
```

Set the following in `.env`:

```dotenv
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_DATABASE=masar
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
MEDIA_DISK=media
```

Then:

```bash
php artisan migrate --seed   # full demo content in all six editions
php artisan storage:link
php artisan serve
```

Open **`/ar`** for the site and **`/admin`** for the newsroom.

> The test suite runs against a MySQL database named `masar_test`, not SQLite, because native types and composite indexes behave differently there.

---

## Quality

```bash
php artisan test > storage/logs/suite.txt 2>&1   # redirect to a file; piping the output can hang
php artisan masar:decay                           # checks the rendered site for anything that broke quietly
```

The suite also checks the project's rules. The build fails if any of these breaks:

- **Every admin resource has an authorization policy.** The test scans the resources on disk rather than a hand-kept list.
- **Every card template carries the sponsored-content badge.**
- **No hardcoded interface text in public templates**, and every translation key exists in all six languages with the same placeholders.
- **No market figure hardcoded** in a view.
- **No `focus:outline-none`**, and no tracked file over the repository size budget.
- **The login rate limit is tested by trying a sixth attempt and watching it fail**, not by reading the vendor code.

`masar:decay` reads the rendered page through the real cache. It also checks the queue, the core end-to-end flows, and that every public form posts to a route that exists.

---

## Roadmap

| Status | Item |
|:-:|---|
| ✅ | Editorial data model, 14-state workflow and publish gate |
| ✅ | Homepage, articles, categories, entities, opportunities, markets, video |
| ✅ | Six editions: interface, content and admin panel |
| ✅ | Intelligence inbox and source monitoring |
| ✅ | Security: policies everywhere, 2FA, CSP, rate limiting, safe uploads |
| ✅ | WCAG 2.2 accessibility pass and performance budget |
| 🔜 | Native-speaker review of the five non-Arabic editions |
| 🔜 | Meilisearch, once there are about 2,000 published stories |
| 🔜 | Reader accounts and saved stories |
| 🔜 | Reports as their own content type with a cover and download, and issues as real records |
| 🔜 | Corrections as a published mechanism |
| 🔜 | Entity-aware deduplication in the intelligence inbox |
| 🔜 | Podcast, once there are real episodes to fill it |
| 🔜 | Advertising (out of scope for launch) |
| 🔜 | Production deployment |

Each deferred item and the reason it is deferred is listed in **[`docs/DEFERRED.md`](docs/DEFERRED.md)**.

---

## Documentation

| Document | Contents |
|---|---|
| [`docs/ENGINEERING.md`](docs/ENGINEERING.md) | Locked decisions, architecture, domain model and engineering standards |
| [`docs/DEFERRED.md`](docs/DEFERRED.md) | Everything not built yet, and why |
| [`deploy/RUNBOOK.md`](deploy/RUNBOOK.md) | Deployment, backup and restore |

---

<div align="center">

<sub>Screenshots show demo content, and the site labels it as such in its top bar. The market figures are demo figures, not market readings.</sub>

<br><br>

**MASAR · مسار**: from information to opportunity.

© MASAR. All rights reserved.

</div>
