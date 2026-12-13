<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Http\Pages\Contracts\RecordCard;
use Domain\Tasks\Data\TaskCardData;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Models\Task;
use Override;

/**
 * The card of a task, read for all given tasks at once.
 */
final readonly class TaskCard implements RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Task::class;
    }

    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $cards = [];

        foreach (Task::query()->findMany($recordIds) as $task) {
            $cards[$task->id] = TaskCardData::from($task);
        }

        return $cards;
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            TaskEvent::class,
        ];
    }
}
