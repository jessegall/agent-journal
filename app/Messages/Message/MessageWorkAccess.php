<?php

declare(strict_types=1);

namespace App\Messages\Message;

use App\Actors\ActorReference;
use App\Messages\Contracts\MessageReaderPolicy;
use App\Messages\Enums\ReaderAction;
use App\Messages\Models\Message;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Messages\MessageReadEntryResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Whether an actor may take a message's work this way: the message expects a reply, the actor is attached to its
 * inbox now, it read the message, and its reader policy answers that very action.
 */
final readonly class MessageWorkAccess
{
    public function __construct(
        private MessageParticipants $participants,
        private MessageReaderPolicy $policy,
        #[Resolver]
        private InboxMemberResolver $inboxMemberResolver,
        #[Resolver]
        private MessageReadEntryResolver $messageReadEntryResolver,
    ) {}

    public function allows(Message $message, ActorReference $actor, ReaderAction $action): bool
    {
        $reader = $this->participants->reader($actor);

        return $message->expectsReply()
            && $this->inboxMemberResolver->isAttached($message->inbox_id, $actor)->resolve()
            && $this->messageReadEntryResolver->ofReader($message, $reader)->optional()->resolve()->getOrElse(null) !== null
            && $this->policy->actionFor($actor) === $action;
    }
}
