<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockItem;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\DockItemVersionData;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(UndockItemCommand::class)]
final readonly class UndockItemHandler extends CommandHandler
{
    /**
     * Closes the card and gives it back as it is now.
     */
    public function handle(UndockItemCommand $command, Inbox $inbox, DockItem $dockItem, Actor $actor, DockItemVersionData $data): DockItem
    {
        $dockItem->close($inbox, $actor, $command->closer, $data->version);

        return $dockItem;
    }
}
