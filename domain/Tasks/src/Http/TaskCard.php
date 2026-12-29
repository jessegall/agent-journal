<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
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
#[CardOf(Task::class, TaskCardData::class, isOfferedForDock: true)]
final readonly class TaskCard extends RecordCard
{
    #[Override]
    protected function recordsOf(array $recordIds): iterable
    {
        return Task::query()->with('lastLog')->withProject()->withUserNeeds()->findMany($recordIds);
    }
}
