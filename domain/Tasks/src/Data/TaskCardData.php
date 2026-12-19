<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Data\RecordCardData;
use App\Http\Enums\RecordCardStatus;
use Domain\Tasks\Models\Task;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a task: its number, title and status, without a part under it.
 */
#[TypeScript]
final class TaskCardData extends RecordCardData
{
    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
    ) {
        parent::__construct($label, $title, Icon::Todos, $badge, $status, $href);
    }

    /**
     * The card of the task.
     */
    public static function fromTask(Task $task): self
    {
        $badge = ReaderStateData::from([
            'label' => $task->status->label(),
            'tone' => $task->status->tone(),
        ]);

        return new self(
            __('tasks.card.from_task.label', ['number' => $task->number]),
            $task->title,
            $badge,
            $task->status->cardStatus(),
            route('tasks.show', $task->id),
        );
    }
}
