<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Models\Message;
use Override;

/**
 * Which messages to read, and what comes with them.
 *
 * @extends ResourceFilters<Message>
 */
final readonly class MessageFilters extends ResourceFilters
{
    /**
     * The oldest first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->oldestFirst());
    }

    /**
     * The messages of the inbox, the oldest first.
     */
    public static function inInbox(string $inboxId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->inInbox($inboxId));
    }

    /**
     * The last messages of each selection, at most this many of each.
     *
     * @param  non-empty-list<self>  $selections
     * @param  int  $most
     * @return self
     */
    public static function lastOfEach(array $selections, int $most): self
    {
        return self::all()->whereBounded(
            static fn (ModelQuery $query): ModelQuery => $query->lastOfEach($selections, $most),
        );
    }

    /**
     * Keeps the messages of the inboxes the actor is a member of.
     */
    public function forActor(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->inInboxOf($actor));
    }

    /**
     * Keeps the messages the actor wrote.
     */
    public function writtenBy(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->forActor($actor));
    }

    /**
     * Keeps the messages the actor has not read: those others wrote since it joined their inbox.
     */
    public function unreadBy(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->unreadBy($actor));
    }

    /**
     * Keeps the messages that answer one of the actor.
     */
    public function replyingTo(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->replyingTo($actor));
    }

    /**
     * Keeps new messages and replies addressed to the actor on a message open to an answer.
     */
    public function addressedTo(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->addressedTo($actor));
    }

    /**
     * Keeps the messages that answer the message.
     */
    public function answering(string $messageId): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->answering($messageId));
    }

    /**
     * Keeps the messages that answer another one.
     */
    public function replying(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->replying());
    }

    /**
     * Keeps the answers to a message that requested an answer or was itself a reply.
     */
    public function followingUp(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->followingUp());
    }

    /**
     * Keeps the messages the actor wrote or has read.
     */
    public function seenBy(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->readBy($actor));
    }

    /**
     * Keeps the messages the actor read at the time or after it, and not before.
     */
    public function readSince(CarbonInterface $time, Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->readSinceBy($actor, $time));
    }

    /**
     * The newest messages others wrote in the inboxes the actor is in, at most this many, the oldest of them first.
     */
    public static function newestTo(Actor $actor, int $most): self
    {
        return self::all()
            ->where(static fn (ModelQuery $query): ModelQuery => $query->newestPerInboxTo($actor, $most))
            ->last($most);
    }

    /**
     * Keeps of each inbox the actor is in the newest message it wrote or has read since it joined.
     */
    public function newestSeenPerInboxOf(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->newestSeenPerInboxOf($actor));
    }

    /**
     * Keeps the messages the actor wrote that hold the text as it stands.
     */
    public function writtenWith(string $actorId, string $text): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->writtenWith($actorId, $text));
    }

    /**
     * Keeps the messages written after the time.
     */
    public function since(CarbonInterface $time): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->writtenSince($time));
    }

    /**
     * Keeps the messages that changed at the time or after it: written, edited, read, reacted to or answered.
     */
    public function changedSince(CarbonInterface $time): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->changedSince($time));
    }

    /**
     * Keeps the messages before the position.
     */
    public function before(ChronologicalPosition $position): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->writtenBefore($position));
    }

    /**
     * Keeps the message at the position and those after it.
     */
    public function from(ChronologicalPosition $position): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->writtenFromPosition($position));
    }

    /**
     * Keeps the messages after the position.
     */
    public function after(ChronologicalPosition $position): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->writtenAfter($position));
    }

    /**
     * The first of the messages, at most this many.
     */
    public function first(int $most): self
    {
        return $this->limit($most)->inOrder(static fn (ModelQuery $query): ModelQuery => $query->firstUpTo($most));
    }

    /**
     * The last of the messages, at most this many, the oldest of them first.
     */
    public function last(int $most): self
    {
        return $this->limit($most)->inOrder(
            static fn (ModelQuery $query): ModelQuery => $query->lastUpTo($most),
            isReversed: true,
        );
    }

    /**
     * Gives each message with the message it replies to and its files.
     */
    public function withQuoteAndFiles(): self
    {
        return $this->loading(
            static fn (ModelQuery $query): ModelQuery => $query->with(['repliesToMessage', 'uploads']),
        );
    }

    /**
     * Gives each message with the message it replies to.
     */
    public function withQuote(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with('repliesToMessage'));
    }

    /**
     * Gives each message with the reactions it got.
     */
    public function withReactions(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with('reactions'));
    }

    /**
     * Gives each message with how far it came to others than the viewer: whether one replied, and whether one has not
     * read it.
     */
    public function withDelivery(Actor $viewer): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withDelivery($viewer));
    }
}
