# Deferred

Everything not built, with the reason. Kept because a thing left out on purpose
and a thing forgotten look identical six months later.

The rule this list enforces: **if a section cannot fill honestly, it does not
ship.** A heading with nothing behind it is a promise to a reader, and padding
content to suit a layout is the same failure pointed the other way.

---

## Podcast — removed from the site

**Removed 2026-09-15.** There is no podcast: no episode model, no audio, no
`podcast` case in `ContentType`, and zero rows that could fill one.

The section existed and was configured to pull `content_type = interview`, so it
presented interview articles under a heading promising audio. That is worse than
an empty section, because it looks filled.

Gone from the enum, the homepage view, the seeder and any existing layout (a
migration deletes the rows, since a surviving row would throw on the enum cast).

**To bring it back:** an episode model with real audio, a player that respects
`preload="none"` and a real poster, and at least enough episodes to fill the
section. Add the section back with the podcast, not before.

## Economy as a category — struck

Never existed in the code; a leftover in the plan from the earliest sitemap,
before the Saudi focus was locked. The six pillars are business, global,
insights, saudi, startups, stories, and the launch three are **saudi, business,
insights**. Nothing to remove — recorded so nobody re-adds it from an old
document.

## Reports — built 2026-12-08

**Was:** `content_type = report` with 8 published articles, rendered by the
article template. No cover, no download, no page shape of its own — honest, and
not the product a report should be.

**Now:** a report keeps its article URL and gets a page of its own, led by the
cover, the period it covers, its length and the download. `/{locale}/reports`
lists them by cover. The publish gate refuses a report with no file and no
cover, because the page promises both.

Three decisions, each recorded in docs/ENGINEERING.md §4:

- **Three columns on `articles`, not a `report_details` table.** The deciding
  reason is translation: every edition is its own article row, so
  `report_period` is per-edition for free. A detail table would have needed its
  own translation story for three columns used by one content type.
- **The article URL stays.** Moving eight published reports to `/reports/{slug}`
  would have meant two URLs for one document, redirects, and a canonical to keep
  in step with them — for a path segment no reader reads.
- **The file lives on a private disk** (`documents`), and the only route to its
  bytes is the download controller, which serves it as an attachment with
  `nosniff` and a sandbox policy. On the public media disk it would also sit at
  a URL a browser would render, and `App\Rules\SafeDocument` does not sanitise a
  PDF — it refuses one carrying known-active content, which is not the same
  thing and is documented as not the same thing.

**Still open:** production. The `documents` disk is local; an object-storage
deployment needs a private bucket (or a second R2 disk) and `MEDIA_DOCUMENT_DISK`
pointed at it. Nothing else about the feature changes.

## Issues — built 2026-12-08

**Was:** `/issues/{slug}` resolved a featured `Topic`, took the newest article
as the cover and grouped the rest by category as "chapters". It filled and it
read correctly, and nothing on it could be decided: no number, no date, no cover
of its own, no editor's letter, and an order that was whatever "newest first"
produced.

**Now:** `issues`, `issue_translations` and `issue_story`. An issue has a
number, a slug, a date, a cover, an editor's letter in six editions, and an
ordered set of stories grouped into chapters an editor names. `/issues` lists
them; the front-page band and the newsletter archive read the newest live one,
and render nothing when there is none.

Three decisions:

- **The pivot stores `translation_group_id`, not `article_id`.** Articles are
  one row per locale, so a pivot on the row would have to list all six and an
  issue built in Arabic would be empty in English. The group is the story; each
  edition renders its own row, and a story with no row in this edition is
  absent — the fallback policy everywhere else on the site.
- **An issue is structured data, not editorial content** (docs/ENGINEERING.md
  §4): issue 3 is issue 3 in every edition and only its words change, so it
  keeps one row and many translation rows.
- **Composing an issue is gated on `homepage.manage`, not
  `article.update.any`.** It is the same act as composing the front page. An SEO
  specialist may edit every word of a story and has no business deciding what
  the magazine leads with.

Featured topics kept their page at `/topics/{slug}`, where they always
belonged.

## English content

`en` is configured with `enabled => false` and `/en` returns 404. The locale
architecture is real and used throughout — translation tables, `translation_group_id`,
hreflang. There is no English content and no way to reach it.

