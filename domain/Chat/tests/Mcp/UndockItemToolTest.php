<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Mcp\Tools\CreateDockItemTool;
use Domain\Chat\Mcp\Tools\UndockItemTool;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UndockItemTool::class)]
final class UndockItemToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDockItems;

    public function test_an_agent_closes_a_card_it_docked(): void
    {
        $chatId = $this->workingChat();
        $record = $this->bookmarkRecord('Run the tests.');

        JournalServer::tool(CreateDockItemTool::class, ['record' => $record]);
        JournalServer::tool(UndockItemTool::class, ['record' => $record])->assertHasNoErrors();

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }

    public function test_a_pinned_card_stays_and_the_tool_says_why(): void
    {
        $inboxId = $this->workingChat();
        $record = $this->bookmarkRecord('Run the tests.');

        JournalServer::tool(CreateDockItemTool::class, ['record' => $record]);

        $item = DockItem::query()->openIn($inboxId)->option()->get();

        $this->dispatch(
            new UpdateDockItemCommand(
                $inboxId,
                $item->id,
                UpdateDockItemData::new($item->version, DockItemPinData::from(['isPinned' => true])),
            ),
        );

        $agent = $this->agentActor();

        $this->workInRun($agent, $inboxId);

        $this->asActor(
            $agent,
            static fn (): mixed => JournalServer::tool(UndockItemTool::class, ['record' => $record])->assertHasErrors([
                __('chat.dock_item_refused.pinned'),
            ]),
        );

        $this->assertSame(1, DockItem::query()->openIn($inboxId)->count());
    }
}
