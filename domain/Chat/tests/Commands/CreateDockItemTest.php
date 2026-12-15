<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CloseDockItem\CloseDockItemCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\DockItemVersionData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Exceptions\DockItemRefused;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Illuminate\Validation\ValidationException;

#[Tests(CreateDockItemCommand::class)]
final class CreateDockItemTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_docking_a_record_twice_keeps_one_card(): void
    {
        $chatId = $this->dockChat();
        $record = $this->taskRecord();
        $data = CreateDockItemData::from(['record' => $record]);

        $first = $this->dispatch(new CreateDockItemCommand($chatId, $data));
        $second = $this->dispatch(new CreateDockItemCommand($chatId, $data));

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $second->version);
        $this->assertDatabaseCount('chat_dock_items', 1);
    }

    public function test_a_seventh_card_closes_the_oldest_that_is_neither_pinned_nor_waiting(): void
    {
        $chatId = $this->dockChat();
        $pinned = $this->dockTask($chatId);
        $waiting = $this->dockTask($chatId, isWaiting: true);
        $oldest = $this->dockTask($chatId);

        $this->dispatch(new UpdateDockItemCommand($chatId, $pinned->id, UpdateDockItemData::from([
            'version' => 1,
            'isPinned' => true,
        ])));

        $this->travel(1)->seconds();

        foreach (range(1, 4) as $ignored) {
            $this->dockTask($chatId);
        }

        $this->assertSame(6, DockItem::query()->openIn($chatId)->count());
        $this->assertTrue($this->storedDockItem($oldest->id)->closed_at->isDefined());
        $this->assertTrue($this->storedDockItem($waiting->id)->closed_at->isEmpty());
    }

    public function test_a_seventh_card_is_refused_when_all_six_are_pinned(): void
    {
        $chatId = $this->dockChat();

        foreach (range(1, 6) as $ignored) {
            $item = $this->dockTask($chatId);

            $this->dispatch(new UpdateDockItemCommand($chatId, $item->id, UpdateDockItemData::from([
                'version' => 1,
                'isPinned' => true,
            ])));
        }

        $this->assertThrows(fn () => $this->dockTask($chatId), DockItemRefused::class);
    }

    public function test_a_closed_card_comes_back(): void
    {
        $chatId = $this->dockChat();
        $item = $this->dockTask($chatId);

        $this->dispatch(new CloseDockItemCommand($chatId, $item->id, DockItemCloser::User, DockItemVersionData::from(['version' => 1])));
        $this->dispatch(new CreateDockItemCommand($chatId, CreateDockItemData::from(['record' => $item->record])));

        $shown = $this->storedDockItem($item->id);

        $this->assertTrue($shown->closed_at->isEmpty());
        $this->assertSame(3, $shown->version);
    }

    public function test_a_record_that_is_gone_is_refused(): void
    {
        $chatId = $this->dockChat();
        $data = CreateDockItemData::from(['record' => 'task:01JZZZZZZZZZZZZZZZZZZZZZZZ']);

        $this->assertThrows(fn () => $this->dispatch(new CreateDockItemCommand($chatId, $data)), ValidationException::class);
    }

    public function test_somebody_outside_the_chat_is_refused(): void
    {
        $chatId = $this->dockChat();
        $data = CreateDockItemData::from(['record' => $this->taskRecord()]);

        $outsider = $this->newActor();
        $docking = fn () => $this->asActor($outsider, fn () => $this->dispatch(new CreateDockItemCommand($chatId, $data)));

        $this->assertThrows($docking, InboxRefused::class);
    }
}
