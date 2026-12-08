<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Support;

use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Data\TaskStreamEntryData;
use Domain\Tasks\Data\TaskStreamPageData;
use Domain\Tasks\Dtos\TaskLogLine;
use Domain\Tasks\Dtos\TaskLogPage;
use Domain\Tasks\Dtos\TaskTransition;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Spatie\LaravelData\Optional;

/**
 * One bounded page from a task's combined history and log streams.
 */
final readonly class TaskLogStream
{
    private const int PAGE = 30;

    public function __construct(private TaskVisibility $visibility) {}

    public function page(string $taskId, string $before): TaskStreamPageData
    {
        [$historyBefore, $logBefore] = self::cursorOf($taskId, $before);
        $changes = $this->changes($taskId, $historyBefore);
        $lines = $this->lines($taskId, $logBefore);
        $shown = self::newestOf($changes['entries'], $lines['entries']);
        $historyNext = self::nextOf($historyBefore, $changes, array_column($shown, 'change'));
        $logNext = self::nextOf($logBefore, $lines, array_column($shown, 'line'));
        $entries = array_column($shown, 'entry');

        return TaskStreamPageData::from([
            'before' => $before,
            'entries' => array_reverse($entries),
            'olderBefore' => self::olderBeforeOf($taskId, $historyNext, $logNext),
        ]);
    }

    /**
     * The newest page of changes and log lines together, newest first.
     *
     * @param  list<TaskTransition>  $changes
     * @param  list<TaskLogLine>  $lines
     * @return list<array{at: mixed, id: string, change?: TaskTransition, line?: TaskLogLine, entry: TaskStreamEntryData}>
     */
    private static function newestOf(array $changes, array $lines): array
    {
        $changeEntries = array_map(self::changeEntryOf(...), $changes);
        $lineEntries = array_map(self::lineEntryOf(...), $lines);

        $entries = [
            ...$changeEntries,
            ...$lineEntries,
        ];

        usort($entries, self::newerFirst(...));

        return array_slice($entries, 0, self::PAGE);
    }

    /**
     * @return array{at: mixed, id: string, change: TaskTransition, entry: TaskStreamEntryData}
     */
    private static function changeEntryOf(TaskTransition $change): array
    {
        $entry = TaskStreamEntryData::ofTransition($change);

        return [
            'at' => $change->at,
            'id' => $change->id,
            'change' => $change,
            'entry' => $entry,
        ];
    }

    /**
     * @return array{at: mixed, id: string, line: TaskLogLine, entry: TaskStreamEntryData}
     */
    private static function lineEntryOf(TaskLogLine $line): array
    {
        $entry = TaskStreamEntryData::ofLine($line);

        return [
            'at' => $line->at,
            'id' => $line->id,
            'line' => $line,
            'entry' => $entry,
        ];
    }

    /**
     * @param  array{at: mixed, id: string}  $first
     * @param  array{at: mixed, id: string}  $second
     */
    private static function newerFirst(array $first, array $second): int
    {
        return [
            $second['at'],
            $second['id'],
        ] <=> [
            $first['at'],
            $first['id'],
        ];
    }

    /**
     * Where the next older page starts, or none when both the history and the log are read to their start.
     */
    private static function olderBeforeOf(string $taskId, string $historyNext, string $logNext): Optional|string
    {
        if (self::hasNoOlderEntries($historyNext, $logNext)) {
            return Optional::create();
        }

        return "{$taskId}:{$historyNext},{$logNext}";
    }

    /**
     * @return array{entries: list<TaskTransition>, hasOlder: bool}
     */
    private function changes(string $taskId, int|null $before = null): array
    {
        if ($this->isEndOfStream($before)) {
            return [
                'entries' => [],
                'hasOlder' => false,
            ];
        }

        $page = $this->visibleTask($taskId)->historyPage($before, self::PAGE);

        return [
            'entries' => $page->entries,
            'hasOlder' => $page->nextBefore !== null,
        ];
    }

    /**
     * @return array{entries: list<TaskLogLine>, hasOlder: bool}
     */
    private function lines(string $taskId, int|null $before = null): array
    {
        if ($this->isEndOfStream($before)) {
            return [
                'entries' => [],
                'hasOlder' => false,
            ];
        }

        $page = $this->logPage($before, $taskId);

        return [
            'entries' => $page->lines,
            'hasOlder' => $page->olderBefore !== null,
        ];
    }

    /**
     * Where one read stands after the page: before its oldest entry shown, unchanged when none was shown, or '0' once
     * everything it read was shown and nothing older remains.
     *
     * @param  array{entries: list<TaskTransition|TaskLogLine>, hasOlder: bool}  $read
     * @param  list<TaskTransition|TaskLogLine>  $shown
     */
    private static function nextOf(int|null $before, array $read, array $shown): string
    {
        if (self::hasShownAllEntries($shown, $read)) {
            return '0';
        }

        if (! self::hasShownEntries($shown)) {
            if ($before === null) {
                return 'n';
            }

            return (string) $before;
        }

        return (string) min(array_map(fn (TaskTransition|TaskLogLine $entry) => $entry->sequence, $shown));
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    private static function cursorOf(string $taskId, string $before): array
    {
        if (! self::hasCursorForTask($before, $taskId)) {
            return [
                null,
                null,
            ];
        }

        $pieces = array_pad(explode(',', substr($before, strlen($taskId) + 1), 2), 2, 'n');

        [$first, $second] = array_map(self::positionOf(...), $pieces);

        return [
            $first,
            $second,
        ];
    }

    /**
     * A position of the cursor, none where it was written as n.
     *
     * @return int<0, max>|null
     */
    private static function positionOf(string $piece): int|null
    {
        if (self::isNoHistoryMarker($piece)) {
            return null;
        }

        return max(0, (int) $piece);
    }

    private function logPage(int|null $before, string $taskId): TaskLogPage
    {
        $task = $this->visibleTask($taskId);

        if ($before === null) {
            return $task->newestLogPage(self::PAGE);
        }

        return $task->logPageBefore($before, self::PAGE);
    }

    /**
     * The task, once the caller may see it.
     */
    private function visibleTask(string $taskId): Task
    {
        $this->visibility->requireVisible($taskId);

        return TaskResolver::one($taskId)->resolve();
    }

    /**
     * @param  array<array-key, mixed>  $shown
     *
     * @phpstan-assert-if-true !array{} $shown
     */
    private static function hasShownEntries(array $shown): bool
    {
        return $shown !== [];
    }

    private static function hasCursorForTask(string $before, string $taskId): bool
    {
        return str_starts_with($before, $taskId.':');
    }

    private static function hasNoOlderEntries(string $historyNext, string $logNext): bool
    {
        return $historyNext === '0' && $logNext === '0';
    }

    private function isEndOfStream(int|null $before = null): bool
    {
        return $before === 0;
    }

    /**
     * @param  array<array-key, mixed>  $shown
     * @param  array<array-key, mixed>  $read
     */
    private static function hasShownAllEntries(array $shown, array $read): bool
    {
        return count($shown) === count($read['entries']) && ! $read['hasOlder'];
    }

    private static function isNoHistoryMarker(string $piece): bool
    {
        return $piece === 'n';
    }
}
