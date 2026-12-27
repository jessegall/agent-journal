<?php

declare(strict_types=1);

namespace Domain\Tasks\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\ShortList;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskFocusReader;
use Domain\Tasks\Support\TaskHolderReader;
use Domain\Tasks\Support\TaskLineWriter;
use Illuminate\Support\Collection;
use Override;

/**
 * The tasks in an agent's overview that it still has to end beside the ones in hand, and what else there is to know of
 * the tasks around it.
 */
final readonly class TaskOverviewSection implements OverviewSection
{
    /**
     * The most tasks of its parent a child agent reads.
     */
    private const int PARENT_TASKS_LIMIT = 5;

    /**
     * What is listed here: those the agent started stand with the one in focus.
     */
    private const array LISTED = [TaskStatus::Blocked, TaskStatus::Testing, TaskStatus::Open];

    public function __construct(
        private TaskHolderReader $holders,
        private WorkingProjectReader $projects,
        private TaskFocusReader $focus,
        private TaskLineWriter $lines,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('tasks.overview.heading');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 500;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        $projectId = $this->projects->projectOf($actor->actorId());
        $tasks = new Collection();

        foreach (self::LISTED as $status) {
            $tasks = $tasks->concat($this->focus->tasksBeside($actor, $status, $projectId));
        }

        return [
            ...$this->lines->shortLinesOf($tasks),
            ...$this->linesOfParent($actor),
            ...$this->linesAround($actor, $projectId),
        ];
    }

    /**
     * What the agent that started the actor works on.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private function linesOfParent(Actor $actor): array
    {
        return ShortList::ofQuery(
            $this->holders->startedByParentOf($actor->actorId()),
            self::lineOfParentTask(...),
            'tasks.overview.of_parent_left_out',
            self::PARENT_TASKS_LIMIT,
        );
    }

    /**
     * The line that shows the task of the parent.
     */
    private static function lineOfParentTask(Task $task): string
    {
        return __('tasks.overview.of_parent', [
            'number' => $task->number,
            'title' => $task->title,
        ]);
    }

    /**
     * How many tasks the child agents of the actor still have to end, nobody has here and the actor has in other
     * projects.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $projectId  the project the actor works in
     * @return list<string>
     */
    private function linesAround(Actor $actor, Option $projectId = new None()): array
    {
        $lines = [];

        $counts = [
            'tasks.overview.of_started_agents' => $this->holders
                ->tasksBelow($actor->actorId())
                ->notEnded()
                ->count(),
            'tasks.overview.of_nobody' => Task::query()->free()->workableIn($projectId)->count(),
            'tasks.overview.in_other_projects' => Task::query()
                ->heldBy($actor->actorId())
                ->withStatuses(...self::LISTED)
                ->ofOtherProjects($projectId)
                ->count(),
        ];

        foreach (array_filter($counts) as $line => $count) {
            $lines[] = trans_choice($line, $count);
        }

        return $lines;
    }
}
