<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Support\Assign\AssignmentHolder;
use App\Support\Assign\Data\AssignmentData;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Enums\TaskStatus;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * One task as its read gives it: number, title, state and revision, who holds it and who works on its run, and its
 * long texts when the read asks for them.
 */
final class TaskDetail extends Data
{
    #[Computed, Ulid]
    public string $id {
        get => $this->card->id;
    }

    #[Computed]
    public int $number {
        get => $this->card->number;
    }

    #[Computed]
    public string $title {
        get => $this->card->title;
    }

    #[Computed]
    public TaskStatus $status {
        get => $this->card->status;
    }

    /** @var Option<AssignmentHolder> */
    #[Computed]
    public Option $holder {
        get => $this->card->holder;
    }

    #[Computed]
    public TaskExecution|null $execution {
        get => $this->card->execution;
    }

    public function __construct(
        #[Hidden]
        public readonly TaskCard $card,
        public readonly int $revision,
        public readonly TaskText|Optional $text,
    ) {}

    public function withText(TaskText $text): self
    {
        return clone ($this, ['text' => $text]);
    }

    /**
     * The task's short fields as a tool's result names them, without its long texts.
     *
     * @return array<string, mixed>
     */
    public function summaryFields(): array
    {
        return [
            'task_id' => $this->id,
            'number' => $this->number,
            'title' => $this->title,
            'state' => $this->status->value,
            'revision' => $this->revision,
            'holder' => $this->holder->map($this->holderFields(...))->getOrElse(null),
            'execution' => $this->execution?->fields(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function holderFields(AssignmentHolder $holder): array
    {
        return AssignmentData::ofHolder($holder)->toArray();
    }
}
