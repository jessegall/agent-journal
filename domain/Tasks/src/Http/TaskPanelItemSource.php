<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ForRecord;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\PanelItemSource;
use Domain\Tasks\Data\TaskPanelItemData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Override;

/**
 * The tasks of a chat as the items of its Tasks tab, each with its newest log line.
 */
#[ForRecord(Task::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class TaskPanelItemSource implements PanelItemSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function itemsOf(array $recordIds): array
    {
        $tasks = Task::query()->findMany($recordIds)->load('lastLog')->sortBy(self::positionOf(...));

        return array_values(TaskPanelItemData::collect($tasks->all()));
    }

    /**
     * Where the task stands in its group: an open one by its number, the lowest first, any other by its last change, the
     * newest first.
     */
    private static function positionOf(Task $task): int
    {
        if ($task->status->is(TaskStatus::Open)) {
            return $task->number;
        }

        return -$task->lastChangeAt()->getTimestamp();
    }
}
