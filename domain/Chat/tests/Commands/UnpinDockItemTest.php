<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\PinDockItem\PinDockItemCommand;
use Domain\Chat\Commands\UnpinDockItem\UnpinDockItemCommand;
use Domain\Chat\Data\DockItemVersionData;
use Domain\Chat\Tests\Support\SeedsDockItems;

#[Tests(UnpinDockItemCommand::class)]
final class UnpinDockItemTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_pinned_card_is_unpinned(): void
    {
        $chatId = $this->dockChat();
        $item = $this->dockTask($chatId);

        $this->dispatch(new PinDockItemCommand($chatId, $item->id, DockItemVersionData::from(['version' => 1])));

        $this->dispatch(new UnpinDockItemCommand($chatId, $item->id, DockItemVersionData::from(['version' => 2])));

        $unpinned = $this->storedDockItem($item->id);

        $this->assertFalse($unpinned->is_pinned);
        $this->assertSame(3, $unpinned->version);
    }
}
