<?php

declare(strict_types=1);

namespace App\Messages\Commands\RetryDelivery;

use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Messages\Contracts\MessageParticipantSource;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Inboxes\InboxResolver;

/**
 * Only the message's own sender may queue it again; anyone else is refused as if the message were not there.
 *
 * @deprecated
 */
final readonly class RetryDeliveryHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private MessageParticipantSource $participants,

    ) {}

    /**
     * @throws InboxUnavailable
     */
    public function handle(RetryDeliveryCommand $command): void
    {
        $message = $this->inbox->byId($command->inboxId)->resolve()->getMessage($command->messageId);
        $sender = ActorReference::of($this->participants->sender($command->actor()));

        if (! $message->sender->isSameAs($sender)) {
            throw InboxUnavailable::forActor($message->inbox_id);
        }

        $message->retryDelivery();
    }
}
