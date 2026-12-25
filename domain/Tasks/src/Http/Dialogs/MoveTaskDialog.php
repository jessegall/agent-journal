<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Dialogs;

use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\FormDialog;
use App\Http\Requests\DialogRequest;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Tasks\Commands\MoveTask\MoveTaskCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskChoiceReader;
use Override;

/**
 * Moves a task to another project, or to none.
 */
final readonly class MoveTaskDialog extends FormDialog
{
    public function __construct(private DialogRequest $request, private TaskChoiceReader $choices) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): CreationFormData
    {
        $task = Task::query()->findOrFail($this->request->recordId());

        $project = CreationFieldData::choice(
            'project',
            __('tasks.creation_forms.label.project'),
            $this->choices->projects(),
            new Some($task->project_id->getOrElse(ProjectRecords::NO_PROJECT)),
        );

        return CreationFormData::of(
            DialogReferenceData::forRecord(self::class, $task->id),
            __('tasks.move_dialog.title', ['task' => $task->label()]),
            [$project],
            __('tasks.move_dialog.submit'),
            ReaderActionAddress::of(MoveTaskCommand::class, $task->id, []),
        );
    }
}
