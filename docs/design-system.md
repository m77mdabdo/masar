# MASAR — the design system as built

A reference for the design system that is actually in the repository at
`/home/claude/m77mdabdo/masar`, read from source on 2026-12-07. Everything below is
quoted from the files. Where a value is wrong or contradicted elsewhere in the repo, it
is still recorded here as it is, and the contradiction is listed in **INCONSISTENCIES**
at the end.

The app could not be run, so nothing here is a screenshot measurement. Contrast ratios
marked **(verified)** were recomputed from the hex values using the WCAG 2.x relative
luminance formula; ratios marked *(recorded)* are quoted from code comments without
independent confirmation.

**Where the system lives**

| Thing | File |
|---|---|
| Tokens (colour, families, body size) | `resources/css/app.css` lines 22–68 (`@theme`) |
| Base element styles, per-script type | `resources/css/app.css` lines 70–175 (`@layer base`) |
| Custom utilities (ratios, scrims, bidi) | `resources/css/app.css` lines 177–574 (`@layer utilities`) |
| Article prose | `resources/css/app.css` lines 583–637 (`@layer components`) |
| `@font-face` + metric fallback | `resources/css/masar-fonts.css` |
| Font binaries | `public/fonts/*.woff2` (11 files) |
| Component library | `resources/views/components/` (83 files) |
| Page shell | `resources/views/components/layout/public.blade.php` |
| Aspect ratios (PHP side) | `app/Support/AspectRatio.php` |
| Image candidate widths | `config/masar.php` lines 557–566 |
| Locale/script registry | `config/masar.php` lines 28–44 |
| Admin theme | `resources/css/filament/admin/theme.css` |
| Project rules | `docs/ENGINEERING.md` §2 (tokens), §5 (RTL, a11y, imagery), §6 (conventions) |

There is **no `tailwind.config.js`**. Tailwind CSS 4.3 is configured CSS-first through
`@theme` in `app.css` and wired by `@tailwindcss/vite` in `vite.config.js`. Automatic
content detection is switched off (`@import 'tailwindcss' source(none)`, app.css:9) and
three explicit sources are declared instead — `../views`, `../js`, `../../app/View`
(app.css:12–14) — because detection was pulling class names out of `docs/ENGINEERING.md`
and the test files into the public bundle (app.css:1–8).

---

## 1. Colour

### 1.1 The tokens

All seventeen are declared in one `@theme` block, `resources/css/app.css:22–68`. Tailwind
v4 turns `--color-x` into `bg-x` / `text-x` / `border-x`, which is how templates reach
them. Ratios in the "Recorded" column are the figures written in the code comments; every
one of them is correct **(verified)**.

| Token | Value | Line | Recorded ratios | Role in the code |
|---|---|---|---|---|
| `--color-g-950` | `#001D17` | 27 | cream 15.79 · mint 7.63 · gold 7.32 · coral 6.98 | Darkest brand ground: overlay cards, hero sections, the article hero, the issue cover, the opportunity feature. Also the scrim colour (`rgb(0 29 23 / …)`). |
| `--color-g-900` | `#002E24` | 28 | cream 13.25 · mint 6.40 · gold 6.14 · coral 5.86 | Primary. Newsletter band, key-numbers band, primary button fill, circular arrow chips, explore card. |
| `--color-g-700` | `#0F4A3B` | 29 | 9.09 on cream | Link colour in prose, hover state of the primary button, the Arabic half of the wordmark. |
| `--color-g-600` | `#14614C` | 30 | 6.60 on cream · 7.38 on white | The focus ring. Positive/rising figures on light grounds. Hover borders. Category eyebrows on small cards. |
| `--color-mint` | `#7FB69A` | 31 | — (2.07 on cream, 7.63 on g-950, stated at lines 44–46) | Accent. Dark grounds only. Never a button fill (`ui/button.blade.php:3`). |
| `--color-cream` | `#F5F2E9` | 32 | — | The page. `body` background (app.css:86) and `<body class="bg-cream">`. "Warm ivory". |
| `--color-line` | `#E4DFD1` | 33 | — | Every hairline, every card border, placeholder image fill, divider, icon-chip ground. |
| `--color-ink` | `#0D1C17` | 35 | 15.69 on cream | Body text. "Very dark green rather than black." |
| `--color-gold` | `#C9A063` | 36 | 7.32 on g-950 (line 27) | **Fill only.** Badge grounds, borders, the big story's numerals, the opportunity block's dot. |
| `--color-gold-ink` | `#8A6526` | 39 | 4.73 on cream · 5.29 on white | Gold **as text on a light ground**. Sponsored flag, summary numerals, error-page kicker, falling figures, deadlines. |
| `--color-ink-3` | `#5E6A63` | 41 | 5.05 on cream | Tertiary text: metadata, timestamps, captions, blurbs. |
| `--color-mint-2` | `#A8D4BC` | 47 | 10.78 on g-950 | Ticker instrument labels. Band foreground only. |
| `--color-coral` | `#E98880` | 48 | 6.98 on g-950 | Falling figures **on the dark band**. Form errors on the newsletter band. |
| `--color-coral-ink` | `#B23A30` | 53 | 5.30 on cream · 5.93 on white | Coral as text on a light ground. Form errors on the page. |
| `--color-g-850` | `#0A3D30` | 56 | — | "One step lighter than the band, for the cell that terminates it" — the ticker's "market pulse" link. |
| `--color-band` | `#04110D` | 60 | — | The market ticker. "The darkest surface on the page." |

Checked independently, the two light-ground accent traps the comments call out are real:
`--color-mint` is **2.07:1** on cream and `--color-gold` is **2.16:1** on cream
**(verified)** — both fail AA as text, which is exactly why `--color-gold-ink` and
`--color-coral-ink` exist.

### 1.2 The rule that keeps accents honest

`docs/ENGINEERING.md` §6 (line 527): a component that uses `text-mint` or bare `text-gold`
must carry a `{{-- contrast-safe: … --}}` comment naming the ground it sits on, and the
test suite fails an unexplained use.

**This rule holds.** All nine files that use a bare mint or gold foreground carry the
annotation, and five more carry it defensively:

| Annotated | Uses bare mint/gold |
|---|---|
| `article/byline.blade.php:2` | yes (`:35`, `tone=dark` only) |
| `article/card-overlay.blade.php:2` | no (defensive) |
| `article/dark-card.blade.php:2` | yes (`:25`, `:38`) |
| `article/explore-card.blade.php:2` | yes (`:8`) |
| `article/fact-check-badge.blade.php:2` | yes (`:8`, `tone=dark` only) |
| `article/hero.blade.php:2`, `:86` | yes (`:36`, `:38`) |
| `article/key-numbers.blade.php:53` | no (defensive, cream/50) |
| `article/share.blade.php:2` | yes (`:25`, `tone=dark` only) |
| `home/big-story.blade.php:2` | yes (`:196`, `:252`) |
| `home/intelligence.blade.php:2` | yes (`:187`, `:195`) |
| `home/issue.blade.php:2` | no (defensive) |
| `home/opportunities.blade.php:2` | no (defensive) |
| `layout/newsletter-band.blade.php:2` | no (defensive) |
| `layout/ticker.blade.php:2` | yes (`:45`, `:67`) |

The `tone` prop is the mechanism: `byline`, `share`, `fact-check-badge`, `as-of` and
`empty` all take `tone => 'light' | 'dark'` and swap the whole foreground set, so mint
only ever resolves over a scrim.

### 1.3 Alpha-blended foregrounds in use

Text is routinely set as `text-cream/NN` over a brand ground. Thirty occurrences, from
`/40` to `/90`. Recomputed over their stated grounds **(verified)**:

| Utility | Over | Ratio | Used at |
|---|---|---|---|
| `text-cream/90` | g-950 | 11.58 | `hero:74`, `dark-card:35`, `newsletter-band:66` |
| `text-cream/85` | g-950 | 11.58† | `share:25`, `big-story:195` |
| `text-cream/80` | g-950 | 10.36 | `hero:63`, `issue:76` |
| `text-cream/75` | g-950 | 9.22 | `card-overlay:62`, `dark-card:29`, `explore-card:11`, `hero:89`, `big-story:201`, `intelligence:192` |
| `text-cream/70` | g-950 / g-900 | 8.16 / 7.16 | `card-overlay:67`, `hero:35`, `opportunities:39`, `newsletter-band:19` |
| `text-cream/65` | g-950 / g-900 | 7.19 / 6.37 | `byline:42`, `key-numbers:48`, `big-story:206`, `newsletter-band:60` |
| `text-cream/60` | varies | 5.64 on g-900 | `as-of:8`, `empty:6` |
| `text-cream/55` | g-900 / band | 4.97 / 5.68 | `newsletter-band:68`, `ticker:69`, `ticker:105` |
| `text-cream/50` | g-950 / g-900 | 4.75 / **4.36** | `hero:40` (ok) · `key-numbers:54` (**fails**, see I-7) |
| `text-cream/45` | band | 4.15 | `ticker:47` — decorative sparkline stroke, `aria-hidden` |
| `text-cream/40` | cream/10 field | **2.96** | `newsletter-band:49` placeholder (**fails**, see I-8) |

† `/85` and `/90` round to the same figure at this precision.

### 1.4 Scrim colours

Text over photography never relies on a token; it relies on a measured scrim. All of them
are `rgb(0 29 23 / α)` — `--color-g-950` as literal rgb, by an owner's ruling of
2026-10-27 recorded at app.css:248–269 (green rather than neutral black, accepted as
costing some colour fidelity in the photograph for the sake of the identity).

| Utility | Line | Shape |
|---|---|---|
| `.hero-scrim` | 270–291 | Article hero. A five-stop horizontal gradient, `0.90 → 0.86 → 0.45 → 0.12 → transparent`, whose plateau ends at `--scrim-edge`: `calc(max(0px, (100vw - 1300px) / 2) + 2.75rem + max(26rem, 9.1 * clamp(2rem, 3.33vw, 3rem)))`. Mirrored for `[dir='ltr']`. |
| `.hero-scrim` <64rem | 301–309 | Flat `color-mix(… g-950 84%, transparent)`. The gradient's clear window is under the text once the layout is one column; measured at 1.39:1 at 400px before this existed. |
| `.text-scrim` | 341–350 | Homepage headline group. `rgb(0 29 23 / 0.85)`, `filter: blur(2.5rem)`, sized `calc(var(--text-w) + 25rem)`. |
| `.kicker-scrim::before` | 352–360 | `0.65`, `blur(2rem)`. |
| `.questions-scrim` | 362–373 | `0.90` under the numerals easing to `0.70` under the text, blurred. Mirrored. |
| `.card-scrim` | 510–516 | Bottom-weighted card gradient, `g-950 94% → 10%`. |
| `.diagonal-fade` | 481–497 | The opportunity feature's seam softener. Mirrored. |
| text-shadow halo | 375–384 | `0 0 2/4/8/16/28px` of `rgb(0 29 23)` on short unclamped lines. **Explicitly removed from any `line-clamp`ed element**, because a clipped halo renders as a hard dark rectangle (it shipped once and was caught at 2× zoom). |

The homepage hero carries no full-width band on any slide (owner's ruling 2026-10-28,
app.css:320–333). The recorded floor across all three slides, both backdrops and seven
widths is **4.90** (the mint closing word); numerals **≥ 4.93**; during the drift the
absolute floor is **4.62**, a numeral at 1024px on slide two at `scale(1.04)`
(`docs/ENGINEERING.md` §2). Per-width tables for slide one, the photo slides, and the five
motion sample points are in §2 of that document. These are not in the test suite, because
the ground is a photograph.

### 1.5 The undeclared surface

The palette has no token for the white card surface, and `bg-white` is nevertheless the
most-used surface in the codebase: **71 occurrences** across 44 files (see I-1). It is the
ground of every bordered card, every panel, every table and every form field.

---

## 2. Typography

### 2.1 Families

Declared at app.css:62–63:

```
--font-display: 'Readex Pro', 'Readex Fallback', system-ui, sans-serif;
--font-sans:    'IBM Plex Sans Arabic', system-ui, sans-serif;
```

Both are self-hosted and subset to Arabic + Latin. Eleven `.woff2` files in
`public/fonts/`, 22 `@font-face` rules in `resources/css/masar-fonts.css`:

| Family | Weights shipped | `font-display` | Files |
|---|---|---|---|
| Readex Pro (display) | **500, 600 only** | `swap` | 4 (arabic + latin per weight), 22–31 KB each |
| IBM Plex Sans Arabic (body) | **400, 500, 600** | `optional` | 6, 14–36 KB each |

`font-display` is a per-face decision, reasoned at masar-fonts.css:1–12 and
`docs/ENGINEERING.md` §5: the body face is `optional` so a reader who misses the 100 ms
window reads the fallback for the whole visit and never watches a long Arabic paragraph
reflow; the display face keeps `swap` because a headline that never arrives loses the
brand and the size difference is obvious at 52 px. The comment at lines 14–15 states the
policy that only reachable weights are declared: "an unused `@font-face` is a file the
browser may still fetch when a glyph happens to match."

**The metric-matched fallback** (masar-fonts.css:117–138) is the most unusual piece of the
type system:

```css
@font-face {
  font-family: 'Readex Fallback';
  src: local('Arial'), local('Helvetica'), local('Liberation Sans');
  size-adjust: 136.6%;
  ascent-override: 76%;
  descent-override: 24%;
  line-gap-override: 0%;
}
```

Readex Pro sets 36.6 % wider than Arial at the same size in Arabic — measured in the
browser by rendering the same string in both and comparing widths, not estimated — so a
52 px headline re-wrapped on swap and moved everything under it. `size-adjust` makes the
fallback occupy the space the real face will take.

