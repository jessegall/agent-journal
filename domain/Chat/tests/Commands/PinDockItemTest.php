<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\PinDockItem\PinDockItemCommand;
use Domain\Chat\Commands\UnpinDockItem\UnpinDockItemCommand;
use Domain\Chat\Data\DockItemVersionData;
use Domain\Chat\Tests\Support\SeedsDockItems;

#[Tests(PinDockItemCommand::class)]
final class PinDockItemTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_card_is_pinned_and_its_version_goes_up(): void
    {
        $chatId = $this->dockChat();
        $item = $this->dockTask($chatId);

        $this->dispatch(new PinDockItemCommand($chatId, $item->id, DockItemVersionData::from(['version' => 1])));

        $pinned = $this->storedDockItem($item->id);

        $this->assertTrue($pinned->is_pinned);
        $this->assertSame(2, $pinned->version);
    }

    public function test_an_old_version_changes_nothing_and_gives_the_card_as_it_is(): void
    {
        $chatId = $this->dockChat();
        $item = $this->dockTask($chatId);

        $this->dispatch(new PinDockItemCommand($chatId, $item->id, DockItemVersionData::from(['version' => 1])));
        $this->dispatch(new UnpinDockItemCommand($chatId, $item->id, DockItemVersionData::from(['version' => 2])));

        $this->dispatch(new PinDockItemCommand($chatId, $item->id, DockItemVersionData::from(['version' => 1])));

        $shown = $this->storedDockItem($item->id);

        $this->assertFalse($shown->is_pinned);
        $this->assertSame(3, $shown->version);
    }
}
