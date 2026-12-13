<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UnpinDockItem;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\DockItemVersionData;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(UnpinDockItemCommand::class)]
final readonly class UnpinDockItemHandler extends CommandHandler
{
    /**
     * Unpins the card and gives it back as it is now.
     */
    public function handle(Inbox $inbox, DockItem $dockItem, Actor $actor, DockItemVersionData $data): DockItem
    {
        $dockItem->pin($inbox, $actor, false, $data->version);

        return $dockItem;
    }
}