### 2.2 Base settings

| Property | Value | Line |
|---|---|---|
| `body` font | `var(--font-sans)` | app.css:88 |
| `body` size | `var(--text-body)` = **1.125rem** (18 px) | app.css:66, 89 |
| `body` leading | **1.95** | app.css:67, 90 |
| `-webkit-font-smoothing` | `antialiased` | app.css:91 |
| `h1–h4`, `.font-display` | `var(--font-display)`, `line-height: 1.4`, `letter-spacing: -0.01em`, `font-weight: 600` | app.css:154–160 |
| Numerals | `font-variant-numeric: lining-nums` + `font-feature-settings: 'lnum' 1` on `html` | app.css:80–81 |
| `overflow-x` | `clip` on body, **not** `hidden` — `hidden` would make body a scroll container and break the sticky masthead | app.css:85, 503–506 |

The heading `font-weight: 600` is explicit for a stated reason: "so no heading falls back
to a 400 face we no longer ship" (app.css:158).

### 2.3 How Arabic differs from Latin

This is the axis the whole type system is built around. `docs/ENGINEERING.md` §5: "Arabic
body text needs larger size and looser leading than Latin: 18px / 1.95."

| Script | Leading | Set by |
|---|---|---|
| Arabic (default) | **1.95** | app.css:67, 90 |
| Latin | **1.7** | app.css:124–126 |
| Devanagari | **1.85** | app.css:128–130 |
| Nastaliq (Urdu) | **2.4** | app.css:132–134 |
| Han | **1.8** + `line-break: strict` | app.css:139–142 |

Headings: `letter-spacing: -0.01em` globally, **reset to 0** for Han and Devanagari
(app.css:144–147) and for Nastaliq (149–152), on the stated ground that "there is no
inter-letter space in Han to tighten." Nastaliq headings also take `line-height: 1.9`.

One rule sits deliberately **outside every layer** (app.css:646–649):

```css
html[data-script='nastaliq'] :is(h1,h2,h3,h4,.font-display):not([lang='ar'], [lang='ar'] *) {
    line-height: 1.9;
}
```

Reason given: utilities beat `@layer base`, so the big story's `leading-[1.2]` — chosen
for the Arabic display face — overrode the Nastaliq leading and the Urdu hero's lines
overlapped at 375 px. Unlayered CSS outranks every layer. The `:not([lang='ar'])` carve-out
keeps the «مسار» lockup on its own Arabic metrics inside the Urdu edition.

Two Latin-only headline overrides close the file (app.css:651–663), because Latin
headlines run longer in characters and words than Arabic ones — the French big story
needed six lines at 2.1 rem on a phone:

```css
@media (max-width: 639px) { html[data-script='latin'] .big-story-headline { font-size: 1.9rem; } }
@media (max-width: 359px) { html[data-script='latin'] .big-story-headline { font-size: 1.75rem; } }
```

### 2.4 Per-script font loading, six locales

The registry is `config/masar.php:28–44`, read only through `App\Support\Locales`:

| Code (URL segment, stored `locale`) | Name | BCP 47 `tag` | OG | `dir` | `script` | Faces actually used |
|---|---|---|---|---|---|---|
| `ar` | العربية | `ar` | `ar_SA` | **rtl** | `arabic` | Readex Pro + IBM Plex Sans Arabic (Arabic subset) |
| `en` | English | `en` | `en_US` | ltr | `latin` | Readex Pro + IBM Plex (Latin subset) |
| `fr` | Français | `fr` | `fr_FR` | ltr | `latin` | Readex Pro + IBM Plex (Latin subset) |
| `hi` | हिन्दी | `hi` | `hi_IN` | ltr | `devanagari` | system: Kohinoor Devanagari → Noto Sans Devanagari → Nirmala UI → Mangal → IBM Plex |
| `ur-pk` | اردو | `ur-PK` | `ur_PK` | **rtl** | `nastaliq` | system: Noto Nastaliq Urdu → Jameel Noori Nastaleeq → Urdu Typesetting → IBM Plex |
| `zh-hans` | 简体中文 | `zh-Hans` | `zh_CN` | ltr | `han` | system: PingFang SC → Hiragino Sans GB → Noto Sans SC → Source Han Sans SC → Microsoft YaHei → IBM Plex |

The script is published to CSS as an attribute on the root element —
`<html lang dir data-script>` at `layout/public.blade.php:30` — and every per-script rule
keys on `html[data-script='…']`.

**Three of six scripts fetch nothing.** Owner's ruling 2026-10-28, recorded at
app.css:94–108 and `ENGINEERING` §2: "the brand faces cover Arabic and Latin only. The
other three scripts use the reader's own system face… every platform ships one that shapes
its script correctly, and a webfont for Han alone is megabytes." Each system stack
**ends** in the brand face, so Latin names and digits inside Hindi, Urdu or Chinese text
stay in the house style.

**Preload is per-edition** (`layout/public.blade.php:110–112`):

```php
@php($subset = \App\Support\Locales::script($locale) === 'arabic' ? 'arabic' : 'latin')
<link rel="preload" as="font" type="font/woff2" href="/fonts/readex-pro-600-{{ $subset }}.woff2" crossorigin>
<link rel="preload" as="font" type="font/woff2" href="/fonts/ibm-plex-sans-arabic-400-{{ $subset }}.woff2" crossorigin>
```

Two faces, two files, chosen by script. The reason for preloading the `optional` body face
at all is given at lines 100–109: an `optional` face that misses its 100 ms window is
dropped for the whole visit, and the preload is what gets it inside the window — measured,
removing it cost ~200 ms of FCP and bought nothing back. CLS 0.041 on the homepage is
recorded as the accepted price of `font-display: optional` (`ENGINEERING` §9).

### 2.5 The size scale, as actually used

There is no declared type scale in `@theme` beyond `--text-body`. In practice the codebase
uses **nine named Tailwind steps** and **twenty-nine arbitrary values**:

Named steps, by frequency across `resources/views/`:

| Step | Size | Count |
|---|---|---|
| `text-sm` | 0.875rem | 108 |
| `text-xs` | 0.75rem | 80 |
| `text-lg` | 1.125rem | 42 |
| `text-3xl` | 1.875rem | 27 |
| `text-4xl` | 2.25rem | 22 |
| `text-base` | 1rem | 16 |
| `text-2xl` | 1.5rem | 11 |
| `text-xl` | 1.25rem | 10 |
| `text-5xl` | 3rem | 1 |

Arbitrary values, 104 occurrences of 29 distinct sizes. Twelve of them fall between
0.7 rem and 0.95 rem: `0.7` (22×), `0.72`, `0.75` (6×), `0.78`, `0.78125`, `0.8` (5×),
`0.82` (3×), `0.84375`, `0.85` (6×), `0.9` (4×), `0.9375`, `0.95`. See I-3.

The display sizes that carry the brand:

| Element | Size | File:line |
|---|---|---|
| Latin wordmark | `text-[2.375rem]`, `tracking-[0.05em]`, 600 | `masthead:20` |
| Arabic wordmark | `text-[1.5rem]`, `font-bold`, `text-g-700` | `masthead:24` |
| Big-story headline | `text-[2.1rem]` → `sm:text-[2.6rem]` → `lg:text-[clamp(2rem,3.33vw,3rem)]`, `leading-[1.2]`, `lg:max-w-[14ch]`, `line-clamp-5` | `big-story:194` |
| Big-story numerals | `font-sans text-[2.625rem] font-normal tracking-[0.02em] text-gold` | `big-story:252` |
| Article `h1` | `text-3xl sm:text-4xl lg:text-[3rem]`, `leading-[1.15]` | `hero:58` |
| Issue headline | `text-[2rem] sm:text-[2.6rem]`, `leading-[1.06]` | `issue:19` |
| Section rule label | `text-[0.8rem]` / `text-[0.75rem]` tight, uppercase, `tracking-[0.14em]`, `font-bold` | `section-rule:13–15` |
| Ticker label | `text-[0.5625rem]` (9 px), uppercase, `tracking-[0.12em]`, `font-bold` | `ticker:54` |
| Ticker value | `text-[0.9375rem]`, 600, `tracking-[0.01em]`, `nums-tabular` | `ticker:57` |

The `14ch` measure on the big-story headline is the most reasoned number in the codebase
(big-story:168–177): swept against all 72 demo headlines at the 620 px stage, 30 of 72 set
four lines and none more; 13ch read better (46 of 72 at four lines) but one headline ran
to five and spilled past the column. Five lines, not four, because French and English run
longer than Arabic and at 14ch four cut «…réglementaires» short. `leading-[1.2]` rather
than 1.1 because Readex Pro's Arabic marks reach past a 1.1 line box and the clamp cut the
dots under the last line; `-my-[0.15em] py-[0.15em]` gives the ink room inside the clamp
without moving the block.

### 2.6 Weight and tracking

| Weight | Count | Notes |
|---|---|---|
| `font-semibold` (600) | 117 | The default for headings and labels. |
| `font-medium` (500) | 59 | Card headlines at small ranks, buttons, links. |
| `font-bold` (700) | 7 | **No 700 face is shipped.** See I-4. |
| `font-normal` (400) | 3 | Two of them on `font-display`, which ships no 400. See I-4. |

Tracking is used as an editorial device on uppercase labels: `0.01em` (ticker value),
`0.02em` (big-story numerals), `0.03em` (nav), `0.05em` (wordmark), `0.08em`, `0.1em`,
`0.12em` (the most common label value), `0.13em`, `0.14em`, `0.16em`, `0.2em` (big-story
kicker), plus the named `tracking-wide`. Letter-spacing is **always reset to 0** for Han,
Devanagari and Nastaliq.

Arabic body text is never tracked. `prose-masar` sets no `letter-spacing`, so the
`-0.01em` applies to headings only.

### 2.7 Article prose

`app.css:583–637`, hand-written rather than taken from a typography plugin, for the reason
stated at lines 576–582: "Arabic needs more leading and a larger base than the Latin
defaults every prose preset ships with, and overriding all of that costs more than writing
the nine rules we actually use."

| Selector | Declarations |
|---|---|
| `.prose-masar` | `max-width: 68ch`, `font-size: var(--text-body)`, `line-height: 1.95` |
| `> p` | `margin-block: 1.4em` |
| `> h2` | `1.8em 0.6em`, `1.5rem`, 600, `--color-g-900`, `scroll-margin-top: 4.5rem` |
| `> h3` | `1.5em 0.5em`, `1.25rem`, 600, `--color-g-900`, `scroll-margin-top: 4.5rem` |
| `> h4` | `1.3em 0.4em`, `1.1rem`, 600, `scroll-margin-top: 4.5rem` |
| `a` | `--color-g-700`, `underline`, `text-underline-offset: 4px`, `text-decoration-color: --color-line`; hover → `--color-g-600` |
| `> ul / > ol` | `margin-block: 1.4em`, `padding-inline-start: 1.5em` (logical), `disc` / `decimal` |
| `li` | `margin-block: 0.5em` |

`68ch` at 18 px is the measure. The underline is a hairline in `--color-line` that darkens
to `g-600` on hover — a link that is underlined without shouting.

---

## 3. Spacing, grid, containers, breakpoints

### 3.1 Container

One component owns the gutter: `resources/views/components/ui/container.blade.php`, 5
lines, 33 call sites — the most-used component after `layout/public`.

```blade
@props(['wide' => false])
{{-- Side padding lives here, once, so no page can lose its gutter. --}}
<div {{ $attributes->class(['mx-auto w-full px-5 sm:px-[1.875rem]', $wide ? 'max-w-[1400px]' : 'max-w-[1300px]']) }}>
```

| | Value |
|---|---|
| Max width, default | **1300 px** |
| Max width, `:wide` | **1400 px** |
| Gutter, <640 px | `px-5` = **20 px** |
| Gutter, ≥640 px | `px-[1.875rem]` = **30 px** |

The 1300 px figure is load-bearing beyond layout: `--scrim-edge` (app.css:271) computes
the hero gradient's plateau from `(100vw - 1300px) / 2`, and `.full-bleed`
(app.css:504–507) escapes the container with `width: 100vw; margin-inline: calc(50% - 50vw)`.

A third width exists: `pages/article.blade.php:79` sets `max-w-[1280px]` on the article's
own three-column grid inside a 1300 px container (see I-10).

### 3.2 Breakpoints

Tailwind 4 defaults, unmodified — `@theme` declares no `--breakpoint-*`. Usage across
`components/` and `pages/`:

| Prefix | Width | Count |
|---|---|---|
| `sm:` | 40rem / 640 px | 102 |
| `lg:` | 64rem / 1024 px | 45 |
| `xl:` | 80rem / 1280 px | 9 |
| `md:` | 48rem / 768 px | 9 |
| `2xl:` | 96rem / 1536 px | 2 |
| `min-[1400px]:` | arbitrary | 2 (`mega-menu:17`, `:23`) |

CSS-side queries use rem equivalents: `@media (width < 64rem)` (app.css:301, 386),
`@media (min-width: 48rem) and (max-width: 63.999rem)` (app.css:459), plus the two
`max-width: 639px / 359px` headline overrides.

`lg` (1024) is the real structural breakpoint — it is where the hero goes from one column
to two, where the article rails appear, and where the mega-menu's `xl` threshold sits just
above. `xl` rather than `lg` carries the main navigation for a stated, measured reason
(`masthead:43–46`): eight Arabic labels come to 745 px, which does not fit beside a 56 px
wordmark at 1024 — it pushed the hamburger 242 px off the start edge.

