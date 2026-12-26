<?php

declare(strict_types=1);

namespace Domain\Tasks\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\RecordLines;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Models\Task;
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
            $others = $this->focus->startedBy($actor)->reject(static fn (Task $other): bool => $other->is($task));

            $focused = RecordLines::of($this->overviews->overviewOf($task->id));
            $lines = [...$focused, ...$this->lines->linesOf($others)];
        }

        return $lines;
    }
}
