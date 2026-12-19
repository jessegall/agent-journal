<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Tasks\Data\TaskCardData;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Models\Task;
use Override;

/**
 * The card of a task, read for all given tasks at once.
 */
#[ReloadSignal(TaskEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class TaskCard extends RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Task::class;
    }

    #[Override]
    public static function isOfferedForDock(): bool
    {
        return true;
    }

    #[Override]
    protected function cardDataClass(): string
    {
        return TaskCardData::class;
    }
}
