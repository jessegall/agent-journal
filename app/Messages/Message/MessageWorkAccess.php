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

        // ----------[ Resolvers ]----------

        #[Resolver]
        private InboxMemberResolver $member,

        #[Resolver]
        private MessageReadEntryResolver $entry,

        // ----------[ Dependencies ]----------

        private MessageParticipantSource $participants,
        private MessageReaderPolicy $policy,

    ) {}

    public function allows(Message $message, ActorReference $actor, ReaderAction $action): bool
    {
        $reader = $this->participants->reader($actor);

        return $message->expectsReply()
            && $this->member->isAttached($message->inbox_id, $actor)->resolve()
            && $this->entry->forReader($message, $reader)->optional()->resolve()->isDefined()
            && $this->policy->actionFor($actor) === $action;
    }
}
