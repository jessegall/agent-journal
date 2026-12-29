<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use Domain\Tasks\Commands\UndoTaskProjects\UndoTaskProjectsCommand;
use Domain\Tasks\Http\Dialogs\ChooseTaskProjectsDialog;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskProjectChoice;
use Illuminate\Support\Collection;

/**
 * What the list of tasks shows about tasks from before a task had a project: the choice of their projects, and the way
 * back from it. No new task needs it, so it goes away whole.
 */
#[ReadsWholeTable('the choices a user made of late, of which there are few', ['task_project_choices'])]
final readonly class UnknownProjectReader
{
    /**
     * The most choices that are shown to take back, the newest.
     */
    private const int CHOICES_LIMIT = 20;

    public function __construct(private ActorNameReader $names) {}

    /**
     * Choosing the projects of older tasks while some have none, and undoing each choice of the last days.
     *
     * @return list<PageActionData>
     */
    public function actions(): array
    {
        $choose = Task::query()->ofUnknownProject()->exists() ? [self::chooseAction()] : [];

        $undo = $this->choices()->map(static fn (TaskProjectChoice $choice): PageActionData => self::undoOf(
            $choice,
            trans_choice('tasks.old_tasks.undo_tasks', $choice->taskCount()),
        ));

        return [...$choose, ...$undo->values()->all()];
    }

    /**
     * How many older tasks can get a project, and what was chosen in the last days with the way to undo it.
     *
     * @return list<ReaderLineData>
     */
    public function lines(): array
    {
        $count = Task::query()->ofUnknownProject()->count();

        if ($count === 0) {
            $waiting = [];
        } else {
            $waiting = [
                ReaderLineData::withLineAndAction(
                    trans_choice('tasks.old_tasks.waiting', $count),
                    __('tasks.old_tasks.waiting_line'),
                    self::chooseAction(),
                ),
            ];
        }

        return [...$waiting, ...$this->choices()->map($this->lineOf(...))->values()->all()];
    }

    /**
     * The newest choices that can still be taken back, the newest first.
     *
     * @return Collection<int, TaskProjectChoice>
     */
    private function choices(): Collection
    {
        return TaskProjectChoice::query()->undoable()->latest('id')->limit(self::CHOICES_LIMIT)->get();
    }

    /**
     * How many tasks got a project at once, when and by whom, with Undo.
     */
    private function lineOf(TaskProjectChoice $choice): ReaderLineData
    {
        $line = implode(' · ', [$this->names->nameOrGone($choice->actor_id), $choice->created_at?->ago()]);

        return ReaderLineData::withLineAndAction(
            trans_choice('tasks.old_tasks.chosen', $choice->taskCount()),
            $line,
            self::undoOf($choice, __('tasks.old_tasks.undo')),
        );
    }

    /**
     * Opens the dialog that chooses the projects of older tasks.
     */
    private static function chooseAction(): PageActionData
    {
        return PageActionData::dialog(
            __('tasks.old_tasks.choose'),
            DialogReferenceData::to(ChooseTaskProjectsDialog::class),
        );
    }

    /**
     * Takes back the projects of one choice.
     */
    private static function undoOf(TaskProjectChoice $choice, string $label): PageActionData
    {
        return PageActionData::ofCommand($label, UndoTaskProjectsCommand::class, $choice->id, []);
    }
}
