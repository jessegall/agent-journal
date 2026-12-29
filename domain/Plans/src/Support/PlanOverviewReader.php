<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Records\RecordReference;
use App\Mcp\OverviewFieldsReader;
use Domain\Plans\Data\PlanProgressData;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Models\Task;

/**
 * Reads all there is to know of a plan: what it is for, its phases with where each task stands, and what others wrote
 * about it.
 */
final readonly class PlanOverviewReader
{
    public function __construct(private OverviewFieldsReader $fields) {}

    /**
     * The plan with its phases and tasks in their order.
     *
     * @param  string  $planId
     * @return array<string, mixed>
     */
    public function overviewOf(string $planId): array
    {
        $plan = Plan::offeredQuery()->findOrFail($planId);
        $record = RecordReference::to(Plan::class, $plan->id);

        $plan->load('phases.phaseTasksInOrder');

        return [
            'plan' => $record->toText(),
            'number' => $plan->number,
            'title' => $plan->title,
            'status' => $plan->status->value,
            'progress' => $plan->progressLine(),
            'brief' => $plan->brief->getOrElse(''),
            ...$this->fields->fieldsOf($record),
            'phases' => $plan->phases->sortBy('position')->map(self::phaseOf($plan, ?))->values()->all(),
        ];
    }

    /**
     * The phase and its remaining tasks in their order.
     *
     * @param  Plan  $plan
     * @param  Phase  $phase
     * @return array<string, mixed>
     */
    private static function phaseOf(Plan $plan, Phase $phase): array
    {
        $tasks = [];

        foreach ($phase->phaseTasksInOrder as $place) {
            foreach ($plan->taskAt($place) as $task) {
                $tasks[] = $task;
            }
        }

        $progress = PlanProgressData::ofTasks($tasks);

        return [
            'title' => $phase->title,
            'goal' => $phase->goal,
            'progress' => $progress->line,
            'tasks' => array_map(self::lineOf(...), $tasks),
        ];
    }

    /**
     * The task's number, title and status.
     *
     * @param  TaskContract  $task
     * @return array<string, mixed>
     */
    private static function lineOf(TaskContract $task): array
    {
        return [
            'task' => RecordReference::to(Task::class, $task->id)->toText(),
            'number' => $task->number,
            'title' => $task->title,
            'status' => $task->status->value,
        ];
    }
}
