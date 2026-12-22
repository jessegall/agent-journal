<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;

/**
 * Notifies an agent of what became of a task it has, and starts the agent when it does nothing.
 */
final readonly class TellHolder implements Job
{
    public function __construct(
        public string $taskId,
        public string $holderId,
        public string $causerId,
        public TaskNews $news,
    ) {}

    /**
     * Sends the notice, unless the holder did it itself, is a user, has the task no longer to do, or works on another
     * task now: then it gets the notice when that ends.
     */
    public function handle(AgentsApi $agents, ActorNameReader $names): void
    {
        $isBusy = Task::query()->heldBy($this->holderId)->withStatuses(
            TaskStatus::Started,
        )->whereKeyNot($this->taskId)->exists();

        if ($this->holderId === $this->causerId || $isBusy) {
            return;
        }

        $tasks = Task::query()->whereKey($this->taskId)->heldBy($this->holderId)->notEnded()->option();

        foreach ($tasks as $task) {
            foreach ($agents->findMany(AgentFilters::forActors($this->holderId)) as $agent) {
                $line = $this->news->lineFor($task, $names->nameOf($this->causerId));

                $record = RecordReference::of($task);

                $agents->startWith(new RecordNotice($agent->actorId, $record, $line));
            }
        }
    }
}
