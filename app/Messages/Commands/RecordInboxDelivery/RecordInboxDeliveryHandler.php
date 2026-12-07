<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordInboxDelivery;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Time\Contracts\ServerClock;

/**
 * Marks the messages among these ids that the reader has not read in the inbox delivered.
 */
final readonly class RecordInboxDeliveryHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    public function handle(RecordInboxDeliveryCommand $command): void
    {
        $inbox = $this->inbox->resolve();

        $page = $inbox->unreadMessagesAmong($command->reader, $command->messageIds);
        $at = $this->clock->now();

        foreach ($page as $message) {
            $message->markDelivered($at);
        }
    }
}
