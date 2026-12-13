<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CloseUnpinnedDockItems\CloseUnpinnedDockItemsCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\PinDockItem\PinDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\DockItemVersionData;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;

#[Tests(CloseUnpinnedDockItemsCommand::class)]
final class CloseUnpinnedDockItemsTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_pinned_card_stays_and_an_unpinned_one_closes(): void
    {
        $firstChatId = $this->dockChat();
        $secondChatId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Second']), [$this->current()->actor()])->id;
        $record = $this->taskRecord();
        $data = CreateDockItemData::from(['record' => $record]);
        $pinned = $this->dispatch(new CreateDockItemCommand($firstChatId, $data));

        $this->dispatch(new CreateDockItemCommand($secondChatId, $data));
        $this->dispatch(new PinDockItemCommand($firstChatId, $pinned->id, DockItemVersionData::from(['version' => 1])));
        $this->dispatch(new CloseUnpinnedDockItemsCommand($record));

        $this->assertSame(1, DockItem::query()->openIn($firstChatId)->count());
        $this->assertSame(0, DockItem::query()->openIn($secondChatId)->count());
    }
}
