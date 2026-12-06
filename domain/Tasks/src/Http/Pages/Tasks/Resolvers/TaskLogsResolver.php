<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Tasks\Contracts\TaskActivityRepository;
use Domain\Tasks\Data\TaskLogsData;
use Domain\Tasks\Data\TaskStreamEntryData;
use Domain\Tasks\Data\TaskStreamPageData;
use Domain\Tasks\Dtos\TaskLogLine;
use Domain\Tasks\Dtos\TaskLogPage;
use Domain\Tasks\Dtos\TaskTransition;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\TaskLogEntry;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * The logs on a task's Logs tab: the newest page, an older one asked for, and the line a search opened it at.
 *
 * @extends PageDataResolver<TaskLogsData>
 */
#[Scoped]
final class TaskLogsResolver extends PageDataResolver
{
    private const int PAGE = 30;

    public function __construct(
        private readonly TaskRequest $request,
        private readonly TaskActivityRepository $activity,
    ) {}

    protected function resolveValue(): TaskLogsData
    {
        return $this->logsOf($this->request, $this->request->targetId());
    }

    private function logsOf(TaskRequest $input, string $taskId): TaskLogsData
    {
        $before = $input->logsBefore();

        return TaskLogsData::from([
            'newest' => $this->streamPage($taskId, ''),
            'older' => $this->older($before, $taskId),
            ...$this->selectedLineOf($input, $taskId),
        ]);
    }

    /**
     * The log line a search opened the Logs tab at: shown first when the task still has it, else marked gone, never
     * replaced by another line.
     *
     * @return array<string, mixed>
     */
    private function selectedLineOf(TaskRequest $input, string $taskId): array
    {
        if (! $input->isAskingForEntry()) {
            return [];
        }

        $entry = TaskLogEntry::query()->ofTask($taskId)->whereKey($input->entryId())->first();

        if (! $entry instanceof TaskLogEntry) {
            return ['isSelectedGone' => true];
        }

        return ['selected' => TaskStreamEntryData::ofLine($entry->line)];
    }

    private function older(string $before, string $taskId): TaskStreamPageData|Optional
    {
        if ($before === '') {
            return Optional::create();
        }

        return $this->streamPage($taskId, $before);
    }

    private function streamPage(string $taskId, string $before): TaskStreamPageData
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

        $pieces = array_pad(explode(',', $before, 2), 2, 'n');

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
        if ($piece === 'n') {
            return null;
        }

        return max(0, (int) $piece);
    }

    private function logPage(int|null $before, string $taskId): TaskLogPage
    {
        if ($before === null) {
            return $this->activity->newestLog($taskId, self::PAGE);
        }

        return $this->activity->logBefore($taskId, $before, self::PAGE);
    }
}
