<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CloseDockItems\CloseDockItemsCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;

#[Tests(CloseDockItemsCommand::class)]
final class CloseDockItemsTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_the_card_of_a_record_closes_in_two_chats_also_when_pinned(): void
    {
        $firstChatId = $this->dockChat();
        $secondChatId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Second']), [$this->current()->actor()])->id;
        $record = $this->taskRecord();
        $data = CreateDockItemData::from(['record' => $record]);
        $pinned = $this->dispatch(new CreateDockItemCommand($firstChatId, $data));

        $this->dispatch(new CreateDockItemCommand($secondChatId, $data));
        $this->dispatch(new UpdateDockItemCommand($firstChatId, $pinned->id, UpdateDockItemData::from([
            'version' => 1,
            'isPinned' => true,
        ])));
        $this->dispatch(new CloseDockItemsCommand($record));

        $this->assertSame(0, DockItem::query()->openIn($firstChatId)->count());
        $this->assertSame(0, DockItem::query()->openIn($secondChatId)->count());
    }
}