**Deliberate:** an English version of an Arabic story is rarely a translation. It
is a different headline and often a different angle, which is why the schema
models it as a separate row rather than a translated column.

## Reader accounts

Not built and **not scaffolded** — there is no `reader` guard in
`config/auth.php`, contrary to what docs/ENGINEERING.md §2 claimed until an audit checked.
When they are built, the guard is the first thing to add.

## Entity-aware deduplication — built 2026-12-08

The intelligence title stage uses SimHash over headlines, and it is known-weak
by measurement rather than suspicion: two different companies' results score 7
apart while a genuine rewrite of the same story scores 20. No threshold
separates the classes.

**Built.** `Deduper::differentSubjects()` vetoes a title match when both
headlines name known entities and the sets are disjoint: أرامكو vs سابك at
distance 7 — inside the threshold and closer than most genuine rewrites — is no
longer a duplicate. `DedupTest` pins that pair, the rewrite about the same
company that must still flag, and the unknown-subject pair that must still be
judged by distance.

**It vetoes, it never matches**, and the threshold stays at 10. The veto needs
*both* headlines to name something this system already holds; EntityMatcher
infers nothing, so most of the corpus is still judged by distance alone.
Raising the threshold on the strength of the veto would let exactly those false
positives back in, and would need a fresh measurement against headlines whose
subjects we hold.

A partial overlap is deliberately not a veto: a story about an acquisition
names both companies, and the follow-up may name only one.

Evidence and the three labelled pairs are in `config/masar.php`.

## Saudi regulator coverage

**Measured, not assumed:** no Saudi regulator publishes a machine-readable feed.
SPA has no RSS at any path, Tadawul's own `robots.txt` returns 403, CMA
redirects, and GASTAT, the Ministry of Finance and Vision 2030 have nothing at
any conventional path or in autodiscovery.

So **regulator coverage is a manual editorial function, not an automated one** —
a person with a browser and a checklist. The intelligence pipeline covers what
publishes feeds, which today means newspapers and foreign institutions. Do not
let a later reader assume the inbox watches the regulators.

Owner is approaching SPA and Tadawul directly about access rather than scraping
around them.

## Larastan above level 1 — the annotation pass (2026-12-08)

Larastan runs in CI at **level 1, clean**, and that is the gate. Level 0 found
one real defect on its first run on this codebase: the media smoke check read
`env('R2_ACCESS_KEY_ID')` and the three beside it, which returns null once
config is cached — so the one check whose job is to say whether the object
store is configured would have reported it missing on a correctly configured
server. Fixed to read the config keys the disk itself reads.

**Level 2 is 118 errors and not one of them is a defect.** Measured, grouped by
what the analyser actually said:

| count | identifier | what it is |
|---|---|---|
| 64 | `property.notFound` | `$revision->snapshot`, `$block->data` — a relation returns `Model`, and `Model` has no such property |
| 32 | `method.nonObject` | "Cannot call `isPublishable()` on string" — an enum cast is invisible to the analyser, which sees the column type |
| 16 | `method.notFound` | `withTrashed()`, `orderByLiveImportance()` — scopes and trait methods on a generic `Builder` |
| 5 | `property.nonObject` | `$status->value`, for the same reason |

Levels beyond: 157 at level 3, 288 at 4, 332 at 5, 576 at 6 — the same four
shapes, multiplying.

**What reaching level 2 needs:** a `@property` block on every model, derived
from that model's own `casts()` and its migration, plus `@return` generics on
the custom scopes. Mechanical and verifiable — each line is a statement the
schema already makes — and about 25 models of churn, which is why it is its
own pass rather than mixed into a change that does something else.

**What it must not become:** level 8 reached by asserting types nobody checked.
An annotation is a statement about the code, and a wrong one is worse than no
analysis at all.

## Pint has never been run across the repository — resolved 2026-12-08

The engineering rules list "Pint reports 0 issues" as part of the definition of
done. The first CI run put that to the test: `vendor/bin/pint --test` fails on
28 test files, every one of them predating any change in this branch, mostly on
`fully_qualified_strict_types` and `ordered_imports`.

So the gate was never met and nobody knew, because nothing ran it. CI now checks
only the files a branch touches, which holds new work to the standard without
reporting a backlog as if it were a regression.

