<?php

declare(strict_types=1);

namespace Domain\Tasks\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\Dto\OverviewList;
use App\Engine\Overview\Enums\ShorteningTurn;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Filters\WhoseTasks;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskHolderReader;
use Override;

/**
 * The tasks an agent still has to end in its overview: those in hand first, then those it can take next, and what else
 * there is to know of the tasks around it.
 */
final readonly class TaskOverviewSection implements OverviewSection
{
    /**
     * The most tasks of one status the overview names.
     */
    private const int TASKS_PER_STATUS_LIMIT = 50;

    /**
     * The tasks of one status that stay in an overview that is too long.
     */
    private const int KEPT_TASKS = 10;

    /**
     * The tasks in testing that stay in an overview that is too long.
     */
    private const int KEPT_TESTING_TASKS = 3;

    /**
     * The most tasks of its parent a subagent reads.
     */
    private const int PARENT_TASKS_LIMIT = 5;

    public function __construct(private TaskHolderReader $holders, private WorkingProjectReader $projects) {}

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
    public function linesFor(Actor $actor): array
    {
        $lines = [];

        $projectId = $this->projects->projectOf($actor->actorId());
        $owned = Task::query()->heldBy($actor->actorId())->notOfOtherProjects($projectId);

        foreach ([TaskStatus::Started, TaskStatus::Blocked, TaskStatus::Testing, TaskStatus::Open] as $status) {
            $list = self::listOf($owned->clone()->withStatuses($status), $status);

            if (filled($list->lines)) {
                $lines[] = $list;
            }
        }

        return [...$lines, ...$this->linesAround($actor, $projectId)];
    }

    /**
     * What the agent that started the actor works on, and how many tasks its subagents still have to end, nobody has here
     * and it has in other projects.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $projectId  the project the actor works in
     * @return list<string>
     */
    private function linesAround(Actor $actor, Option $projectId): array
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
            'tasks.overview.of_subagents' => $this->holders
                ->tasksFor($actor->actorId(), WhoseTasks::Subagents)
                ->notEnded()
                ->count(),
            'tasks.overview.of_nobody' => Task::query()->free()->workableIn($projectId)->count(),
            'tasks.overview.in_other_projects' => Task::query()
                ->heldBy($actor->actorId())
                ->notEnded()
                ->ofOtherProjects($projectId)
                ->count(),
        ];

        foreach (array_filter($counts) as $line => $count) {
            $lines[] = trans_choice($line, $count);
        }

        return $lines;
    }

    /**
     * The tasks of the status, the next to do first.
     *
     * @param  ModelQuery<Task>  $ofStatus
     * @param  TaskStatus  $status
     * @return OverviewList
     */
    private static function listOf(ModelQuery $ofStatus, TaskStatus $status): OverviewList
    {
        $leftOut = $ofStatus->count() - self::TASKS_PER_STATUS_LIMIT;
        $tasks = $ofStatus->nextFirst()->limit(self::TASKS_PER_STATUS_LIMIT)->get();

        return new OverviewList(
            lines: $tasks->map(self::lineOf(...))->values()->all(),
            turn: self::turnOf($status),
            keptCount: $status->is(TaskStatus::Testing) ? self::KEPT_TESTING_TASKS : self::KEPT_TASKS,
            leftOutCount: max(0, $leftOut),
            leftOutText: 'tasks.overview.left_out',
            leftOutValues: ['status' => $status->label()],
        );
    }

    /**
     * When the tasks of the status become fewer: those in testing first, then those not started.
     */
    private static function turnOf(TaskStatus $status): ShorteningTurn
    {
        return match ($status) {
            TaskStatus::Testing => ShorteningTurn::First,
            TaskStatus::Open => ShorteningTurn::Second,
            default => ShorteningTurn::Last,
        };
    }

    /**
     * The line that shows the task.
     */
    private static function lineOf(Task $task): string
    {
        return __('tasks.overview.task', [
            'id' => $task->id,
            'number' => $task->number,
            'status' => $task->standing(),
            'title' => $task->title,
        ]);
    }
}
