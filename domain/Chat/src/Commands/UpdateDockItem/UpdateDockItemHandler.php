<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UpdateDockItem;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\InboxesApi;

#[Handles(UpdateDockItemCommand::class)]
final readonly class UpdateDockItemHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Pins or unpins the card.
     */
    public function handle(
        UpdateDockItemCommand $command,
        DockItem $dockItem,
        UpdateDockItemData $data,
    ): DockItem {
        $inbox = $this->inboxes->lockedInboxOf($command->inboxId);

        $dockItem->updateWith($inbox, $data);

        return $dockItem;
    }
}
