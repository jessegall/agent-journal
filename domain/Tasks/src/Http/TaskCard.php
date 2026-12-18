<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Records\Attributes\ReloadSignal;
use App\Http\RecordCards\ModelRecordCard;
use Domain\Tasks\Data\TaskCardData;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Models\Task;
use Override;

/**
 * The card of a task, read for all given tasks at once.
 */
#[ReloadSignal(TaskEvent::class)]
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
}
