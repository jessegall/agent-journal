<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\FreeAgentActorIds;
use Domain\Tasks\Commands\SettleStartedTasks\SettleStartedTasksCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\PlainQuestionReader;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;

/**
 * Looks after an agent whose turn is over and who waits for nothing: its started tasks first, or else new ones.
 */
#[Connection('deferred')]
final readonly class SettleFreeAgent implements Job, ShouldQueue
{
    public function __construct(public string $actorId) {}

    /**
     * Wakes it for a task left started, or queues the hand-out of its next task; nothing while it asked its user
     * something.
     */
    public function handle(
        AgentsApi $agents,
        FreeAgentActorIds $free,
        PlainQuestionReader $questions,
        CommandBus $commands,
        Dispatcher $jobs,
    ): void {
        $filters = AgentFilters::forActors($this->actorId)->listed()->undismissed()->takingNewTasks();

        if ($agents->findMany($filters, $free) === [] || $questions->isWaitingOn($this->actorId)) {
            return;
        }

        if (Task::query()->heldBy($this->actorId)->withStatuses(TaskStatus::Started)->exists()) {
            $commands->dispatch(new SettleStartedTasksCommand($this->actorId));

            return;
        }

        $jobs->dispatch(new HandOutNextTask($this->actorId));
    }
}
