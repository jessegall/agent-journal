<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Support;

use App\Support\IdList;
use Domain\Plans\Data\PhaseTaskData;
use Domain\Plans\Data\PhaseTaskPageData;
use Domain\Plans\Models\Phase;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Dtos\TaskSummary;
use Domain\Tasks\Http\Support\TaskDependencySource;
use Spatie\LaravelData\Optional;

/**
 * Reads a plan's outline by cursor, never whole: a page of phase headings by (plan, number, id), and a page of one
 * phase's tasks by (position, task id) at the revision the reader holds, with the page's task summaries from Tasks in
 * one batch. The rows read follow the page sizes, never the plan's or the phase's size.
 *
 * @deprecated
 */
final readonly class PlanOutline
{
    public const int TASKS_PER_PAGE = 50;

    public function __construct(
        private TaskVisibility $tasks,
        private TaskDependencySource $waits,
    ) {}

    /**
     * The page of the phase's tasks after the position; when the phase is no longer at the revision the reader holds,
     * its first page, marked as a changed revision.
     */
    public function tasksOf(Phase $phase, int $afterPosition, int $revision): PhaseTaskPageData
    {
        $phaseResource = $phase->asResource();

        $isRevisionChanged = $revision !== 0 && $revision !== $phaseResource->revision;
        $after = $isRevisionChanged ? 0 : $afterPosition;
        $page = $phase->taskPage($after, self::TASKS_PER_PAGE + 1);
        $shown = array_slice($page, 0, self::TASKS_PER_PAGE, true);

        return PhaseTaskPageData::from([
            'phase' => (string) $phaseResource->number,
            'revision' => $phaseResource->revision,
            'isRevisionChanged' => $isRevisionChanged,
            'after' => (string) $after,
            'records' => $this->itemsOf(array_values($shown)),
            'nextAfter' => $this->nextAfter($page, $shown),
        ]);
    }

    /**
     * The page's rows in their order, with whether each task waits on another, read in one query for the page.
     *
     * @param  string|list<string>  ...$taskIds
     * @return list<PhaseTaskData>
     */
    private function itemsOf(array|string ...$taskIds): array
    {
        $flatTaskIds = IdList::flatten($taskIds);

        $waiting = array_flip($this->waits->withWaitsAmong($flatTaskIds));

        $summaries = $this->tasks->summaries($flatTaskIds);

        return array_map(
            fn (string $taskId, TaskSummary $summary) => PhaseTaskData::ofSummary($summary, isset($waiting[$taskId])),
            $flatTaskIds,
            $summaries,
        );
    }

    /**
     * @param  array<int, string>  $page
     * @param  array<int, string>  $shown
     */
    private function nextAfter(array $page, array $shown): mixed
    {
        if ($this->fitsTaskPage($page)) {
            return Optional::create();
        }

        return (string) array_key_last($shown);
    }

    /** @param  array<array-key, mixed>  $page */
    private function fitsTaskPage(array $page): bool
    {
        return count($page) <= self::TASKS_PER_PAGE;
    }
}
