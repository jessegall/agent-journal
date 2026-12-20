<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a task: its number, title and status, without a part under it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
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

        $card = new self(
            __('tasks.card.from_task.label', ['number' => $task->number]),
            $task->title,
            $badge,
            self::cardStatusOf($task->status),
            route('tasks.show', $task->id),
        );

        return $card->withIconStatus($task->status->iconStatus());
    }

    /**
     * Whether a task of the status goes on, waits for something or has ended.
     */
    private static function cardStatusOf(TaskStatus $status): RecordCardStatus
    {
        return match (true) {
            $status->isEnded() => RecordCardStatus::Ended,
            $status->is(TaskStatus::Blocked) => RecordCardStatus::Waiting,
            default => RecordCardStatus::Open,
        };
    }
}
