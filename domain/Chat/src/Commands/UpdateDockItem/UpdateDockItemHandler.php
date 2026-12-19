<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UpdateDockItem;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(UpdateDockItemCommand::class)]
final readonly class UpdateDockItemHandler extends CommandHandler
{
    /**
     * Pins or unpins the card.
     */
    public function handle(
        InboxContract $inbox,
        DockItem $dockItem,
        UpdateDockItemData $data,
    ): DockItem {

        $dockItem->updateWith($inbox, $data);

        return $dockItem;
    }
}
