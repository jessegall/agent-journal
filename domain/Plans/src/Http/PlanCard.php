<?php

declare(strict_types=1);

namespace Domain\Plans\Http;

use App\Http\RecordCards\ModelRecordCard;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanProgressReader;
use Domain\Tasks\Events\TaskEvent;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * The card of a plan, with how many of its tasks are done as they are now.
 */
final readonly class PlanCard extends ModelRecordCard
{
    public function __construct(private PlanProgressReader $progress) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function recordClass(): string
    {
        return Plan::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function cardDataClass(): string
    {
        return PlanCardData::class;
    }

    /**
     * The plans with these ids, with the progress of their tasks counted at once.
     *
     * @param  list<string>  $recordIds
     * @return Collection<int, Plan>
     */
    #[Override]
    protected function recordsOf(array $recordIds): Collection
    {
        $plans = Plan::query()->findMany($recordIds);

        $this->progress->count($plans->values()->all());

        return $plans;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            PlanEvent::class,
            TaskEvent::class,
        ];
    }
}
