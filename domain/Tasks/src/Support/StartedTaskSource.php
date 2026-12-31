<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Domains\QueryLimit;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentWorkSource;
use Domain\Core\Agents\Dto\OpenWork;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Override;

/**
 * The tasks an agent started and did not end, which it goes on with when it drops out.
 */
final readonly class StartedTaskSource implements AgentWorkSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openWorkOf(array $actorIds): array
    {
        return Task::query()->withStatuses(TaskStatus::Started)->heldByAnyOf($actorIds)
            ->limit(QueryLimit::RECORD_LIMIT)
            ->get()
            ->map(self::workOf(...))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     *
     * A task stays with its assignee until somebody assigns it anew.
     */
    #[Override]
    public function takeOver(OpenWork $work): bool
    {
        return false;
    }

    /**
     * The task as work of the agent that started it.
     */
    private static function workOf(Task $task): OpenWork
    {
        $record = new RecordReference('task', $task->id);
        $ownerActorId = new Some($task->actor_id);

        return new OpenWork($task->holder_actor_id->get(), $record, self::promptFor($record), ownerActorId: $ownerActorId);
    }

    /**
     * What has the agent go on with the task.
     */
    private static function promptFor(RecordReference $record): string
    {
        return __('tasks.prompts.go_on_with', ['task' => $record->toText()]);
    }
}
