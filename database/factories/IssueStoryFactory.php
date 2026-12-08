<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Issue;
use App\Models\IssueStory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<IssueStory>
 */
class IssueStoryFactory extends Factory
{
    protected $model = IssueStory::class;

    public function definition(): array
    {
        return [
            'issue_id' => Issue::factory(),
            // A group id, not an article id: the pivot points at the story.
            'translation_group_id' => (string) Str::uuid(),
            'sort_order' => 0,
            'chapter' => null,
            'is_cover' => false,
        ];
    }
}
