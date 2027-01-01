<?php

declare(strict_types=1);

namespace Domain\Tasks\Triggers;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\ActorSource;
use App\Engine\Triggers\Contracts\ActorTrigger;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\TriggerFacts;
use App\Engine\Triggers\SpokenWords;
use App\Enums\Icon;
use Domain\Tasks\Data\TaskGivenConditionData;
use Domain\Tasks\Events\TaskHandedOut;
use Domain\Tasks\Models\Task;
use Override;

/**
 * The journal started a task for the agent.
 */
#[TriggeredOn(
    TaskGivenConditionData::KEY,
    TaskHandedOut::class,
    'tasks.triggers.task_given',
    Icon::OpenOutside,
    TaskGivenConditionData::class,
    'core.triggers.groups.yours',
)]
final readonly class TaskGiven implements ActorSource, ActorTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function factsFor(BusMessage $event): iterable
    {
        if (! $event instanceof TaskHandedOut) {
            return;
        }

        $task = Task::query()->whereKey($event->taskId)->where('holder_actor_id', $event->holderId)->first();

        if ($task !== null) {
            $text = implode("\n", [$task->title, ...$task->brief]);

            yield new GivenTaskFacts($event->holderId, SpokenWords::of($text));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function matches(TriggerFacts $facts, TriggerConditionData $condition): bool
    {
        if (! $facts instanceof GivenTaskFacts || ! $condition instanceof TaskGivenConditionData) {
            return false;
        }

        $forms = array_merge([], ...array_map(SpokenWords::formsOf(...), $condition->words));

        return $forms === []
            || array_any($forms, static fn (string $form): bool => $facts->words->hold(SpokenWords::of($form)));
    }
}
