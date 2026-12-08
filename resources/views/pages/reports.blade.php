@php
    $locale = app()->getLocale();
    $urls = app(App\Support\EntityUrl::class);
@endphp

{{--
    The reports index: covers, because a report is a document and a reader
    recognises one by its cover before its headline.

    Built from the cover rather than the hero on purpose — the publish gate
    will not let a report publish without one, so there is no card here with a
    hole in it.
--}}
<x-layout.public :title="__('pages.reports.title')" :description="__('pages.reports.description')">
    @push('schema')
        <x-schema.breadcrumbs :items="[
            ['name' => setting('identity.site_name'), 'url' => route('web.home', $locale, true)],
            ['name' => __('pages.reports.title'), 'url' => route('web.reports.index', $locale, true)],
        ]" />
    @endpush

    <x-ui.container class="py-10">
        <header class="mb-10 border-b border-line pb-6">
            <h1 class="font-display text-3xl font-semibold leading-tight text-g-950 sm:text-4xl">{{ __('pages.reports.title') }}</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-ink-3">{{ __('pages.reports.lede') }}</p>
        </header>

        @if ($reports->isEmpty())
            <p class="py-10 text-ink-3">{{ __('pages.reports.empty') }}</p>
        @else
            <ul class="grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($reports as $report)
                    @php $cover = $report->reportCover(); @endphp
                    <li>
                        <article class="group">
                            <a href="{{ $urls->for($report) }}" class="block" tabindex="-1" aria-hidden="true">
                                @if ($cover)
                                    <x-ui.responsive-image
                                        scale="card"
                                        :media="$cover"
                                        :alt="$report->hero_alt ?? ''"
                                        ratio="cover"
                                        :eager="$loop->first"
                                        sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 30vw"
                                        class="rounded-sm shadow-lg transition duration-500 group-hover:shadow-2xl"
                                    />
                                @endif
                            </a>

                            <div class="mt-4">
                                @if (filled($report->report_period))
                                    <p class="text-xs uppercase tracking-[0.18em] text-gold-ink">{{ $report->report_period }}</p>
                                @endif

                                <h2 class="mt-1 font-display text-xl font-semibold leading-snug text-g-950">
                                    <a href="{{ $urls->for($report) }}" class="hover:text-gold-ink">{{ $report->title }}</a>
                                </h2>

                                @if (filled($report->subtitle))
                                    <p class="mt-2 text-sm leading-relaxed text-ink-3">{{ $report->subtitle }}</p>
                                @endif

                                <p class="mt-3 flex flex-wrap items-center gap-x-4 text-xs text-ink-3">
                                    @if ($report->report_pages)
                                        <span class="nums-tabular">
                                            {{ trans_choice('pages.reports.pages', $report->report_pages, ['count' => $report->report_pages]) }}
                                        </span>
                                    @endif

                                    @if ($report->published_at)
                                        <time datetime="{{ $report->published_at->toIso8601String() }}" class="ltr-isolate nums-tabular">
                                            {{ $report->published_at->format('Y-m-d') }}
                                        </time>
                                    @endif
                                </p>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            <div class="mt-12">{{ $reports->links() }}</div>
        @endif
    </x-ui.container>
</x-layout.public>
