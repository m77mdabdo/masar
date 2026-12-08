@props(['section'])
@php
    // A report is a document now, with a cover, a file and a page of its own,
    // so this row leads somewhere: the section rule carries the link to the
    // reports index rather than ending at four headlines.
    $items = $section['items']->take(4);
@endphp
<section aria-labelledby="rail-reports-heading">
    <x-ui.section-rule
        :title="$section['title']"
        id="rail-reports-heading"
        :tight="true"
        :href="route('web.reports.index', app()->getLocale())"
        :more="__('pages.reports.all')"
    />

    <div>
        @foreach ($items as $article)
            @php $url = app(App\Support\EntityUrl::class)->for($article); @endphp
            <a href="{{ $url }}" class="group grid grid-cols-[2rem_1fr_1.125rem] items-center gap-3.5 border-b border-line py-3 last:border-0">
                <span class="flex h-8 w-8 items-center justify-center rounded bg-mint/25 text-g-950" aria-hidden="true">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 3h7l5 5v13H7zM14 3v5h5"/>
                    </svg>
                </span>

                <span class="min-w-0">
                    <b class="block font-display text-[0.85rem] font-semibold leading-6 text-g-950 transition group-hover:text-g-700">{{ $article->title }}</b>
                    <span class="nums-tabular text-[0.7rem] text-ink-3">{{ __('site.article.reading_time', ['minutes' => $article->reading_time]) }}</span>
                </span>

                <span class="text-ink-3 transition group-hover:text-g-700" aria-hidden="true">↓</span>
            </a>
        @endforeach
    </div>
</section>
