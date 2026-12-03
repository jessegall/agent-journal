<?php

declare(strict_types=1);

namespace App\Messages\Commands\ReadUnreadMessages;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\InboxMember;
use App\Messages\Message\MessageParticipants;
use App\Messages\Models\Message;
use App\Messages\Models\MessageReadEntry;
use App\Messages\ShownMessage;
use App\Messages\ShownMessages;
use App\Support\ActorReference;
use App\Support\Time\Contracts\ServerClock;

/**
 * Returns the reader's unread messages and records a read of each one it returns, and only of those: the messages are
 * locked in ascending id order, and one whose inbox the reader left meanwhile is passed over.
 */
final readonly class ReadUnreadMessagesHandler implements CommandHandler
{
    public function __construct(private ServerClock $clock, private MessageParticipants $participants) {}

    public function handle(ReadUnreadMessagesCommand $command): ShownMessages
    {
        $reader = $this->participants->reader($command->dispatchedBy());
        $unread = Message::query()->unreadBy($reader)->limit(ReadUnreadMessagesCommand::LIMIT)->get();
        Message::lockInIdOrder($unread);

        $actor = ActorReference::of($reader);
        $ids = array_values(array_unique($unread->pluck('inbox_id')->all()));

        $attached = InboxMember::resolveAttachedInboxIdsAmong(
            $actor,
            $ids,
        );

        $readable = $unread->filter(fn (Message $message) => in_array($message->inbox_id, $attached, true))->values();
        $at = $this->clock->now();

        foreach ($readable as $message) {
            MessageReadEntry::create($message, $reader, $at);
        }

        return new ShownMessages(array_values($readable->map(ShownMessage::of(...))->all()));
    }
}