### 3.3 Spacing scale

Tailwind's 4 px scale, used with half-steps (a 2 px effective grid). Most-used values:

- gaps: `gap-2` (40×), `gap-3` (36×), `gap-4` (22×), `gap-6` (11×), `gap-8` (9×), `gap-5` (7×), `gap-1` (7×)
- padding: `p-5` (22×), `p-4` (18×), `p-6` (9×), `p-8` (4×)
- vertical: `py-3` (24×), `py-10` (22×), `py-2.5` (12×), `py-0.5` (10×), `py-16` (7×)
- stacks: `space-y-6` (8×), `space-y-2` (7×), `space-y-1.5` (4×)

Six arbitrary spacing values exist: `gap-[5px]` (`mobile-nav:15`, the hamburger's bar
spacing), `gap-[1rem]` and `gap-[1.125rem]` (`mega-menu:23`), `gap-[1.375rem]`
(`masthead:15`), `space-y-[3.75rem]` (`big-story:247`), `px-[1.625rem]` (`ticker:86`), plus
`p-4.5` = 18 px (`opportunities:37`), which is off the 4 px grid.

### 3.4 Section rhythm

One custom utility carries the page's vertical rhythm (app.css:549–550):

```css
/* The section rhythm the prototype runs: 52px above a rule, 20px below. */
.mt-13 { margin-top: 3.25rem; }
```

Applied by `ui/section-rule.blade.php:6` as `mb-5 mt-13` (20 px below, 52 px above), with
`mb-4` and no top margin in the `:tight` variant used by the narrow rails. The homepage
suppresses the 52 px gap for the first section after the full-bleed hero (`home:56–61`,
`$afterHero`), because there it reads as a gap between the photograph and the strip.

### 3.5 Grid

`ui/grid.blade.php` offers three column counts and three gaps:

```php
2 => 'sm:grid-cols-2'
3 => 'sm:grid-cols-2 lg:grid-cols-3'   // default
4 => 'sm:grid-cols-2 lg:grid-cols-4'
gap: sm => gap-4, md => gap-6 (default), lg => gap-8
```

It is used by six page templates. The homepage components mostly hand-write their grids
instead (see I-11), and the hand-written ones are the interesting ones, because the
asymmetric fractions are where the "edited, not generated" quality comes from:

| Layout | Columns | File:line |
|---|---|---|
| Feature + rows | `lg:grid-cols-[1.25fr_0.75fr]` | `feature-rows:12`, `markets:12`, `rail-row:8` |
| Video | `lg:grid-cols-[1.4fr_1fr]` | `video:13` |
| Big story | `lg:grid-cols-[1.36fr_0.64fr]` | `big-story:140` |
| Intelligence | `lg:grid-cols-[1.5fr_1fr]` | `intelligence:32` |
| Issue | `lg:grid-cols-[1.1fr_0.9fr]` | `issue:14` |
| Newsletter band | `lg:grid-cols-[1fr_1.15fr_0.85fr]` | `newsletter-band:14` |
| Article page | `lg:grid-cols-[13rem_minmax(0,1fr)_19rem]`, `gap-10 lg:gap-11` | `article:79` |
| Summary box | `md:grid-cols-[14rem_repeat(3,1fr)]` | `summary-box:12` |
| Ticker | `grid-cols-2 sm:grid-cols-3 lg:grid-cols-[repeat(5,minmax(0,1fr))_auto]` | `ticker:19` |
| Hero + quote | `lg:grid-cols-[minmax(0,1fr)_13rem]` | `hero:33` |

Thumbnail-and-text rows are grids with a fixed first track, and each card weight has its
own: `[1fr_5.75rem]` (card-lead, text first — "the opposite arrangement to every other
card, which is what stops the strip reading as a fourth row"), `[4.875rem_1fr]` (card-row),
`[4.5rem_1fr]` (rail-story), `[6.5rem_1fr]` (home/video), `[1.875rem_1fr]` (card-rank),
`[1.625rem_1fr]` (markets list), `[3.5rem_1fr]` (expert-insight), `[2rem_1fr_1.125rem]`
(reports).

`gap-px` over a `bg-line` ground is the recurring device for making 1 px gaps read as rules
rather than margins: `leads:6`, `data-grid:7`, `markets:35`, `intelligence:151`.

### 3.6 Aspect ratios

Six crops, named in exactly two places and nowhere else — `app/Support/AspectRatio.php`
and one CSS block (app.css:203–220). `ENGINEERING` §5: "A template names the role; no
template names a number."

| Role | CSS `aspect-ratio` | `AspectRatio::all()` w/h | Use |
|---|---|---|---|
| `hero` | `16 / 9` | 1600 × 900 | hero and featured |
| `inline` | `16 / 8` | 1600 × 800 | article inline imagery |
| `card` | `16 / 10` | 1600 × 1000 | card thumbnails |
| `portrait` | `4 / 5` | 1200 × 1500 | portrait imagery |
| `square` | `1 / 1` | 1000 × 1000 | square thumbs, avatars, logos |
| `cover` | `30 / 41` | 1200 × 1640 | magazine cover, "a real magazine trim, not a rounding of 3:4" |

The two sources agree exactly. `AspectRatio::from()` **throws** on an unknown name
rather than falling back to 16:9, "because silently rendering a 16:9 box would hide it
until someone noticed the crop was wrong." `overflow: hidden` lives on the ratio class and
not at the call site, because `object-cover` on the child only crops if the parent clips
(app.css:199–201).

Candidate widths, `config/masar.php:557–566`: `small` 200, `thumb` 400, `medium` 900,
`large` 1800, `og` 1200. `MediaConversions::srcsetWidths($scale)` narrows the list —
`thumb` → 200/400, `card` → 400/900, `full` → all four, `og` never a candidate. Every
conversion ships both WebP and JPEG; `<img src>` is always the JPEG, because that is what a
browser without `<picture>` reads.

### 3.7 Radii

| Utility | Count | Where |
|---|---|---|
| `rounded-xl` (0.75rem) | 46 | Cards, panels, bands |
| `rounded-full` | 46 | Chips, pills, icon circles, avatars, buttons in dark contexts |
| `rounded-lg` (0.5rem) | 23 | Buttons, inputs, small panels, drawer rows |
| `rounded` (0.25rem) | 15 | Badges, tags, thumbnails |
| `rounded-sm` | 2 | Issue cover, pulse dot |
| `rounded-md` | 1 | Carousel thumbnail (`big-story:299`) |

Shadows are rare and only on floating surfaces: `shadow-lg` (mega-menu panel, switcher
dropdown, play buttons), `shadow-xl` (mobile drawer), `drop-shadow` (video play glyph),
plus one `drop-shadow()` filter in CSS on the issue cover. No card carries a shadow — cards
are bordered. That is a real and consistently-held decision.

---

## 4. Component inventory

83 Blade components in `resources/views/components/`, which `ENGINEERING` §6 names as the
design system: "Blade components live in `resources/views/components/` and are the design
system. **Do not invent a new component if an existing one fits.**"

### 4.1 Layout (10)

| Component | Props | What it does | Used by |
|---|---|---|---|
| `layout/public` | `title, description, image, canonical, noindex, ogType, alternates, ticker, topbarLinks, preload, preloadSizes, preloadType` | The whole page shell: `<html lang dir data-script>`, title/description/robots, canonical, hreflang + `x-default`, OG + Twitter cards, RSS, favicon, LCP image preload, two per-script font preloads, Vite, `@stack('schema')`, skip link, topbar, masthead, ticker, `<main>`, newsletter band, footer, `@stack('scripts')`. | 25 page templates |
| `layout/topbar` | `locale, links, alternates` | 30 px (`h-[1.875rem]`) utility row: descriptor or demo badge, up to 4 quick links, language switcher, 24×24 search target, newsletter pill. | `layout/public` |
| `layout/masthead` | `locale, menu` | Sticky header, `h-[3.375rem]` → `!h-[3.125rem]` when scrolled, with the lost 4 px moved to a margin so the box in flow never changes height. Latin + Arabic wordmark lockup, hairline, per-script tagline block (`w-20` Arabic / `w-32` otherwise), mega-menu from `xl`, mobile nav. | `layout/public` |
| `layout/mega-menu` | `menu` | The main nav. One class string for every top-level link (`$link`, line 17) so mega and non-mega links read as one navigation; active state is a 2 px bottom rule plus colour, not colour alone. Panels open on hover **and** focus, close on Escape, grouped into two columns by `column_group`. | `layout/masthead` |
| `layout/mobile-nav` | `menu, locale` | The hamburger (22 px glyph, padded target) and the drawer — `inset-y-0 end-0`, `w-[85%] max-w-sm`, `x-trap.noscroll`, `role="dialog" aria-modal`. Carries the whole navigation at every width, not just small ones. | `layout/masthead` |
| `layout/language-switcher` | `locale, alternates, id` | A disclosure (button + list of links), deliberately **not** an ARIA menu, so list semantics and Tab order survive. Each language named in itself with its own `lang`/`dir`/`hreflang`; an edition without this page says "front page only" in that language. Hidden when one edition is live. | `layout/topbar` |
| `layout/ticker` | `figures, href` | The market band on `bg-band`. Up to five editor-entered cells (sparkline, label, value, signed change with ▲/▼ and an `sr-only` word), then a `g-850` terminating link. Renders nothing when the set is empty. Carries the shared "as of" caption on the same ground. | `layout/public` |
| `layout/newsletter-band` | `locale` | Three-column dark band on `g-900`: heading + body, the subscribe form (honeypot, `source=band`, `dir="ltr"` email field, inline error), and the house line as a `<blockquote>`. Result messages are matched to the submitted form by `source`. | `layout/public` |
| `layout/footer` | `locale, explore, company` | Five-column footer: wordmark + tagline, Explore, Platform, Legal (four separate routes — "These once all pointed at About"), Follow (social + email, `ltr-isolate`). Then the house line at `max-w-[22ch]`, a divider, copyright, RSS, a no-JavaScript edition list with per-language `lang`/`dir`, a `#main` back-to-top **link** (works without JS), and the photo credit line. | `layout/public` |
| `ui/container` | `wide` | The gutter and the max width, once. | 33 sites |

### 4.2 Editorial — the seven card weights

`ENGINEERING` §5: "**Seven card weights, not one card at seven sizes.** The variation
between them is most of what makes a page look edited rather than generated; collapsing
any two is what makes it read flat. Enforced by test."

| Component | Props | What it does | Used by |
|---|---|---|---|
| `article/card-article` | `article, compact, eager` | The workhorse: bordered card, 16:9 crop, category chip, headline, footer rule with byline/date and a circular arrow. `compact` drops the standfirst and author for four-across. | `home/cards`, pages category, issue, video |
| `article/card-story` | `article` | Wider image, more room: three down a column with a hairline between, `sm:grid-cols-[11rem_1fr]`. | `home/rail` (`weight=story`) |
| `article/card-lead` | `article` | Text first, a 5.75 rem square crop at the end — the inverted arrangement that stops the leads strip reading as another grid row. | `home/leads` |
| `article/card-row` | `article` | The list row beside a feature: 4.875 rem thumb, category eyebrow, headline. | `home/feature-rows` + 9 page templates |
| `article/card-rank` | `article, rank, marker` | Text only, two-column with a numeral or a ◆. "One is a measurement, the other a choice, and the glyph says which." Keeps `ink-3` rather than the prototype's paler grey because a rank is information, not decoration. | `home/rail` |
| `article/card-overlay` | `article, size, ratio, play, meta, level, eager` | One component, three scales (`sm` four-across, `lg` section lead, `xl` video poster) differing in crop, type size and whether a standfirst survives — "not in structure". Headline level is a prop so the outline never skips. | `home/video`, `home/feature-rows`, 4 pages |
| `home/big-story` | `section, backdrop, sizes` | The seventh weight. Full-bleed stacked photo layers, headline group and the three questions on the picture, cross-fade carousel with real prev/next/pause controls and a live region. The most heavily reasoned file in the repo (335 lines, ~40 % comment). |`pages/home` |
| `article/sponsored-flag` | `article, tone` | The disclosure. **Takes no condition from the caller** — "a card cannot choose not to disclose." A file-level test requires every `card-*.blade.php` to carry it. | all six card weights |

### 4.3 Editorial — article page

| Component | Props | What it does | Used by |
|---|---|---|---|
| `article/hero` | `article, url, quote, sizes` | Headline on the photograph over `.hero-scrim`; breadcrumb, category pill, sponsor pill, `h1` (`text-3xl sm:text-4xl lg:text-[3rem]`), standfirst, byline, an optional floating pull-quote (hidden <lg), and the photograph's credit. | `pages/article` |
| `article/summary-box` | `points` | The 30-second promise: up to 3 points as a full-width band on `border-y`, `md:grid-cols-[14rem_repeat(3,1fr)]`, numerals `01–03` in `gold-ink`. Start-edge borders so it mirrors without a direction rule. | `pages/article` |
| `article/body` | `article, exclude` | Chooses the article's shape. Any sectioned block → the four questions; none → one prose stream plus `path-steps`. Drops the block the hero borrowed rather than duplicating it; `expert` blocks are withheld for the page's own band. | `pages/article` |
| `article/section` | `section, blocks, article, lead` | One of the four questions: tone-coloured icon disc, kicker = question, `h2` = the editor's subhead (a leading heading block is promoted), then the column text, then the blocks. Where there is no subhead the question becomes the heading, "rather than reading the same words twice to a screen reader." | `article/body` |
| `article/blocks` | `blocks, article` | The block renderer: paragraph, heading (clamped h2–h4), image (media record preferred over a bare path, for the srcset), quote/pullquote, numbers, callout, opportunity, explainer, table (CSV → `x-data.table`), video, embed (a styled link out, never a third-party script), divider. | `article/section`, `article/body` |
| `article/path-steps` | `article` | Information → Understanding → Opportunity as four `border-s-4` panels with inline-SVG icons, rendered only where the editor filled the step. The non-sectioned article's answer band. | `article/body` |
| `article/byline` | `article, url, tone` | Author photo or monogram, name, published date, update date (only when >5 min later than publication), reading time, share icons, fact-check badge. Light and dark variants. | `article/hero` |
| `article/meta` | `article, compact` | The compact metadata line: category link (24 px target), date, reading time, sponsored badge. | `pages/video` |
| `article/toc` | `article, sections, extras` | Scroll-spy table of contents in ~8 lines of Alpine with an `IntersectionObserver` at `rootMargin: '-10% 0px -70% 0px'`; active entry takes a `border-s-2`. Works as a plain anchor list with JS off. | `pages/article` |
| `article/key-numbers` | `numbers` | Up to 4 figures on `g-900`, the article's only inverted ground. **Requires all four of value, label, source and as-of**; an entry missing one does not render, and if none survive, nor does the band. Value size steps down past 8 characters. | `article/blocks`, `pages/article` |
| `article/pull-quote` | `text, attribution, role` | `border-s-4 border-mint ps-6`, display face at `text-xl sm:text-2xl`. | `article/blocks` |
| `article/expert-insight` | `person, text` | Portrait or monogram beside a quote. Renders only when an editor named the person — "an unattributed quote never reaches this band." | `pages/article` |
| `article/opportunity-block` | `text, ctaLabel, ctaUrl` | Gold-bordered aside with a dot, text and an optional secondary button. | `article/blocks` |
| `article/source-list` | `sources, article` | Numbered sources with publisher and access date, each URL passed through `SafeUrl::external()` — an unlinkable URL renders as plain text, never silently as a live link. The fact-check seal sits beside the list, not under it. | `pages/article` |
| `article/fact-check-badge` | `article, tone` | Shield-and-tick with the check date. Dark variant uses mint on the scrim because `g-600` has no reliable contrast over a photograph. | `article/byline` |
| `article/share` | `article, url, variant, tone` | LinkedIn, X, WhatsApp, email as plain links with inline SVG paths — no third-party SDK. `icons` (circles) and `stack` (labelled pills) variants. | `article/byline`, `pages/article` |
| `article/related-companies` | `companies` | Up to 6 bordered cells: real logo where supplied, otherwise the name typeset in the house face. "A scraped logo is not ours to publish." Wrapped, never truncated. | `pages/article` |
| `article/band-heading` | `title, id, icon, href, more, nav` | The small header row above a body band: icon disc, uppercase label, spacer, and either a "more" link or a prev/next pair. | `pages/article` |
| `article/rail-panel` | `title, id` | A bordered panel with a ruled heading, for the article's end rail. | `pages/article` |
| `article/rail-story` | `article` | The rail's own card weight: 4.5 rem thumb, category + reading time on one line, headline. | `pages/article` |
| `article/dark-card` | `media, eyebrow, title, body, href, cta, wordmark` | The rail's dark photo card, used for the newsletter promo. Mint and cream are correct here because `.card-scrim` guarantees a `g-950` ground. | `pages/article` |
| ~~`article/explore-card`~~ | — | **Removed 2026-12-08** (I-13): no call site, and `article/dark-card` is the one the article page uses. |

### 4.4 Homepage sections (15)

Each is a section of the nineteen-section front page, composed by `pages/home.blade.php`
from `ComposeHomepage`'s ordered output. All take `$section` (an array with `type`,
`title`, `items`, `limit`, `config`).

