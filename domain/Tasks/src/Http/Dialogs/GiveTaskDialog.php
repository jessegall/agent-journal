<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Dialogs;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\FormDialog;
use App\Http\Requests\DialogRequest;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskChoiceReader;
use Override;

/**
 * Gives a task to somebody else, or leaves it to anyone.
 */
final readonly class GiveTaskDialog extends FormDialog
{
    public function __construct(private DialogRequest $request, private TaskChoiceReader $choices) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): CreationFormData
    {
        $task = Task::query()->findOrFail($this->request->recordId());

        $holder = CreationFieldData::choice(
            'holder',
            __('tasks.creation_forms.label.holder'),
            $this->choices->holders(),
            $task->holder_actor_id,
        );

        return CreationFormData::of(
            DialogReferenceData::forRecord(self::class, $task->id),
            __('tasks.give_dialog.title', ['task' => $task->label()]),
            [$holder],
            __('tasks.give_dialog.submit'),
            ReaderActionAddress::of(AssignTaskCommand::class, $task->id, []),
        );
    }
}
