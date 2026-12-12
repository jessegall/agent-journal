<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\CreationFieldType;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Enums\TaskStatus;

/**
 * An action of a task's reader that moves the task to another status: Start, Finish, Block or Cancel.
 */
enum TaskStatusAction: string
{
    case Start = 'start';
    case Finish = 'finish';
    case Block = 'block';
    case Cancel = 'cancel';

    /**
     * The actions a task in this status offers, the leading one first.
     *
     * @return list<self>
     */
    public static function offeredFor(TaskStatus $status): array
    {
        return match ($status) {
            TaskStatus::Open, TaskStatus::Blocked => [
                self::Start,
                self::Cancel,
            ],
            TaskStatus::Started, TaskStatus::Testing => [
                self::Finish,
                self::Block,
                self::Cancel,
            ],
            TaskStatus::Completed, TaskStatus::Cancelled => [],
        };
    }

    /**
     * The reader with this action on it, opening its form for the task.
     */
    public function addTo(RecordReaderData $reader, string $taskId, int $number): RecordReaderData
    {
        $form = $this->formFor($taskId, $number);

        return match ($this) {
            self::Start, self::Finish => $reader->withPrimaryFormAction($this->label(), $form),
            self::Block, self::Cancel => $reader->withSecondaryFormAction($this->label(), $form),
        };
    }

    /**
     * The action's word on its button.
     */
    public function label(): string
    {
        return match ($this) {
            self::Start => 'Start',
            self::Finish => 'Finish',
            self::Block => 'Block',
            self::Cancel => 'Cancel',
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
            self::Cancel => TaskStatus::Cancelled,
        };
    }

    /**
     * The form the action opens: what it asks, if anything, and where it posts.
     */
    private function formFor(string $taskId, int $number): CreationFormData
    {
        $url = ReaderActionAddress::of(UpdateTaskCommand::class, $taskId, ['status' => $this->status()]);
        $title = "{$this->label()} task {$number}";
        $submit = $this->submitLabel();

        return CreationFormData::of("tasks.{$this->value}", $title, $this->fields(), $submit, $url);
    }

    /**
     * The fields the form asks for: what came of the task when it ends, nothing otherwise.
     *
     * @return list<CreationFieldData>
     */
    private function fields(): array
    {
        return match ($this) {
            self::Start, self::Block => [],
            self::Finish => [CreationFieldData::from([
                'name' => 'outcome',
                'label' => 'Result',
                'type' => CreationFieldType::Multiline,
                'placeholder' => 'What was done',
            ])],
            self::Cancel => [CreationFieldData::from([
                'name' => 'outcome',
                'label' => 'Reason',
                'type' => CreationFieldType::Multiline,
                'placeholder' => 'Why it is cancelled',
            ])],
        };
    }

    /**
     * The form's submit button.
     */
    private function submitLabel(): string
    {
        return match ($this) {
            self::Start => 'Start',
            self::Finish => 'Finish',
            self::Block => 'Block',
            self::Cancel => 'Cancel task',
        };
    }
}
