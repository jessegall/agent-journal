<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\Some;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Support\Facades\DB;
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
     * The messages of the inbox or inboxes, the oldest first; over several the number counts per inbox, so by time.
     *
     * @param  string|list<string>  $inboxId
     * @return self
     */
    public static function inInbox(string|array $inboxId): self
    {
        $filters = self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->inInbox($inboxId));

        if (is_string($inboxId)) {
            return $filters;
        }

        $inboxIds = array_values(array_unique($inboxId));
        $filters = clone ($filters, ['groupIds' => new Some($inboxIds)]);

        return $filters->inOrder(static fn (ModelQuery $query): ModelQuery => $query->oldest()->oldest('id'));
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
     * Keeps the messages others than the actor wrote.
     */
    public function writtenByOthersThan(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->writtenByOthersThan($actor));
    }

    /**
     * Keeps the messages that asked for an answer and got no reply from anyone but their writer.
     */
    public function awaitingAnswer(Actor $writer): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->awaitingAnswer($writer));
    }

    /**
     * Keeps the messages the actor has not read: those others wrote since it joined their inbox.
     */
    public function unreadBy(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->unreadBy($actor));
    }

    /**
     * Keeps one unread message for the selected reader of each inbox.
     *
     * @param  array<string, string>  $readerIdsByInboxId
     * @return self
     */
    public static function unreadByInboxReaders(array $readerIdsByInboxId): self
    {
        $inboxIds = array_keys($readerIdsByInboxId);

        return self::inInbox($inboxIds)->where(
            static fn (ModelQuery $query): ModelQuery => $query->unreadByInboxReaders($readerIdsByInboxId),
        );
    }

    /**
     * Keeps the messages the actor has to see for itself: what answers one of its own, and what its writer called important.
     */
    public function meantFor(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->meantFor($actor));
    }

    /**
     * Keeps the narration: what agents wrote on the way.
     */
    public function narration(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->narration());
    }

    /**
     * Keeps the messages a person typed on a page of the journal.
     */
    public function fromPage(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->fromPage());
    }

    /**
     * Leaves the narration out.
     */
    public function withoutNarration(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->withoutNarration());
    }

    /**
     * Keeps the messages that hold the words as they stand together, capitals aside.
     */
    public function containingWords(string $words): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->containingWords($words));
    }

    /**
     * Keeps the messages their writers called important.
     */
    public function calledImportant(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->calledImportant());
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
     * Keeps the messages that answer one of these.
     *
     * @param  list<string>  $messageIds
     * @return self
     */
    public function answeringAny(array $messageIds): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->answeringAny($messageIds));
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
     * Keeps of each inbox the actor is in the newest message it wrote or has read since it joined.
     */
    public function newestSeenPerInboxOf(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->newestSeenPerInboxOf($actor));
    }

    /**
     * Keeps of the inbox, for each of the actors, the newest message it has not read.
     *
     * @param  string  $inboxId
     * @param  list<string>  $actorIds
     * @return self
     */
    public static function newestUnreadPerReader(string $inboxId, array $actorIds): self
    {
        return self::inInbox($inboxId)->where(
            static fn (ModelQuery $query): ModelQuery => $query->newestUnreadPerReader($inboxId, $actorIds),
        );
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
        foreach ($this->groupIds as $ids) {
            return $this->limit($most)->inOrder(
                static function (ModelQuery $query) use ($ids, $most): ModelQuery {
                    $within = clone $query;

                    $within->whereRaw('messages.inbox_id = cast(inbox_ids.id as bpchar)')->lastUpTo($most);

                    $encoded = json_encode($ids, JSON_THROW_ON_ERROR);

                    $source = DB::query()->fromRaw('jsonb_array_elements_text(?::jsonb) as inbox_ids(id)', [$encoded])
                        ->joinLateral($within->toBase(), 'messages')->select('messages.*');

                    $query->setQuery($source);

                    return $query->lastUpTo($most);
                },
                isReversed: true,
            );
        }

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
     * Gives each message with who still has to read it.
     */
    public function withAwaitedReaders(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with('awaitedReaders'));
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
