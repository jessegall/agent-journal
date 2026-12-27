<?php

declare(strict_types=1);

namespace Tests\Chat\Support;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Resources\DockItemResource;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Tests\Support\EngineTestCase;

/**
 * Tasks of the acting actor as the records a chat shows.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait DocksTasks
{
    /**
     * A new task, by the text of its reference.
     */
    private function taskRecord(): string
    {
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket')));

        return RecordReference::to(Task::class, $task->id)->toText();
    }

    /**
     * A card of a new task docked in the chat by hand.
     */
    private function dockTask(string $inboxId): DockItemResource
    {
        return $this->dispatch(new CreateDockItemCommand($inboxId, CreateDockItemData::new($this->taskRecord())));
    }
}
