<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Dialogs;

use App\Authorization\Authorize;
use App\Engine\Options\None;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\ReceiverChoiceData;
use App\Http\Data\ReceiverGroupData;
use App\Http\Data\RecordReceiversData;
use App\Http\Dialogs\ReceiversDialog;
use App\Http\Requests\DialogRequest;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\TaskFilters;
use Illuminate\Contracts\Auth\Access\Gate;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Adds an open task to a phase of a plan: the first of them, and the others by their title or number.
 */
final readonly class AddPhaseTaskDialog extends ReceiversDialog
{
    /**
     * The most tasks offered at once.
     */
    private const int MOST_TASKS = 20;

    public function __construct(private DialogRequest $request, private TasksApi $tasks, private Gate $gate) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): RecordReceiversData
    {
        $phase = Phase::queryUnder(Plan::query())->findOrFail($this->request->recordId());
        $plan = Plan::query()->findOrFail($phase->plan_id);

        if ($this->gate->denies(Authorize::Update, $plan)) {
            throw new NotFoundHttpException();
        }

        return RecordReceiversData::from([
            'title' => __('plans.phase.add_task_form.title', ['title' => $phase->title]),
            'line' => new None(),
            'searchLabel' => __('plans.phase.add_task_form.search'),
            'emptyLabel' => __('plans.phase.add_task_form.none_found'),
            'groups' => [$this->openTasksFor($plan)],
            'action' => ReaderActionAddress::of(AddPhaseTaskCommand::class, $plan->id, ['phase' => $phase->id]),
            'takesSeveral' => false,
            'submitLabel' => __('plans.phase.add_task_form.submit'),
            'field' => 'task',
            'searchesServer' => true,
        ]);
    }

    /**
     * The open tasks the plan does not hold yet that match the words, the first of them chosen.
     */
    private function openTasksFor(Plan $plan): ReceiverGroupData
    {
        $held = $plan->phaseTasks()->pluck('task_id')->values()->all();

        $filters = TaskFilters::all()
            ->notEnded()
            ->except($held)
            ->titleHolding($this->request->findSearchWords())
            ->limit(self::MOST_TASKS);

        $choices = $this->tasks->findMany($filters)->map(self::choiceOf(...))->values()->all();

        if ($choices !== []) {
            $choices[0] = $choices[0]->chosenWhen(true);
        }

        return ReceiverGroupData::from([
            'title' => __('plans.phase.add_task_form.task'),
            'choices' => $choices,
        ]);
    }

    /**
     * The task as a choice, by its number and title.
     */
    private static function choiceOf(TaskContract $task): ReceiverChoiceData
    {
        $label = __('plans.phase.task_line', [
            'number' => $task->number,
            'title' => $task->title,
        ]);

        return ReceiverChoiceData::withIcon($task->id, $label, Icon::Todos);
    }
}
