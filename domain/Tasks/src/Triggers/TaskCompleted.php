<?php

declare(strict_types=1);

namespace Domain\Tasks\Triggers;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\ActorSource;
use App\Engine\Triggers\Contracts\ActorTrigger;
use App\Engine\Triggers\Contracts\HasWiderTrigger;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\TriggerFacts;
use App\Enums\Icon;
use Domain\Tasks\Data\TaskCompletedConditionData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEnded;
use Override;

/**
 * A task the agent has was completed.
 */
#[TriggeredOn(
    TaskCompletedConditionData::KEY,
    TaskEnded::class,
    'tasks.triggers.task_completed',
    Icon::Todos,
    TaskCompletedConditionData::class,
    'core.triggers.groups.yours',
)]
final readonly class TaskCompleted implements ActorSource, ActorTrigger, HasWiderTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function factsFor(BusMessage $event): iterable
    {
        if (! $event instanceof TaskEnded || ! $event->status->is(TaskStatus::Completed)) {
            return;
        }

        foreach ($event->holderId as $holderId) {
            yield new TaskCompletedFacts($holderId);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function matches(TriggerFacts $facts, TriggerConditionData $condition): bool
    {
        return $facts instanceof TaskCompletedFacts && $condition instanceof TaskCompletedConditionData;
    }
}
