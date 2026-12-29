<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Dialogs;

use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\FormDialog;
use App\Http\Requests\DialogRequest;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Contracts\TaskWaitSource;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\Waits\TaskWaitTypes;
use Override;

/**
 * Blocks a task, or changes why it is blocked and what opens it.
 */
final readonly class BlockTaskDialog extends FormDialog
{
    public function __construct(
        private DialogRequest $request,
        private Journal $journal,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): CreationFormData
    {
        $task = Task::query()->findOrFail($this->request->recordId());
        $waits = $task->waits()->where('is_met', false)->get();
        $options = [];

        foreach ($this->journal->extensions()->implementing(TaskWaitSource::class)->make() as $source) {
            array_push($options, ...$source->choices($this->current->actor()));
        }

        $chosen = $waits->whereNotIn('type', [TaskWaitTypes::TIME, TaskWaitTypes::CHECK, TaskWaitTypes::APPROVED_CHECK])
            ->map(static fn (object $wait): string => "{$wait->type}:{$wait->subject_id}")
            ->values()
            ->all();

        $reason = CreationFieldData::multiline(
            'reason',
            __('tasks.block_dialog.reason'),
            __('tasks.block_dialog.reason_placeholder'),
            $task->blocked_reason,
        );

        $waitsFor = CreationFieldData::choices(
            'waitsFor',
            __('tasks.block_dialog.waits_for'),
            __('tasks.block_dialog.nothing'),
            $options,
            $chosen,
        );

        $until = CreationFieldData::time('until', __('tasks.block_dialog.until'));
        $check = CreationFieldData::text('check', __('tasks.block_dialog.check'), __('tasks.block_dialog.check_hint'));

        return CreationFormData::of(
            DialogReferenceData::forRecord(self::class, $task->id),
            __('tasks.block_dialog.title', ['task' => $task->label()]),
            [$reason, $waitsFor, $until, $check],
            __('tasks.block_dialog.submit'),
            ReaderActionAddress::of(BlockTaskCommand::class, $task->id, []),
        );
    }
}
