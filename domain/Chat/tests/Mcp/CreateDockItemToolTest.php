<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Chat\Mcp\Tools\CreateDockItemTool;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;

#[ToolTest(CreateDockItemTool::class)]
final class CreateDockItemToolTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_an_agent_docks_a_memory_by_its_number_in_the_chat_it_works_in(): void
    {
        $chatId = $this->workingChat();

        JournalServer::tool(CreateDockItemTool::class, ['record' => $this->memoryRecord()])->assertHasNoErrors();

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
        $this->assertDatabaseCount('chat_dock_items', 1);
    }

    public function test_an_agent_in_no_chat_is_refused_with_nowhere_to_dock(): void
    {
        $this->actor();

        JournalServer::tool(CreateDockItemTool::class, ['record' => $this->memoryRecord()])->assertHasErrors([
            __('chat.dock_item_refused.no_chat'),
        ]);

        $this->assertDatabaseCount('chat_dock_items', 0);
    }
}
