<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Data\Builders\PhaseViewDataBuilder;
use Domain\Plans\Models\Phase;
use Domain\Tasks\Contracts\TaskContract;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One phase of a plan as its page shows it: its number, title and goal, how many of its tasks are done, whether it is
 * the phase now or finished, its tasks with their state, and Add task.
 */
#[Buildable]
#[TypeScript]
final class PhaseViewData extends JournalData
{
    use PhaseViewDataBuilder;

    /**
     * @param  string  $label
     * @param  string  $title
     * @param  string  $goal
     * @param  PlanProgressData  $progress
     * @param  string  $progressLine
     * @param  bool  $isCurrent
     * @param  bool  $isFinished
     * @param  list<ReaderLineData>  $tasks
     * @param  PageActionData  $addTask
     */
    public function __construct(
        public readonly string $label,
        public readonly string $title,
        public readonly string $goal,
        public readonly PlanProgressData $progress,
        public readonly string $progressLine,
        public readonly bool $isCurrent,
        public readonly bool $isFinished,
        #[DataCollectionOf(ReaderLineData::class)]
        public readonly array $tasks,
        public readonly PageActionData $addTask,
    ) {}

    /**
     * The dialog that adds a task to the phase.
     */
    public static function addTaskDialogOf(Phase $phase): DialogReferenceData
    {
        return DialogReferenceData::to(AddPhaseTaskCommand::class)->for($phase->id);
    }

    /**
     * The phase with its tasks in order, marked when it is the phase now.
     *
     * @param  Phase  $phase
     * @param  bool  $isCurrent
     * @param  array<string, TaskContract>  $summaries  the tasks by their id
     * @return PhaseViewData
     */
    public static function fromPhase(Phase $phase, bool $isCurrent, array $summaries): self
    {
        $tasks = self::tasksOf($phase, $summaries);
        $progress = PlanProgressData::ofTasks($tasks);

        return self::builder()
            ->label(self::labelOf($phase, $isCurrent))
            ->title($phase->title)
            ->goal($phase->goal)
            ->progress($progress)
            ->progressLine(self::progressLineOf($progress))
            ->isCurrent($isCurrent)
            ->isFinished(self::isFinished($phase, $summaries))
            ->tasks(array_map(self::taskLineOf(...), $tasks))
            ->addTask(self::addTaskActionOf($phase))
            ->build();
    }

    /**
     * How many of its tasks are done, in words.
     */
    private static function progressLineOf(PlanProgressData $progress): string
    {
        if ($progress->total === 0) {
            return __('plans.progress_line.no_tasks');
        }

        return __('plans.phase.progress', [
            'done' => $progress->done,
            'total' => $progress->total,
        ]);
    }

    /**
     * The phase with its goal in other words.
     */
    public function withGoal(string $goal): self
    {
        return clone ($this, ['goal' => $goal]);
    }

    /**
     * Whether every task of the phase that is still there has ended; a phase without tasks is not finished.
     *
     * @param  Phase  $phase
     * @param  array<string, TaskContract>  $summaries  the tasks that are still there, by their id
     * @return bool
     */
    public static function isFinished(Phase $phase, array $summaries): bool
    {
        $tasks = self::tasksOf($phase, $summaries);

        return $tasks !== [] && array_all($tasks, self::hasEnded(...));
    }

    /**
     * Add task, which opens the dialog that adds a task to the phase.
     */
    private static function addTaskActionOf(Phase $phase): PageActionData
    {
        return PageActionData::dialog(__('plans.phase.add_task'), self::addTaskDialogOf($phase));
    }

    /**
     * The phase's number, with now beside it when it is the phase now.
     */
    private static function labelOf(Phase $phase, bool $isCurrent): string
    {
        if ($isCurrent) {
            return __('plans.phase.label_now', ['position' => $phase->position]);
        }

        return __('plans.phase.label', ['position' => $phase->position]);
    }

    /**
     * The phase's tasks that are still there, in their order.
     *
     * @param  Phase  $phase
     * @param  array<string, TaskContract>  $summaries
     * @return list<TaskContract>
     */
    private static function tasksOf(Phase $phase, array $summaries): array
    {
        $tasks = [];

        foreach ($phase->phaseTasks->sortBy('position') as $location) {
            foreach (Option::fromArraysValue($summaries, $location->task_id) as $task) {
                $tasks[] = $task;
            }
        }

        return $tasks;
    }

    /**
     * Whether the task has ended.
     */
    private static function hasEnded(TaskContract $task): bool
    {
        return $task->hasEnded();
    }

    /**
     * The task with its number and title, and its state at the end.
     */
    private static function taskLineOf(TaskContract $task): ReaderLineData
    {
        $text = __('plans.phase.task_line', [
            'number' => $task->number,
            'title' => $task->title,
        ]);

        return ReaderLineData::withNote($text, $task->statusLabel());
    }
}
