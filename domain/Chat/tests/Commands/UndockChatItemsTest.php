<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\UndockChatItems\UndockChatItemsCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UndockChatItemsCommand::class)]
final class UndockChatItemsTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_only_the_named_cards_close_and_one_that_is_kept_or_belongs_to_another_chat_stays(): void
    {
        $chatId = $this->dockChat();
        $closed = $this->dockTask($chatId);
        $kept = $this->dockTask($chatId);
        $other = $this->dockTask($chatId);
        $elsewhere = $this->dockTask($this->dockChat());

        $this->dispatch(
            new UpdateDockItemCommand(
                $chatId,
                $kept->id,
                UpdateDockItemData::new(1, DockItemPinData::from(['isPinned' => true])),
            ),
        );

        $data = UndockItemsData::new([$closed->id => 1, $kept->id => 2, $elsewhere->id => 1]);

        $this->dispatch(new UndockChatItemsCommand($chatId, $data));

        $this->assertTrue($this->storedDockItem($closed->id)->closed_at->isDefined());
        $this->assertTrue($this->storedDockItem($kept->id)->closed_at->isEmpty());
        $this->assertTrue($this->storedDockItem($other->id)->closed_at->isEmpty());
        $this->assertTrue($this->storedDockItem($elsewhere->id)->closed_at->isEmpty());
    }

    public function test_the_chat_offers_to_close_the_cards_that_are_done_and_only_those_close(): void
    {
        $chatId = $this->dockChat();
        $done = $this->dockTask($chatId);
        $open = $this->dockTask($chatId);

        $this->dispatch(
            new UpdateTaskCommand(
                explode(':', $done->record)[1],
                UpdateTaskData::new(status: TaskStatus::Cancelled),
            ),
        );

        DockItem::query()->whereKey($done->id)->update(['closed_at' => null]);

        $url = '';

        $this->get("/chats/{$chatId}")->assertInertia(function (AssertableInertia $page) use (&$url): void {
            $page->where('dock.items.0.isFinished', true)->where('dock.items.1.isFinished', false);

            $url = $page->toArray()['props']['dock']['closeFinished']['href'];
        });

        $this->from('/')->post($url)->assertRedirect('/');

        $this->assertTrue($this->storedDockItem($done->id)->closed_at->isDefined());
        $this->assertTrue($this->storedDockItem($open->id)->closed_at->isEmpty());

        $this->get("/chats/{$chatId}")->assertInertia(
            fn (AssertableInertia $page) => $page->where('dock.closeFinished', null),
        );
    }
}
