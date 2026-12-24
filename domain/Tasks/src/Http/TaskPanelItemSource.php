<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Http\Data\ReaderStateData;
use App\Http\Support\PanelListEntry;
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
    public function entriesOf(array $recordIds): array
    {
        $entries = [];

        foreach (Task::query()->forPanelList()->findMany($recordIds) as $task) {
            $entries[] = PanelListEntry::ofRecord($task, TaskPanelItemData::groupOf($task->status));
        }

        return $entries;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function itemsOf(array $recordIds): array
    {
        $tasks = Task::query()->findMany($recordIds)->load(['holder', 'lastLog'])->sortBy(self::positionOf(...));

        return array_values(TaskPanelItemData::collect($tasks->all()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readerStateOf(string $recordId): Option
    {
        $task = Option::fromValue(Task::query()->find($recordId));

        return $task->map(self::stateOf(...));
    }

    /**
     * The status of the task, in its tone.
     */
    private static function stateOf(Task $task): ReaderStateData
    {
        return ReaderStateData::of($task->status->label(), $task->status->tone());
    }

    /**
     * Where the task stands in its group: an open one by its priority and then its number, any other by its last change.
     *
     * @param  Task  $task
     * @return array{int, int}
     */
    private static function positionOf(Task $task): array
    {
        if ($task->status->is(TaskStatus::Open)) {
            return [-$task->priority, $task->number];
        }

        return [0, -$task->lastChangeAt()->getTimestamp()];
    }
}
