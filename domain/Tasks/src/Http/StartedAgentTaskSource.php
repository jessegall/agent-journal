<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\StartedAgentWorkSource;
use Domain\Chat\Dto\StartedAgentLogLine;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;
use Override;

/**
 * The tasks of a child agent: those it has and those it logged on, with its lines in their logs.
 */
#[ForRecord(Task::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class StartedAgentTaskSource implements StartedAgentWorkSource
{
    /**
     * The most log lines its view shows.
     */
    private const int LOG_LIMIT = 100;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordIdsOf(string $actorId): array
    {
        $held = Task::query()->heldBy($actorId)->select('id')->inParts()->pluck('id');

        $logged = TaskLog::queryUnder(Task::query())
            ->writtenBy($actorId)
            ->distinct()
            ->select('task_id')
            ->orderBy('task_id')
            ->inParts()
            ->pluck('task_id');

        return $held->concat($logged)->unique()->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function logOf(string $actorId): array
    {
        return TaskLog::queryUnder(Task::query())
            ->writtenBy($actorId)
            ->latest('id')
            ->limit(self::LOG_LIMIT)
            ->with('root')
            ->get()
            ->map(self::lineOf(...))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [TaskEvent::class];
    }

    /**
     * The line, with the number of its task.
     */
    private static function lineOf(TaskLog $log): StartedAgentLogLine
    {
        return new StartedAgentLogLine(
            $log->id,
            RecordReference::to(Task::class, $log->task_id),
            __('tasks.started_agent.task', ['number' => $log->root->number]),
            $log->text,
            $log->is_important,
            CarbonImmutable::parse($log->created_at),
        );
    }
}
