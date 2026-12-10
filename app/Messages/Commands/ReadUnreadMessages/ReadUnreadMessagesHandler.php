<?php

declare(strict_types=1);

namespace App\Messages\Commands\ReadUnreadMessages;

use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\GrantMessageWork\GrantMessageWorkCommand;
use App\Messages\Contracts\MessageParticipantSource;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Messages\Models\Message;
use App\Messages\ShownMessage;
use App\Messages\ShownMessageList;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Time\Contracts\ServerClock;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Returns the reader's unread messages and records a read of each one it returns, and only of those: the messages are
 * read through their inboxes, locked in ascending id order, and one whose inbox the reader left meanwhile is passed over.
 *
 * @deprecated
 */
#[Atomic]
final readonly class ReadUnreadMessagesHandler implements CommandHandler
{
    public function __construct(
        private ServerClock $clock,
        private MessageParticipantSource $participants,

    ) {}

    /**
     * @return Generator<int, GrantMessageWorkCommand, null, ShownMessageList>
     */
    public function handle(ReadUnreadMessagesCommand $command): Generator
    {
        $reader = $this->participants->reader($command->actor());
        $unread = $reader->unreadMessages(ReadUnreadMessagesCommand::LIMIT);
        $readable = $this->inAttachedInboxes($unread, ActorReference::of($reader));

        foreach ($readable as $message) {
            if ($this->markRead($message, $reader)) {
                yield new GrantMessageWorkCommand($message->inbox_id, $message->id);
            }
        }

        return $this->shown($readable);
    }

    /**
     * Locks the inboxes of the messages in id order, so two reads of one reader record each read once, by id.
     *
     * @param  Collection<int, Message>  $unread
     * @return SupportCollection<string, Inbox>
     */
    private function lockedInboxesOf(Collection $unread): SupportCollection
    {
        $inboxIds = $unread->pluck('inbox_id')->unique()->sort()->values()->all();
        $inboxes = InboxResolver::collection($inboxIds)->locked()->resolve();

        return $inboxes->keyBy('id');
    }

    /**
     * The messages whose inbox, locked, the actor is still an active member of.
     *
     * @param  Collection<int, Message>  $unread
     * @return Collection<int, Message>
     */
    private function inAttachedInboxes(Collection $unread, ActorReference $actor): Collection
    {
        $inboxes = $this->lockedInboxesOf($unread);
        $attached = $unread->filter(fn (Message $message) => $this->isInAttachedInbox($message, $inboxes, $actor));

        return $attached->values();
    }

    /**
     * Whether the message's locked inbox has the actor as an active member.
     *
     * @param  SupportCollection<string, Inbox>  $inboxes
     */
    private function isInAttachedInbox(Message $message, SupportCollection $inboxes, ActorReference $actor): bool
    {
        $inbox = $inboxes->get($message->inbox_id);

        return $inbox instanceof Inbox && $inbox->hasActiveMember($actor);
    }

    /** @param Collection<int, Message> $readable */
    private function shown(Collection $readable): ShownMessageList
    {
        $messages = $readable->map($this->shownMessageOf(...))->all();

        return new ShownMessageList(array_values($messages));
    }

    /**
     * Records the reader's first read of the message, and answers whether this was it.
     */
    private function markRead(Message $message, MessageSender&MessageReceiver $reader): bool
    {
        if ($message->readEntryOf($reader)->isDefined()) {
            return false;
        }

        $at = $this->clock->now();
        $message->createMessageReadEntry($reader, $at);

        return true;
    }

    private function shownMessageOf(Message $message): ShownMessage
    {
        $resource = $message->asResource();

        return ShownMessage::of($resource);
    }
}
