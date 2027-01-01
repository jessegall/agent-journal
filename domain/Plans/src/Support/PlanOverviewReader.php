<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Records\RecordReference;
use App\Mcp\OverviewFieldsReader;
use Closure;
use Domain\Plans\Data\PhaseOverviewData;
use Domain\Plans\Data\PlanProgressData;
use Domain\Plans\Data\PlanTaskLineData;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Optional;

/**
 * Reads all there is to know of a plan: what it is for, its phases with where each task stands, and what others wrote
 * about it.
 */
final readonly class PlanOverviewReader
{
    public function __construct(private OverviewFieldsReader $fields, private PlanProgressReader $progress) {}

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
     * @param  Closure(Plan, Phase): PhaseOverviewData  $phaseOf
     * @return array<string, mixed>
     */
    #[KeyedByName('the name of each part of the overview')]
    private function read(string $planId, Closure $phaseOf): array
    {
        $plan = Plan::offeredQuery()->findOrFail($planId);
        $record = RecordReference::to(Plan::class, $plan->id);

        $this->loadPhasesOf($plan);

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
     * Gives the plan its phases in their order, each with the places of its tasks, and counts its progress.
     */
    private function loadPhasesOf(Plan $plan): void
    {
        $plan->setRelation('phases', new Collection($plan->phases()->inOrder()->orderBy('id')->inParts()));

        $this->progress->count([$plan]);

        $places = $plan->phaseTasks->groupBy('phase_id');

        foreach ($plan->phases as $phase) {
            $phase->setRelation('phaseTasksInOrder', new Collection($places->get($phase->id, [])));
        }
    }

    /**
     * The phase and its remaining tasks in their order.
     *
     * @param  Plan  $plan
     * @param  Phase  $phase
     * @return PhaseOverviewData
     */
    private static function phaseOf(Plan $plan, Phase $phase): PhaseOverviewData
    {
        $tasks = self::tasksOf($plan, $phase);

        return self::writtenPhaseOf($phase, $tasks, $tasks, new Optional());
    }

    /**
     * The phase with its tasks that have not ended, and how many have.
     *
     * @param  Plan  $plan
     * @param  Phase  $phase
     * @return PhaseOverviewData
     */
    private static function unendedPhaseOf(Plan $plan, Phase $phase): PhaseOverviewData
    {
        $tasks = self::tasksOf($plan, $phase);

        $unended = array_values(array_filter(
            $tasks,
            static fn (TaskContract $task): bool => ! $task->status->isEnded(),
        ));

        $ended = count($tasks) - count($unended);

        return self::writtenPhaseOf($phase, $tasks, $unended, self::endedWords($ended));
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
     * What a phase says of itself, with the lines of the tasks it names.
     *
     * @param  Phase  $phase
     * @param  list<TaskContract>  $tasks  all of the phase
     * @param  list<TaskContract>  $named
     * @param  string|Optional  $ended
     * @return PhaseOverviewData
     */
    private static function writtenPhaseOf(
        Phase $phase,
        array $tasks,
        array $named,
        string|Optional $ended,
    ): PhaseOverviewData {
        $progress = PlanProgressData::ofTasks($tasks)->line;
        $lines = array_map(self::lineOf(...), $named);

        return PhaseOverviewData::from([
            'title' => $phase->title,
            'goal' => $phase->goal,
            'progress' => $progress,
            'ended' => $ended,
            'tasks' => $lines,
        ]);
    }

    /**
     * The task's number, title and status.
     *
     * @param  TaskContract  $task
     * @return PlanTaskLineData
     */
    private static function lineOf(TaskContract $task): PlanTaskLineData
    {
        return PlanTaskLineData::from([
            'task' => RecordReference::to(Task::class, $task->id)->toText(),
            'number' => $task->number,
            'title' => $task->title,
            'status' => $task->status->value,
        ]);
    }

    /**
     * How many tasks of the phase ended, in words; left out when none did.
     */
    private static function endedWords(int $ended): string|Optional
    {
        if ($ended === 0) {
            return new Optional();
        }

        return trans_choice('plans.overview.ended_tasks', $ended);
    }
}