**Done.** The scoped gate turned out to be worse than either alternative: it
held a branch to the standard for files it had merely added a line to, so the
audit branch inherited 23 issues in code it did not write, while the rest of
the tree stayed unformatted and unreported.

So the CI step now runs Pint over the whole tree in fix mode, fails while any
PHP file is unformatted, and uploads the diff — the patch is the commit that
clears it. The one-off formatting commit it produced changes nothing but
whitespace, import order and fully-qualified names, and is kept separate from
every change around it.

## Article revision history — readable since 2026-12-08

`CreateArticleRevision` has run before every article save since the CMS was
built, and the snapshot it stores is sound: title, subtitle, summary, the four
questions, the body and the blocks. Nothing in the panel can read one.

There is no revision resource, no relation manager, no page, no action and no
route. `ArticleRevision` is referenced by the writer, by the model relation and
by the demo purge command, and by nothing else. The comment at the write site
said "so a bad edit is recoverable", which was a promise the panel could not
keep; it now says what is actually true and points here.

Kept rather than removed, because the snapshot is the only record of what a
story said before an edit, and it costs one row per real change — a dirty check
was added at the same time, so a no-op save no longer writes a full copy.

**Built, as specified.** `RevisionsRelationManager` on the article's Edit page
lists every snapshot by date, author and note, and says of each whether it
differs from the article as it stands. `compare` renders the diff field by
field, changed fields first, through `App\Support\RevisionDiff` — blocks and
sources as readable lines rather than JSON. `restoreRevision` is authorised by
`ArticlePolicy::update`, which also means a writer cannot restore a story past
editorial review.

The care the restore needed, resolved rather than deferred:

- **It snapshots the state it replaces first**, with a note naming the revision
  being restored. A wrong restore has a way back.
- **It never writes `status` or `published_at`.** `status` is written only by
  `TransitionArticleStatus`; the snapshot never held it, and the restore does
  not either. The worse-outcome case — a restore carrying a published story
  backwards through the pipeline — cannot happen rather than being avoided by
  care.
- **Blocks and sources are replaced wholesale, not merged.** A merge would have
  to know which of two orderings an editor meant, and it does not.
- **The publish gate is re-evaluated afterwards**, because the summary and the
  sources are gate rules and a restore can change the answer.

## Meilisearch

`SearchArticlesQuery` folds Arabic on both sides and runs a LIKE query. The swap
point is inside that query object and no caller changes. Trigger: roughly 2,000
published articles. There are 72.

## Read-time importance scoring

`intelligence_items.importance` stores a value whose recency component decays
against `now()`, so every score freezes an item's age at ingest and the recency
weight effectively does nothing — a third of the corpus drifted in a day.
`masar:reclassify` re-derives it. **Done 2026-09-15** in the Day 5 slot:
`liveImportanceScore()` computes recency at read time, `scopeOrderByLiveImportance()`
sorts on it in SQL, and the stored components stay for auditability. Left here
because the stored column is still what `masar:reclassify` writes and a reader of
that column alone would still be reading a frozen number.

## Ads — out of launch scope (owner's ruling, 2026-10-27)

**Not part of the launch. The parts that claimed to work were removed; the
expensive-to-rederive parts were kept.**

Why: on 2026-10-27 the system had three pieces claiming ads worked and none of
them did anything — `ad_placements`, `ad_campaigns` and `ad_creatives` all held
zero rows, the admin had a campaign list screen with no create or edit, and
`masar:flush-ad-impressions` ran every five minutes flushing a buffer no page
could write to, because `x-ads.slot` was referenced by no template. Each is the
"looks alive and is not" pattern this project keeps paying for.

**Removed:** the `Ads` Filament resource (`AdCampaignResource` and its list
page), the `masar:flush-ad-impressions` command and its schedule entry.

**Kept, deliberately:** the three migrations and models, their factories,
`AdServer` (placement lookup, Redis-buffered impressions, a failure path that
never reaches the reader, and `flush()`), `AdClickController` and its route —
which 404s while no creative exists — the `x-ads.slot` component, and
`tests/Feature/SiteControl/AdsTest.php`. The schema and the serving rules are
the expensive part to re-derive and cost nothing at rest.

**To turn it back on**, in this order, and not before all four exist:

