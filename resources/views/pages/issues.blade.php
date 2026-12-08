@php $locale = app()->getLocale(); @endphp

{{-- The issues index: covers and numbers, newest first. --}}
<x-layout.public :title="__('pages.issues.title')" :description="__('pages.issues.description')">
    @push('schema')
        <x-schema.breadcrumbs :items="[
            ['name' => setting('identity.site_name'), 'url' => route('web.home', $locale, true)],
            ['name' => __('pages.issues.title'), 'url' => route('web.issues.index', $locale, true)],
        ]" />
    @endpush

    <x-ui.container class="py-10">
        <header class="mb-10 border-b border-line pb-6">
            <h1 class="font-display text-3xl font-semibold leading-tight text-g-950 sm:text-4xl">{{ __('pages.issues.title') }}</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-ink-3">{{ __('pages.issues.lede') }}</p>
        </header>

        @if ($issues->isEmpty())
            <p class="py-10 text-ink-3">{{ __('pages.issues.empty') }}</p>
        @else
            <ul class="grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($issues as $issue)
                    @php $cover = $issue->cover(); @endphp
                    <li>
                        <article class="group">
                            <a href="{{ route('web.issue.show', [$locale, $issue->slug]) }}" class="block" tabindex="-1" aria-hidden="true">
                                @if ($cover)
                                    <x-ui.responsive-image
                                        scale="card"
                                        :media="$cover"
                                        :alt="$issue->translate('name') ?? ''"
                                        ratio="cover"
                                        :eager="$loop->first"
                                        sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 30vw"
                                        class="rounded-sm shadow-lg transition duration-500 group-hover:shadow-2xl"
                                    />
                                @endif
                            </a>

                            <div class="mt-4">
                                <p class="nums-tabular text-xs uppercase tracking-[0.18em] text-gold-ink">
                                    {{ __('pages.issues.number', ['number' => $issue->number]) }}
                                </p>

                                <h2 class="mt-1 font-display text-xl font-semibold leading-snug text-g-950">
                                    <a href="{{ route('web.issue.show', [$locale, $issue->slug]) }}" class="hover:text-gold-ink">{{ $issue->translate('name') }}</a>
                                </h2>

                                @if ($issue->translate('description'))
                                    <p class="mt-2 text-sm leading-relaxed text-ink-3">{{ $issue->translate('description') }}</p>
                                @endif

                                @if ($issue->published_at)
                                    <time datetime="{{ $issue->published_at->toIso8601String() }}" class="ltr-isolate nums-tabular mt-3 block text-xs text-ink-3">
                                        {{ $issue->published_at->format('Y-m-d') }}
                                    </time>
                                @endif
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            <div class="mt-12">{{ $issues->links() }}</div>
        @endif
    </x-ui.container>
</x-layout.public>
