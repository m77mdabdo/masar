<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Issue;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Issue>
 */
class IssueFactory extends Factory
{
    protected $model = Issue::class;

    public function definition(): array
    {
        $number = $this->faker->unique()->numberBetween(1, 500);

        return [
            'number' => $number,
            'slug' => 'issue-'.$number.'-'.Str::lower(Str::random(4)),
            'published_at' => now()->subWeek(),
            'is_published' => true,
        ];
    }

    /** Published, dated, and live. */
    public function live(): static
    {
        return $this->state(['is_published' => true, 'published_at' => now()->subDay()]);
    }

    /** Dated in the future: published by the editor, not yet a page. */
    public function scheduled(): static
    {
        return $this->state(['is_published' => true, 'published_at' => now()->addWeek()]);
    }

    public function draft(): static
    {
        return $this->state(['is_published' => false, 'published_at' => null]);
    }

    /**
     * Words in one edition. An issue with no translation row renders its
     * number and nothing else, which is a state the admin allows and the page
     * survives.
     */
    public function withWords(string $locale = 'ar', ?string $name = null): static
    {
        return $this->afterCreating(function (Issue $issue) use ($locale, $name): void {
            $issue->translations()->create([
                'locale' => $locale,
                'name' => $name ?? 'ملف العدد',
                'description' => 'قصص اخترناها لأنها تُقرأ معًا.',
                'editor_note' => 'لماذا هذه القصص، مجتمعةً، الآن.',
            ]);
        });
    }
}