1. A campaign resource with create and edit, and a creative editor under the
   campaign: placement, image through the media library, Arabic alt text,
   destination URL, start and end.
2. At least one placement, seeded or editable.
3. `x-ads.slot` called from the templates meant to carry one, each covered by a
   test that renders the page with a running campaign and finds the ad.
4. The flush command and its schedule entry restored — `AdServer::flush()` still
   does the work — with a test that buffers impressions and watches them land.

The scope ruling from before still holds when it returns: no targeting, no
bidding, no reporting beyond impressions and clicks.

**The split worth naming.** The revenue feature is not built. The *editorial
commitment* around it is, and is tested: a sponsored article cannot publish
without a named sponsor; the «محتوى مدعوم» label is a component that takes no
flag from its caller and appears on every one of the six card weights, enforced
by a file-level test; the label cannot be removed after publication
(`DisclosureCannotBeWithdrawn`, five tests); and every ad link carries
`rel="nofollow sponsored noopener"`. Everything we promised a reader about paid
placement is real. What is missing is the part that would make us money.

## WCAG 2.2 target size — resolved 2026-09-16

**Was:** metadata links were given a 24px minimum height with vertical padding
only, so the line did not visibly change, and it was accepted rather than fixed.
That note understated it: the Day 6 pass measured every tab stop on three pages
and found **thirteen** targets under 24×24 on the desktop homepage alone,
including the site search icon at exactly 16×16 and the hamburger — the only
route to the rest of the navigation — at 22px wide, two pixels short.

**Now zero**, on the homepage at both viewports and on the article page. The
pattern throughout was `inline-flex min-h-6 items-center` rather than more
padding: the target grows to 24px while the text stays on its existing centre
line, so nothing in the design moves. The rows these links sit in were already
48px tall, which is why it cost nothing.

One target is unchanged by decision, not oversight: nothing. Every link measured
now clears it.

## Homepage LCP

Recorded in docs/ENGINEERING.md §9 as **superseded pending a clean re-measure**. The
3685 ms figure and the 2053 ms re-measure disagree, and every page moved by a
similar amount on the same machine in one session, so neither is trustworthy
until one clean run from the production server replaces the row. The reasoning
stands: render delay dominates and the remaining levers cost design.

## The 72-article floor

A full homepage needs 72 published articles; the layout's appetite is 70. Below
that, sections under-fill. Recorded because it is a constraint on demo content,
not a bug.

## Corrections as a mechanism — built 2026-12-08

**Was written as a promise and never built.** The corrections page described appending a
correction line to the article carrying the old wording, the new wording and the
date, and lifting a material correction to the top of the piece. None of it
exists: no `corrections` table, no column on `articles`, no component, nothing
rendered. The page was rewritten on 2026-09-16 to describe what we do rather
than what the system does.

This is a real gap in the trust model, not a cosmetic one. A correction that
lives inside the body text is invisible to a reader who read the article before
it was made, invisible to a reader comparing versions, and invisible to anything
that could list what we got wrong. The partial substitute now in place is the
last-updated date in the byline, which was already stored in
`articles.updated_content_at` and surfaced only to crawlers.

**Built, as specified.** `corrections` (article, what it said, what it says now,
why, who, when, material or not), written only by `RecordCorrection` and only
on a published story — correcting a draft is editing, and a log entry for a
mistake no reader saw makes the log less honest, not more. Its own permission,
`article.correct`: someone who may edit every word of a published story
(`article.update.any`, which the SEO role carries) may not announce that the
publication got it wrong. One component, two placements — above the piece when
material, at its foot otherwise — and the log at the foot of the corrections
page, paginated, this edition's stories only.

Two things stayed out, each a decision rather than an omission:

- **A correction belongs to one article row, so to one edition.** A factual
  error corrected in Arabic is corrected again on each translation. That is
  already true of the body text that carried the error, so nothing new is
  asymmetric; a correction that fanned out across editions would be publishing
  Arabic wording on an English page.
- **Nothing is seeded, and the log starts empty.** An invented correction is an
  invented admission of error. The surface is proved by
  `tests/Feature/Public/CorrectionsTest.php` and by recording a real one from
  the panel, not by demo rows.

## Orphaned policy methods

