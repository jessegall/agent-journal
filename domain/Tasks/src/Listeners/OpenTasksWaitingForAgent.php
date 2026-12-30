<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunEnded;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\ClosedWorkActorIds;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Inboxes\Events\InboxArchived;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Collection;

/**
 * Opens the tasks that waited for the work of a child agent once it is over.
 */
final readonly class OpenTasksWaitingForAgent
{
    public function __construct(
        private AgentsApi $agents,
        private ClosedWorkActorIds $closedWork,
        private CommandBus $commands,
    ) {}

    /**
     * Looks only at the agents a task waits for.
     */
    public function handle(
        DriverRunEnded|InboxArchived|InboxDeleted|InboxMemberRemoved|AgentDeleted $event,
    ): void {
        if ($event instanceof AgentDeleted) {
            $this->meetAll([$event->actorId], __('tasks.waits.deleted'));

            return;
        }

        $actorIds = $this->actorsOf($event);

        $awaited = $this->awaitedAmong($actorIds);

        if ($awaited === []) {
            return;
        }

        $closed = $this->agents->findMany(AgentFilters::forActors($awaited), $this->closedWork);

        $this->meetAll($closed, __('tasks.waits.agent_done'));
    }

    /**
     * Meets the waits on each of the agents that a task waits for.
     *
     * @param  list<string>  $actorIds
     * @param  string  $line
     */
    private function meetAll(array $actorIds, string $line): void
    {
        foreach ($this->awaitedAmong($actorIds) as $actorId) {
            $this->commands->dispatch(new MeetTaskWaitsCommand('agent', $actorId, $line));
        }
    }

    /**
     * Those of the actors a task waits for, in one query.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function awaitedAmong(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        return Task::query()->awaiting('agent', ...$actorIds)->with('waits')->get()
            ->flatMap(static fn (Task $task): Collection => $task->unmetWaits()->where('type', 'agent'))
            ->pluck('subject_id')
            ->intersect($actorIds)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * The actors the event is about.
     *
     * @param  DriverRunEnded|InboxArchived|InboxDeleted|InboxMemberRemoved  $event
     * @return list<string>
     */
    private function actorsOf(DriverRunEnded|InboxArchived|InboxDeleted|InboxMemberRemoved $event): array
    {
        if ($event instanceof DriverRunEnded) {
            return [$event->actorId];
        }

        return $this->agents->findMany(AgentFilters::givenWorkIn($event->inboxId))->pluck('actorId')->values()->all();
    }
}
