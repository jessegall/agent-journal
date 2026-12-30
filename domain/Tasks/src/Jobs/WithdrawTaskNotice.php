<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;

/**
 * Takes back a notice that still waits for an agent about a task that is no longer its own to do, or that it works on
 * already.
 */
final readonly class WithdrawTaskNotice implements Job
{
    public function __construct(public string $taskId, public string $holderId) {}

    /**
     * The withdrawal when a task has a holder, or none when there is nobody to notify.
     *
     * @param  string  $taskId
     * @param  Option<string>  $holderId
     * @return Option<self>
     */
    public static function forHolder(string $taskId, Option $holderId): Option
    {
        return $holderId->map(static fn (string $actorId): self => new self($taskId, $actorId));
    }

    /**
     * The withdrawal for a task already in progress.
     *
     * @param  Task  $task
     * @return Option<self>
     */
    public static function whenStarted(Task $task): Option
    {
        return self::forHolder($task->id, $task->holder_actor_id)
            ->filter(static fn (): bool => $task->status->is(TaskStatus::Started));
    }

    /**
     * Takes the task notice back from the actor who had it.
     */
    public function handle(AgentsApi $agents): void
    {
        $record = RecordReference::to(Task::class, $this->taskId);

        $agents->withdrawNotices($this->holderId, [$record->toText()]);
    }
}