`ArticlePolicy::factCheck()`, `::publish()` and `::seo()` all had zero callers
outside their own tests. All three now have real ones — the fact-check
transition, the publish button's disabled state, the SEO tab's visibility — and
`tests/Feature/Filament/PolicyReachabilityTest.php` drives the panel rather than
the policy, because a policy unit test passes whether or not anything invokes
the policy.

**Deferred:** there is no automated guard against the *next* orphan. The sweep
that found these was a grep, run by hand. A test that walks every policy class,
skips Filament's standard CRUD verbs, and fails on a custom method with no call
site in `app/`, `resources/` or `routes/` would make it permanent. Worth doing;
not worth the Day 6 slot.

## A test that keeps the orphan sweep honest — built 2026-12-08

`tasks/ORPHAN-SWEEP.md` found four real orphans across eleven categories, by
greps run by hand. Exactly one of those categories now has a test behind it:
`PanelAccessTest` fails on a Filament resource with no gate.

**Built.** `tests/Feature/OrphanSweepTest.php` holds the other four as
invariants, each with an allow-list whose entries carry a reason: a policy
method with no caller, an Action with no caller, a Blade component nothing
renders, a permission nothing checks.

It found six dead components on its first run — the category the sweep had
flagged and nothing guarded. Five were deleted (`ui/link`,
`article/explore-card`, `data/stat`, `data/market-row`,
`entity/company-card`), each one duplicated in spirit by a live template with
its own deliberate shape. The sixth was the finding: `entity/person-card` was
the only version that read the right column. The team page's hand-rolled copy
read `role`, which is not a column on `person_translations` — the column is
`title` — so no one's title had ever rendered on that page. The page now
renders the component.

`x-ads.slot` stays on the allow-list, with the ads ruling as its reason.

## A media library surface — built 2026-12-08

`media.manage` was a permission held by four roles and checked nowhere, because
there is no media library resource — uploads happen inside the article form and
are gated on editing the article. The permission is removed rather than left as
a promise.

**Built**, and `media.manage` is back with something behind it: the designer
and the two editor roles hold it. Browse what we hold, see what each image
illustrates, fix a credit or alt text without opening the article, and retire
one.

Two things it deliberately does not do:

- **It creates nothing.** An image arrives attached to the thing it
  illustrates, and a media row with no owner is a file nothing renders.
- **It does not replace the bytes under a record.** That would change every
  rendition and every page using the image at once; replacing a photograph is
  an upload on the owning record.

The useful filters are the operational ones: **no alt text** and **no credit**.
The publish gate asks about an article's hero alt text and nothing else, so an
inline image with none passes every check the project has — and this is the
only place it can be found.

Retiring is refused while the thing the image illustrates is published
(`MediaPolicy::delete()` → `Media::belongsToPublishedContent()`): a published
article's hero or a live issue's cover would leave a hole on a page, and nothing
else in the panel would say why.

Social and video stay read-only. Neither has a surface of its own yet, and a
permission is granted when something behind it exists — which is the whole
reason this entry was here.

## Footer links stored as literal URLs — checked since 2026-12-08

The footer's «المنصة» column is a database menu whose items store `/ar/about`,
`/ar/team`, `/ar/advertise` as literal strings rather than route names. Change a
route and the footer points at a 404 with no failure at build, test or request
time — and no `route()` grep will ever show those pages as linked.

**The checker is built** (`tests/Feature/Public/MenuLinksTest.php`), which is
the cheaper of the two fixes this entry named and covers more: it walks every
menu item carrying a relative URL, seeded or typed into the navigation manager,
and fails on a 404. A second test proves it can fail, because a checker that
only ever passes is indistinguishable from one that does not run.

**The route-name column is still the better answer** and is still deferred: a
checker tells you the link broke, where a route name means it cannot. Until
then the links are watched rather than trusted.

## Big-story backdrops at the stage's own shape (specified 2026-10-28, Task 2.11)

The owner asked for the whole image, not a crop. For article photographs that
cannot happen: they have their own shape, and `cover` on a different stage
cuts the overflow. The two lead-slide backdrops can, because they are
generated page furniture rather than reportage. They have not been regenerated.
This entry is the specification.

**What they are now.** `public/images/home.jpg` is 1800×1014 (1.775:1) and
`home-dusk.jpg` is 1893×831 (2.278:1). Each is one frame for every viewport.

