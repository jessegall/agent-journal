<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockItem;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\InboxesApi;

#[Handles(UndockItemCommand::class)]
final readonly class UndockItemHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Closes the card.
     */
    public function handle(
        UndockItemCommand $command,
        DockItem $dockItem,
        UndockItemData $data,
    ): DockItem {
        $inbox = $this->inboxes->lockedInboxOf($command->inboxId);

        $dockItem->close($inbox, $data);

        return $dockItem;
    }
}
