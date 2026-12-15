<?php

declare(strict_types=1);

namespace Domain\Plans\Http;

use App\Http\RecordCards\ModelRecordCard;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Events\TaskEvent;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * The card of a plan, read with the task counts of all given plans at once.
 */
final readonly class PlanCard extends ModelRecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Plan::class;
    }

    #[Override]
    protected function cardDataClass(): string
    {
        return PlanCardData::class;
    }

    #[Override]
    protected function query(): Builder
    {
        return Plan::query()->withTaskProgress();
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