**Why one frame cannot do it.** The stage's shape runs from portrait to wide:

| width | 375 | 430 | 768 | 1024 | 1280 | 1440 | 1920 | 2560 |
|---|---|---|---|---|---|---|---|---|
| stage | 375×796 | 430×770 | 768×738 | 1024×580 | 1280×664 | 1440×720 | 1920×860 | 2560×860 |
| ratio | 0.47 | 0.56 | 1.04 | 1.77 | 1.93 | 2.00 | 2.23 | 2.98 |

A single frame matches exactly one of these. A frame at the widest of the seven,
2.233:1, shows 100% at 1920, 79% at 1024 and **21% at 375**. That is no better
on a phone than the current dusk image, because widening the frame for desktop
is what makes the phone crop worse. On a 1440×900 Mac with browser chrome the
stage is 1440×676 (2.13:1).

**The job.** Art-directed sources in one `<picture>`, each composed with the
arched tower at the focal point already used:

| range | frame | pixels (2× DPR) | visible at rest across the range | at drift start 1.04 |
|---|---|---|---|---|
| < 768 | 1:2 portrait | 1290×2580 | 89–94% | 83–87% |
| 768–1023 | 1:1 | 2048×2048 | 96% at 768 | 89% |
| ≥ 1024 | 2.25:1 | 3840×1707 | 79% at 1024 → 99% at 1920 | 72% → 92% |

- **Desktop.** If 1024 matters more than 1920, use 2.0:1 (3840×1920) instead:
  88% at 1024 and 90% at 1920. Past 1920 the stage keeps widening while its
  height is capped at 860, so ultra-wide screens lose the top and bottom whatever
  is chosen.
- **Resolution.** The dusk source, at 1893px wide, is already under a 2× desktop
  screen's 3840. `ImageLibrarySeeder` normalises to a 2400px master; the desktop
  frame needs that raised, or a conversion at 3840.

**What it touches.**
- A `<picture>` with `media` sources in `big-story.blade.php`: `responsive-image`
  offers one image at several widths, not several frames.
- Three media records per backdrop, or three conversions of one record.
- New `focal` custom properties.
- The contrast table in docs/ENGINEERING.md §2, re-measured, because the ground under the
  text changes.

The rules on illustrative media stand unchanged: `is_illustrative`, credited
«صورة تعبيرية», alt text that names no city.

**Article photographs.** Out of scope for this fix by nature. The share of
each one visible at each width is in docs/ENGINEERING.md §2. The two clipped subjects
found in Task 2.11 are a per-image focal-point fix, not a stage fix:
- slide 2's right-hand tower at 768;
- slide 3's notebook on phones.

That needs a focal point per article image, which the stage does not have
today: every article slide takes `50% 40%`.

## Six editions — what is not done yet (2026-10-28)

The six-edition foundation shipped: registry, routing, interface strings in
all six, the switcher, valid-only hreflang and sitemap, per-edition identity,
structured labels, the translation workflow and its gate. What is left, measured:

- **The admin panel's own labels — done 2026-10-29 (owner's ruling revoked the
  deferral).** 798 literals across the panel, actions, notifications and
  exceptions, and the admin views, are in six languages: 596 strings in
  `lang/admin/{code}.json`. Kept Arabic on purpose, as data or stored records:
  the transliteration and folding tables, the importance scorer's stored
  rationale, audit descriptions (presented localized), console output.
- **Per-edition settings in the admin — done 2026-10-29** for tagline,
  descriptor and the default SEO description. Market labels and values are
  translated through the `market.translations` setting (seeded); there is no
  admin form for it yet, so a new Arabic label renders marked `lang="ar"` in
  the other editions until the map is extended.
- **Database content — done 2026-10-29, machine-assisted, owner-authorised.**
  Every published story (83), entity record (71), opportunity (19), image
  alt and credit, byline and market label exists in all six editions
  (`masar:translations:coverage`). None of it has been reviewed by a native
  speaker. Company and person names were transliterated by the same pass,
  not by an editor; a person should check them first, because a proper noun
  spelled wrongly is a factual error rather than a style one. Chinese keeps
  Western digits with Chinese units («40 十亿里亚尔»), which is
  understandable but not idiomatic («400亿») — corrected 2026-10-29: amounts
  are grouped in 亿/万, values unchanged. Names: every Hindi, Urdu and Chinese
  spelling of the demo companies, people and sponsors still wants a person
  (no record exists beyond the Latin slug); see the localization audit.