| Component | Extra props | What it does |
|---|---|---|
| `home/big-story` | `backdrop, sizes` | See 4.2. |
| `home/leads` | — | Three `card-lead` cells on a `bg-line` ground with `gap-px`. |
| `home/tiles` | `categories, href, tight` | Six category tiles — "this row is the site's map". Square corners, no shadow, photograph to the card's edge, arrow pinned to the bottom with `mt-auto`. |
| `home/feature-rows` | `href` | One `card-overlay size=lg` beside five `card-row`s, `[1.25fr_0.75fr]`. "A rail with a point of view rather than five equal cards." |
| `home/markets` | `figures, href` | Index chart (no value axis), four instrument tiles, and five "market reads" as a ranked list. Every figure carries `as-of`; empty state is labelled. |
| `home/cards` | `cols, href, rule` | The generic 3- or 4-across `card-article` grid; `rule=false` suppresses the section rule (used once, deliberately, for insights). |
| `home/opportunities` | `href, mediaPool` | Six photo cards on `g-950` with a potential pill. Opportunities carry no media, so each card takes a distinct photograph from a pool "so no two repeat in the row." |
| `home/intelligence` | `figures, opportunity, href, media` | Four tabbed panels (pulse, sectors, radar, numbers) in a bordered white panel, beside the dark opportunity-of-the-week feature with its slanted `.diagonal-edge` seam. The panels are "the section's editorial shape rather than a view of whatever content types happen to exist this week" — each has its own labelled empty state. |
| `home/rail` | `ranked, marker, href, weight` | A narrow column of `card-rank` (5) or `card-story` (3). |
| `home/rail-row` | `cols` | The band wrapper that keeps two or three rails as one grid so they read as one band on desktop and stack in order on a phone. |
| `home/video` | `href` | One `card-overlay size=xl play` beside five inline thumbnail rows with a play glyph. |
| `home/reports` | — | Four document rows with a file icon and a ↓ glyph. "Shows what a reader gets — a document — rather than pretending a file is attached when none is." |
| `home/data-grid` | `figures, href` | A 2×n `gap-px` figure grid with `as-of`, or the labelled empty state. |
| `home/issue` | `stats` | The special issue: white and bordered — "the issue is a product, not a dark band" — with a perspective-rotated cover (`.issue-cover`, mirrored in RTL so the spine falls on the side the reader opens from) and stats counted from the issue's own contents rather than the prototype's mock-up numbers. |
| `home/companies` | `href` | Eight company cells, logo or typeset wordmark. |

### 4.5 Media (4)

| Component | Props | What it does | Used by |
|---|---|---|---|
| `ui/responsive-image` | `media, src, alt, ratio, fill, scale, eager, focal, sizes` | The one image primitive. `<picture>` with WebP + JPEG sources, srcset narrowed by `scale`, explicit `width`/`height` from the ratio ("the attributes are what a browser uses before CSS arrives"), `object-position` from `focal`, `fetchpriority=high` when eager and `loading=lazy` otherwise. A missing image renders a labelled `role="img"` placeholder **in the right box**, so an unillustrated card never shifts the ones below it. `fill` hands the box to the parent, because a ratio class would set `position:relative` and collapse an absolutely-positioned copy to zero height. | 15 components |
| `ui/video-player` | `media, poster, title, description, ratio, autoplay` | `<video controls preload="none" playsinline>` with explicit dimensions and a poster that is a real conversion, never a runtime frame grab. Accessibility is driven by a measured `has_audio` custom property: TRUE owes captions, FALSE renders «مقطع بلا صوت», NULL claims nothing — "a page may not describe what nobody established." The caption is visible, not `sr-only`. | `article/blocks`, `pages/video` |
| `ui/video-facade` | `url, title, poster` | YouTube behind a click: the id is parsed locally, the poster is ours (not `i.ytimg.com`), and the `youtube-nocookie` iframe is built only on click — "no third-party request of any kind before a click." | `pages/video` |
| `data/sparkline` | `points, area, height, width, stroke` | An `aria-hidden` SVG path from `App\Support\Sparkline`, drawn with no value axis and `vector-effect="non-scaling-stroke"`. The curve passes through every entered point; smoothing that moved them "would be drawing a different series from the one an editor typed." | `layout/ticker`, `home/markets` |

### 4.6 Data (7)

| Component | Props | What it does | Used by |
|---|---|---|---|
| `data/figure` | `value, change, size` | A `<bdi nums-tabular>` value plus a signed change with a ▲/▼ glyph **and** an `sr-only` word — colour alone fails WCAG 1.4.1, and red/green is the pairing most readers cannot tell apart. `sm/md/lg`. | 3 home components |
| `data/as-of` | `figures, tone` | "As of" timestamp + source. Renders nothing when undated, which is what gates the whole figure set. | ticker + 3 home components |
| `data/empty` | `label, tone` | The dashed-border labelled placeholder. "The honest state, not an edge case." | 3 home components |
| `data/table` | `headers, caption` | Scrollable bordered table, `nums-tabular`, `text-start` headers, `divide-line` body. "Tables are the one thing allowed to scroll sideways, inside their own container — the page body never does." | `article/blocks` |
| `data/sparkline` | — | See 4.5. | |
| ~~`data/stat`~~ | — | **Removed 2026-12-08** (I-13): no call site. The markets card leads with the name, not the figure, so it is a different card and not a copy of this one. |
| ~~`data/market-row`~~ | — | **Removed 2026-12-08** (I-13): a row for a market table nothing renders; the markets page uses cards. |

### 4.7 Navigation and controls (7)

| Component | Props | What it does | Used by |
|---|---|---|---|
| `ui/button` | `variant, href, size` | `primary` (`bg-g-900 text-cream`), `secondary` (bordered), `ghost`. `sm/md/lg`. Renders `<a>` or `<button>` by the presence of `href`. Carries the comment "the mint accent is never a button fill". | 12 sites |
| `ui/link` | `href, underline` | `text-g-700` with a `decoration-line` underline. **Unused** (I-13). | — |
| `ui/chip` | `href, active` | A pill filter, `rounded-full border`, filled when active. | `pages/search`, `pages/video` |
| `ui/tag` | `href, color` | A small label, `min-h-6` for the 24 px target, optional inline colour from the data. | `entity/opportunity-card` + 4 pages |
| `ui/badge` | `tone` | Four tones: `neutral`, `accent` (mint/25), `gold`, `positive`. | `article/meta`, `entity/opportunity-card` + 3 pages |
| `ui/arrow` | — | A 16 px chevron SVG that mirrors with `rtl:-scale-x-100`, with the comment "Points toward reading direction: end-ward in RTL, which is visually left." Used **once**. | `errors/page` |
| `ui/section-rule` | `title, href, more, id, tight` | Label, hairline, action. The heading `id` is a prop, not an attribute, "because `aria-labelledby` needs it on the `<h2>` and `$attributes` would put it on the wrapper." The rule is a flex spacer with a border, not an `<i>`, so a screen reader cannot read it as content. The label wraps rather than `nowrap`, because a French or English label is far longer than the Arabic and nowrap pushed the action link off a 320 px screen. 22 call sites — the layout spine of every listing page. | 22 sites |

### 4.8 Entity (3)

| Component | Props | What it does | Used by |
|---|---|---|---|
| `entity/opportunity-card` | `opportunity` | Badge (potential) + tag (industry), headline, summary, deadline in `gold-ink` until it passes. | `pages/company`, `pages/opportunities` |
| ~~`entity/company-card`~~ | — | **Removed 2026-12-08** (I-13): the companies rail and `related-companies` each have their own deliberate shape. |
| `entity/person-card` | `person` | Photo or monogram, name, `<x-ui.bidi>` title. **In use since 2026-12-08**: `pages/team` renders it. | `pages/team:30` |

### 4.9 Forms and feedback

There is **no form component layer**. No `ui/input`, `ui/select`, `ui/field`, `ui/alert` or
`ui/toast` exists. Every form field is hand-written at its call site:

| Field | File:line | Classes |
|---|---|---|
| Newsletter band email | `newsletter-band:49` | `rounded-full border-cream/25 bg-cream/10 … focus:border-mint focus-visible:outline-mint` |
| Newsletter page email | `pages/newsletter:47` | `rounded-lg border-line bg-white … focus:border-g-600 focus-visible:outline-g-600` |
| Search input | `pages/search:12` | same as newsletter page |
| 404 search input | `errors/page:36` | same |
| Four `<select>`s | `pages/opportunities:23,33,43,53` | `rounded-lg border-line bg-white px-3 py-2 text-sm`, no focus style of their own |
| Checkbox | `pages/opportunities:65` | `rounded border-line text-g-900 focus:ring-g-600` — the only `ring` in the codebase |

Feedback is also inline: `role="status"` paragraphs on `bg-cream/10` (`newsletter-band:25`),
`@error` paragraphs in `text-coral` on dark and `text-coral-ink` on light, honeypot fields
(`newsletter-band:36`, `pages/newsletter:36`) hidden from sight and from assistive tech,
and `data/empty` as the only reusable empty state.

The accessibility floor is in CSS, not in components: `:focus-visible { outline: 2px solid
var(--color-g-600); outline-offset: 2px }` (app.css:162–166), with the comment "Visible
focus is an accessibility floor, not a style choice," and `focus:outline-none` banned
outright and enforced by test. **Verified: zero occurrences in `resources/`** — the ban
holds.

The 24 × 24 target rule (WCAG 2.2, 2.5.8) is applied as `inline-flex min-h-6 items-center`
rather than extra padding, "so the box reaches 24px while the text stays on its existing
centre line." 30 occurrences of `min-h-6`. Two exceptions are documented at the call site:
`byline:31` uses `py-0.5` instead because the link must stay `block truncate`, and
`topbar:28` pads the 16 px search icon out to a 24 × 24 box.

### 4.10 Schema (5)

