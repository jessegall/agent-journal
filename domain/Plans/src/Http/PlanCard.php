<?php

declare(strict_types=1);

namespace Domain\Plans\Http;

use App\Http\Pages\Contracts\RecordCard;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Events\TaskEvent;
use Override;

/**
 * The card of a plan, read with the task counts of all given plans at once.
 */
final readonly class PlanCard implements RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Plan::class;
    }

    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $cards = [];

        foreach (Plan::query()->withTaskProgress()->findMany($recordIds) as $plan) {
            $cards[$plan->id] = PlanCardData::from($plan);
        }

        return $cards;
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            PlanEvent::class,
            TaskEvent::class,
        ];
    }
}
