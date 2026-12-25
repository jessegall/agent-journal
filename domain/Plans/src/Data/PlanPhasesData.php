<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use App\Http\Support\RecordNumberWriter;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Phase;
use Domain\Tasks\Contracts\TaskContract;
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
     * The phases in order, the first one not finished marked as the phase now once the plan is approved, each with the
     * form that adds one of the open tasks to it.
     *
     * @param  list<Phase>  $phases
     * @param  list<TaskContract>  $openTasks
     * @param  array<string, TaskContract>  $summaries  the plan's tasks by their id
     * @param  PlanStatus  $status  how the plan stands
     * @return PlanPhasesData
     */
    public static function fromPhases(array $phases, array $openTasks, array $summaries, PlanStatus $status): self
    {
        return self::from([
            'title' => __('plans.phases.title'),
            'showTasksLabel' => __('plans.phases.show_tasks'),
            'phases' => self::viewsOf($phases, $summaries, $status),
            'forms' => self::formsOf($phases, $openTasks),
        ]);
    }

    /**
     * The phases, each record their goals name by an id shown by its number, linked to its page.
     */
    public function withNamedRecords(RecordNumberWriter $numbers): self
    {
        $goals = $numbers->textsOf(array_column($this->phases, 'goal'));

        $phases = array_map(
            static fn (PhaseViewData $phase, string $goal): PhaseViewData => $phase->withGoal($goal),
            $this->phases,
            $goals,
        );

        return clone ($this, ['phases' => $phases]);
    }

    /**
     * Each phase as its page shows it, the first one not finished marked as the phase now. Nobody works on a plan that
     * was not approved yet, so none of its phases is.
     *
     * @param  list<Phase>  $phases
     * @param  array<string, TaskContract>  $summaries
     * @param  PlanStatus  $status
     * @return list<PhaseViewData>
     */
    private static function viewsOf(array $phases, array $summaries, PlanStatus $status): array
    {
        $current = $status->needsApproval() ? None::create() : self::currentOf($phases, $summaries);
        $views = [];

        foreach ($phases as $phase) {
            $isCurrent = $current->filter(static fn (Phase $now): bool => $now === $phase)->isDefined();

            $views[] = PhaseViewData::fromPhase($phase, $isCurrent, $summaries);
        }

        return $views;
    }

    /**
     * The first phase not finished; none when every phase is.
     *
     * @param  list<Phase>  $phases
     * @param  array<string, TaskContract>  $summaries
     * @return Option<Phase>
     */
    private static function currentOf(array $phases, array $summaries): Option
    {
        foreach ($phases as $phase) {
            if (! PhaseViewData::isFinished($phase, $summaries)) {
                return new Some($phase);
            }
        }

        return None::create();
    }

    /**
     * The form of each phase that adds one of the open tasks to it.
     *
     * @param  list<Phase>  $phases
     * @param  list<TaskContract>  $openTasks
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
     * The form that adds one of the open tasks to the phase.
     *
     * @param  Phase  $phase
     * @param  list<CreationOptionData>  $options
     * @return CreationFormData
     */
    private static function addTaskFormOf(Phase $phase, array $options): CreationFormData
    {
        $field = CreationFieldData::choice('task', __('plans.phase.add_task_form.task'), $options);

        return CreationFormData::of(
            PhaseViewData::addTaskDialogOf($phase),
            __('plans.phase.add_task_form.title', ['title' => $phase->title]),
            [$field],
            __('plans.phase.add_task_form.submit'),
            ReaderActionAddress::of(AddPhaseTaskCommand::class, $phase->plan_id, ['phase' => $phase->id]),
        );
    }

    /**
     * An open task as a choice of the form, by its number and title.
     */
    private static function optionOf(TaskContract $task): CreationOptionData
    {
        $label = __('plans.phase.task_line_of.text', [
            'number' => $task->number,
            'title' => $task->title,
        ]);

        return CreationOptionData::from([
            'value' => $task->id,
            'label' => $label,
        ]);
    }
}
