<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateDockItemCommand::class)]
final class UpdateDockItemTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_card_is_pinned_and_its_version_goes_up(): void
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

        $pinned = $this->storedDockItem($item->id);

        $this->assertTrue($pinned->is_pinned);
        $this->assertSame(2, $pinned->version);
    }

    public function test_a_pinned_card_is_unpinned(): void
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

        $this->dispatch(
            new UpdateDockItemCommand(
                $inboxId,
                $item->id,
                UpdateDockItemData::new(2, DockItemPinData::from(['isPinned' => false])),
            ),
        );

        $unpinned = $this->storedDockItem($item->id);

        $this->assertFalse($unpinned->is_pinned);
        $this->assertSame(3, $unpinned->version);
    }

    public function test_the_pin_of_the_card_pins_it_and_then_unpins_it(): void
    {
        $chatId = $this->dockChat();
        $item = $this->dockBookmark($chatId);

        $pin = DockItemData::ofActions($this->storedDockItem($item->id), true)->pin->get();

        $this->from('/')->post($pin->href->get())->assertRedirect('/');

        $pinned = $this->storedDockItem($item->id);
        $unpin = DockItemData::ofActions($pinned, true)->pin->get();

        $this->from('/')->post($unpin->href->get())->assertRedirect('/');

        $this->assertTrue($pinned->is_pinned);
        $this->assertFalse($this->storedDockItem($item->id)->is_pinned);
    }

    public function test_an_old_version_changes_nothing_and_gives_the_card_as_it_is(): void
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

        $this->dispatch(
            new UpdateDockItemCommand(
                $inboxId,
                $item->id,
                UpdateDockItemData::new(2, DockItemPinData::from(['isPinned' => false])),
            ),
        );

        $this->dispatch(
            new UpdateDockItemCommand(
                $inboxId,
                $item->id,
                UpdateDockItemData::new(1, DockItemPinData::from(['isPinned' => true])),
            ),
        );

        $shown = $this->storedDockItem($item->id);

        $this->assertFalse($shown->is_pinned);
        $this->assertSame(3, $shown->version);
    }
}
