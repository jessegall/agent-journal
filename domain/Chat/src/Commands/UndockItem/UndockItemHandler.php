<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockItem;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(UndockItemCommand::class)]
final readonly class UndockItemHandler extends CommandHandler
{
    /**
     * Closes the card.
     */
    public function handle(
        InboxContract $inbox,
        DockItem $dockItem,
        UndockItemData $data,
    ): DockItem {

        $dockItem->close($inbox, $data);

        return $dockItem;
    }
}
