<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Records\Contracts\ChangeSource;
use Carbon\CarbonImmutable;
use Domain\Plans\Models\Plan;

/**
 * The plans made or changed in a window, each with its title and state.
 */
final readonly class PlanChangeReader implements ChangeSource
{
    public const int CHANGE_LIMIT = 200;

    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $changes = [];

        foreach (Plan::findChangedBetween($from, $until, self::CHANGE_LIMIT) as $plan) {
            $reference = "plan {$plan->number}";
            $changes[] = $plan->changeSince($from, $reference, "{$plan->title} ({$plan->status->value})");
        }

        return $changes;
    }
}
