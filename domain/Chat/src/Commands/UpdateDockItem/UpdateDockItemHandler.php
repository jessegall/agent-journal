<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UpdateDockItem;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Dto\ChatMembership;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\InboxesApi;

#[Handles(UpdateDockItemCommand::class)]
final readonly class UpdateDockItemHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Pins or unpins the card, as a member of its chat.
     */
    public function handle(
        UpdateDockItemCommand $command,
        DockItem $dockItem,
        Actor $actor,
        UpdateDockItemData $data,
    ): DockItem {
        $inbox = $this->inboxes->lockedInboxOf($command->inboxId);
        $membership = ChatMembership::from(['isMember' => $this->inboxes->isMember($command->inboxId, $actor)]);

        $dockItem->updateWith($inbox, $membership, $data);

        return $dockItem;
    }
}
