# Security & quality audit — November 2026

Scope: PHP and npm dependencies, application code, configuration and the full test suite.

## Result

| Check | Before | After |
|---|---|---|
| Known-vulnerable PHP packages | 8 packages, 19 production advisories + 1 dev | 0 |
| npm advisories | 38 vulnerabilities | 31 (dev tools only, need a major upgrade — see below) |
| Test suite (after the update) | — | 1169 passed, 1 failed (MariaDB-only, see notes) |

## Fixed

### PHP dependency updates

Each package moved to the newest release of its current line, which is what `composer update <package>` does for a
patch release. Packages with no advisory moved only because an updated package requires the newer version.

| Package | From | To | Why |
|---|---|---|---|
| symfony/http-foundation | 7.4.18 | 7.4.25 | 6 advisories (CVE-2026-135802, CVE-2026-121619, CVE-2026-118514, …) |
| symfony/html-sanitizer | 8.1.6 | 8.1.13 | 4 advisories (CVE-2026-121949, CVE-2026-133756, CVE-2026-121373, …) |
| symfony/routing | 7.4.18 | 7.4.24 | 3 advisories (CVE-2026-118516, CVE-2026-133746, CVE-2026-133754) |
| symfony/http-kernel | 7.4.18 | 7.4.25 | 2 advisories (CVE-2026-123339, CVE-2026-133743) |
| symfony/mailer | 7.4.17 | 7.4.24 | 2 advisories (CVE-2026-133755, CVE-2026-133751) |
| league/csv | 9.28.0 | 9.28.1 | 1 advisory — CharsetConverter - Denial of Service through unbounded buffering of… |
| symfony/mime | 7.4.18 | 7.4.24 | 1 advisory (CVE-2026-45070) |
| symfony/yaml (dev) | 7.4.18 | 7.4.25 | 1 advisory (CVE-2026-123792) |

### npm

`npm audit fix` (no breaking upgrades) cleared 7 advisories. `npm run build` passes.

## Bug fixed: "is this source due?" depended on the database server's timezone

`Source::scopeDue()` compared `last_checked_at` with the database's `NOW()`. Laravel writes timestamps in the app timezone (`Asia/Riyadh`), so on a MySQL server running on UTC every source would be polled about 3 hours late. The same `NOW()` was used for the recency term in `IntelligenceItem::scopeOrderByLiveImportance()`. Both queries now bind the current time from PHP. A new test runs the check with the database session set to UTC: it fails on the old code and passes now.

## Test helper fixed

`admin()` was defined inside `SiteControlPagesTest.php` but `HomepageComposerTest.php` used it too, so that file failed when run alone or in a different parallel process. The helper now lives in `tests/Pest.php`.

## npm: what is left, and why

31 advisories remain (from 38). All of them come from `lighthouse` 12 and `puppeteer` 24, local dev tools used for performance and screenshot checks. They are not part of the production build. Fixing them needs the next major versions (`lighthouse` 13, `puppeteer` 25), which should be upgraded and checked by hand on their own.

## Test run note

One test (`DashboardTest`, most-read articles) fails on MariaDB only, because MariaDB rejects a `GROUP BY articles.id` with other selected columns. MySQL 8, which the project requires (README and `deploy/provision.sh`), accepts it, so no change was made.

## Reviewed, no change needed

- Session cookies are HTTPS-only in production by default.
- No secrets or `.env` files tracked in git.

## After merging

On the server: `composer install --no-dev --optimize-autoloader`, then `php artisan optimize`.
