<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CloseDockItem\CloseDockItemCommand;
use Domain\Chat\Commands\OfferDockItem\OfferDockItemCommand;
use Domain\Chat\Commands\PinDockItem\PinDockItemCommand;
use Domain\Chat\Data\DockItemVersionData;
use Domain\Chat\Data\OfferDockItemData;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;

#[Tests(OfferDockItemCommand::class)]
final class OfferDockItemTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_an_offered_record_is_docked_in_the_chat(): void
    {
        $chatId = $this->dockChat();

        $this->offer($chatId, $this->taskRecord());

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }

    public function test_a_card_closed_before_is_not_offered_again(): void
    {
        $chatId = $this->dockChat();
        $item = $this->dockTask($chatId);

        $this->dispatch(new CloseDockItemCommand($chatId, $item->id, DockItemCloser::User, DockItemVersionData::from(['version' => 1])));
        $this->offer($chatId, $item->record);

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }

    public function test_an_offer_on_a_dock_of_six_pinned_cards_changes_nothing_and_succeeds(): void
    {
        $chatId = $this->dockChat();

        foreach (range(1, 6) as $ignored) {
            $item = $this->dockTask($chatId);

            $this->dispatch(new PinDockItemCommand($chatId, $item->id, DockItemVersionData::from(['version' => 1])));
        }

        $this->offer($chatId, $this->taskRecord());

        $this->assertSame(6, DockItem::query()->openIn($chatId)->count());
        $this->assertDatabaseCount('chat_dock_items', 6);
    }

    /**
     * Offers the record to the chat's dock.
     */
    private function offer(string $chatId, string $record): void
    {
        $this->dispatch(new OfferDockItemCommand($chatId, OfferDockItemData::from(['record' => $record])));
    }
}