`schema/website`, `schema/organization` (both on the homepage), `schema/news-article`,
`schema/breadcrumbs`, `schema/person`. Each emits one `<script type="application/ld+json">`
through `App\Support\JsonLd::encode()`, pushed into the layout's `@stack('schema')`. They
carry no visual styling and one editorial rule worth recording: `schema/person:16–19`
refuses to emit `description` or `sameAs` because "there is no bio field on a user and no
verified social profile, so an invented biography is a fabricated credential." `profilePage`
switches a bare `Person` into a `ProfilePage` whose `mainEntity` is the person.

### 4.11 Advertising (1)

`ads/slot` (`placement`) renders an `aside`, a non-optional "advertisement" label outside
the link, and a `rel="nofollow sponsored noopener"` image link, recording an impression
server-side. It renders nothing when nothing is running — "an empty bordered box labelled
'advertisement' is a worse page than no box." **Unused** (I-13); the README lists
advertising as out of scope for launch.

---

## 5. Motion

Every moving thing in the codebase, with its reasoning.

### 5.1 The big story (the one orchestrated moment)

CSS at app.css:398–435, behaviour at `resources/js/big-story.js`.

```css
@media (prefers-reduced-motion: no-preference) {
    [data-carousel] .hero-photo { transition: opacity 480ms linear; }
    [data-carousel] .hero-photo img { transform-origin: var(--focal-at, var(--focal, 50% 50%)); }
    [data-carousel] .hero-photo.is-armed img { transform: scale(1.04); }
    [data-carousel] .hero-photo.is-drifting img { animation: hero-drift 5.48s linear both; }
    [data-carousel][data-paused] .hero-photo img { animation-play-state: paused; }
}
@keyframes hero-drift { from { transform: scale(1.04); } to { transform: scale(1); } }
```

| Parameter | Value | Reasoning |
|---|---|---|
| Dwell | **5000 ms** (`DWELL`, big-story.js:23) | The owner's floor: "under it the hero reads as a billboard rather than a publication." A test fails below 5000. |
| Fade | **480 ms linear** (`FADE`, big-story.js:24) | Inside the owner's 450–500 ms window. The incoming slide fades in **over** the outgoing one, which stays opaque beneath it, "so the frame never dips." |
| Drift | **5.48 s** = dwell + fade | "So the outgoing picture is still settling under the incoming one rather than stopping dead." A test ties the CSS duration to the JS timings. |
| Scale | **1.04 → 1.00** | Task 2.10 ran 1.06; the smaller excursion was adopted after a numeral measured 4.55 at 1.06. Never below 1.0, "which would expose the stage edges." |
| Origin | the slide's own focal point | "So the zoom settles on the subject the crop was framed around rather than on the box's centre." |
| Properties | `transform` and `opacity` only | "Compositor only… Traced: zero main-thread paints during the drift." No `will-change`, because nothing reported `compositeFailed`. |

Control behaviour, all reasoned in the file header:

- **Reduced motion**: nothing applies — no drift, no advance, and no pause control, because there is nothing to stop. Measured: 0 pixels change in 10 s. Prev/next remain.
- **Hover and keyboard focus** anywhere in the section freeze both the drift and the timer via `animation-play-state`; "removing the class would snap the picture to its rest scale."
- **Prev or next stops the advance for the session** (`sessionStorage`, key `masar.hero.manual`) and does not give it back; only pressing play resumes it.
- **The live region is `off` while it advances on its own** and `polite` once the reader navigates, "so an auto-advance announces nothing."
- **The pause control is injected by JS after the load event** (`addToggle`), reusing the next button's own class string "so it is the same circle, border and hover as its neighbours by construction." Its label states what pressing it will do; a separate `role="status"` line states what it did.
- **Only the next slide is fetched**, half a dwell in (2.5 s), and a fade never starts until that image has decoded — on a 400 kbps connection the fade waited and began at 8.3 s, 13 ms after the decode. "It never fades into an empty frame."
- **LCP discipline**: the carousel is its own Vite entry, imported only after the load event, the hero image's `decode()`, and two animation frames — because the load event alone fired at 243 ms while the hero painted at 262 ms. Until it arrives the section is `x-ignore`d and shows the server frame: slide one, still, at 1.04.

### 5.2 The masthead

`masthead:9–16`. The only two named-property transitions in the codebase:

```
transition-[margin] duration-200 motion-reduce:transition-none   (the header)
transition-[height] duration-200 motion-reduce:transition-none   (the inner row)
```

54 px at rest → 50 px once scrolled past 30 px. The 4 px goes to a margin so the box in
flow never changes height, and both animate with the same duration and curve "so the two
sum to 54px on every frame: an instant margin against a 200ms height dropped the page 4px
for the length of the transition."

### 5.3 Everything else

| Pattern | Count | Notes |
|---|---|---|
| Bare `transition` | **107** | Tailwind's default property list at 150 ms. No property is named (I-16). |
| `group-hover:scale-[1.03…1.06]` on images | 13 | Five distinct magnitudes (I-15). |
| `duration-700` | 10 | The image hover zoom. |
| `duration-500` | 1 | `rail-story:13`. |
| `duration-200` | 3 | Masthead. |
| `group-hover:scale-105` | 2 | Play buttons (`card-overlay:37`, `video-facade:38`). |
| `x-transition.opacity` | 1 | Mega-menu panel. |
| `x-transition:enter="transition duration-200"` | 1 | Mobile drawer. |
| `@keyframes` | **1** | `hero-drift`. No pulse, shimmer, spin or bounce anywhere. |

The global reduced-motion guard is app.css:168–174:

```css
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        animation-duration: 0.01ms !important;
        transition-duration: 0.01ms !important;
        scroll-behavior: auto !important;
    }
}
```

So although only two markup sites carry `motion-reduce:`, coverage is in fact global.

### 5.4 Static visual effects (not motion)

Three transforms and one filter are set once and never animate. They are mirrored for LTR
by hand, because neither `clip-path` nor `rotateY` mirrors on its own:

| Effect | Line | RTL | LTR |
|---|---|---|---|
| `.hero-photo` filter | 446–450 | `contrast(0.92) brightness(1.06)` — a shadow lift so "the unlit side of the skyline keeps its shapes instead of reading as a flat black mass" | same |
| `.diagonal-edge` | 471–477 | `polygon(0 0, 100% 0, 84% 100%, 0 100%)` | `polygon(16% 0, 100% 0, 100% 100%, 0 100%)` |
| `.issue-cover` | 523–531 | `perspective(950px) rotateY(14deg)` + `drop-shadow(-18px 22px 34px …)` | `rotateY(-14deg)` + `drop-shadow(18px …)` |
| `.issue-spine` | 533–547 | gradient `to left` | gradient `to right` |

The issue cover's comment states the reasoning plainly: "the prototype's -14deg is a
left-hand spine, which is the wrong hand for Arabic."

### 5.5 Deferred paint

`.defer-paint` (app.css:552–558): `content-visibility: auto`, `contain-intrinsic-size: auto
600px`, plus `background-color: var(--color-cream)` — "an explicit ground so a contrast
checker reading an unpainted subtree resolves a real colour instead of blending its way up
the tree." Applied by `pages/home.blade.php:68` to every section except `big_story` and
`leads`. `auto` on the intrinsic size means the placeholder height is the section's last
real height, so the scrollbar settles rather than jumping. The recorded trade (app.css:222–239)
is explicit: with it, a11y scores 93 and LCP 3.8 s; without it, a11y 100 and LCP 4.3 s, and
a standalone axe run reports zero violations either way.

---

## 6. RTL rules actually followed

Arabic is the default edition and RTL is the default direction; `dir` comes from the
locale registry (`layout/public.blade.php:30`). Two of six editions are RTL (`ar`, `ur-pk`).

### 6.1 Logical properties — fully held

`ENGINEERING` §5: "Use Tailwind **logical properties** (`ms-`, `me-`, `ps-`, `pe-`,
`start-`, `end-`) from the first line. Never `ml-`/`mr-`/`pl-`/`pr-`."

**Verified across all of `resources/views/`:**

| Pattern | Occurrences |
|---|---|
| `ml-` / `mr-` / `pl-` / `pr-` | **0** |
| `text-left` / `text-right` | **0** |
| `left-N` / `right-N` | **0** |

