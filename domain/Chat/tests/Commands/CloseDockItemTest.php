<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CloseDockItem\CloseDockItemCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\DockItemVersionData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Exceptions\DockItemRefused;
use Domain\Chat\Tests\Support\SeedsDockItems;

#[CommandTest(CloseDockItemCommand::class)]
final class CloseDockItemTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_the_user_closes_a_pinned_card(): void
    {
        $inboxId = $this->dockChat();
        $item = $this->dockTask($inboxId);

        $this->dispatch(new UpdateDockItemCommand($inboxId, $item->id, UpdateDockItemData::from([
            'version' => 1,
            'isPinned' => true,
        ])));

        $this->dispatch(new CloseDockItemCommand($inboxId, $item->id, DockItemCloser::User, DockItemVersionData::from(['version' => 2])));

        $closed = $this->storedDockItem($item->id);

        $this->assertTrue($closed->closed_at->isDefined());
    }

    public function test_an_agent_is_refused_a_pinned_or_waiting_card(): void
    {
        $inboxId = $this->workingChat();
        $pinned = $this->dockTask($inboxId);
        $waiting = $this->dockQuestion($inboxId);

        $this->dispatch(new UpdateDockItemCommand($inboxId, $pinned->id, UpdateDockItemData::from([
            'version' => 1,
            'isPinned' => true,
        ])));

        $closingPinned = fn () => $this->dispatch(new CloseDockItemCommand($inboxId, $pinned->id, DockItemCloser::Agent, DockItemVersionData::from(['version' => 2])));
        $closingWaiting = fn () => $this->dispatch(new CloseDockItemCommand($inboxId, $waiting->id, DockItemCloser::Agent, DockItemVersionData::from(['version' => 1])));

        $this->assertThrows($closingPinned, DockItemRefused::class);
        $this->assertThrows($closingWaiting, DockItemRefused::class);
    }

    public function test_an_old_version_leaves_the_card_open(): void
    {
        $inboxId = $this->dockChat();
        $item = $this->dockTask($inboxId);

        $this->dispatch(new UpdateDockItemCommand($inboxId, $item->id, UpdateDockItemData::from([
            'version' => 1,
            'isPinned' => true,
        ])));

        $this->dispatch(new CloseDockItemCommand($inboxId, $item->id, DockItemCloser::User, DockItemVersionData::from(['version' => 1])));

        $shown = $this->storedDockItem($item->id);

        $this->assertTrue($shown->closed_at->isEmpty());
    }
}
