<?php

declare(strict_types=1);

namespace Domain\Tasks\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Overview\Contracts\OverviewSection;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskFocusReader;
use Domain\Tasks\Support\TaskHolderReader;
use Domain\Tasks\Support\TaskLineWriter;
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
        $lines = [];

        foreach (self::LISTED as $status) {
            $tasks = $this->focus->tasksBeside($actor, $status, $projectId);

            array_push($lines, ...$this->lines->linesOf($tasks));
        }

        return [...$lines, ...$this->linesAround($actor, $projectId)];
    }

    /**
     * What the agent that started the actor works on, and how many tasks its child agents still have to end, nobody has
     * here and it has in other projects.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $projectId  the project the actor works in
     * @return list<string>
     */
    private function linesAround(Actor $actor, Option $projectId = new None()): array
    {
        $lines = [];

        foreach ($this->holders->startedByParentOf($actor->actorId())->limit(
            self::PARENT_TASKS_LIMIT,
        )->get() as $task) {
            $lines[] = __('tasks.overview.of_parent', [
                'number' => $task->number,
                'title' => $task->title,
            ]);
        }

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
