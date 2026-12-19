<?php

declare(strict_types=1);

namespace Domain\Plans\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanProgressReader;
use Domain\Tasks\Events\TaskEvent;
use Override;

/**
 * The card of a plan, with how many of its tasks are done as they are now.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[ReloadSignal(PlanEvent::class, TaskEvent::class)]
final readonly class PlanCard extends RecordCard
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
    public static function isOfferedForDock(): bool
    {
        return true;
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
     * @return iterable<Plan>
     */
    #[Override]
    protected function recordsOf(array $recordIds): iterable
    {
        $plans = Plan::query()->findMany($recordIds);

        $this->progress->count($plans->values()->all());

        return $plans;
    }
}
