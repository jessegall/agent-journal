<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DeleteDockItemsOfTypes;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\DockItem;

#[Handles(DeleteDockItemsOfTypesCommand::class)]
final readonly class DeleteDockItemsOfTypesHandler extends CommandHandler
{
    /**
     * Deletes the cards, open and closed.
     */
    public function handle(DeleteDockItemsOfTypesCommand $command): void
    {
        foreach ($command->types as $type) {
            DockItem::query()->forRecordType($type)->delete();
        }
    }
}
