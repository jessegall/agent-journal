<?php

declare(strict_types=1);

namespace App\Messages\Commands\ReadUnreadMessages;

use App\Actors\ActorReference;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\AssignFirstReadWork\AssignFirstReadWorkCommand;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\Models\Message;
use App\Messages\Models\MessageReadEntry;
use App\Messages\ShownMessage;
use App\Messages\ShownMessageList;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;
use Generator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Returns the reader's unread messages and records a read of each one it returns, and only of those: the messages are
 * locked in ascending id order, and one whose inbox the reader left meanwhile is passed over.
 */
#[AtomicChildren('Reading work belongs to the read.')]
final readonly class ReadUnreadMessagesHandler implements CommandHandler
{
    /**
     * @param  MessageResolver<Message>  $lockedMessageResolver
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private InboxMemberResolver $member,

        #[Resolver]
        private MessageResolver $messageResolver,

        #[Locked]
        private MessageResolver $lockedMessageResolver,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,
        private MessageParticipantSource $participants,

    ) {}

    /**
     * @return Generator<int, AssignFirstReadWorkCommand, null, ShownMessageList>
     */
    public function handle(ReadUnreadMessagesCommand $command): Generator
    {
        $reader = $this->participants->reader($command->dispatchedBy());
        $unread = $this->messageResolver->unreadBy($reader, ReadUnreadMessagesCommand::LIMIT)->resolve();
        $this->lockedMessageResolver->amongInIdOrder($unread)->resolve();

        $actor = ActorReference::of($reader);
        $readable = $this->inAttachedInboxes($unread, $actor);
        $at = $this->clock->now();

        foreach ($readable as $message) {
            if (MessageReadEntry::create($message, $reader, $at)) {
                yield new AssignFirstReadWorkCommand($message->id);
            }
        }

        return $this->shown($readable);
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

        $attached = $this->member->attachedInboxIdsAmong(
            $actor,
            $ids,
        )->resolve();

        return $unread->filter(fn (Message $message) => in_array($message->inbox_id, $attached, true))->values();
    }

    /** @param Collection<int, Message> $readable */
    private function shown(Collection $readable): ShownMessageList
    {
        $messages = $readable->map(ShownMessage::of(...))->all();

        return new ShownMessageList(array_values($messages));
    }
}
