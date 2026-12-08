@props(['article', 'material' => false])

@php
    // One component, two placements, one query: the article page passes the
    // whole set and this picks the half that belongs where it is rendered.
    // A material correction changed what the story told a reader, so it sits
    // above the piece; the rest sit under it.
    $corrections = $article->corrections->filter(
        fn ($correction): bool => $correction->is_material === (bool) $material,
    )->values();
@endphp

@if ($corrections->isNotEmpty())
    <section
        {{ $attributes->class([
            'border-y',
            'border-gold/50 bg-gold/10' => $material,
            'border-line bg-white/60' => ! $material,
        ]) }}
        aria-labelledby="corrections-{{ $material ? 'material' : 'minor' }}-heading"
    >
        <x-ui.container>
            <div class="py-5">
                <h2
                    id="corrections-{{ $material ? 'material' : 'minor' }}-heading"
                    class="font-display text-sm font-semibold text-g-950"
                >
                    {{ $material ? __('article.corrections.material_heading') : __('article.corrections.heading') }}
                </h2>

                <ol class="mt-3 space-y-4">
                    @foreach ($corrections as $correction)
                        <li class="text-[0.9rem] leading-relaxed text-ink">
                            <p>
                                <span class="text-ink-3">{{ __('article.corrections.was') }}</span>
                                {{-- The old wording is quoted, not re-published as
                                     the story's own text: <del> says which of the
                                     two sentences a reader is looking at without
                                     relying on the label alone. --}}
                                <del class="decoration-ink-3/60">{{ $correction->previous_text }}</del>
                            </p>
                            <p class="mt-1">
                                <span class="text-ink-3">{{ __('article.corrections.now') }}</span>
                                <ins class="no-underline">{{ $correction->corrected_text }}</ins>
                            </p>

                            @if (filled($correction->reason))
                                <p class="mt-1 text-sm text-ink-3">{{ $correction->reason }}</p>
                            @endif

                            <p class="mt-1 text-xs text-ink-3">
                                <time
                                    datetime="{{ $correction->corrected_at->toIso8601String() }}"
                                    class="ltr-isolate nums-tabular"
                                >{{ $correction->corrected_at->format('Y-m-d') }}</time>
                            </p>
                        </li>
                    @endforeach
                </ol>

                <a
                    href="{{ route('web.corrections', app()->getLocale()) }}"
                    class="mt-4 inline-flex min-h-6 items-center text-xs text-gold-ink underline"
                >{{ __('article.corrections.policy_link') }}</a>
            </div>
        </x-ui.container>
    </section>
@endif
