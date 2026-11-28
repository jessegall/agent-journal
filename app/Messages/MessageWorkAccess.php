<?php

declare(strict_types=1);

namespace App\Messages;

use App\Messages\Contracts\MessageReaderPolicy;
use App\Messages\Enums\ReaderAction;
use App\Models\Inboxes\InboxMember;
use App\Models\Messages\Message;
use App\Models\Messages\MessageReadEntry;
use App\Support\ActorReference;

/**
 * Whether an actor may take a message's work this way: it is attached to the message's inbox now, it read the message,
 * and its reader policy answers that very action.
 */
final readonly class MessageWorkAccess
{
    public function __construct(private MessageParticipants $participants, private MessageReaderPolicy $policy) {}

    public function allows(Message $message, ActorReference $actor, ReaderAction $action): bool
    {
        $reader = $this->participants->reader($actor);

        return InboxMember::isAttached($message->inbox_id, $actor)
            && MessageReadEntry::findOfReader($message, $reader) !== null
            && $this->policy->actionFor($actor, $message) === $action;
    }
}
