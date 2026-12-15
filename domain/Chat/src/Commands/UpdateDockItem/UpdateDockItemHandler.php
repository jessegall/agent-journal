<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UpdateDockItem;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(UpdateDockItemCommand::class)]
final readonly class UpdateDockItemHandler extends CommandHandler
{
    /**
     * Pins the card and gives it back as it is now.
     */
    public function handle(Inbox $inbox, DockItem $dockItem, Actor $actor, UpdateDockItemData $data): DockItem
    {
        $dockItem->updateWith($inbox, $actor, $data);

        return $dockItem;
    }
}
