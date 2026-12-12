<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Plans\Models\Plan;
use Override;

/**
 * Finds the plan records whose title holds the words.
 */
final readonly class PlanSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        return Plan::query()->containingWords($words)->limit($limit)->get()->map(self::hitOf(...))->values()->all();
    }

    /**
     * The search hit for a plan.
     */
    private static function hitOf(Plan $plan): SearchHit
    {
        return SearchHit::of($plan, 'plans.show', "#{$plan->number} {$plan->title}")->withLine($plan->status->value);
    }
}
