<?php

declare(strict_types=1);

namespace Domain\Tasks\Repositories;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Contracts\TaskActivityRepository as TaskActivityResolverContract;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Dtos\TaskHistoryPage;
use Domain\Tasks\Dtos\TaskLogPage;
use Domain\Tasks\Dtos\TaskProofPage;
use Domain\Tasks\Models\TaskCheck;
use Domain\Tasks\Models\TaskHistoryEntry;
use Domain\Tasks\Models\TaskLogEntry;
use Domain\Tasks\Resolvers\TaskCheckResolver;
use Domain\Tasks\Resolvers\TaskHistoryEntryResolver;
use Domain\Tasks\Resolvers\TaskLogEntryResolver;
use Illuminate\Support\Collection;

/**
 * Reads a task's log, history and proofs a bounded page at a time for a caller who may read the task, reading one row
 * more than the page to know whether more remain; log lines always come oldest first, history and proofs newest first.
 */
final readonly class TaskActivityRepository implements TaskActivityResolverContract
{
    public const int LARGEST_PAGE = 100;

    public function __construct(
        private TaskVisibility $visibility,
        #[Resolver]
        private TaskLogEntryResolver $taskLogEntryResolver,
        #[Resolver]
        private TaskHistoryEntryResolver $taskHistoryEntryResolver,
        #[Resolver]
        private TaskCheckResolver $taskCheckResolver,
    ) {}

    public function newestLog(string $taskId, int $limit): TaskLogPage
    {
        [$lines, $hasOlder] = $this->linesBefore($taskId, null, $limit);

        return $this->page($lines, $hasOlder, $lines->last()?->sequence);
    }

    public function logBefore(string $taskId, int $sequence, int $limit): TaskLogPage
    {
        [$lines, $hasOlder] = $this->linesBefore($taskId, $sequence, $limit);

        return $this->page($lines, $hasOlder, null);
    }

    public function logAfter(string $taskId, int $sequence, int $limit): TaskLogPage
    {
        $this->visibility->requireVisible($taskId);
        $size = self::sizeOf($limit);
        $lines = $this->taskLogEntryResolver->pageAfter($taskId, $sequence, $size)->many()->resolve();

        $logLines = array_values($lines->map(fn (TaskLogEntry $entry) => $entry->line)->all());

        return new TaskLogPage(
            $logLines,
            null,
            $lines->isEmpty() ? $sequence : $lines->last()->sequence,
        );
    }

    public function historyOf(string $taskId, int|null $beforeSequence, int $limit): TaskHistoryPage
    {
        $this->visibility->requireVisible($taskId);
        $size = self::sizeOf($limit);
        $entries = $this->taskHistoryEntryResolver->pageFor($taskId, $beforeSequence, $size + 1)->many()->resolve();
        $shown = $entries->take($size);

        $transitions = array_values($shown->map(fn (TaskHistoryEntry $entry) => $entry->transition)->all());

        return new TaskHistoryPage($transitions, $entries->count() > $size ? $entries[$size - 1]->sequence : null);
    }

    public function proofsOf(string $taskId, string|null $afterId, int $limit): TaskProofPage
    {
        $this->visibility->requireVisible($taskId);
        $size = self::sizeOf($limit);
        $checks = $this->taskCheckResolver->pageFor($taskId, $afterId, $size + 1)->many()->resolve();
        $shown = $checks->take($size);

        $proofs = array_values($shown->map(fn (TaskCheck $check) => $check->proof)->all());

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
        $this->visibility->requireVisible($taskId);
        $size = self::sizeOf($limit);
        $read = $this->taskLogEntryResolver->pageBefore($taskId, $sequence, $size + 1)->many()->resolve();

        return [
            $read->take($size)->reverse()->values(),
            $read->count() > $size,
        ];
    }

    /**
     * @param  Collection<int, TaskLogEntry>  $lines  oldest first
     */
    private function page(Collection $lines, bool $hasOlder, int|null $newerAfter): TaskLogPage
    {
        $logLines = array_values($lines->map(fn (TaskLogEntry $entry) => $entry->line)->all());

        return new TaskLogPage($logLines, $hasOlder ? $lines->first()?->sequence : null, $newerAfter);
    }

    private static function sizeOf(int $limit): int
    {
        return min(max(1, $limit), self::LARGEST_PAGE);
    }
}
