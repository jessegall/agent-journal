<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Exceptions\DockItemRefused;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UndockItemCommand::class)]
final class UndockItemTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDockItems;

    public function test_the_user_closes_a_pinned_card(): void
    {
        $inboxId = $this->dockChat();
        $item = $this->dockBookmark($inboxId);

        $this->dispatch(
            new UpdateDockItemCommand(
                $inboxId,
                $item->id,
                UpdateDockItemData::new(1, DockItemPinData::from(['isPinned' => true])),
            ),
        );

        $this->dispatch(new UndockItemCommand($inboxId, $item->id, UndockItemData::new(2)));

        $closed = $this->storedDockItem($item->id);

        $this->assertTrue($closed->closed_at->isDefined());
    }

    public function test_an_agent_is_refused_a_pinned_or_waiting_card_whatever_it_sends(): void
    {
        $agent = $this->agentActor();
        $inboxId = $this->dockChat();
        $pinned = $this->dockBookmark($inboxId);
        $waiting = $this->dockQuestion($inboxId);

        $this->dispatch(
            new UpdateDockItemCommand(
                $inboxId,
                $pinned->id,
                UpdateDockItemData::new(1, DockItemPinData::from(['isPinned' => true])),
            ),
        );

        $closePinned = new UndockItemCommand($inboxId, $pinned->id, UndockItemData::new(2));
        $closeWaiting = new UndockItemCommand($inboxId, $waiting->id, UndockItemData::new(1));
        $closingPinned = fn () => $this->asActor($agent, fn () => $this->dispatch($closePinned));

        $closingWaiting = fn () => $this->asActor($agent, fn () => $this->dispatch($closeWaiting));

        $this->assertThrows($closingPinned, DockItemRefused::class);
        $this->assertThrows($closingWaiting, DockItemRefused::class);
    }

    public function test_an_old_version_leaves_the_card_open(): void
    {
        $inboxId = $this->dockChat();
        $item = $this->dockBookmark($inboxId);

        $this->dispatch(
            new UpdateDockItemCommand(
                $inboxId,
                $item->id,
                UpdateDockItemData::new(1, DockItemPinData::from(['isPinned' => true])),
            ),
        );

        $this->dispatch(new UndockItemCommand($inboxId, $item->id, UndockItemData::new(1)));

        $shown = $this->storedDockItem($item->id);

        $this->assertTrue($shown->closed_at->isEmpty());
    }
}
