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
| **Article revision history a person can read** | not built | The snapshots have been written before every save since the CMS was built and nothing in the panel can read one. The restore is the part that needs care: restoring a body without its blocks, or across a status change, is worse than the bad edit. |
| **A media library surface** | not built | Browse, replace, re-credit, retire an image without opening every article that uses it. `media.manage` was removed rather than left as a promise, and comes back with this. |
| **Entity-aware deduplication** | not built | The intelligence title stage uses SimHash over headlines and is weak by measurement, not suspicion. The replacement is named and the extractor exists (`EntityMatcher`). |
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

## 3. Deliberately out of scope — do not build

- **Advertising.** The owner's ruling of 2026-10-27 stands. The schema, `AdServer` and the serving rules are kept because they are expensive to re-derive and cost nothing at rest; the screens that claimed to work were removed. Four things must exist before it comes back, in the order `docs/DEFERRED.md` gives them.
- **Auto-publish anywhere in the intelligence pipeline.** Not built, no flag for it, no TODO for it. Trusted-source automation stops at a draft.
- **Economy as a category.** Never existed in the code; a leftover from the earliest sitemap. Recorded so nobody re-adds it from an old document.
- **A translation engine.** Owner's ruling: nothing is fetched from outside, so the provider seam has only the null driver and a translation is a person's work.

---

## Order

Corrections first, because the page was making a claim. Then reports and issues,
which are the two places the site renders one kind of thing as another. The rest
are worth a slot each and none of them is a promise to a reader.
