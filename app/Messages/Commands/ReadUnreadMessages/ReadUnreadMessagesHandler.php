<?php

declare(strict_types=1);

namespace App\Messages\Commands\ReadUnreadMessages;

use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\GrantMessageWork\GrantMessageWorkCommand;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\Models\Message;
use App\Messages\ShownMessage;
use App\Messages\ShownMessageList;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Time\Contracts\ServerClock;
use Generator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Returns the reader's unread messages and records a read of each one it returns, and only of those: the messages are
 * read through their inboxes, locked in ascending id order, and one whose inbox the reader left meanwhile is passed over.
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

        $this->lockInboxesOf($unread);

        $actor = ActorReference::of($reader);
        $readable = $this->inAttachedInboxes($unread, $actor);
        $at = $this->clock->now();

        foreach ($readable as $message) {
            if ($message->readEntryOf($reader)->isDefined()) {
                continue;
            }

            $message->createMessageReadEntry($reader, $at);

            yield new GrantMessageWorkCommand($message->inbox_id, $message->id);
        }

        return $this->shown($readable);
    }

    /**
     * Locks the inboxes of the messages in id order, so two reads of one reader record each read once.
     *
     * @param  Collection<int, Message>  $unread
     */
    private function lockInboxesOf(Collection $unread): void
    {
        $inboxIds = $unread->pluck('inbox_id')->unique()->sort()->values()->all();

        InboxResolver::collection(...$inboxIds)->locked()->resolve();
    }

    /**
     * @param  Collection<int, Message>  $unread
     * @return Collection<int, Message>
     */
    private function inAttachedInboxes(Collection $unread, ActorReference $actor): Collection
    {
        $inboxIds = $unread->pluck('inbox_id')->all();
        $uniqueIds = array_unique($inboxIds);
        $ids = array_values($uniqueIds);

        $attached = InboxResolver::attachedIdsAmong($actor, $ids)->resolve();

        return $unread->filter(fn (Message $message) => in_array($message->inbox_id, $attached, true))->values();
    }

    /** @param Collection<int, Message> $readable */
    private function shown(Collection $readable): ShownMessageList
    {
        $messages = $readable->map(ShownMessage::of(...))->all();

        return new ShownMessageList(array_values($messages));
    }
}
