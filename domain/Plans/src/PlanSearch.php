<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Plans\Models\Plan;
use PhpOption\Some;

/**
 * Finds the plan records whose title holds the words.
 */
final readonly class PlanSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $planRecords = Plan::query()->matching($words)->limit($limit)->get();

        return array_values($planRecords->map(self::hitOf(...))->all());
    }

    /**
     * The search hit for a plan.
     */
    private static function hitOf(Plan $plan): SearchHit
    {
        return new SearchHit(RecordReference::of($plan), "#{$plan->number} {$plan->title}", Some::create($plan->status->value));
    }
}