- **New content after the seed.** A story written today in Arabic has no
  translation until someone makes one: the provider seam has only the null
  driver, so `CreateTranslationDraft` produces an untranslated draft for a
  person to write. The content dictionaries are a one-time import, not a
  pipeline.
- **Cross-edition listings.** An edition lists only its own stories. Today
  every edition carries all 83; a story published later in Arabic only is
  absent from the other five until it is translated. A card showing the
  original, labelled and linking to it, was considered and not built.
- **Re-translation when a published original is edited.** Automatic
  re-runs hang off (re)publication; an edit to a live article raises no
  event, so its translations are flagged outdated on the article page and
  re-run by a person.
- **A translation engine.** None, by ruling. Cost tracking is the
  provider's own `billedCharacters` in the activity log, so it reports
  nothing today.
- **Self-hosted faces for Nastaliq, Devanagari and Han.** System faces by
  ruling (nothing fetched from outside). Rendering then depends on the
  reader's platform; Windows without Urdu Typesetting falls back to naskh.

## Interface translation review — counts (2026-10-29, from `translation_reviews`)

All six editions are public and **owner-approved for publication** (recorded
with `masar:translations:authorize-publication`, by the owner's directive of
2026-10-29). None has been reviewed by a native speaker; that is a separate
status and is still pending. Counts are strings (keys), across 10 files per
edition (9 groups + the framework JSON), re-approved for publication after
the localization pass of 2026-10-29 changed the files.

| edition | strings | untranslated | publication | linguistic review | reviewed | pending |
|---|---|---|---|---|---|---|
| ar (source) | 531 | — | owner approved | source | — | — |
| en | 531 | 0 | owner approved | pending | 0 | 531 |
| fr | 531 | 0 | owner approved | pending | 0 | 531 |
| hi | 531 | 0 | owner approved | pending | 0 | 531 |
| ur-pk | 531 | 0 | owner approved | pending | 0 | 531 |
| zh-hans | 531 | 0 | owner approved | pending | 0 | 531 |

Record a native review after reading a file:
`php artisan masar:translations:approve fr site.php --reviewer=<email>`.
Any later change to a file voids both its publication approval and its review.

## Found in the 2026-10-29 sweep, not built

- **Privacy, terms and cookie pages — built 2026-10-29**, describing only what
  the code does. Not stated because nobody has decided them; **the owner must
  confirm before relying on these pages legally:** the operator's legal name,
  registration and address; a contact address for privacy requests (the pages
  point to the contact page, whose addresses are settings and currently empty);
  the governing law and jurisdiction (e.g. whether Saudi PDPL applies, and how);
  retention periods for subscribers, web-server logs and 404 records; the
  hosting provider and its region; the email provider; whether the measurement
  cookie (`masar_vid`) needs consent under the applicable law — there is no
  consent banner; and a minimum-age statement, if any.
- **The weekly newsletter itself.** Subscription, confirmation and
  unsubscribe work; nothing composes or sends an issue. The pages now say so.
- **Re-encoding uploads — done 2026-10-29** (`App\Rules\SafeImage` on all
  seven upload fields).
- **Content-Security-Policy — public site done 2026-10-29.** Remaining:
  `'unsafe-eval'` for Alpine's standard build (the CSP build would remove it,
  at the cost of rewriting every `x-data` as a registered component), and the
  admin panel, which runs its own middleware stack and is covered only by the
  nginx headers. HSTS waits for the domain cutover.
- **`config:cache` in the deploy — kept off, decided 2026-10-29.** The owner
  allowed it only if config is regenerated whenever it changes. It would also
  null `env('TRUSTED_PROXIES')` in `bootstrap/app.php`, silently dropping
  Cloudflare trust. Reasons in `deploy/RUNBOOK.md`.
- **First question above the CTA on phones.** Measured at 375×667: the CTA
  sits at 526–572 and the first question at 620–690, so a grid `order` that
  puts the question first would start it at 526 — 94px earlier, fully visible. Not implemented,
  pending approval. Landscape phones (844×390) show it 203px below the fold.
