<?php

declare(strict_types=1);

namespace App\Messages\Commands\RetryDelivery;

use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\InboxUnavailable;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\Models\Message;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\MessageScope;

// ----------[ Scopes ]----------

#[Scoped(Inbox::class, new MessageScope())]

/**
 * Only the message's own sender may queue it again; anyone else is refused as if the message were not there.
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
        $message = $this->inbox->resolve()->messages()->findOrFail($command->messageId);
        $sender = ActorReference::of($this->participants->sender($command->actor()));

        if (! $message->sender->isSameAs($sender)) {
            throw InboxUnavailable::forActor($message->inbox_id);
        }

        $message->retryDelivery();
    }
}
