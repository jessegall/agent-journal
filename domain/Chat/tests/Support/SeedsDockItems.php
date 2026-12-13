<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Resources\DockItemResource;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\MemoryApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksApi;

trait SeedsDockItems
{
    /**
     * A chat of the signed-in actor, by its id.
     */
    private function dockChat(): string
    {
        return $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor()])->id;
    }

    /**
     * A chat the signed-in actor works in, as an agent's run does, by its id.
     */
    private function workingChat(): string
    {
        $chatId = $this->dockChat();

        $this->workInRun($this->current()->actor(), InboxSubject::of($chatId));

        return $chatId;
    }

    /**
     * A new memory, by the text of its reference with its number.
     */
    private function memoryRecord(): string
    {
        $memory = $this->domain(MemoryApi::class)->create(CreateMemoryData::from([
            'text' => 'Run the tests.',
            'weight' => 5,
        ]));

        return "memory:{$memory->number}";
    }

    /**
     * A new task, by the text of its reference.
     */
    private function taskRecord(): string
    {
        $data = CreateTaskData::from(['title' => 'Fix', 'brief' => 'It drops.']);
        $task = $this->domain(TasksApi::class)->create($data);

        return RecordReference::to(Task::class, $task->id)->toText();
    }

    /**
     * A new task docked in the chat.
     */
    private function dockTask(string $inboxId, bool $isWaiting = false): DockItemResource
    {
        $data = CreateDockItemData::from(['record' => $this->taskRecord(), 'isWaiting' => $isWaiting]);

        return $this->dispatch(new CreateDockItemCommand($inboxId, $data));
    }

    /**
     * The docked card as it is stored now.
     */
    private function storedDockItem(string $dockItemId): DockItem
    {
        return DockItem::query()->findOrFail($dockItemId);
    }
}
