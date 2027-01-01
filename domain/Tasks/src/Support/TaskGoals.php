<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\Contracts\GoalSource;
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Dto\NextTask;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\TasksRootState;
use Override;

/**
 * Tasks as the goals of agents: offers an agent its next task and starts it.
 */
final readonly class TaskGoals implements GoalSource
{
    public function __construct(
        private Settings $settings,
        private NextTaskReader $tasks,
        private CommandBus $commands,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function bestFor(string $actorId): Option
    {
        if ($this->settings->isOn(TasksRootState::AGENTS_CHOOSE)) {
            return new None();
        }

        return $this->tasks->openTaskOf($actorId)->map(self::offerOf(?, $actorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function grant(GoalOffer $offer): bool
    {
        if ($this->settings->isOn(TasksRootState::AGENTS_CHOOSE)) {
            return false;
        }

        return $this->commands->dispatch(new StartNextTaskCommand($offer->actorId, new Some($offer)))->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function activeAmong(array $actorIds): array
    {
        $active = [];

        foreach (array_chunk($actorIds, QueryLimit::RECORD_LIMIT) as $part) {
            $holderIds = Task::query()->heldByAnyOf($part)->withStatuses(TaskStatus::Started)
                ->holderIds()
                ->toBase()
                ->pluck('holder_actor_id')
                ->all();

            array_push($active, ...array_map(strval(...), array_values($holderIds)));
        }

        return $active;
    }

    /**
     * The task as offered to the agent.
     */
    private static function offerOf(NextTask $next, string $actorId): GoalOffer
    {
        return new GoalOffer(
            source: self::class,
            record: RecordReference::to(Task::class, $next->task->id),
            actorId: $actorId,
            giverActorId: $next->task->giver_actor_id->getOrElse($next->task->actor_id),
            holderRevision: $next->task->holder_revision,
            priority: $next->task->priority(),
            isAssigned: $next->task->holder_actor_id->isDefined(),
            isOrdered: $next->source->isDefined(),
        );
    }
}
