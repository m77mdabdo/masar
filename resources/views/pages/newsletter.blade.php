@php
    $locale = app()->getLocale();
    $urls = app(App\Support\EntityUrl::class);
@endphp

<x-layout.public :title="__('pages.newsletter.title')" :description="__('site.newsletter.band_body')">
    {{-- Every page a reader can land on says where it sits. Only the
         article, the author page and the editorial standards did. --}}
    @push('schema')
        <x-schema.breadcrumbs :items="[
            ['name' => setting('identity.site_name'), 'url' => route('web.home', app()->getLocale(), true)],
            ['name' => __('pages.newsletter.title'), 'url' => route('web.newsletter', $locale, true)],
        ]" />
    @endpush

    <x-ui.container class="py-10">
        <div class="mx-auto max-w-[760px]">
            <header class="mb-10 border-b border-line pb-6">
                <h1 class="font-display text-3xl font-semibold leading-tight text-g-950 sm:text-4xl">
                    {{ __('site.newsletter.band_title') }}
                </h1>
                <p class="mt-4 text-lg leading-relaxed text-ink-3">
                    {{ __('pages.newsletter.lede') }}
                </p>
            </header>

            @php
                $result = session('newsletter');
                $mine = is_array($result) && ($result['source'] ?? null) === 'page';
            @endphp

            @if ($mine)
                <p class="flex items-start gap-3 rounded-xl border border-g-600 bg-white p-6 text-g-950" role="status">
                    <span class="text-g-600" aria-hidden="true">✓</span>
                    <span>{{ $result['message'] }}</span>
                </p>
            @else
                <form method="POST" action="{{ route('web.newsletter.subscribe', $locale) }}" class="rounded-xl border border-line bg-white p-6">
                    @csrf
                    <input type="hidden" name="source" value="page" />

                    {{-- The honeypot. See the band component. --}}
                    <div class="hidden" aria-hidden="true">
                        <label for="page-company-website">{{ __('site.form.honeypot') }}</label>
                        <input id="page-company-website" type="text" name="company_website" tabindex="-1" autocomplete="off" />
                    </div>

                    <label for="subscribe-email" class="mb-2 block text-sm font-medium">{{ __('site.form.email') }}</label>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <input
                            id="subscribe-email" name="email" type="email" required dir="ltr"
                            value="{{ old('email') }}"
                            placeholder="name@example.com"
                            autocomplete="email"
                            @error('email') aria-invalid="true" aria-describedby="subscribe-email-error" @enderror
                            class="ltr-isolate min-w-0 flex-1 rounded-lg border border-line px-4 py-3 focus:border-g-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-g-600"
                        />
                        <x-ui.button type="submit" size="lg">{{ __('site.newsletter.subscribe') }}</x-ui.button>
                    </div>

                    @error('email')
                        <p id="subscribe-email-error" class="mt-2 text-xs text-coral-ink">{{ $message }}</p>
                    @enderror

                    <p class="mt-3 text-xs text-ink-3">
                        {{ __('pages.newsletter.frequency') }}
                    </p>
                </form>
            @endif

            @if ($issues->isNotEmpty())
                <section class="mt-12">
                    <x-ui.section-rule
                        :title="__('pages.issues.title')"
                        :href="route('web.issues.index', $locale)"
                        :more="__('pages.issues.all')"
                    />
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($issues as $issue)
                            <a href="{{ route('web.issue.show', [$locale, $issue->slug]) }}"
                               class="rounded-xl border border-line bg-white p-4 transition hover:border-g-600">
                                <div class="nums-tabular text-xs text-gold-ink">{{ __('pages.issues.number', ['number' => $issue->number]) }}</div>
                                <div class="mt-1 font-display text-base font-medium text-g-950">{{ $issue->translate('name') }}</div>
                                <div class="nums-tabular mt-1 text-xs text-ink-3">{{ trans_choice('site.count.stories', $issue->stories_count) }}</div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($recent->isNotEmpty())
                <section class="mt-12">
                    <x-ui.section-rule :title="__('pages.newsletter.recent')" />
                    <div class="space-y-5">
                        @foreach ($recent as $article)
                            <x-article.card-row :article="$article" />
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </x-ui.container>
</x-layout.public>
