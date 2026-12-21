<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Jobs\UndockTask;
use Domain\Tasks\Models\Task;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(UndockTask::class)]
final class UndockTaskTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_deleted_tasks_leave_the_dock_also_when_their_cards_are_pinned(): void
    {
        $inboxId = $this->workingChat();
        $taskIds = [$this->dockedTask($inboxId), $this->dockedTask($inboxId)];
        $pinned = DockItem::query()->openIn($inboxId)->firstOrFail();

        $data = UpdateDockItemData::new($pinned->version, DockItemPinData::from(['isPinned' => true]));

        $this->dispatch(new UpdateDockItemCommand($inboxId, $pinned->id, $data));

        foreach ($taskIds as $taskId) {
            $this->dispatch(new DeleteTaskCommand($taskId));
        }

        $this->assertSame(0, DockItem::query()->openIn($inboxId)->count());
    }

    public function test_without_chat_a_task_is_deleted_and_its_card_left_alone(): void
    {
        $chatId = $this->workingChat();
        $taskId = $this->dockedTask($chatId);

        $this->switchOff(ChatDomain::class);

        $this->dispatch(new DeleteTaskCommand($taskId));

        $this->assertDatabaseCount('tasks', 0);
        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }

    /**
     * Makes a task, docks it in the chat, and gives back its id.
     */
    private function dockedTask(string $chatId): string
    {
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix', brief: 'It drops.')));

        $this->domain(ChatApi::class)->dock($chatId, RecordReference::to(Task::class, $task->id));

        return $task->id;
    }

    /**
     * Runs the journal from here on without the domain.
     *
     * @param  class-string  $domain
     */
    private function switchOff(string $domain): void
    {
        $domains = array_diff(config('journal.domains'), [$domain]);

        config(['journal.domains' => array_values($domains)]);

        $this->restartDomains();

        $this->app->forgetInstance(CommandBus::class);
    }
}
