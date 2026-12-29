<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Pages\Contracts\RecordAction;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Dialogs\BlockTaskDialog;
use Override;

/**
 * An action of a task's reader that moves the task to another status: Start, Finish, Block or Cancel.
 */
enum TaskStatusAction: string implements RecordAction
{
    use ComparesSelf;
    case Start = 'start';
    case Finish = 'finish';
    case Block = 'block';
    case Open = 'open';
    case Cancel = 'cancel';

    /**
     * The actions a task in this status offers, the leading one first.
     *
     * @param  TaskStatus  $status
     * @return list<self>
     */
    public static function offeredFor(TaskStatus $status): array
    {
        return match ($status) {
            TaskStatus::Open => [self::Start, self::Block, self::Cancel],
            TaskStatus::Blocked => [self::Start, self::Open, self::Block, self::Cancel],
            TaskStatus::Started, TaskStatus::Testing => [self::Finish, self::Block, self::Cancel],
            TaskStatus::Completed, TaskStatus::Cancelled => [],
        };
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordActionsData $actions, string $recordId): RecordActionsData
    {
        $address = ReaderActionAddress::of(UpdateTaskCommand::class, $recordId, ['status' => $this->status()]);
        $action = PageActionData::post($this->label(), $address);
        $dialog = DialogReferenceData::forRecord(BlockTaskDialog::class, $recordId);

        return match ($this) {
            self::Start => $actions->withPrimaryAction($action),
            self::Finish => $actions->withPrimaryForm($this->label(), $this->formFor($address)),
            self::Block => $actions->withAction(PageActionData::dialog($this->label(), $dialog)),
            self::Open => $actions->withAction($action),
            self::Cancel => $actions->withForm($this->label(), $this->formFor($address)),
        };
    }

    /**
     * The action's word on its button.
     */
    public function label(): string
    {
        return match ($this) {
            self::Start => __('tasks.status_action.label.start'),
            self::Finish => __('tasks.status_action.label.finish_task'),
            self::Block => __('tasks.status_action.label.block'),
            self::Open => __('tasks.status_action.label.open'),
            self::Cancel => __('tasks.status_action.label.cancel_task'),
        };
    }

    /**
     * The status the action moves the task to.
     */
    private function status(): TaskStatus
    {
        return match ($this) {
            self::Start => TaskStatus::Started,
            self::Finish => TaskStatus::Completed,
            self::Block => TaskStatus::Blocked,
            self::Open => TaskStatus::Open,
            self::Cancel => TaskStatus::Cancelled,
        };
    }

    /**
     * The form of an action that ends the task, which takes what came of it.
     */
    private function formFor(string $address): CreationFormData
    {
        $dialog = DialogReferenceData::to(self::class)->for($this->value);
        $outcome = CreationFieldData::multiline('outcome', $this->outcomeLabel(), $this->outcomePlaceholder());

        return CreationFormData::of($dialog, $this->label(), [$outcome], $this->label(), $address);
    }

    /**
     * What the form calls the outcome: why the task is cancelled, or its result.
     */
    private function outcomeLabel(): string
    {
        return match ($this) {
            self::Cancel => __('tasks.status_action.outcome_label.reason'),
            default => __('tasks.status_action.outcome_label.result'),
        };
    }

    /**
     * The example the empty outcome field shows.
     */
    private function outcomePlaceholder(): string
    {
        return match ($this) {
            self::Cancel => __('tasks.status_action.outcome_placeholder.why_it_is'),
            default => __('tasks.status_action.outcome_placeholder.what_was_done'),
        };
    }
}
