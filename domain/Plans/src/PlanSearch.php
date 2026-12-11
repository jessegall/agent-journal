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
        $planRecords = Plan::query()->containingWords($words)->limit($limit)->get();

        return array_values($planRecords->map(self::hitOf(...))->all());
    }

    /**
     * The search hit for a plan.
     */
    private static function hitOf(Plan $plan): SearchHit
    {
        $address = route('plans.show', $plan->id);
        $record = RecordReference::of($plan);
        $statusLine = Some::create($plan->status->value);

        return new SearchHit(
            $record,
            "#{$plan->number} {$plan->title}",
            $statusLine,
            $address,
        );
    }
}
