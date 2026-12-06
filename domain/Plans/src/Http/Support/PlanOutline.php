<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Support;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Data\PhaseHeadingData;
use Domain\Plans\Data\PhaseTaskData;
use Domain\Plans\Data\PhaseTaskPageData;
use Domain\Plans\Data\PlanOutlineData;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Contracts\TaskWaitRepository;
use Domain\Tasks\Dtos\TaskSummary;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Spatie\LaravelData\Optional;

/**
 * Reads a plan's outline by cursor, never whole: a page of phase headings by (plan, number, id), and a page of one
 * phase's tasks by (position, task id) at the revision the reader holds, with the page's task summaries from Tasks in
 * one batch. The rows read follow the page sizes, never the plan's or the phase's size.
 */
final readonly class PlanOutline
{
    public const int PHASES_PER_PAGE = 50;

    public const int TASKS_PER_PAGE = 50;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private PhaseTaskResolver $task,

        // ----------[ Dependencies ]----------

        private TaskVisibility $tasks,
        private TaskWaitRepository $waits,

    ) {}

    /**
     * One page of phase headings from the headings read after the page's start, one more than a page to know of a next.
     *
     * @param  EloquentCollection<int, Phase>  $headings
     */
    public function headingsOf(EloquentCollection $headings, int|null $currentPhase, int $after): PlanOutlineData
    {
        $shown = $headings->take(self::PHASES_PER_PAGE);

        $phaseHeadings = $shown->map(fn (Phase $phase) => PhaseHeadingData::ofPhase($phase, $currentPhase));

        $fields = [
            'phases' => array_values($phaseHeadings->all()),
            'phasesAfter' => (string) $after,
        ];

        if ($headings->count() > self::PHASES_PER_PAGE) {
            $fields['nextPhasesAfter'] = (string) $headings[self::PHASES_PER_PAGE - 1]->number;
        }

        return PlanOutlineData::from($fields);
    }

    /**
     * The page of the phase's tasks after the position; when the phase is no longer at the revision the reader holds,
     * its first page, marked as a changed revision.
     */
    public function tasksOf(Phase $phase, int $afterPosition, int $revision): PhaseTaskPageData
    {
        $phaseResource = $phase->asResource();

        $isRevisionChanged = $revision !== 0 && $revision !== $phaseResource->revision;
        $after = $isRevisionChanged ? 0 : $afterPosition;
        $page = $this->task->pageFor($phaseResource->id, $after, self::TASKS_PER_PAGE + 1)->resolve();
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
     * @param  list<string>  $taskIds
     * @return list<PhaseTaskData>
     */
    private function itemsOf(array $taskIds): array
    {
        $waiting = array_flip($this->waits->withWaitsAmong($taskIds));

        $summaries = $this->tasks->summaries($taskIds);

        return array_map(
            fn (string $taskId, TaskSummary $summary) => PhaseTaskData::ofSummary($summary, isset($waiting[$taskId])),
            $taskIds,
            $summaries,
        );
    }

    /**
     * @param  array<int, string>  $page
     * @param  array<int, string>  $shown
     */
    private function nextAfter(array $page, array $shown): mixed
    {
        if (count($page) <= self::TASKS_PER_PAGE) {
            return Optional::create();
        }

        return (string) array_key_last($shown);
    }
}
