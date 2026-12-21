<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Bus\Contracts\Job;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Dto\TaskNotice;
use Domain\Tasks\Enums\HandoverReason;
use Domain\Tasks\Models\Task;

/**
 * Tells an agent of a task it got, and starts the agent when it does nothing.
 */
final readonly class TellNewHolder implements Job
{
    public function __construct(
        public string $taskId,
        public string $holderId,
        public string $giverId,
        public HandoverReason $reason,
    ) {}

    /**
     * Tells it, unless it gave the task to itself, is a user, or has the task no longer to do.
     */
    public function handle(AgentsApi $agents, ActorNameReader $names): void
    {
        if ($this->holderId === $this->giverId) {
            return;
        }

        $tasks = Task::query()->whereKey($this->taskId)->heldBy($this->holderId)->notEnded()->option();

        foreach ($tasks as $task) {
            foreach ($agents->findMany(AgentFilters::forActors($this->holderId)) as $agent) {
                $line = $this->reason->lineFor($task->nameForAgents(), $names->nameOf($this->giverId));

                $agents->startWith(new TaskNotice($agent->actorId, $task->id, $line));
            }
        }
    }
}
