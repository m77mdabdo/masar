# Plan — what is left, sorted

Every deferred item in `docs/DEFERRED.md`, sorted into three lists. The point of
the sort is that the three need different things: the first needs building, the
second needs the world to change, and the third needs nothing and must not
quietly come back.

Read `docs/DEFERRED.md` for the reasoning behind each entry; this file is the
sort, not a second copy of it.

---

## 1. Missing product — build these

Things a reader or an editor would expect and cannot find.

| item | state | what finishing it means |
|---|---|---|
| **Corrections as a published mechanism** | **done 2026-12-08** | `corrections` written only by `RecordCorrection`, its own permission, material corrections above the story, the log at the foot of the policy page, eleven tests. |
| **Reports as their own content type** | **done 2026-12-08** | A page led by the cover, the period and the download; `/{locale}/reports` as the index; the file on a private disk served only as an attachment; the gate refusing a report without either. |
| **Issues as real records** | **done 2026-12-08** | `issues`, `issue_translations` and `issue_story`: a number, a date, a cover, an editor's letter in six editions, and the editor's own order and chapters. The pivot stores the story, not the row. |
| **Article revision history a person can read** | **done 2026-12-08** | A relation manager listing every snapshot, a field-by-field diff, and a restore that snapshots what it replaces and never touches the workflow. |
| **A media library surface** | **done 2026-12-08** | Browse, re-credit, fix alt text, retire — with `media.manage` back behind it. Retiring is refused while the page using the image is published. |
| **Entity-aware deduplication** | **done 2026-12-08** | A veto on the title stage: two headlines naming disjoint known subjects are not one story. The threshold stays at 10, because the veto needs both sides to name something we hold. |
| **Big-story backdrops at the stage's own shape** | specified, not built | The specification — three art-directed frames per backdrop, with the pixel sizes and the share visible at each width — is in `docs/DEFERRED.md`. |
| **An orphan sweep that stays honest** | **done 2026-12-08** | `OrphanSweepTest` holds the other four categories as invariants. On its first run it found six dead Blade components, one of which was the only version reading the right column. |

## 2. Blocked on the real world — leave deferred

Nothing to build; the condition is external and the current behaviour is correct
until it changes.

- **Meilisearch** — the swap point is inside `SearchArticlesQuery` and no caller changes. Trigger: roughly 2,000 published stories. There are 72, and the Arabic-folding LIKE query is the right answer at that size.
- **Podcast** — needs episodes with real audio. Removed from the site rather than left presenting interview articles under a heading promising audio.
- **Native-speaker review of the five translated editions** — needs reviewers. Every edition is public and owner-approved for publication; none is reviewed, the register records exactly that, and every page of an unreviewed edition says so to its reader.
- **Reader accounts** — not built and not scaffolded. The `reader` guard is the first thing to add when they are.
- **Saudi regulator coverage** — measured: no Saudi regulator publishes a machine-readable feed. It is a manual editorial function until one does, and the owner is approaching SPA and Tadawul directly rather than scraping around them.
- **The legal pages' open questions** — operator's legal name and address, governing law, retention periods, the hosting and email providers, whether the measurement cookie needs consent. Each needs the owner's answer, not code.
- **Domain, VPS, email provider, Cloudflare** — everything in deployment waits on these four.
- **A private bucket for report PDFs.** The `documents` disk is local, which deviates from the locked "never store media on the app server" row for one collection and one reason: the media disk is public and an un-re-encoded PDF must not sit at a URL a browser will render. Production wants a private bucket with `MEDIA_DOCUMENT_DISK` pointed at it. Recorded in `docs/ENGINEERING.md` §2 as waiting on the owner's confirmation.
- **The big story's backdrops at the stage's own shape.** The specification is written, with the pixel sizes and the share visible at each width (`docs/DEFERRED.md`). It needs three art-directed frames per backdrop at up to 3840px, which is photography or generated page furniture — not something to invent against the imagery rules.

## 3. Deliberately out of scope — do not build

- **Advertising.** The owner's ruling of 2026-10-27 stands. The schema, `AdServer` and the serving rules are kept because they are expensive to re-derive and cost nothing at rest; the screens that claimed to work were removed. Four things must exist before it comes back, in the order `docs/DEFERRED.md` gives them.
- **Auto-publish anywhere in the intelligence pipeline.** Not built, no flag for it, no TODO for it. Trusted-source automation stops at a draft.
- **Economy as a category.** Never existed in the code; a leftover from the earliest sitemap. Recorded so nobody re-adds it from an old document.
- **A translation engine.** Owner's ruling: nothing is fetched from outside, so the provider seam has only the null driver and a translation is a person's work.

---

## Static analysis

Larastan runs in CI at **level 1, clean**, since 2026-12-08. Level 0 found one
real defect; level 2 is 118 errors and none of them is a defect — they are the
model-annotation gap, measured and grouped in `phpstan.neon` and
`docs/DEFERRED.md`. The way up is a `@property` pass over about 25 models,
derived from each model's own casts and migration.

---

## Deployment and capacity

`.github/workflows/deploy.yml` exists and is **deliberately inert**: with no
`DEPLOY_HOST` secret it says so and stops. It runs after CI passes on main,
behind the `production` GitHub Environment — whose approval is also the owner's
approval for the migrations `deploy/deploy.sh` runs — and it calls that script
rather than reimplementing a second deploy in YAML. There is no automatic
rollback, by decision: the script runs migrations, and re-deploying an older ref
onto a schema that has moved is how a bad deploy becomes lost data.

`docs/CAPACITY.md` records what the box is configured to allow and what has not
been measured. The ceiling that follows from 20 PHP-FPM children is ~130
requests a second at 150 ms, and the figure that actually decides capacity —
the share Cloudflare answers without asking the origin — cannot be measured
from here. `tests/load/public-site.js` is the k6 profile for measuring it on the
first day there is a server.

---

## Order

Corrections first, because the page was making a claim. Then reports and issues,
which are the two places the site renders one kind of thing as another. The rest
are worth a slot each and none of them is a promise to a reader.
