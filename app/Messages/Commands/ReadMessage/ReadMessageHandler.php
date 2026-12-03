<?php

declare(strict_types=1);

namespace App\Messages\Commands\ReadMessage;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\InboxMember;
use App\Messages\Exceptions\InboxUnavailable;
use App\Messages\Message\MessageParticipants;
use App\Messages\Models\Message;
use App\Messages\Models\MessageReadEntry;
use App\Messages\ShownMessage;
use App\Support\ActorReference;
use App\Support\Time\Contracts\ServerClock;

/**
 * Returns the message to a reader attached to its inbox and records that reader's read on the locked message, so two
 * reads of one reader at once raise one MessageRead.
 */
final readonly class ReadMessageHandler implements CommandHandler
{
    public function __construct(private ServerClock $clock, private MessageParticipants $participants) {}

    /**
     * @throws InboxUnavailable
     */
    public function handle(ReadMessageCommand $command): ShownMessage
    {
        $reader = $this->participants->reader($command->dispatchedBy());
        $message = Message::findLockedById($command->messageId);

        if (! InboxMember::isAttached($message->inbox_id, ActorReference::of($reader))) {
            throw InboxUnavailable::forActor($message->inbox_id);
        }

        $entry = MessageReadEntry::findOfReader($message, $reader);
        $at = $this->clock->now();

        if ($entry === null) {
            MessageReadEntry::create($message, $reader, $at);
        } else {
            $entry->readAgain($at);
        }

        return ShownMessage::of($message);
    }
}
