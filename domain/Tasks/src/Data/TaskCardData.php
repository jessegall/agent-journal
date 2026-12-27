<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Str;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a task: its number, title and status, with the last line of its log under it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class TaskCardData extends RecordCardData
{
    /**
     * The component that draws the last line under the title, by its path from the domain's resources/js folder.
     */
    private const string BODY = 'exports/TaskCardBody';

    /**
     * How many characters of the line show.
     */
    private const int LINE_LENGTH = 280;

    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        public readonly string $line,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Todos, $badge, $status, $href, $body);
    }

    /**
     * The card of the task, read with its last log line.
     */
    public static function fromTask(Task $task): self
    {
        $badge = ReaderStateData::from([
            'label' => $task->status->label(),
            'tone' => $task->status->tone(),
        ]);

        $card = new self(
            __('tasks.card.from_task.label', ['number' => $task->label()]),
            $task->title,
            $badge,
            self::cardStatusOf($task->status),
            route('tasks.show', $task->id),
            self::lineOf($task),
        );

        return $card
            ->withValue(RecordCardValueData::text($task->status->label()))
            ->withIconStatus($task->status->iconStatus());
    }

    /**
     * The last line of the task's log as plain text; what the task is about while nothing is logged.
     */
    private static function lineOf(Task $task): string
    {
        $text = $task->lastLog->text ?? $task->brief->getOrElse('');

        return Str::limit(SafeMarkdown::plainTextOf($text), self::LINE_LENGTH);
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
