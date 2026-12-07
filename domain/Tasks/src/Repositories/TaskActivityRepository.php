<?php

declare(strict_types=1);

namespace Domain\Tasks\Repositories;

use Domain\Tasks\Contracts\TaskActivityRepository as TaskActivityResolverContract;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Dtos\TaskHistoryPage;
use Domain\Tasks\Dtos\TaskLogPage;
use Domain\Tasks\Dtos\TaskProofPage;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskCheck;
use Domain\Tasks\Models\TaskHistoryEntry;
use Domain\Tasks\Models\TaskLogEntry;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Support\Collection;

/**
 * Reads a task's log, history and proofs a bounded page at a time for a caller who may read the task, reading one row
 * more than the page to know whether more remain; log lines always come oldest first, history and proofs newest first.
 */
final readonly class TaskActivityRepository implements TaskActivityResolverContract
{
    public const int LARGEST_PAGE = 100;

    public function __construct(private TaskVisibility $visibility) {}

    public function newestLog(string $taskId, int $limit): TaskLogPage
    {
        [$lines, $hasOlder] = $this->linesBefore($taskId, null, $limit);

        return $this->page($lines, $hasOlder, $lines->last()?->sequence);
    }

    public function logBefore(string $taskId, int $sequence, int $limit): TaskLogPage
    {
        [$lines, $hasOlder] = $this->linesBefore($taskId, $sequence, $limit);

        return $this->page($lines, $hasOlder);
    }

    public function logAfter(string $taskId, int $sequence, int $limit): TaskLogPage
    {
        $task = $this->visibleTask($taskId);
        $size = self::sizeOf($limit);
        $lines = $task->logEntries()->after($sequence)->inSequenceOrder()->oldestFirst()->limit($size)->get();

        $logLines = [...$lines->map(fn (TaskLogEntry $entry) => $entry->line)];

        return new TaskLogPage(
            $logLines,
            null,
            $lines->isEmpty() ? $sequence : $lines->last()->sequence,
        );
    }

    public function historyOf(string $taskId, int|null $beforeSequence, int $limit): TaskHistoryPage
    {
        $task = $this->visibleTask($taskId);
        $size = self::sizeOf($limit);

        $entries = $task->historyEntries()->before($beforeSequence)->newestSequenceFirst()->newestFirst()
            ->limit($size + 1)->get();

        $shown = $entries->take($size);

        $transitions = [...$shown->map(fn (TaskHistoryEntry $entry) => $entry->transition)];

        return new TaskHistoryPage($transitions, $entries->count() > $size ? $entries[$size - 1]->sequence : null);
    }

    public function proofsOf(string $taskId, string|null $afterId, int $limit): TaskProofPage
    {
        $task = $this->visibleTask($taskId);
        $size = self::sizeOf($limit);
        $checks = $task->checks()->olderThan($afterId)->newestFirst()->limit($size + 1)->get();
        $shown = $checks->take($size);

        $proofs = [...$shown->map(fn (TaskCheck $check) => $check->proof)];

        return new TaskProofPage(
            $proofs,
            $checks->count() > $size ? $checks[$size - 1]->id : null,
        );
    }

    /**
     * The log lines before a sequence, or the newest when none is given, oldest first, and whether older lines remain.
     *
     * @return array{0: Collection<int, TaskLogEntry>, 1: bool}
     */
    private function linesBefore(string $taskId, int|null $sequence, int $limit): array
    {
        $task = $this->visibleTask($taskId);
        $size = self::sizeOf($limit);

        $read = $task->logEntries()->before($sequence)->newestSequenceFirst()->newestFirst()
            ->limit($size + 1)->get();

        return [
            $read->take($size)->reverse()->values(),
            $read->count() > $size,
        ];
    }

    /**
     * @param  Collection<int, TaskLogEntry>  $lines  oldest first
     */
    private function page(Collection $lines, bool $hasOlder, int|null $newerAfter = null): TaskLogPage
    {
        $logLines = array_values($lines->map(fn (TaskLogEntry $entry) => $entry->line)->all());

        return new TaskLogPage($logLines, $hasOlder ? $lines->first()?->sequence : null, $newerAfter);
    }

    private function visibleTask(string $taskId): Task
    {
        $this->visibility->requireVisible($taskId);

        return TaskResolver::one($taskId)->resolve();
    }

    private static function sizeOf(int $limit): int
    {
        return min(max(1, $limit), self::LARGEST_PAGE);
    }
}
