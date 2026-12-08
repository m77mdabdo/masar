<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Article;
use App\Models\ArticleRevision;

/**
 * What a revision says the story used to be, against what it says now.
 *
 * Field by field, changed fields first, because a revision list with no diff
 * is a list of dates: an editor cannot tell which snapshot is the one they
 * want without reading the whole article twice.
 */
final class RevisionDiff
{
    /**
     * The snapshot's fields, in the order an editor reads them, with the label
     * each one carries in the form.
     *
     * @var array<string, string>
     */
    private const FIELDS = [
        'title' => 'العنوان',
        'subtitle' => 'العنوان الفرعي',
        'summary' => 'ملخص الثلاثين ثانية',
        'why_it_matters' => 'لماذا يهم',
        'business_impact' => 'الأثر على الأعمال',
        'opportunity' => 'الفرصة',
        'key_numbers' => 'الأرقام المهمة',
        'blocks' => 'المتن',
        'sources' => 'المصادر',
    ];

    /**
     * @return array<int, array{field: string, label: string, before: string, after: string, changed: bool}>
     */
    public function __invoke(ArticleRevision $revision, Article $article): array
    {
        $snapshot = (array) $revision->snapshot;
        $current = $this->current($article);
        $rows = [];

        foreach (self::FIELDS as $field => $label) {
            $before = $this->render($snapshot[$field] ?? null);
            $after = $this->render($current[$field] ?? null);

            $rows[] = [
                'field' => $field,
                'label' => __($label),
                'before' => $before,
                'after' => $after,
                'changed' => $before !== $after,
            ];
        }

        // Changed first, then the rest in field order. An editor opening a
        // revision wants to see what moved, not scroll past what did not.
        usort($rows, fn (array $a, array $b): int => ($b['changed'] <=> $a['changed']));

        return $rows;
    }

    /** Did anything in the snapshot differ from the article as it stands? */
    public function anyChange(ArticleRevision $revision, Article $article): bool
    {
        foreach ($this($revision, $article) as $row) {
            if ($row['changed']) {
                return true;
            }
        }

        return false;
    }

    /**
     * The article in the snapshot's own shape, so the two sides are comparable
     * without the diff knowing how either was built.
     *
     * @return array<string, mixed>
     */
    private function current(Article $article): array
    {
        return [
            'title' => $article->title,
            'subtitle' => $article->subtitle,
            'summary' => $article->summary,
            'why_it_matters' => $article->why_it_matters,
            'business_impact' => $article->business_impact,
            'opportunity' => $article->opportunity,
            'key_numbers' => $article->key_numbers,
            'blocks' => $article->blocks()->orderBy('sort_order')->get(['type', 'data', 'sort_order'])->toArray(),
            'sources' => $article->sources()->orderBy('sort_order')->get(['title', 'url', 'publisher', 'source_type', 'accessed_at', 'sort_order'])->toArray(),
        ];
    }

    /**
     * One side of one field as text an editor can read.
     *
     * A block or a source is a nested array, and rendering it as JSON would
     * put escaping and key order in front of the words. Each one becomes its
     * own line instead: the type, then whatever text it carries.
     */
    private function render(mixed $value): string
    {
        if ($value === null || $value === '' || $value === []) {
            return '';
        }

        if (is_string($value)) {
            return trim($value);
        }

        if (! is_array($value)) {
            return (string) $value;
        }

        $lines = [];

        foreach ($value as $item) {
            if (is_string($item)) {
                $lines[] = '• '.trim($item);

                continue;
            }

            if (! is_array($item)) {
                $lines[] = '• '.(string) $item;

                continue;
            }

            // A block (type + data) or a source (title + url) or a key number.
            $label = (string) ($item['type'] ?? $item['title'] ?? $item['label'] ?? '');
            $text = $this->text($item);

            $lines[] = trim('• '.$label.($text === '' ? '' : ' — '.$text));
        }

        return implode("\n", $lines);
    }

    /**
     * The readable text inside a block's or a source's payload, flattened.
     *
     * @param  array<string, mixed>  $item
     */
    private function text(array $item): string
    {
        $parts = [];

        foreach (['data', 'value', 'url', 'publisher'] as $key) {
            $payload = $item[$key] ?? null;

            if (is_string($payload)) {
                $parts[] = $payload;

                continue;
            }

            if (is_array($payload)) {
                foreach ($payload as $nested) {
                    if (is_string($nested) || is_numeric($nested)) {
                        $parts[] = (string) $nested;
                    }
                }
            }
        }

        return trim(mb_substr(implode(' · ', array_filter($parts)), 0, 400));
    }
}
