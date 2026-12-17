<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Exceptions\DockItemRefused;
use Domain\Chat\Tests\Support\SeedsDockItems;

#[CommandTest(UndockItemCommand::class)]
final class UndockItemTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_the_user_closes_a_pinned_card(): void
    {
        $inboxId = $this->dockChat();
        $item = $this->dockTask($inboxId);

        $this->dispatch(new UpdateDockItemCommand($inboxId, $item->id, UpdateDockItemData::from([
            'version' => 1,
            'state' => [
                'isPinned' => true,
            ],
        ])));

        $this->dispatch(new UndockItemCommand($inboxId, $item->id, UndockItemData::from([
            'version' => 2,
            'closer' => DockItemCloser::User,
        ])));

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
            'state' => [
                'isPinned' => true,
            ],
        ])));

        $closingPinned = fn () => $this->dispatch(new UndockItemCommand($inboxId, $pinned->id, UndockItemData::from([
            'version' => 2,
            'closer' => DockItemCloser::Agent,
        ])));

        $closingWaiting = fn () => $this->dispatch(new UndockItemCommand($inboxId, $waiting->id, UndockItemData::from([
            'version' => 1,
            'closer' => DockItemCloser::Agent,
        ])));

        $this->assertThrows($closingPinned, DockItemRefused::class);
        $this->assertThrows($closingWaiting, DockItemRefused::class);
    }

    public function test_an_old_version_leaves_the_card_open(): void
    {
        $inboxId = $this->dockChat();
        $item = $this->dockTask($inboxId);

        $this->dispatch(new UpdateDockItemCommand($inboxId, $item->id, UpdateDockItemData::from([
            'version' => 1,
            'state' => [
                'isPinned' => true,
            ],
        ])));

        $this->dispatch(new UndockItemCommand($inboxId, $item->id, UndockItemData::from([
            'version' => 1,
            'closer' => DockItemCloser::User,
        ])));

        $shown = $this->storedDockItem($item->id);

        $this->assertTrue($shown->closed_at->isEmpty());
    }
}
