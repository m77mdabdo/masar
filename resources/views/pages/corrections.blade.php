@php
    $locale = app()->getLocale();
    $urls = app(App\Support\EntityUrl::class);
@endphp

{{--
    This page describes a mechanism again, and every sentence that describes it
    owes a test (docs/ENGINEERING.md §5). They are in
    tests/Feature/Public/CorrectionsTest.php.

    It described one before and could not keep it: a correction lived in the
    prose of the article, so there was no corrections table, nothing rendered
    one, and nothing could list what the publication had got wrong. The page
    was rewritten to claim only a commitment, which was honest and was not the
    product. The record exists now — `corrections`, written only by
    RecordCorrection — so the claims come back with the thing behind them: the
    old wording, the new wording, the date, a material error above the story
    rather than under it, and the log at the foot of this page.
--}}
<x-layout.public :title="__('pages.corrections.title')" :description="__('pages.corrections.description')">
    {{-- Every page a reader can land on says where it sits. Only the
         article, the author page and the editorial standards did. --}}
    @push('schema')
        <x-schema.breadcrumbs :items="[
            ['name' => setting('identity.site_name'), 'url' => route('web.home', app()->getLocale(), true)],
            ['name' => __('pages.corrections.title'), 'url' => route('web.corrections', $locale, true)],
        ]" />
    @endpush

    <x-ui.container class="py-10">
        <div class="mx-auto max-w-[760px]">
            <header class="mb-10 border-b border-line pb-6">
                <h1 class="font-display text-3xl font-semibold leading-tight text-g-950 sm:text-4xl">{{ __('pages.corrections.title') }}</h1>
                <p class="mt-4 text-lg leading-relaxed text-ink-3">
                    {!! __('pages.corrections.lede', ['link' => '<a href="'.e(route('web.editorial-standards', $locale)).'" class="text-gold-ink underline">'.e(__('pages.corrections.standards_link')).'</a>']) !!}
                </p>
            </header>

            <div class="prose-masar">
                <h2>{{ __('pages.corrections.what') }}</h2>
                <p>
                    {{ __('pages.corrections.what_body') }}
                </p>

                <h2>{{ __('pages.corrections.how') }}</h2>
                <p>
                    {{ __('pages.corrections.how_body') }}
                </p>
                <p class="text-sm text-ink-3">
                    {{ __('pages.corrections.commitment') }}
                </p>

                <h2>{{ __('pages.corrections.when') }}</h2>
                <p>
                    {{ __('pages.corrections.when_body') }}
                </p>

                <h2>{{ __('pages.corrections.report') }}</h2>
                <p>
                    {!! __('pages.corrections.report_body', ['link' => '<a href="'.e(route('web.contact', $locale)).'" class="text-gold-ink underline">'.e(__('pages.advertise.contact_link')).'</a>']) !!}
                </p>

                <h2>{{ __('pages.corrections.not') }}</h2>
                <p>
                    {{ __('pages.corrections.not_body') }}
                </p>
            </div>

            {{-- The log. Without it the page above is a description a reader
                 has to take on trust. --}}
            <section class="mt-12 border-t border-line pt-8" aria-labelledby="corrections-log-heading">
                <h2 id="corrections-log-heading" class="font-display text-2xl font-semibold text-g-950">
                    {{ __('pages.corrections.log') }}
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-ink-3">{{ __('pages.corrections.log_intro') }}</p>

                @if ($corrections->isEmpty())
                    <p class="mt-6 text-sm text-ink-3">{{ __('pages.corrections.log_empty') }}</p>
                @else
                    <ol class="mt-6 space-y-6">
                        @foreach ($corrections as $correction)
                            <li class="border-b border-line pb-6 last:border-b-0">
                                <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                    <time
                                        datetime="{{ $correction->corrected_at->toIso8601String() }}"
                                        class="ltr-isolate nums-tabular text-xs text-ink-3"
                                    >{{ $correction->corrected_at->format('Y-m-d') }}</time>

                                    @if ($correction->is_material)
                                        <span class="rounded-sm bg-gold/15 px-1.5 py-0.5 text-[0.7rem] text-gold-ink">
                                            {{ __('pages.corrections.material') }}
                                        </span>
                                    @endif
                                </div>

                                <a
                                    href="{{ $urls->for($correction->article) }}"
                                    class="mt-1 block font-display text-lg font-semibold leading-snug text-g-950 underline decoration-line hover:decoration-gold-ink"
                                >{{ $correction->article->title }}</a>

                                <p class="mt-2 text-[0.9rem] leading-relaxed text-ink">
                                    <span class="text-ink-3">{{ __('article.corrections.was') }}</span>
                                    <del class="decoration-ink-3/60">{{ $correction->previous_text }}</del>
                                </p>
                                <p class="mt-1 text-[0.9rem] leading-relaxed text-ink">
                                    <span class="text-ink-3">{{ __('article.corrections.now') }}</span>
                                    <ins class="no-underline">{{ $correction->corrected_text }}</ins>
                                </p>

                                @if (filled($correction->reason))
                                    <p class="mt-1 text-sm text-ink-3">{{ $correction->reason }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>

                    <div class="mt-8">{{ $corrections->links() }}</div>
                @endif
            </section>
        </div>
    </x-ui.container>
</x-layout.public>
