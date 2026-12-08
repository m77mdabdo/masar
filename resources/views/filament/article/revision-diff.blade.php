{{--
    One revision against the article as it stands. Changed fields first; a
    field that did not move is still listed, because "nothing changed here" is
    an answer an editor needs before restoring.
--}}
<div class="space-y-4 text-sm">
    <p class="text-gray-500 dark:text-gray-400">
        {{ __('النسخة المحفوظة في') }}
        <time datetime="{{ $revision->created_at?->toIso8601String() }}" dir="ltr" class="masar-ltr">
            {{ $revision->created_at?->format('Y-m-d H:i') }}
        </time>
        @if (filled($revision->change_note))
            — {{ $revision->change_note }}
        @endif
    </p>

    @foreach ($rows as $row)
        <div @class(['rounded-lg border p-3', 'border-warning-300 bg-warning-50 dark:border-warning-700 dark:bg-warning-950/30' => $row['changed'], 'border-gray-200 dark:border-gray-700' => ! $row['changed']])>
            <div class="flex items-center justify-between gap-3">
                <span class="font-semibold">{{ $row['label'] }}</span>
                <span class="text-xs text-gray-500 dark:text-gray-400">
                    {{ $row['changed'] ? __('مختلف') : __('كما هو') }}
                </span>
            </div>

            @if ($row['changed'])
                <dl class="mt-2 grid gap-3 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('في هذه النسخة') }}</dt>
                        <dd class="mt-1 whitespace-pre-line break-words">{{ $row['before'] !== '' ? $row['before'] : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('الحالي') }}</dt>
                        <dd class="mt-1 whitespace-pre-line break-words">{{ $row['after'] !== '' ? $row['after'] : '—' }}</dd>
                    </div>
                </dl>
            @endif
        </div>
    @endforeach
</div>
