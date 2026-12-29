<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Domain\Chat\Broadcasts\BulkReceiverShown;
use Domain\Chat\Data\BulkReceiverData;
use Domain\Chat\Entries\Dto\BulkReceiver;
use Domain\Chat\Entries\EntryAuthorReader;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends one receiver of a message to several agents as its line to everyone who reads the chat with the card.
 */
final readonly class BulkReceiverSender
{
    public function __construct(
        private EntryAuthorReader $authors,
        private ChatMemberCache $members,
        private Dispatcher $events,
    ) {}

    /**
     * Sends the line; nothing for a chat no user is in.
     */
    public function send(string $chatId, string $bulkId, BulkReceiver $receiver): void
    {
        $viewerIds = $this->members->idsOf($chatId);

        if ($viewerIds === []) {
            return;
        }

        $author = $this->authors->authorsOf([$receiver->actorId], $viewerIds[0])->authorOf($receiver->actorId);
        $line = BulkReceiverData::ofReceiver($receiver, $author);

        $this->events->dispatch(new BulkReceiverShown($viewerIds, $chatId, $bulkId, $line));
    }
}
