<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Http\RecordCards\ModelRecordCard;
use Domain\Tasks\Data\TaskCardData;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Models\Task;
use Override;

/**
 * The card of a task, read for all given tasks at once.
 */
final readonly class TaskCard extends ModelRecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Task::class;
    }

    #[Override]
    protected function cardDataClass(): string
    {
        return TaskCardData::class;
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            TaskEvent::class,
        ];
    }
}
