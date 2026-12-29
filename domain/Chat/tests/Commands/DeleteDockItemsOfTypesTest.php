<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\DeleteDockItemsOfTypes\DeleteDockItemsOfTypesCommand;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteDockItemsOfTypesCommand::class)]
final class DeleteDockItemsOfTypesTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_only_the_cards_of_records_of_those_types_go(): void
    {
        $card = $this->dockBookmark($this->dockChat());

        $this->dispatch(new DeleteDockItemsOfTypesCommand(['task']));

        $this->assertSame([$card->id], DockItem::query()->pluck('id')->all());

        $this->dispatch(new DeleteDockItemsOfTypesCommand(['bookmark']));

        $this->assertSame([], DockItem::query()->pluck('id')->all());
    }
}
