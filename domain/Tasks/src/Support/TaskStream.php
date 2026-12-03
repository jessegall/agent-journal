<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use Domain\Tasks\Contracts\TaskActivityRepository;
use Domain\Tasks\Data\TaskStreamEntryData;
use Domain\Tasks\Data\TaskStreamPageData;
use Domain\Tasks\Dtos\TaskLogLine;
use Domain\Tasks\Dtos\TaskLogPage;
use Domain\Tasks\Dtos\TaskTransition;
use Spatie\LaravelData\Optional;

/**
 * A task's Logs: its history of changes and its run's log lines in one stream, newest first by time and then id, a
 * bounded page at a time. The cursor holds where each of the two reads stands, 'h,l' with a sequence, 'n' for the
 * newest or '0' when that read has nothing older.
 */
final readonly class TaskStream
{
    public const int PAGE = 30;

    public function __construct(
        private TaskActivityRepository $activity,
    ) {}

    public function page(string $taskId, string $before): TaskStreamPageData
    {
        [$historyBefore, $logBefore] = self::cursorOf($before);
        $changes = $this->changes($taskId, $historyBefore);
        $lines = $this->lines($taskId, $logBefore);

        $entries = [
            ...array_map(
                fn (TaskTransition $change) => [
                    'at' => $change->at,
                    'id' => $change->id,
                    'change' => $change,
                    'entry' => TaskStreamEntryData::ofTransition($change),
                ],
                $changes['entries'],
            ),
            ...array_map(
                fn (TaskLogLine $line) => [
                    'at' => $line->at,
                    'id' => $line->id,
                    'line' => $line,
                    'entry' => TaskStreamEntryData::ofLine($line),
                ],
                $lines['entries'],
            ),
        ];

        usort(
            $entries,
            fn (array $first, array $second) => [
                $second['at'],
                $second['id'],
            ] <=> [
                $first['at'],
                $first['id'],
            ],
        );

        $shown = array_slice($entries, 0, self::PAGE);

        $historyNext = self::nextOf($historyBefore, $changes, array_column($shown, 'change'));
        $logNext = self::nextOf($logBefore, $lines, array_column($shown, 'line'));

        $entries = array_map(fn (array $entry) => $entry['entry'], $shown);

        return TaskStreamPageData::from([
            'before' => $before,
            'entries' => array_reverse($entries),
            'olderBefore' => $historyNext === '0' && $logNext === '0' ? Optional::create() : "{$historyNext},{$logNext}",
        ]);
    }

    /**
     * @return array{entries: list<TaskTransition>, hasOlder: bool}
     */
    private function changes(string $taskId, int|null $before): array
    {
        if ($before === 0) {
            return [
                'entries' => [],
                'hasOlder' => false,
            ];
        }

        $page = $this->activity->historyOf($taskId, $before, self::PAGE);

        return [
            'entries' => $page->entries,
            'hasOlder' => $page->nextBefore !== null,
        ];
    }

    /**
     * @return array{entries: list<TaskLogLine>, hasOlder: bool}
     */
    private function lines(string $taskId, int|null $before): array
    {
        if ($before === 0) {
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
        if (count($shown) === count($read['entries']) && ! $read['hasOlder']) {
            return '0';
        }

        if ($shown === []) {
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
    private static function cursorOf(string $before): array
    {
        if ($before === '') {
            return [
                null,
                null,
            ];
        }

        $parts = array_pad(explode(',', $before, 2), 2, 'n');

        [$first, $second] = array_map(self::positionOf(...), $parts);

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
    private static function positionOf(string $part): int|null
    {
        if ($part === 'n') {
            return null;
        }

        return max(0, (int) $part);
    }

    private function logPage(int|null $before, string $taskId): TaskLogPage
    {
        if ($before === null) {
            return $this->activity->newestLog($taskId, self::PAGE);
        }

        return $this->activity->logBefore($taskId, $before, self::PAGE);
    }
}
