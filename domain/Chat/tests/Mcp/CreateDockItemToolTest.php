<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Chat\Mcp\Tools\CreateDockItemTool;
use Domain\Chat\Mcp\Tools\UndockItemTool;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateDockItemTool::class)]
final class CreateDockItemToolTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsDockItems;

    public function test_an_agent_docks_a_memory_by_its_number_in_the_chat_it_works_in(): void
    {
        $chatId = $this->workingChat();

        JournalServer::tool(CreateDockItemTool::class, ['record' => $this->bookmarkRecord('Run the tests.')])->assertHasNoErrors();

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
        $this->assertDatabaseCount('chat_dock_items', 1);
    }

    public function test_an_agent_in_no_chat_is_refused_with_nowhere_to_dock(): void
    {
        $this->actor();

        JournalServer::tool(CreateDockItemTool::class, ['record' => $this->bookmarkRecord('Run the tests.')])->assertHasErrors([
            __('chat.dock_item_refused.no_chat'),
        ]);

        $this->assertDatabaseCount('chat_dock_items', 0);
    }

    public function test_a_card_of_a_child_is_docked_and_closed_in_the_chat_of_the_user(): void
    {
        [$chatId] = $this->workAsChildInUserChat();

        $record = ['record' => $this->bookmarkRecord('Run the tests.')];

        JournalServer::tool(CreateDockItemTool::class, $record)->assertHasNoErrors();

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
        $this->assertDatabaseCount('chat_dock_items', 1);

        JournalServer::tool(UndockItemTool::class, $record)->assertHasNoErrors();

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }
}
