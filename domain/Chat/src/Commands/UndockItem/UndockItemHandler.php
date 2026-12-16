<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockItem;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\DockItemVersionData;
use Domain\Chat\Dto\ChatMembership;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\InboxesApi;

#[Handles(UndockItemCommand::class)]
final readonly class UndockItemHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Closes the card, as a member of its chat.
     */
    public function handle(
        UndockItemCommand $command,
        DockItem $dockItem,
        Actor $actor,
        DockItemVersionData $data,
    ): DockItem {
        $inbox = $this->inboxes->lockedInboxOf($command->inboxId);
        $membership = ChatMembership::from(['isMember' => $this->inboxes->isMember($command->inboxId, $actor)]);

        $dockItem->close($inbox, $membership, $command->closer, $data->version);

        return $dockItem;
    }
}
