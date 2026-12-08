@php
    $locale = app()->getLocale();
    $urls = app(App\Support\EntityUrl::class);
    $canonical = $article->canonical_url ?: $urls->for($article, $locale, true);

    $cover = $article->reportCover();
    $file = $article->reportFile();

    $alternates = \App\Support\Alternates::forArticle($article);
    $indexableAlternates = \App\Support\Alternates::forArticle($article, indexableOnly: true);
@endphp

{{--
    A report, led by its cover and its download rather than by a hero
    photograph.

    Same URL and the same payload as an article — a report *is* an article in
    every respect the editorial system cares about: the gate, the four
    questions, translations, corrections, entity mentions, SEO. What differs is
    what a reader came for. On the article template a report opened with a
    landscape hero and buried the fact that there was a document at all; here
    the first screen is the cover, the period it covers, its length, and the
    button that fetches it.

    The body still renders underneath, because a report with no summary on the
    page is a download nobody can judge before spending the bandwidth.

    contrast-safe: the header paints g-950, where gold measures 7.32 and cream
    15.79. Gold is 2.16 on cream and is never a foreground there — that is what
    --color-gold-ink exists for, and it is what the body of this page uses.
--}}
<x-layout.public
    :title="$article->meta_title ?: $article->title"
    :description="$article->meta_description ?: $article->subtitle"
    :image="$cover ? App\Support\MediaConversions::socialSrc($cover) : $article->og_image_path"
    :canonical="$canonical"
    :noindex="$article->noindex"
    :alternates="$alternates"
    :indexable-alternates="$indexableAlternates"
    ogType="article"
>
    @push('schema')
        <x-schema.news-article :article="$article" />
        <x-schema.breadcrumbs :items="[
            ['name' => setting('identity.site_name'), 'url' => route('web.home', $locale, true)],
            ['name' => __('pages.reports.title'), 'url' => route('web.reports.index', $locale, true)],
            ['name' => $article->title, 'url' => $canonical],
        ]" />
    @endpush

    <article>
        <header class="border-b border-line bg-g-950 text-cream">
            <x-ui.container class="py-12">
                <div class="grid gap-10 md:grid-cols-[18rem_1fr] md:items-start">
                    <div class="mx-auto w-48 md:mx-0 md:w-full">
                        @if ($cover)
                            <x-ui.responsive-image
                                scale="card"
                                :media="$cover"
                                :alt="$article->hero_alt ?? ''"
                                ratio="cover"
                                :eager="true"
                                sizes="(max-width: 768px) 12rem, 18rem"
                                class="rounded-sm shadow-2xl"
                            />
                        @endif
                    </div>

                    <div>
                        <p class="text-xs uppercase tracking-[0.2em] text-gold">
                            <a href="{{ route('web.reports.index', $locale) }}" class="inline-flex min-h-6 items-center hover:underline">
                                {{ __('pages.reports.title') }}
                            </a>
                        </p>

                        <h1 class="mt-3 font-display text-3xl font-semibold leading-tight sm:text-4xl">{{ $article->title }}</h1>

                        @if (filled($article->subtitle))
                            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-cream/80">{{ $article->subtitle }}</p>
                        @endif

                        <dl class="mt-7 flex flex-wrap gap-x-10 gap-y-4 border-t border-cream/20 pt-5">
                            @if (filled($article->report_period))
                                <div>
                                    <dt class="text-xs text-cream/60">{{ __('pages.reports.period') }}</dt>
                                    <dd class="mt-1 font-display text-lg">{{ $article->report_period }}</dd>
                                </div>
                            @endif

                            @if ($article->report_pages)
                                <div>
                                    <dt class="text-xs text-cream/60">{{ __('pages.reports.length') }}</dt>
                                    <dd class="nums-tabular mt-1 font-display text-lg">
                                        {{ trans_choice('pages.reports.pages', $article->report_pages, ['count' => $article->report_pages]) }}
                                    </dd>
                                </div>
                            @endif

                            @if ($article->published_at)
                                <div>
                                    <dt class="text-xs text-cream/60">{{ __('pages.reports.published') }}</dt>
                                    <dd class="mt-1">
                                        <time datetime="{{ $article->published_at->toIso8601String() }}" class="ltr-isolate nums-tabular font-display text-lg">
                                            {{ $article->published_at->format('Y-m-d') }}
                                        </time>
                                    </dd>
                                </div>
                            @endif
                        </dl>

                        @if ($file)
                            <div class="mt-8">
                                <a
                                    href="{{ route('web.report.download', ['locale' => $locale, 'slug' => $article->slug]) }}"
                                    class="inline-flex min-h-11 items-center gap-2 rounded-sm bg-gold px-6 py-3 font-display text-sm font-semibold text-g-950 transition hover:bg-cream"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                        <path d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/>
                                    </svg>
                                    {{ __('pages.reports.download') }}
                                </a>
                                <p class="mt-2 text-xs text-cream/60">
                                    {{ __('pages.reports.download_note', ['size' => max(1, (int) round($file->size / 1048576))]) }}
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </x-ui.container>
        </header>

        <x-article.corrections :article="$article" :material="true" />

        <x-article.summary-box :points="$article->summary ?? []" />

        <x-ui.container class="mt-10">
            <div class="mx-auto max-w-[760px]">
                <x-article.body :article="$article" />

                @if (filled($article->key_numbers))
                    <x-article.band-heading
                        :title="__('article.toc_key_numbers')"
                        id="key-numbers"
                        icon="M4 4h16v16H4zM4 10h16M10 4v16"
                    />
                    <x-article.key-numbers :numbers="$article->key_numbers" />
                @endif

                @if ($companies->isNotEmpty())
                    <x-article.band-heading
                        :title="__('article.related_companies')"
                        id="related-companies"
                        icon="M7 17L17 7m0 0H9m8 0v8"
                    />
                    <x-article.related-companies :companies="$companies" />
                @endif

                @if ($article->sources->isNotEmpty())
                    <x-article.band-heading
                        :title="__('article.sources')"
                        id="sources"
                        icon="M12 3v18M5 7h14M7 7l-3 7h6zM17 7l-3 7h6z"
                    />
                    <x-article.source-list :sources="$article->sources" :article="$article" />
                @endif

                <div class="mt-6 flex items-center justify-end gap-3">
                    <span class="text-xs text-ink-3">{{ __('article.share_this') }}</span>
                    <x-article.share :article="$article" :url="$canonical" variant="icons" />
                </div>
            </div>
        </x-ui.container>

        <x-article.corrections :article="$article" class="mt-12" />

        @if ($related->isNotEmpty())
            <x-ui.container class="mt-16 border-t border-line pt-8">
                <x-article.band-heading :title="__('article.read_also')" :nav="true" />
                <x-ui.grid :cols="4">
                    @foreach ($related->take(4) as $item)
                        <x-article.card-overlay :article="$item" />
                    @endforeach
                </x-ui.grid>
            </x-ui.container>
        @endif
    </article>
</x-layout.public>
