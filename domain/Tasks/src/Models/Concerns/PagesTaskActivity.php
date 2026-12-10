<?php

declare(strict_types=1);

namespace Domain\Tasks\Models\Concerns;

use Domain\Tasks\Dtos\TaskHistoryPage;
use Domain\Tasks\Dtos\TaskLogPage;
use Domain\Tasks\Dtos\TaskProofPage;
use Domain\Tasks\Models\TaskHistoryEntry;
use Domain\Tasks\Models\TaskLogEntry;
use Domain\Tasks\Models\TaskVerification;
use Illuminate\Support\Collection;

/**
 * A task's log, history and proofs a bounded page at a time, reading one entry more than the page to know whether more
 * remain; log lines come oldest first, history and proofs newest first.
 *
 * @deprecated
 */
trait PagesTaskActivity
{
    /**
     * The most entries one page holds.
     */
    public const int ACTIVITY_PAGE_LIMIT = 100;

    /**
     * The newest log lines, with where the lines after them start.
     */
    public function newestLogPage(int $limit): TaskLogPage
    {
        [$lines, $hasOlder] = $this->logLinesBefore(null, $limit);
        $newestSequence = $lines->last()?->sequence;

        return self::logPageOf($lines, $hasOlder, $newestSequence);
    }

    public function logPageBefore(int $sequence, int $limit): TaskLogPage
    {
        [$lines, $hasOlder] = $this->logLinesBefore($sequence, $limit);

        return self::logPageOf($lines, $hasOlder);
    }

    public function logPageAfter(int $sequence, int $limit): TaskLogPage
    {
        $size = self::activityPageSize($limit);
        $lines = $this->logEntries()->after($sequence)->inSequenceOrder()->oldestFirst()->limit($size)->get();
        $logLines = [...$lines->map(static fn (TaskLogEntry $entry) => $entry->line)];
        $newestSequence = $lines->last()->sequence ?? $sequence;

        return new TaskLogPage($logLines, null, $newestSequence);
    }

    public function historyPage(int|null $beforeSequence, int $limit): TaskHistoryPage
    {
        $size = self::activityPageSize($limit);
        $before = $this->historyEntries()->before($beforeSequence)->newestSequenceFirst()->newestFirst();
        $entries = $before->limit($size + 1)->get();
        $transitions = [...$entries->take($size)->map(static fn (TaskHistoryEntry $entry) => $entry->transition)];
        $nextBefore = $entries->count() > $size ? $entries[$size - 1]->sequence : null;

        return new TaskHistoryPage($transitions, $nextBefore);
    }

    public function proofPage(string|null $afterId, int $limit): TaskProofPage
    {
        $size = self::activityPageSize($limit);
        $verifications = $this->verifications()->olderThan($afterId)->newestFirst()->limit($size + 1)->get();
        $shown = $verifications->take($size);
        $proofs = [...$shown->map(static fn (TaskVerification $verification) => $verification->proof)];
        $nextAfter = $verifications->count() > $size ? $verifications[$size - 1]->id : null;

        return new TaskProofPage($proofs, $nextAfter);
    }

    /**
     * The log lines before a sequence, or the newest when none is given, oldest first, and whether older lines remain.
     *
     * @return array{0: Collection<int, TaskLogEntry>, 1: bool}
     */
    private function logLinesBefore(int|null $sequence, int $limit): array
    {
        $size = self::activityPageSize($limit);
        $before = $this->logEntries()->before($sequence)->newestSequenceFirst()->newestFirst();
        $read = $before->limit($size + 1)->get();

        return [
            $read->take($size)->reverse()->values(),
            $read->count() > $size,
        ];
    }

    /**
     * @param  Collection<int, TaskLogEntry>  $lines  oldest first
     */
    private static function logPageOf(Collection $lines, bool $hasOlder, int|null $newerAfter = null): TaskLogPage
    {
        $logLines = array_values($lines->map(static fn (TaskLogEntry $entry) => $entry->line)->all());
        $olderBefore = $hasOlder ? $lines->first()?->sequence : null;

        return new TaskLogPage($logLines, $olderBefore, $newerAfter);
    }

    private static function activityPageSize(int $limit): int
    {
        return min(max(1, $limit), self::ACTIVITY_PAGE_LIMIT);
    }
}
