<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Records\RecordReference;
use App\Mcp\OverviewFieldsReader;
use Closure;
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
        return $this->read($planId, self::phaseOf(...));
    }

    /**
     * The plan as overviewOf gives it, but each phase only counts its ended tasks.
     *
     * @param  string  $planId
     * @return array<string, mixed>
     */
    public function workingOverviewOf(string $planId): array
    {
        return $this->read($planId, self::unendedPhaseOf(...));
    }

    /**
     * The plan with each of its phases as the given function writes it.
     *
     * @param  string  $planId
     * @param  Closure(Plan, Phase): array<string, mixed>  $phaseOf
     * @return array<string, mixed>
     */
    private function read(string $planId, Closure $phaseOf): array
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
            'phases' => $plan->phases->sortBy('position')->map($phaseOf($plan, ?))->values()->all(),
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
        $tasks = self::tasksOf($plan, $phase);

        return [
            ...self::headOf($phase, $tasks),
            'tasks' => array_map(self::lineOf(...), $tasks),
        ];
    }

    /**
     * The phase with its tasks that have not ended, and how many have.
     *
     * @param  Plan  $plan
     * @param  Phase  $phase
     * @return array<string, mixed>
     */
    private static function unendedPhaseOf(Plan $plan, Phase $phase): array
    {
        $tasks = self::tasksOf($plan, $phase);
        $unended = array_values(array_filter($tasks, static fn (TaskContract $task): bool => ! $task->status->isEnded()));
        $ended = count($tasks) - count($unended);

        return [
            ...self::headOf($phase, $tasks),
            ...self::endedCount($ended),
            'tasks' => array_map(self::lineOf(...), $unended),
        ];
    }

    /**
     * The tasks of the phase in their order.
     *
     * @param  Plan  $plan
     * @param  Phase  $phase
     * @return list<TaskContract>
     */
    private static function tasksOf(Plan $plan, Phase $phase): array
    {
        $tasks = [];

        foreach ($phase->phaseTasksInOrder as $place) {
            foreach ($plan->taskAt($place) as $task) {
                $tasks[] = $task;
            }
        }

        return $tasks;
    }

    /**
     * What a phase says of itself.
     *
     * @param  Phase  $phase
     * @param  list<TaskContract>  $tasks
     * @return array<string, string>
     */
    private static function headOf(Phase $phase, array $tasks): array
    {
        return [
            'title' => $phase->title,
            'goal' => $phase->goal,
            'progress' => PlanProgressData::ofTasks($tasks)->line,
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

    /**
     * How many tasks of the phase ended, in words; nothing when none did.
     *
     * @param  int  $ended
     * @return array<string, string>
     */
    private static function endedCount(int $ended): array
    {
        if ($ended === 0) {
            return [];
        }

        return ['ended' => trans_choice('plans.overview.ended_tasks', $ended)];
    }
}
