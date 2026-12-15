<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Models\Phase;
use Domain\Tasks\Dtos\TaskSummary;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The phases of a plan as its page shows them: a progress bar split by phase, then each phase with its goal and tasks.
 */
#[TypeScript]
final class PlanPhasesData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $showTasksLabel
     * @param  list<PhaseViewData>  $phases
     * @param  list<CreationFormData>  $forms
     */
    public function __construct(
        public readonly string $title,
        public readonly string $showTasksLabel,
        #[DataCollectionOf(PhaseViewData::class)]
        public readonly array $phases,
        #[DataCollectionOf(CreationFormData::class)]
        public readonly array $forms,
    ) {}

    /**
     * The phases in order, the first one not finished marked as the phase now, each with the form that adds one of the
     * open tasks to it.
     *
     * @param  list<Phase>  $phases
     * @param  list<TaskSummary>  $openTasks
     * @param  array<string, TaskSummary>  $summaries  the plan's tasks by their id
     * @return PlanPhasesData
     */
    public static function fromPhases(array $phases, array $openTasks, array $summaries): self
    {
        return self::from([
            'title' => __('plans.phases.title'),
            'showTasksLabel' => __('plans.phases.show_tasks'),
            'phases' => self::viewsOf($phases, $summaries),
            'forms' => self::formsOf($phases, $openTasks),
        ]);
    }

    /**
     * Each phase as its page shows it, the first one not finished marked as the phase now.
     *
     * @param  list<Phase>  $phases
     * @param  array<string, TaskSummary>  $summaries
     * @return list<PhaseViewData>
     */
    private static function viewsOf(array $phases, array $summaries): array
    {
        $current = array_find($phases, self::isUnfinished(...));
        $views = [];

        foreach ($phases as $phase) {
            $views[] = PhaseViewData::fromPhase($phase, $phase === $current, $summaries);
        }

        return $views;
    }

    /**
     * The form of each phase that adds one of the open tasks to it.
     *
     * @param  list<Phase>  $phases
     * @param  list<TaskSummary>  $openTasks
     * @return list<CreationFormData>
     */
    private static function formsOf(array $phases, array $openTasks): array
    {
        $options = array_map(self::optionOf(...), $openTasks);
        $forms = [];

        foreach ($phases as $phase) {
            $forms[] = self::addTaskFormOf($phase, $options);
        }

        return $forms;
    }

    /**
     * Whether the phase still has a task to finish, or none yet.
     */
    private static function isUnfinished(Phase $phase): bool
    {
        return ! PhaseViewData::isFinished($phase);
    }

    /**
     * The form that adds one of the open tasks to the phase.
     *
     * @param  Phase  $phase
     * @param  list<CreationOptionData>  $options
     * @return CreationFormData
     */
    private static function addTaskFormOf(Phase $phase, array $options): CreationFormData
    {
        $field = CreationFieldData::choice('task', __('plans.phase.add_task_form.task'), $options, '');
        $address = ReaderActionAddress::of(AddPhaseTaskCommand::class, $phase->plan_id, ['phase' => $phase->id]);
        $title = __('plans.phase.add_task_form.title', ['title' => $phase->title]);

        return CreationFormData::of(PhaseViewData::addTaskDialogOf($phase), $title, [$field], __('plans.phase.add_task_form.submit'), $address);
    }

    /**
     * An open task as a choice of the form, by its number and title.
     */
    private static function optionOf(TaskSummary $task): CreationOptionData
    {
        $label = __('plans.phase.task_line_of.text', ['number' => $task->number, 'title' => $task->title]);

        return CreationOptionData::from(['value' => $task->id, 'label' => $label]);
    }
}
