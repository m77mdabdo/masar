<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Article;
use App\Models\Correction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Correction>
 */
class CorrectionFactory extends Factory
{
    protected $model = Correction::class;

    public function definition(): array
    {
        return [
            'article_id' => Article::factory(),
            'is_material' => false,
            'previous_text' => 'ارتفعت الإيرادات 12%',
            'corrected_text' => 'ارتفعت الإيرادات 1.2%',
            'reason' => 'خطأ في نقل الرقم من البيان الأصلي.',
            'corrected_by' => User::factory(),
            'corrected_at' => now()->subHours(3),
        ];
    }

    /** Above the article rather than at the foot of it. */
    public function material(): static
    {
        return $this->state(['is_material' => true]);
    }
}
