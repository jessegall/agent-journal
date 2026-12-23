<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Models\Task;

/**
 * Hands an agent the next task given to it once the one it worked on ends, as it was not notified while it was busy.
 */
final readonly class TellHolderOfNextTask
{
    public function __construct(private AgentsApi $agents, private ActorNameReader $names) {}

    /**
     * Notifies the agent of its first open task; nothing for a user, or for an agent that works on another task still.
     */
    public function handle(TaskEnded $ended): void
    {
        foreach ($ended->holderId as $holderId) {
            $isBusy = Task::query()->heldBy($holderId)->withStatuses(TaskStatus::Started)->exists();
            $next = Task::query()->heldBy($holderId)->withStatuses(TaskStatus::Open)->nextFirst()->option();

            foreach ($isBusy ? [] : $next as $task) {
                foreach ($this->agents->findMany(AgentFilters::forActors($holderId)) as $agent) {
                    $line = TaskNews::Given->lineFor($task, $this->names->nameOf($task->actor_id));

                    $this->agents->startWith(new RecordNotice($agent->actorId, RecordReference::of($task), $line));
                }
            }
        }
    }
}
