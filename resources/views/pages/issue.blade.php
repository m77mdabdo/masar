@php
    $locale = app()->getLocale();
    $urls = app(App\Support\EntityUrl::class);
    $coverImage = $issue->cover();
    $stories = $chapters->flatten();
@endphp

{{--
    One issue: its number, its date, its cover, the editor's letter, the cover
    story and then the chapters in the editor's order.

    What this page used to be: a featured topic, with the newest article as the
    "cover" and the rest grouped by category and called chapters. Everything on
    it was inferred, so nothing on it could be decided — least of all the order,
    which is the one thing an issue is.
--}}
<x-layout.public
    :title="$issue->translate('name')"
    :description="$issue->translate('description')"
    :image="$coverImage ? App\Support\MediaConversions::socialSrc($coverImage) : null"
>
    @push('schema')
        <x-schema.breadcrumbs :items="[
            ['name' => setting('identity.site_name'), 'url' => route('web.home', $locale, true)],
            ['name' => __('pages.issues.title'), 'url' => route('web.issues.index', $locale, true)],
            ['name' => (string) $issue->translate('name'), 'url' => route('web.issue.show', [$locale, $issue->slug], true)],
        ]" />
    @endpush

    <x-ui.container class="py-10">
        <header class="mb-12 grid gap-10 md:grid-cols-[16rem_1fr] md:items-start">
            <div class="mx-auto w-44 md:mx-0 md:w-full">
                @if ($coverImage)
                    <x-ui.responsive-image
                        scale="card"
                        :media="$coverImage"
                        :alt="$issue->translate('name') ?? ''"
                        ratio="cover"
                        :eager="true"
                        sizes="(max-width: 768px) 11rem, 16rem"
                        class="rounded-sm shadow-2xl"
                    />
                @endif
            </div>

            <div>
                <p class="nums-tabular text-xs uppercase tracking-[0.2em] text-gold-ink">
                    <a href="{{ route('web.issues.index', $locale) }}" class="inline-flex min-h-6 items-center hover:underline">
                        {{ __('pages.issues.number', ['number' => $issue->number]) }}
                    </a>
                </p>

                <h1 class="mt-3 font-display text-3xl font-semibold leading-tight text-g-950 sm:text-4xl">{{ $issue->translate('name') }}</h1>

                @if ($issue->translate('description'))
                    <p class="mt-4 max-w-2xl text-lg leading-relaxed text-ink-3">{{ $issue->translate('description') }}</p>
                @endif

                <dl class="mt-6 flex flex-wrap gap-x-10 gap-y-3 border-y border-line py-4">
                    <div>
                        <dt class="text-xs text-ink-3">{{ __('pages.issue.stories') }}</dt>
                        <dd class="nums-tabular font-display text-xl text-g-900">{{ $stories->count() + ($cover ? 1 : 0) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-3">{{ __('pages.issue.sections') }}</dt>
                        <dd class="nums-tabular font-display text-xl text-g-900">{{ $chapters->count() }}</dd>
                    </div>
                    @if ($issue->published_at)
                        <div>
                            <dt class="text-xs text-ink-3">{{ __('pages.issues.published') }}</dt>
                            <dd class="font-display text-xl text-g-900">
                                <time datetime="{{ $issue->published_at->toIso8601String() }}" class="ltr-isolate nums-tabular">
                                    {{ $issue->published_at->format('Y-m-d') }}
                                </time>
                            </dd>
                        </div>
                    @endif
                </dl>

                @if (filled($issue->translate('editor_note')))
                    <section class="mt-8 border-s-2 border-gold ps-5" aria-labelledby="editor-note-heading">
                        <h2 id="editor-note-heading" class="font-display text-sm font-semibold text-g-950">{{ __('pages.issues.editor_note') }}</h2>
                        <p class="mt-2 whitespace-pre-line text-[0.95rem] leading-relaxed text-ink">{{ $issue->translate('editor_note') }}</p>
                    </section>
                @endif
            </div>
        </header>

        @if ($cover)
            <section class="mb-14" aria-labelledby="cover-story-heading">
                <x-ui.section-rule :title="__('pages.issues.cover_story')" id="cover-story-heading" />
                <x-article.card-overlay :article="$cover" size="lg" />
            </section>
        @endif

        @foreach ($chapters as $chapter => $chapterArticles)
            @continue ($chapterArticles->isEmpty())
            <section class="mb-12">
                <x-ui.section-rule :title="$chapter !== '' ? $chapter : __('pages.issues.other_chapter')" />
                <div class="space-y-5">
                    @foreach ($chapterArticles as $article)
                        <x-article.card-row :article="$article" />
                    @endforeach
                </div>
            </section>
        @endforeach

        @if ($stories->isEmpty() && ! $cover)
            <p class="py-10 text-ink-3">{{ __('pages.issues.empty') }}</p>
        @endif
    </x-ui.container>
</x-layout.public>