Every inset, margin, padding, border side and alignment is logical: `ms-auto`, `me-1`,
`ps-3`, `pe-6`, `start-0`, `end-0`, `inset-y-0 end-0`, `border-s`, `border-s-4`,
`border-s-mint`, `text-start`, `inset-inline-start`, `padding-inline-start`,
`margin-inline`, `border-inline-start`. Even the bundled pagination view was replaced for
this reason (`vendor/pagination/masar.blade.php:2–3`: "Laravel's bundled pagination views
use ml-/mr- utilities, which break in RTL. This one uses logical properties throughout.").

Dividers are consistently **start-edge borders** rather than a rule per direction, so
grids mirror with no direction-specific CSS: `key-numbers:32` (`[&:not(:first-child)]:border-s`),
`summary-box:27` (`md:border-s md:border-t-0`), `source-list:40`, `ticker:31`.

### 6.2 Glyph mirroring — selective, by rule

Directional glyphs mirror; symmetric ones do not. 29 `rtl:` utilities, almost all
`rtl:-scale-x-100`:

| Mirrored | Not mirrored |
|---|---|
| Arrows: `ui/arrow:2`, `card-article:52`, `card-overlay:69`, `dark-card:44`, `tiles:43`, `section-rule:27`, `band-heading:20,29,33`, `data-grid:23`, `markets:62`, `issue:46`, `intelligence:197`, `big-story:221,292,310` | Search icon (`topbar:32`) |
| Section icons (`section:22`, `path-steps:32`) — "so a directional glyph points the way the reader is going, not the way the prototype's English did" | Close ✕ (`mobile-nav:33`) |
| Play triangles (`card-overlay:38`, `video-facade:39`) with the optical offset also flipped: `ms-1 rtl:ms-0 rtl:me-1` | Fact-check shield (`fact-check-badge:11`) |
| Play glyph in the injected pause control (`big-story.js:95`) | Tick (`source-list:43`), summary lines (`summary-box:16`), file icon (`reports:17`), hamburger, globe |
| | **The world map** — `intelligence:88–90`: "It does not mirror in RTL: a mirrored world is a wrong world, not a translated one." |

The admin theme states the same rule in CSS (`theme.css:109–112`): `[dir='rtl']
.fi-sidebar-item-icon { transform: scaleX(1); /* icons are symmetric; do not mirror glyphs */ }`.

Mirrored gradients and clip-paths are listed in 5.4. Every one is a hand-written
`[dir='ltr']` counterpart, because these properties do not mirror themselves.

### 6.3 Bidi isolation — two tools, one rule for choosing

`ENGINEERING` §5 states the distinction precisely: "**Forced `direction: ltr` is for values
that are only ever Latin** — dates, tickers, emails, URLs. An editor-entered figure can be
`+24%` or `31 مليار ريال`; wrap those in `<bdi>`, which isolates without imposing a
direction. `ltr-isolate` on the second kind reverses it."

**Tool 1 — `.ltr-isolate`** (app.css:182–186), for values that are always Latin:

```css
.ltr-isolate { direction: ltr; unicode-bidi: isolate; display: inline-block; }
```

Used on: every `<time>` (`byline:46,60`, `meta:17`, `card-article:47`, `fact-check-badge:17`,
`source-list:29,51`, `as-of:12`, `opportunity-card:30`, `opportunities:43`, `big-story:210`),
emails and social handles (`footer:48,53`), the newsletter email input, URLs (`blocks:121`),
tickers (`company-card:19`), market codes (`market-row:5`, `pages/markets:26`), and the
newsletter band's email field.

**Tool 2 — `<bdi>`**, for editor-entered values that may be Arabic or Latin. Used on every
market figure and percentage: `figure:9,21`, `key-numbers:46`, `stat:6`, `ticker:57,76`,
error codes (`errors/page:25`, `errors/standalone:48`), the photograph credit (`hero:90`),
and the copyright year. `key-numbers:33–37` carries the clearest statement of why: "A value
is sometimes a bare figure ('+24%') and sometimes a figure inside Arabic ('31 مليار ريال');
isolating without forcing a direction lets the browser resolve each correctly, where a hard
`direction:ltr` reverses the Arabic one."

**Tool 3 — `<x-ui.bidi>`** (`ui/bidi.blade.php`), for cross-script text. It detects Arabic
script in a value on a page whose own script is neither `arabic` nor `nastaliq` and wraps it
in `<bdi lang="ar" dir="rtl">` "so a screen reader voices it as Arabic and the line breaks
it as Arabic." Eleven call sites, all market labels and fallen-back entity names. The same
pattern appears by hand for language names: `footer:84–87` and `language-switcher:34` give
each edition link its own `lang` and `dir` "so a screen reader does not read «اردو» in an
English voice," and `masthead:24` marks the Arabic half of the wordmark `lang="ar" dir="rtl"`.

### 6.4 Numerals — one system, enforced three ways

Western Arabic numerals (0–9), never Eastern Arabic-Indic (٠-٩), is a locked decision
(`ENGINEERING` §2). Enforced at three levels:

1. `html { font-variant-numeric: lining-nums; font-feature-settings: 'lnum' 1 }` (app.css:80–81), with the comment "some Arabic faces default to Arabic-Indic without this."
2. `.nums-tabular` (app.css:189–192) adds `tabular-nums` / `'tnum' 1` — "Data tables align on the digit, not the glyph." **67 occurrences**, on every figure, date, rank, reading time and table.
3. The admin theme repeats both on `html, body, .fi` (`theme.css:42–45`).

Dates are formatted `Y-m-d` everywhere, with the machine value in `datetime=""` as
`toIso8601String()`. Changes are `number_format(abs($change), 2)` with the sign carried by a
glyph, so the minus sign never enters the bidi run.

### 6.5 Text that must survive translation

Several decisions exist only because six editions share one layout:

- **No `whitespace-nowrap` on section titles.** `section-rule:9–13`: "a French or English label is far longer than the Arabic one, and nowrap pushed the action link off a 320px screen (measured, i18n audit)." `text-balance` instead.
- **Per-script tagline width**: `w-20` for Arabic/Nastaliq, `w-32` otherwise (`masthead:35–39`) — "at w-20 the English stacked to four lines."
- **Length-driven type sizing**, not edition-driven: `intelligence:191` picks `text-[1.75rem]` or `text-[1.35rem]` by `mb_strlen($title) <= 60`; `key-numbers:43–44` steps the figure down past 8 characters.
- **Wrap rather than truncate** where a cut would mislead: `intelligence:64–66` ("«Marché de démonstration B» was cut to «Marché de démo…», which the Arabic never was"), `related-companies:14–15` ("a company's name cut mid-word is worse than a cell two lines tall").
- **Nastaliq descenders need a taller line box when clipped**: `theme.css:189–195` gives `.truncate` and nine Filament label classes `line-height: 2.2` for `html:lang(ur)`, because "a final ی loses its tail and reads as a broken word."
- **Zero hardcoded interface text** in public templates; all six editions carry 13 lang files each (`lang/{ar,en,fr,hi,ur-pk,zh-hans}/`), with `TranslationParityTest` requiring every Arabic key in all six with the same placeholders.

---
---

# INCONSISTENCIES

Twenty-three findings. Severity is my own judgement: **High** = a reader sees a defect, or
a documented guarantee is false; **Medium** = the system has two answers to one question
and a new developer would pick wrong; **Low** = tidiness or dead weight.

---

## I-1 · Three divergent copies of the colour palette — HIGH

The tokens are declared in **three** places. `app.css` holds the current palette.
`resources/css/filament/admin/theme.css` and `public/css/homepage-preview.css` hold the
superseded pre-October palette, and the admin file **asserts that it does not**.

`resources/css/filament/admin/theme.css:12–13`:

> "These tokens come from docs/ENGINEERING.md §2 and are **the same ones the public site
> uses**, so the newsroom works inside the brand rather than beside it."

Eight of ten differ:

| Token | `app.css` (current) | `theme.css:16–27` | `homepage-preview.css:2` |
|---|---|---|---|
| g-950 | `#001D17` | `#071A10` | — |
| g-900 | `#002E24` | `#0E2A1C` | `#0E2A1C` |
| g-700 | `#0F4A3B` | `#1A4531` | — |
| g-600 | `#14614C` | `#1E5E3F` | — |
| mint | `#7FB69A` | `#7FB69A` ✓ | `#7FB69A` ✓ |
| cream | `#F5F2E9` | `#F6F4EF` | `#F6F4EF` |
| line | `#E4DFD1` | `#E2DED4` | `#E2DED4` |
| ink | `#0D1C17` | `#14181A` | `#14181A` |
| gold | `#C9A063` | `#C9A063` ✓ | `#C9A063` ✓ |
| ink-3 | `#5E6A63` | `#61696F` | `#7C848A` |

`app.css:24–26` dates the change: "Deep teal-green, not the blue-green it was." The
palette migration reached `app.css` and neither of the other two declarations. The admin
theme is internally self-consistent (its `ink-3` was retuned to `#61696F`, **5.08:1** on its
own lighter cream — **verified**), so nothing looks broken; the newsroom is simply a
different green from the site, and the comment is the third instance in this repo of a
comment asserting a guarantee that reality had inverted — the exact failure mode
`ENGINEERING` §5 and §7 are written about.

**`public/css/homepage-preview.css` is worse**, because its divergent `--ink-3: #7C848A`
measures **3.46:1** on its own `--cream` **(verified)** and is applied at
`font-size: 12px` (`.meta`, line 16) and `11px` (`.card .sub`, line 20). That fails WCAG
1.4.3. The canonical `--ink-3` is 5.05.

`homepage-preview.css` also introduces two colours that exist in no palette: `#fff` for
cards (line 18) and `#b4522e` for the empty state (line 21).

**Fix**: delete both token blocks and import the canonical ones, or — if the admin must
stay lighter — say so in the comment and record the admin ratios beside the public ones.

---

## I-2 · `bg-white` / `text-white` is the most-used surface and has no token — HIGH

71 occurrences across 44 files **(verified by grep)**. The palette declares `--color-cream`
as the page and nothing for the card surface, so the single most repeated surface decision
in the codebase is an untokenised Tailwind default. `app.css:20` states the rule it breaks:
"Components consume these names and never a hex value, so a palette change is one edit here
rather than a search across every template." A warmer card white would today be a 71-site
search-and-replace.

Representative sites: `card-article:10`, `data/table:4`, `data/stat:2`, `rail-panel:2`,
`source-list:5`, `expert-insight:7`, `path-steps:21`, `related-companies:9`, `blocks:57,71,117`,
`company-card:3`, `person-card:3`, `opportunity-card:7`, `tiles:18`, `issue:14`, `markets:13,37`,
`data-grid:9`, `companies:8`, `intelligence:49,153`, `mega-menu:49`, `language-switcher:30`,
`ads/slot:28`, `summary-box:10` (`bg-white/60`), `errors/page:36,48`, and 14 page templates.

**Separately**, `text-white` is used where `text-cream` is the documented token and where
the component's own contrast note accounts for cream:

- `ticker:57` — the market value, `text-white`
- `ticker:86` — the terminating link, `text-white`
- `ticker:31,86` — `border-white/[0.07]`
- `big-story:149,219,259,291,309` — kicker, button, step labels, both carousel buttons
- `big-story:219,291,299,309` — `border-white/70`, `border-white/30`
- `big-story:219,255,291,309` — `bg-white/10`, `bg-white/25`

No contrast failure results (white on `--color-band` is **19.25:1**, **verified**), but the
annotation at `ticker:2–3` documents cream while the markup paints white, and the brand's
own rule is that `--color-ink` is "very dark green rather than black" — the same logic
should make the light end cream rather than white.

---

## I-3 · Twenty-nine arbitrary font sizes against a nine-step named scale — HIGH

104 occurrences of 29 distinct `text-[…]` values, against 317 occurrences of 9 named steps
**(verified by grep)**. `@theme` declares no type scale at all beyond `--text-body`, so
there is no scale to be consistent with.

Twelve values crowd the 0.7–0.95 rem band:

| Value | Count | Example sites |
|---|---|---|
| `text-[0.7rem]` | 22 | `card-article:27,29,42`, `card-lead:10,15`, `rail-story:18`, `issue:35`, `markets:38,47`, `video:40`, `related-companies:21`, `as-of:7`, `dark-card:25`, `opportunities` |
| `text-[0.65rem]` | 12 | `sponsored-flag:14`, `card-row:20`, `key-numbers:54`, `issue:16`, `companies:15`, `data-grid:10`, `intelligence:96,115,187`, `newsletter-band:68`, `ads/slot:19,20` |
| `text-[0.85rem]` | 6 | `card-rank:22`, `card-row:22`, `issue:23`, `markets:54`, `intelligence:117`, `reports:22` |
| `text-[0.75rem]` | 6 | `section-rule:15`, `mega-menu:17`, `big-story:149,259`, `intelligence:154` |
| `text-[0.8rem]` | 5 | `card-article:38`, `related-companies:16`, `intelligence:101` |
| `text-[0.82rem]` | 3 | `card-story:26`, `rail-story:24`, `video:37` |
| `text-[0.9rem]` | 4 | `intelligence:29,137,192` |
| `text-[0.72rem]` | 2 | `intelligence:44`, `opportunities:39` |
| `text-[0.78rem]` | 2 | `companies:13`, `intelligence:138` |
| `text-[0.78125rem]` | 2 | `mega-menu:17`, `tiles:35` |
| `text-[0.95rem]` | 2 | `card-overlay:13`, `markets:17` |
| `text-[0.84375rem]` | 1 | `big-story:270` |

Three pairs are the same visual rank spelled differently: `card-rank:22` and `card-row:22`
use `text-[0.85rem]` while `rail-story:24` and `video:37` use `text-[0.82rem]` for the same
small-headline role. `companies:13` sets a company wordmark at `text-[0.78rem]` and
`related-companies:16` sets the same wordmark at `text-[0.8rem]`.

**Fix**: declare the real scale in `@theme` (`--text-micro`, `--text-label`, `--text-meta`,
`--text-card`, …) from the values already in use, and collapse the 0.7–0.95 band to three
or four steps.

---

## I-4 · Font weights requested that no shipped face provides — HIGH

`masar-fonts.css` declares Readex Pro at **500 and 600 only** (lines 17–55), with the
explicit policy at lines 14–15 that only reachable weights are declared, and
`app.css:158` setting heading weight to 600 "so no heading falls back to a 400 face we no
longer ship."

Seven sites request 700 and two request 400 from that family. Every one is synthesised by
the browser:

| Site | Request |
|---|---|
| `ui/section-rule.blade.php:13` | `font-display font-bold` → 700 (every section label on every listing page — 22 call sites) |
| `layout/masthead.blade.php:24` | `font-display text-[1.5rem] font-bold` → 700 (the Arabic wordmark, on every page) |
| `errors/standalone.blade.php:39` | `font-display text-[1.5rem] font-bold` → 700 (the same lockup, duplicated) |
| `layout/ticker.blade.php:54` | `font-display text-[0.5625rem] font-bold` → 700 |
| `layout/ticker.blade.php:86` | `font-display text-[0.6875rem] font-bold` → 700 |
| `home/opportunities.blade.php:30` | `text-[0.6rem] font-bold` → 700 |
| `layout/footer.blade.php:87` | `font-bold` on the current edition's name → 700 |
| `layout/newsletter-band.blade.php:68` | `font-display … font-normal` → 400 |
| `home/intelligence.blade.php:132` | `font-display text-lg font-normal` → 400 |

Synthetic bold on an Arabic face smears the joins; synthetic weight at the ticker's
9 px makes the label mushy. The masthead wordmark is the brand's primary mark and it is
faux-bold on every page of the site.

**Fix**: either ship Readex Pro 700 (two more subset files, ~45 KB) or change these to
`font-semibold`. The two `font-normal` uses should be `font-medium` (500 is shipped), or
switch to `font-sans`, which does ship 400.

---

## I-5 · Five token pairs have two different measured contrast ratios recorded — HIGH

The project's stated discipline is that every ratio is measured and re-measured by the
suite. Two sets of figures are in the repo, and I traced the second set's provenance: it
was measured against the **superseded palette that still lives in `theme.css`** (I-1).

I recomputed all of them **(verified)**:

| Pair | `app.css` / §2 says | Elsewhere says | True, current palette | True, old palette |
|---|---|---|---|---|
| mint on cream | **2.07** (app.css:46; 9 component comments) | **2.11** (`ENGINEERING` §6:527; `explore-card:4`) | **2.07** | 2.11 (old cream `#F6F4EF`) |
| mint on g-950 | **7.63** (app.css:27,46) | **7.78** (`ENGINEERING` §6:527) | **7.63** | 7.78 (old g-950 `#071A10`) |
| gold on cream | **2.16** (app.css:46) | **2.42** (`ENGINEERING` §6:527) | **2.16** | 2.20 — *2.42 is gold on plain **white***, not on any cream |
| mint-2 on g-950 | **10.78** (app.css:47; `newsletter-band:3`) | **11.0** (`ticker:2`) | **10.78** | 11.00 (old g-950) |
| coral on g-950 | **6.98** (app.css:48; `newsletter-band:3`) | **7.13** (`ticker:2`) | **6.98** | 7.13 (old g-950) |
| cream on g-950 | **15.79** (app.css:27) | **16.41** (`ticker:3`) | **15.79** | 16.41 (old pair) |

`app.css` and `ENGINEERING` §2 are correct throughout. The figures in `ENGINEERING` §6:527,
`layout/ticker.blade.php:2–3` and `explore-card.blade.php:4` are stale.

`ENGINEERING` §6:527 is the worst, because one sentence mixes three grounds: *"`text-mint`
and plain `text-gold` fail on cream (2.11 and 2.42) and pass on g-950 (7.78)"* — 2.11 is
mint on the old cream, 2.42 is gold on white, 7.78 is mint on the old g-950. It is the
sentence that states the rule the test suite enforces.

**Also**: `layout/ticker.blade.php:2` names the wrong ground. It says "every foreground here
renders on g-950 or g-850," but the band paints `bg-band` (`#04110D`, line 17). On the real
ground the figures are mint-2 **11.74**, coral **7.60**, cream **17.19**, white **19.25**
**(verified)** — all pass, but none is the number written down.

---

## I-6 · A referenced CSS class that does not exist — HIGH

`resources/views/components/home/big-story.blade.php:122`:

```blade
<div class="hero-seam absolute inset-x-0 top-0 z-0 h-16" aria-hidden="true"></div>
```

**`.hero-seam` is defined nowhere** — not in `app.css`, not in `masar-fonts.css`, not in
`theme.css`, not in `public/css/`, not in any Blade file, not in any JS file **(verified by
grep across `resources/`, `app/`, `public/`)**. The element renders as a bare 64 px-tall
transparent div across the top of the homepage hero.

Whatever it was meant to do — a gradient seam softening the join between the ticker and
the photograph, going by the name and the position — it does nothing. This is the precise
failure `ENGINEERING` §6:528 is written about ("A CSS override must target a class the
framework actually renders. Dead CSS fails silently"), occurring in the opposite direction:
dead markup instead of dead CSS.

`ENGINEERING` §2:110 also records `.steps-scrim` as removed from the homepage; that one is
genuinely gone from both CSS and markup.

---

## I-7 · A contrast ratio recorded on the wrong line, and it fails — HIGH

`resources/views/components/article/key-numbers.blade.php:50–58`:

```blade
{{-- Source and date in the same breath as the figure… cream/50 is 6.4:1
     on g-900 — quiet, not unreadable.
     contrast-safe: on --g-900. --}}
<p class="mt-1.5 text-[0.65rem] leading-5 text-cream/50">
```

`--color-cream` at 50 % over `--color-g-900` is **4.36:1** **(verified)**, not 6.4. It
fails WCAG 1.4.3 for normal-size text, and the text is `0.65rem` ≈ 10.4 px.

**6.37** is the ratio of `cream/65` on `g-900` — which is line 48, the `<dt>` label
directly above. The figure was measured for one line and written above another.

This is the source-and-date line under every key number, and the project's own rule
(§5) is that a figure must be "labelled, dated, attributed" — so this is the attribution
that makes the band publishable, set below AA.

**Fix**: `text-cream/65` → 6.37:1, matching the label above it, and correct the comment.

---

## I-8 · Newsletter band input: placeholder and border below minimum — HIGH

`resources/views/components/layout/newsletter-band.blade.php:49`:

```
class="… border border-cream/25 bg-cream/10 px-4 py-2.5 text-cream placeholder:text-cream/40 …"
```

Computed over the field's own ground (`cream/10` over `g-900`, which resolves to
`rgb(24 66 56)`) **(verified)**:

| Element | Ratio | Requirement |
|---|---|---|
| Placeholder `cream/40` | **2.96:1** | 4.5:1 (WCAG 1.4.3 — placeholder text is text) |
| Border `cream/25` on `g-900` | **2.10:1** | 3:1 (WCAG 1.4.11 — the border is the field's only visible boundary) |
| Typed text `cream` | 10.05:1 | ✓ |

The placeholder is `name@example.com`, a real format hint, and this form appears on **every
page of the site** (it is rendered by `layout/public.blade.php:138`). The same component
carries a `contrast-safe:` annotation at line 2 that accounts only for the mint/coral
foregrounds, not for the form field.

The equivalent field on `pages/newsletter.blade.php:47` sits on `bg-white` with
`border-line` and does not have this problem — two different treatments of the same input
(see I-18).

**Fix**: `placeholder:text-cream/55` (4.6:1) and `border-cream/45` (3.1:1), or put the
field on a lighter ground.

---

## I-9 · `[x-cloak]` is used but never defined, so hidden panels flash — HIGH

Alpine's `x-cloak` only hides anything if the page declares `[x-cloak] { display: none
!important }`. **No such rule exists** in `app.css`, `masar-fonts.css`, `theme.css` or
`public/css/` **(verified by grep)**, and `resources/js/app.js` adds none.

Seven `x-cloak` attributes across four components:

| Site | What is exposed before Alpine initialises |
|---|---|
| `home/intelligence.blade.php:51,110,127,149` | **All four tab panels at once** — market pulse, trending sectors, opportunity radar and key numbers stacked vertically |
| `layout/mega-menu.blade.php:48` | The 540 px mega-menu dropdown panel, open |
| `layout/mobile-nav.blade.php:22` | The full-screen drawer and its `bg-g-950/40` backdrop |
| `layout/language-switcher.blade.php:29` | — mitigated: it also carries `style="display:none"` |

`@vite` emits `<script type="module">`, which is deferred, so the window is real: the
document paints, then Alpine boots and `x-show` collapses everything. The intelligence
section is the visible one — four panels where one belongs, on the homepage.

`language-switcher:29` shows the author knew about the inline-style workaround and applied
it in one place only. `big-story.blade.php` solves the same problem a third way, with
server-rendered `style="visibility:hidden"` / `style="display:none"` on non-current slides.
Three mechanisms, one missing.

**Fix**: add `[x-cloak] { display: none !important }` to `@layer base` in `app.css`.

---

## I-10 · Three container widths, and two of them bypass the container component — MEDIUM

`ui/container.blade.php:2` states the intent: "Side padding lives here, once, so no page
can lose its gutter."

| Width | Site |
|---|---|
| `max-w-[1300px]` | `ui/container.blade.php:3` — the canonical page width, and the constant `--scrim-edge` is computed from (app.css:271) |
| `max-w-[1400px]` | `ui/container.blade.php:3`, `:wide` variant |
| `max-w-[1300px]` | `home/big-story.blade.php:140` — **hardcoded**, duplicating the container's own value rather than using the component |
| `max-w-[1280px]` | `pages/article.blade.php:79` — a **third** width, nested inside a 1300 px container |

`big-story:140` reads `mx-auto grid min-h-[34rem] w-full max-w-[1300px]`, reimplementing
`container` because the section is full-bleed and needs the grid, not the padding — but it
duplicates the magic number that `--scrim-edge` also hardcodes, so the 1300 now lives in
three places (`container.blade.php:3`, `app.css:271`, `big-story:140`) and a change to the
page width would silently desync the hero gradient.

`article:79`'s 1280 is 20 px narrower than the container around it, for no stated reason.

**Fix**: `--container-page: 1300px` in `@theme`, consumed by all three.

---

## I-11 · `ui/grid` exists, and the homepage hand-writes its grids instead — MEDIUM

`ui/grid.blade.php` provides exactly the 3-across and 4-across patterns the homepage needs
(`sm:grid-cols-2 lg:grid-cols-3`, `sm:grid-cols-2 lg:grid-cols-4`). It is used by six
**page** templates and **zero** home components.

`home/cards.blade.php:9` reimplements it, with a gap the component does not offer:

```blade
<div @class(['grid gap-5', 'sm:grid-cols-2 lg:grid-cols-3' => $cols === 3, 'sm:grid-cols-2 lg:grid-cols-4' => $cols === 4])>
```

`ui/grid` offers `gap-4 / gap-6 / gap-8`; this uses `gap-5`. Also hand-written:
`home/opportunities:7` (`grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4` — identical to
`<x-ui.grid :cols="3" gap="sm">`), `home/companies:5`, `home/tiles:12`,
`related-companies:6`, `footer:4`.

`ENGINEERING` §6: "Do not invent a new component if an existing one fits." The inverse
holds here — the component fits and is bypassed.

---

## I-12 · Four components duplicated by hand-written markup elsewhere — MEDIUM

| Component | Reimplemented at | Difference |
|---|---|---|
| `article/card-rank` (`grid-cols-[1.875rem_1fr]`, numeral, headline) | `home/markets.blade.php:52–55` | `grid-cols-[1.625rem_1fr]`, unpadded numeral, `text-[0.85rem]` vs the component's `text-[0.85rem] font-medium` |
| `article/card-row` / `article/rail-story` | `home/video.blade.php:21–42` | A 6.5 rem thumb row with a play glyph; otherwise the same structure, the same `border-b border-line py-… first:pt-0 last:border-0`, and `text-[0.82rem]` to match `rail-story` exactly |
| `article/related-companies` (company cell: logo or typeset wordmark + industry) | `home/companies.blade.php:7–16` | `<b>` instead of `<span>`, `text-[0.78rem]` instead of `text-[0.8rem]`, `rounded-lg px-2 py-3.5` instead of `rounded-lg px-2 py-4`, `gap-1` instead of `gap-1.5` |
| ~~`entity/person-card`~~ | — | **Resolved 2026-12-08.** The team page now renders the component. Its hand-rolled card also read `role`, which is not a column on `person_translations` — the column is `title` — so no title had ever rendered on that page. The orphan sweep found it: the version that was right was the one nothing used. |

The `home/companies` ÷ `related-companies` pair is the clearest: two files, two markups,
two type sizes, same editorial rule ("a wordmark we typeset is ours; a scraped logo is
not"), written out twice in both comment and code.

---

## I-13 · Seven components are never used — MEDIUM

**Verified** by searching every `.blade.php` and `.php` in `resources/views` and `app` for
each component's tag; there are no `<x-dynamic-component>` call sites anywhere.

| Unused component | Note |
|---|---|
| `ads/slot` | Advertising is "out of scope for launch" per the README roadmap — so this is built-ahead, not rot |
| `article/explore-card` | Carries 4 lines of comment arguing for its own existence ("which is why this is its own file: the contrast test allows the token by component, not by page") and has no call site |
| `data/stat` | Duplicated by hand at `pages/markets:22–34` |
| `data/market-row` | A `<tr>` for a market table that is never rendered; `pages/markets` uses cards instead |
| `entity/company-card` | Duplicated by hand at `home/companies:7` and `related-companies:8` |
| `entity/person-card` | Duplicated by hand at `pages/team:23` |
| `ui/link` | `prose-masar a` (app.css:617–626) covers prose links; nothing uses the component |

`ui/arrow` is at the edge of this list — one call site (`errors/page:50`) against sixteen
hand-written arrows (I-14).

The README's "Blade components: 83" is therefore 76 live components and 7 shelf items.

---

## I-14 · Four implementations of one arrow — MEDIUM

| Implementation | Count | Sites |
|---|---|---|
| `<x-ui.arrow />` — the component, a chevron | 1 | `errors/page:50` |
| A literal `→` in a `<span aria-hidden>` with `rtl:-scale-x-100` | 9 | `section-rule:27`, `band-heading:20`, `ticker:88`, `dark-card:40`, `data-grid:23`, `markets:62`, `issue:46`, `intelligence:197`, `big-story:221,310` |
| Inline `<svg><path d="M5 12h14m0 0l-7-7m7 7l-7 7"/>` | 4 | `card-article:52`, `card-overlay:69`, `dark-card:44`, `tiles:43` |
| Inline `<svg><path d="M19 12H5m0 0l7 7m-7-7l7-7"/>` (reversed) | 1 | `band-heading:29` (paired with the forward one at `:33`) |
| Literal `←` | 1 | `big-story:292` |
| Literal `↓` | 1 | `reports:26` |
| Literal `↑` | 1 | `footer:95` |
| Literal `›` | 2 | `hero:37,39` (breadcrumb) |

Two of them even disagree on the mirroring utility: `section-rule:27` uses `inline-block
rtl:-scale-x-100` while `band-heading:20` and `dark-card:40` use `rtl:inline-block
rtl:-scale-x-100` — the latter only becomes `inline-block` in RTL, so in LTR the transform
has no effect on an inline span.

A trailing `→` on link text is also the generic default the brief's own "restrained,
editorial" direction argues against, and it appears nine times.

---

## I-15 · One hover gesture, five magnitudes and three durations — MEDIUM

Thirteen image hover-zooms **(verified by grep)**:

| Scale | Duration | Sites |
|---|---|---|
| `scale-[1.03]` | 700 ms | `card-article:19`, `dark-card:17` |
| `scale-[1.04]` | 700 ms | `card-overlay:29`, `card-story:13`, `intelligence:181`, `opportunities:24` |
| `scale-[1.05]` | 700 ms | `card-row:13`, `tiles:26`, `video:29` |
| `scale-[1.05]` | **500 ms** | `rail-story:13` |
| `scale-[1.06]` | 700 ms | `card-lead:25` |
| `scale-105` | **default 150 ms** | `card-overlay:37`, `video-facade:38` (play buttons) |

There is no stated rule mapping card weight to zoom magnitude — and the mapping that exists
runs backwards: the largest card (`card-overlay`, a section lead) zooms 1.04 while the
smallest thumbnail (`card-lead`, a 92 px square) zooms 1.06, where the same percentage of
a small box is a smaller optical movement.

The project's own `big-story` motion is reasoned to three decimal places, with the scale,
the duration and the easing all justified by measurement. The card hovers are the one place
where motion is unreasoned, and they are 13 of the 15 moving things on the site.

---

## I-16 · 107 transitions and none of them names a property — MEDIUM

`transition` with no property appears **107 times**. In Tailwind 4 that animates
`color, background-color, border-color, text-decoration-color, fill, stroke, opacity,
box-shadow, transform, filter, backdrop-filter` for every one of them.

Only three sites name what moves: `masthead:9` (`transition-[margin]`), `masthead:15`
(`transition-[height]`), and `mega-menu:48` (`x-transition.opacity`).

Several are measurably over-broad. `card-article:10`'s `<article>` carries no transition,
but its image at `:19` carries `transition duration-700` while only `transform` changes —
so `filter`, `box-shadow`, `backdrop-filter` and eight other properties are also watched
for 700 ms on every card on a nineteen-section front page. `card-overlay:29` transitions
both `transform` and `opacity` and would be correct as `transition-[transform,opacity]`.

The global reduced-motion clamp (app.css:168) covers the accessibility risk; this is a
clarity and paint-cost finding, not an a11y one.

---

## I-17 · `ui/badge`, `ui/tag` and `ui/chip` overlap, and two are used side by side — MEDIUM

| Component | Classes | Target size |
|---|---|---|
| `ui/badge:10` | `inline-flex items-center gap-1 rounded px-2 py-0.5 text-xs font-medium` + 4 tones | **no `min-h-6`** |
| `ui/tag:10` | `inline-flex min-h-6 items-center rounded px-2 py-0.5 text-xs font-medium` + optional inline colour | `min-h-6` |
| `ui/chip:5` | `inline-flex items-center rounded-full border px-3 py-1 text-sm` | no `min-h-6` |

`badge` and `tag` differ in three things: the `gap-1`, the `min-h-6`, and the default
neutral (`bg-ink/8 text-ink` vs `bg-g-900/8 text-g-900`). Nothing documents which to reach
for.

`entity/opportunity-card.blade.php:9–11` uses **both, adjacent**:

```blade
<x-ui.badge :tone="$tone">{{ $potential?->label() }}</x-ui.badge>
<x-ui.tag>{{ $opportunity->industry->displayName() }}</x-ui.tag>
```

So one row carries two pills of the same visual class at two different minimum heights. The
`min-h-6` on `tag` exists for WCAG 2.5.8 with a comment explaining it ("a tag is a
standalone link, so the inline exception does not cover it"), and `badge` has the same
problem without the fix when it is given an `href`.

**Additionally**, the `badge tone="accent"` treatment (`bg-mint/25 text-g-950`) is
hand-inlined in two card weights rather than using the component:
`card-article:27` and `card-story:20` both write
`rounded bg-mint/25 px-2 py-0.5 text-[0.7rem] font-medium text-g-950` — identical to each
other and one size-step off the component.

---

## I-18 · Four form-field treatments, two focus mechanisms, no form components — MEDIUM

The design system has no `ui/input`, `ui/select` or `ui/field`. Six inputs across five
files, with four distinct treatments:

| Site | Shape | Focus |
|---|---|---|
| `newsletter-band:49` | `rounded-full border-cream/25 bg-cream/10` | `focus:border-mint focus-visible:outline-2 outline-offset-2 outline-mint` |
| `pages/newsletter:47` | `rounded-lg border-line bg-white` | `focus:border-g-600 focus-visible:outline-2 outline-offset-2 outline-g-600` |
| `pages/search:12` | `rounded-lg border-line bg-white` | same as above |
| `errors/page:36` | `rounded-lg border-line bg-white` | same as above |
| `pages/opportunities:23,33,43,53` | `rounded-lg border-line bg-white px-3 py-2` | **nothing** — relies on the global `:focus-visible` floor |
| `pages/opportunities:65` | `rounded border-line text-g-900` | `focus:ring-g-600` — **the only `ring` in the codebase**, and `focus:` not `focus-visible:`, so it fires on mouse click too |

Three of the four inputs duplicate an identical 7-utility focus string. The focus colour
differs by context (`mint` on the band, `g-600` elsewhere), which is defensible, but
nothing records the rule.

---

## I-19 · The error layout duplicates the masthead lockup — MEDIUM

`resources/views/errors/standalone.blade.php:34–43` reproduces
`layout/masthead.blade.php:15–25` verbatim in its measurements:

| | `masthead` | `errors/standalone` |
|---|---|---|
| Row height | `h-[3.375rem]` (:15) | `h-[3.375rem]` (:36) |
| Lockup wrapper | `flex shrink-0 items-baseline gap-2.5` (:17) | `flex items-baseline gap-2.5` (:37) |
| Latin wordmark | `font-display text-[2.375rem] font-semibold leading-none tracking-[0.05em] text-g-950` (:20) | identical (:38) |
| Arabic wordmark | `font-display text-[1.5rem] font-bold leading-none text-g-700` (:24) | identical (:39) |

The duplication is **documented and deliberate** (lines 1–12): the 500/503 page must render
when the database, cache or settings are unavailable, so it reads none of them, and "the
brand lockup is written out for the same reason the masthead's is read from settings: here
there may be no settings to read." That reasoning is sound for the *text*. It does not
require duplicating the *measurements* — a `layout/lockup` component taking the strings as
props would serve both, and today a change to the wordmark's size or tracking must be made
twice (and the faux-bold of I-4 exists in both copies).

Note that `errors/standalone.blade.php:39` also drops `lang="ar" dir="rtl"` from the Arabic
wordmark, which `masthead:24` sets.

---

## I-20 · The error layout preloads the wrong font subset in five of six editions — MEDIUM

`layout/public.blade.php:110–112` picks the preloaded subset from the edition's script, with
the reasoning that "preloading the Arabic file there would spend the window on glyphs no
line uses."

`errors/standalone.blade.php:29–30` hardcodes Arabic:

```blade
<link rel="preload" as="font" type="font/woff2" href="/fonts/readex-pro-600-arabic.woff2" crossorigin>
<link rel="preload" as="font" type="font/woff2" href="/fonts/ibm-plex-sans-arabic-400-arabic.woff2" crossorigin>
```

The page immediately above resolves `$locale` and `$direction` from
`ErrorPageLocale::apply()`, so it knows the edition. On an English, French, Hindi, Urdu or
Chinese 500 page it preloads 69 KB of Arabic glyphs that no line uses, and does **not**
preload the Latin subset that the headline and body are actually set in — which matters most
here, because the body face is `font-display: optional` and the preload is the only thing
that gets it inside its 100 ms window.

---

## I-21 · Two prev/next buttons with real labels and no behaviour — MEDIUM

`article/band-heading.blade.php:26–35`, reached by `:nav="true"`:

```blade
<button type="button" class="flex h-7 w-7 …">
    <span class="sr-only">{{ __('site.pagination.previous') }}</span>
    <svg …/>
</button>
<button type="button" class="flex h-7 w-7 …">
    <span class="sr-only">{{ __('site.pagination.next') }}</span>
    <svg …/>
</button>
```

No `@click`, no `x-data`, no `x-on`, no `data-` hook. **Verified**: nothing in
`resources/js/` or `app/` references them.

The comment above them (`:23–25`) argues for exactly this markup on accessibility grounds —
"Rendered as real buttons with real labels: a bare arrow glyph is unreachable by keyboard
and unnamed to a screen reader" — and in solving the naming problem it created a worse one:
two focusable controls that announce themselves as "previous" and "next" and do nothing.
WCAG-wise a named no-op control is worse than an unnamed decoration, which is what
`aria-hidden` is for.

Used once, at `pages/article.blade.php:110`, on the expert-insight band — where there is
only ever one expert insight, so there is nothing to page through.

**Fix**: drop the `nav` branch, or wire it.

---

## I-22 · Two down-colours for the same semantic, and `coral-ink` goes unused — LOW

| Ground | "Falling / negative" colour | Sites |
|---|---|---|
| Dark band | `text-coral` (`#E98880`) | `ticker:46`, `ticker:68` |
| Light card | `text-gold-ink` (`#8A6526`) | `data/figure:18`, `data/stat:9`, `data/market-row:8`, `opportunity-card:26`, `intelligence:62`, `intelligence:115,132` |

`--color-coral-ink` (`#B23A30`) exists at app.css:49–53 and its comment names this exact
role: "for form errors **and anything else that must read as wrong on the page** rather
than on the band." It is used **once**, at `pages/newsletter.blade.php:53`, as a form error.

So on the dark band a falling figure is coral-pink, and on a white card it is gold-brown —
and gold-brown is also the colour of "sponsored", of summary numerals, of the error-page
kicker and of an approaching deadline. The ▲/▼ glyph plus the `sr-only` word carry the
meaning regardless, so this is not a WCAG 1.4.1 failure; it is a palette reading in which
the same word has two colours and one colour has five meanings.

Error colours also diverge by ground, correctly: `text-coral` on the dark band
(`newsletter-band:57`) and `text-coral-ink` on light (`pages/newsletter:53`). That pair is
right and is the model the market figures should follow.

---

## I-23 · Smaller items — LOW

**a. `.mt-13` is a hand-written utility Tailwind 4 already generates.** `app.css:550`
defines `.mt-13 { margin-top: 3.25rem }`. Tailwind 4's dynamic spacing scale produces
`mt-13` = `13 × 0.25rem` = `3.25rem` on demand, so the rule is redundant — identical value,
one extra declaration, and it would silently shadow the generated one if the spacing base
ever changed. Used once (`section-rule:6`).

**b. A stale duplicate of the font declarations.** `public/fonts/fonts.css` is a 103-line
copy of `resources/css/masar-fonts.css`, loaded by
`resources/views/filament/pages/homepage-preview.blade.php:10`. It diverges in two ways:
IBM Plex Sans Arabic is `font-display: swap` in all six faces (lines 50, 60, 70, 80, 90, 100)
where the canonical file uses `optional`, and the `Readex Fallback` metric-matched face
(masar-fonts.css:117–138) is **absent**, so the preview re-wraps on swap — the exact failure
`size-adjust: 136.6%` was measured to prevent.

**c. Physical `text-align` in the admin theme.** `theme.css:114–117`:
`[dir='rtl'] .fi-ta-text, [dir='rtl'] .fi-in-text { text-align: right; }`. `text-align:
start` needs no direction selector and would cover both editions. The views contain zero
physical properties (§6.1); this is the only one in the project's own CSS.

**d. A fourth error-red outside the palette.** `#B4522E` at `theme.css:140`
(`.masar-gate-fail`) and `#b4522e` at `homepage-preview.css:21` (`.empty`), where
`--color-coral-ink` is `#B23A30`. Two near-identical hexes, neither of them the token.

**e. The `data/as-of` dark variant does not serve its main caller.**
`layout/ticker.blade.php:105` has to override the component with three `!important`
utilities: `!text-[0.5625rem] !leading-[1.2] !text-cream/55`. If the ticker is the component's
primary dark consumer, `tone="dark"` should produce that treatment, not be overridden into
it. (This is also 4 of the 5 `!important` utilities in the codebase; the fifth is
`ticker:18`'s `!pe-0` and `masthead:16`'s `!h-[3.125rem]`.)

**f. The ticker's "as of" caption renders at 9 px.** `ticker:105` forces
`text-[0.5625rem]` = 9 px, on a line the comment says "cannot be dropped or hidden behind a
hover: a figure without a visible date and source does not publish." Contrast is fine
(5.68:1 **verified**), but 9 px is below any practical legibility floor, so the thing the
rule requires to be visible is the smallest text on the site. The ticker label above it is
the same 9 px, in synthesised bold (I-4).

**g. Disabled pagination labels at 2.02:1.** `vendor/pagination/masar.blade.php:7,21` use
`text-ink-3/50`, which is **2.02:1** on cream **(verified)**. WCAG exempts inactive
controls from 1.4.3, so this is not a violation — but it is far below everything else in a
codebase whose stated discipline is that every ratio is measured, and nothing records it.

**h. The intelligence tabs are an incomplete ARIA tab pattern.**
`home/intelligence.blade.php:34–47` sets `role="tablist"` and `role="tab"` with a roving
`tabindex` and `aria-selected`, but there is no `aria-controls` on the tabs, no `id` or
`aria-labelledby` on the four `role="tabpanel"` divs (`:51,110,127,149`), and no arrow-key
handler — so a keyboard user reaches the tablist, cannot move between tabs with arrows, and
the panels have no accessible name. `ENGINEERING` §6:529 makes the related point about
roles replacing implicit semantics; this is the half-applied version of that pattern.

**i. Three sticky-offset values that do not derive from one source.** `scroll-mt-[4.5rem]`
(`section:12`) and `scroll-margin-top: 4.5rem` (app.css:599, 607, 614) against
`top-[4.25rem]` (`article:81`), while the sticky masthead is `3.375rem` at rest and
`3.125rem` scrolled and the non-sticky topbar is `1.875rem`. Both offsets are plausible
clearances; neither is computed from the header's height, so a change to the masthead
desyncs them silently.

**j. A stale comment: "a serif headline."** `card-article.blade.php:8` describes the card as
having "a serif headline". Both brand faces are sans — Readex Pro is a rounded sans and IBM
Plex Sans Arabic is a sans. There is no serif anywhere in the project.

**k. `docs/ENGINEERING.md` §3's folder structure lists directories that do not exist.**
Line 306 declares `resources/views/{layouts,components,pages,partials}/`. There is no
`resources/views/layouts/` and no `resources/views/partials/` — layout lives in
`resources/views/components/layout/`, and there are no partials. The brief that commissioned
this document repeats the claim; the truth is that the layout *is* components, which is the
better arrangement, and the doc should say so.

---

## Summary of findings

| Severity | Count | Findings |
|---|---|---|
| **High** | **9** | I-1 three divergent palettes · I-2 untokenised `bg-white`/`text-white` · I-3 29 arbitrary font sizes · I-4 unshipped font weights · I-5 contradictory recorded ratios · I-6 undefined `.hero-seam` · I-7 key-numbers source line at 4.36:1 · I-8 newsletter input placeholder 2.96:1 and border 2.10:1 · I-9 `[x-cloak]` undefined |
| **Medium** | **12** | I-10 three container widths · I-11 `ui/grid` bypassed · I-12 four hand-duplicated components · I-13 seven unused components · I-14 four arrow implementations · I-15 five hover-zoom magnitudes · I-16 107 unnamed transitions · I-17 badge/tag/chip overlap · I-18 four form treatments, two focus mechanisms · I-19 duplicated masthead lockup · I-20 wrong font subset on error pages · I-21 two dead prev/next buttons |
| **Low** | **2 (+11 sub-items)** | I-22 two down-colours, `coral-ink` unused · I-23 (a–k) redundant `.mt-13`, stale `fonts.css`, physical `text-align`, a fourth error red, `as-of` overridden with `!important`, 9 px required caption, 2.02:1 disabled pagination, incomplete tab pattern, three sticky offsets, "serif" comment, doc folder structure |

Three of the nine High findings (I-7, I-8, I-9) are defects a reader can see or measure
today. Two (I-1, I-5) are false statements in comments that the project's own §5 and §7
identify as its most dangerous recurring failure mode — a comment asserting a guarantee
that reality had inverted — and both were caused by the same event: a palette migration
that reached `app.css` and nothing else.
