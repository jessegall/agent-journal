<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Records\RecordReference;
use App\Mcp\OverviewFieldsReader;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseTask;
use Domain\Plans\Models\Plan;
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
        $phases = $plan->phases()->inOrder()->with('phaseTasksInOrder.task')->get();

        return [
            'plan' => $record->toText(),
            'number' => $plan->number,
            'title' => $plan->title,
            'status' => $plan->status->value,
            'progress' => $plan->progressLine(),
            'brief' => $plan->brief->getOrElse(''),
            ...$this->fields->fieldsOf($record),
            'phases' => $phases->map(static fn (Phase $phase): array => [
                'title' => $phase->title,
                'goal' => $phase->goal,
                'tasks' => $phase->phaseTasksInOrder->map(self::lineOf(...))->values()->all(),
            ])->values()->all(),
        ];
    }

    /**
     * The task's number, title and status.
     *
     * @param  PhaseTask  $phaseTask
     * @return array<string, mixed>
     */
    private static function lineOf(PhaseTask $phaseTask): array
    {
        return [
            'task' => RecordReference::to(Task::class, $phaseTask->task_id)->toText(),
            'number' => $phaseTask->task->number,
            'title' => $phaseTask->task->title,
            'status' => $phaseTask->task->status->value,
        ];
    }
}
