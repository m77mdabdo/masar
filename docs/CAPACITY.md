# Capacity

What this stack is sized for, what has been measured, and what has not.

**Nothing in the "measured" column has a production number yet, because there
is no production server.** That is the first of the four open items in
`docs/PLAN.md`. Every figure below that is not marked *measured* is a limit
read off a configuration file — arithmetic, not observation — and the point of
writing it down is that the first real run has something to disagree with.

---

## 1. What the box is configured to allow

| limit | value | where it is set |
|---|---|---|
| PHP-FPM children | **20** (dynamic, 4 at start) | `deploy/php-fpm/masar.conf` |
| memory per child | 256 MB; 80–120 MB peak during a GD conversion | same file |
| requests before a child recycles | 500 | same file |
| request terminate timeout | 60s | same file |
| upload | 64 MB, matched in nginx | same file |
| homepage composition cache | 900s, tagged | `config/masar.php` → `cache.homepage` |
| dedup window | 72h | `config/masar.php` → `intelligence.dedup` |

The sizing note in the pool file is the only capacity arithmetic this project
had: 20 children × ~120 MB worst case ≈ 2.4 GB, on an 8 GB box that also runs
MySQL, Redis and Horizon. It is reasonable and it is untested.

**The ceiling that follows from it.** 20 children is the hard concurrency limit
for anything that reaches PHP. At a 150 ms mean response time that is
20 ÷ 0.150 ≈ **130 requests a second**; at 400 ms it is 50. Which of those the
site actually sees depends almost entirely on the next section.

## 2. What never reaches PHP

Most of a news site's traffic is the same handful of pages, and the public site
is server-rendered with no per-reader content above the fold. So the number
that decides capacity is not how fast the application is — it is what share of
requests Cloudflare answers without asking the origin.

That share is **unmeasured**, and it cannot be guessed from here: it depends on
cache-control headers, the proxy configuration, and how often an editor
publishes. `deploy/RUNBOOK.md` has the Cloudflare setup; the measurement is a
production task.

**How to measure it:** run `tests/load/public-site.js` twice, once against the
domain and once against the origin with the proxy bypassed. The gap is the
cache's contribution, and it is the single most useful figure this document
could carry.

## 3. The load profile

`tests/load/public-site.js`, with k6:

    k6 run -e BASE=https://<domain> tests/load/public-site.js

It takes the page mix a news site gets — 40% front page, 30% one story, the
rest a tail across category, search, opportunities, reports and issues — as a
flat background with a spike on top, because that is the shape of the traffic
rather than a ramp. Thresholds, which fail the run rather than print a number:

| threshold | value | why that number |
|---|---|---|
| p95 request duration | < 800 ms | above it, 20 children is the constraint rather than the code |
| failed requests | < 1% | a site that drops one in a hundred drops the one that mattered |
| page failures (200 **and** rendered) | < 1% | a page that renders its own error is still a 200 |

It reads one real article and one real category URL out of `sitemap.xml` at
setup, so it cannot pass by measuring the 404 path, and it **writes nothing**:
no newsletter signups, no search submissions, no admin routes. A load test that
has to be cleaned up afterwards is one that eventually is not.

## 4. What is known to be slow, and is not a capacity problem

- **Homepage LCP.** Recorded in `docs/ENGINEERING.md` §9 as *superseded pending
  a clean re-measure*: 3685 ms and 2053 ms disagree, every page moved by a
  similar amount on the same machine in one session, and neither figure is
  trustworthy until one clean run from the production server replaces the row.
  The reasoning that survives both numbers is that **render delay dominates**,
  which is a front-end problem and not a server one — more PHP-FPM children
  would not move it.
- **Search.** `SearchArticlesQuery` folds Arabic on both sides and runs a LIKE
  query. At 72 published articles that is correct and fast; the swap to
  Meilisearch is triggered at roughly 2,000 (`docs/DEFERRED.md`). A load test
  run against a database with 2,000 stories and no Meilisearch will find this
  before the readers do, and that is the right time to swap.
- **Image conversions.** Inline and non-queued by decision, so an upload holds
  a child for as long as GD takes. It is an editor's request, not a reader's,
  and `pm.max_children` is sized for the peak it causes. If an editorial pass
  ever uploads in bulk, the conversion queue in `config/media-library.php` is
  the lever — not the pool size.

## 5. The first production run, in order

1. Follow `deploy/RUNBOOK.md` by hand once. Nothing below is meaningful before
   `masar:smoke` passes on the server.
2. `k6 run -e BASE=https://<domain>` — the reader's view, through the proxy.
3. The same against the origin, proxy bypassed. **Record both.**
4. One clean Lighthouse run from the server, to replace the LCP row in
   `docs/ENGINEERING.md` §9 rather than argue with it.
5. Put the numbers in this file with the date and the commit they were measured
   on. A capacity figure with no date is a guess that has been written down.
