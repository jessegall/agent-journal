<?php

declare(strict_types=1);

namespace App\Messages\Message;

use App\Actors\ActorReference;
use App\Inboxes\Models\InboxMember;
use App\Messages\Contracts\MessageReaderPolicy;
use App\Messages\Enums\ReaderAction;
use App\Messages\Models\Message;
use App\Messages\Models\MessageReadEntry;

/**
 * Whether an actor may take a message's work this way: the message asks for an answer, the actor is attached to its
 * inbox now, it read the message, and its reader policy answers that very action.
 */
final readonly class MessageWorkAccess
{
    public function __construct(private MessageParticipants $participants, private MessageReaderPolicy $policy) {}

    public function allows(Message $message, ActorReference $actor, ReaderAction $action): bool
    {
        $reader = $this->participants->reader($actor);

        return $message->asksForAnswer()
            && InboxMember::isAttached($message->inbox_id, $actor)
            && MessageReadEntry::findOfReader($message, $reader) !== null
            && $this->policy->actionFor($actor) === $action;
    }
}
