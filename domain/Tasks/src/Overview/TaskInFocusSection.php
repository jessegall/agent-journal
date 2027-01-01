<?php

declare(strict_types=1);

namespace Domain\Tasks\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\RecordLines;
use App\Engine\Overview\ShortList;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Support\TaskFocusReader;
use Domain\Tasks\Support\TaskLineWriter;
use Domain\Tasks\Support\TaskOverviewReader;
use Override;

/**
 * The task an agent works on in its overview, whole, with a line for each other task it started.
 */
final readonly class TaskInFocusSection implements OverviewSection
{
    public function __construct(
        private TaskFocusReader $focus,
        private TaskLineWriter $lines,
        private TaskOverviewReader $overviews,
        private WorkingProjectReader $projects,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('tasks.overview.focus');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 1090;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        $projectId = $this->projects->projectOf($actor->actorId());
        $lines = [];

        foreach ($this->focus->focusOf($actor, $projectId) as $task) {
            $focused = RecordLines::of($this->overviews->overviewOf($task->id));
            $lines = [...$focused, ...$this->linesOfOthers($actor)];
        }

        return $lines;
    }

    /**
     * A line for each of the first tasks the agent started beside the one in focus, and one that counts the rest.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private function linesOfOthers(Actor $actor): array
    {
        $first = $this->focus->firstStartedBy($actor);

        $rest = ShortList::restOf(
            $this->focus->startedQueryOf($actor),
            $first->count(),
            'tasks.overview.left_out',
            TaskFocusReader::FIRST_LIMIT,
        );

        return [...$this->lines->linesOf($first->slice(1)->values()), ...$rest];
    }
}
