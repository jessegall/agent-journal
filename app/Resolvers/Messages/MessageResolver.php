<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Messages\Contracts\MessageParticipant;
use App\Messages\Data\ReplyRecoveryCursor;
use App\Messages\Models\Message;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Messages\Generated\MessageResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Message records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in MessageResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<Message>
 *
 * @method static MessageResolver<Message> & RecordResolver<Message> oneById(string $id)
 * @method static MessageResolver<Option<Message>> & OptionResolver<Message> optionalById(string $id)
 * @method static MessageResolver<Collection<int, Message>> & CollectionResolver<Message> manyById(string ...$ids)
 * @method static MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>> sentBetween(CarbonImmutable $from, CarbonImmutable $until, int $limit)
 * @method static ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>> historyFor(MessageParticipant $reader, string $inboxId, int $limit, int|null $beforeNumber)
 * @method static ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>> unreadIn(string $inboxId, MessageParticipant $reader, int $limit)
 * @method static ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>> unreadInInboxAmong(string $inboxId, MessageParticipant $reader, list<string> $ids)
 * @method static ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>> grantedUnansweredInInboxWithId(MessageParticipant $reader, string $inboxId, string $messageId)
 * @method static MessageResolver<Message> withId(string $id)
 * @method static MessageResolver<bool> isInInboxQuery(string $id, Builder<*> $inboxes)
 * @method static MessageResolver<bool> isRepliedBy(string $inboxId, int $number, MessageParticipant $sender)
 * @method static MessageResolver<array<string, int>> unreadCountsIn(list<string> $inboxIds, MessageParticipant $reader)
 * @method static MessageResolver<list<string>> unreadInboxIds(MessageParticipant $reader, string|null $after, int $limit)
 * @method static MessageResolver<list<Message>> grantedUnansweredAfter(MessageParticipant $reader, ReplyRecoveryCursor|null $after, int $limit)
 * @method static MessageResolver<int> countUnreadIn(string $inboxId, MessageParticipant $reader)
 * @method static MessageResolver<EloquentCollection<int, Message>> awaitingDeliveryInTurn(MessageParticipant $reader, string $turnId, int $limit)
 * @method static MessageResolver<EloquentCollection<int, Message>> amongInIdOrder(EloquentCollection<int, Message> $messages)
 * @method static ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>> numberedIn(string $inboxId, int $number)
 * @method static MessageResolver<bool> isUnreadBy(MessageParticipant $reader, string $messageId)
 * @method static MessageResolver<int> unreadCountFor(MessageParticipant $reader)
 * @method static ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>> inInboxesForAmong(ActorReference $actor, list<string> $ids)
 * @method static ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>> inInboxWithId(string $inboxId, string $id)
 * @method static MessageResolver<EloquentCollection<int, Message>> unreadBy(MessageParticipant $reader, int $limit)
 * @method static MessageResolver<list<string>> idsRepliedToByOthers(MessageParticipant $reader, list<string> $ids)
 */
class MessageResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use MessageResolverMakers<T>
     */
    use MessageResolverMakers;

    /**
     * The newest messages sent in the window, in any inbox, newest first.
     *
     * @return ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>>
     */
    protected static function scopeSentBetween(CarbonImmutable $from, CarbonImmutable $until, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->sentBetween($from, $until)
            ->newestNumberFirst()
            ->limit($limit));
    }

    /**
     * The reader's history of the inbox, newest first up to the limit, below the message number when one is given.
     *
     * @return ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>>
     */
    protected static function scopeHistoryFor(
        MessageParticipant $reader,
        string $inboxId,
        int $limit,
        int|null $beforeNumber,
    ): ScopedRecordSelection {
        return self::withScope(
            static fn (JournalBuilder $query) => self::historyPage($query, $reader, $inboxId, $limit, $beforeNumber),
        );
    }

    /**
     * @param  JournalBuilder<Message>  $query
     * @return JournalBuilder<Message>
     */
    private static function historyPage(
        JournalBuilder $query,
        MessageParticipant $reader,
        string $inboxId,
        int $limit,
        int|null $beforeNumber,
    ): JournalBuilder {
        $query->historyOf($reader, $inboxId)->limit($limit);

        if ($beforeNumber !== null) {
            $query->numberedBelow($beforeNumber);
        }

        return $query;
    }

    /**
     * The Message records named unreadIn.
     *
     * @return ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>>
     */
    protected static function scopeUnreadIn(string $inboxId, MessageParticipant $reader, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inInbox($inboxId)
            ->unreadBy($reader)
            ->limit($limit));
    }

    /**
     * The Message records named unreadPage.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>>
     */
    protected static function scopeUnreadInInboxAmong(string $inboxId, MessageParticipant $reader, array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inInbox($inboxId)->unreadBy($reader)->whereKey($ids)
            ->reorder('id'));
    }

    /**
     * The Message records named grantedReply.
     *
     * @return ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>>
     */
    protected static function scopeGrantedUnansweredInInboxWithId(
        MessageParticipant $reader,
        string $inboxId,
        string $messageId,
    ): ScopedRecordSelection {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inInbox($inboxId)
            ->grantedUnansweredBy($reader)
            ->whereKey($messageId));
    }

    /**
     * The message of this id.
     *
     * @return MessageResolver<Message>
     */
    protected static function scopeWithId(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readWithId($query, $id));
    }

    /**
     * @param  JournalBuilder<Message>  $query
     */
    private static function readWithId(JournalBuilder $query, string $id): Message
    {
        return $query->whereKey($id)->firstOrFail();
    }

    /**
     * Whether the message lies in one of the given inboxes.
     *
     * @param Builder<*> $inboxes
     * @return MessageResolver<bool>
     */
    protected static function scopeIsInInboxQuery(string $id, Builder $inboxes): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsInInboxQuery($query, $id, $inboxes));
    }

    /**
     * @param  JournalBuilder<Message>  $query
     * @param Builder<*> $inboxes
     */
    private static function readIsInInboxQuery(JournalBuilder $query, string $id, Builder $inboxes): bool
    {
        return $query->whereKey($id)->inInboxQuery($inboxes)->exists();
    }

    /**
     * Whether the sender already replied to the message of this number in the inbox.
     *
     * @return MessageResolver<bool>
     */
    protected static function scopeIsRepliedBy(string $inboxId, int $number, MessageParticipant $sender): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsRepliedBy($query, $inboxId, $number, $sender));
    }

    /**
     * @param  JournalBuilder<Message>  $query
     */
    private static function readIsRepliedBy(
        JournalBuilder $query,
        string $inboxId,
        int $number,
        MessageParticipant $sender,
    ): bool {
        return $query->inInbox($inboxId)->withNumber($number)->repliedToBy($sender)->exists();
    }

    /**
     * The reader's unread messages in each of the inboxes, counted in one query; an inbox with none is left out.
     *
     * @param  list<string>  $inboxIds
     * @return MessageResolver<array<string, int>>
     */
    protected static function scopeUnreadCountsIn(array $inboxIds, MessageParticipant $reader): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readUnreadCountsIn($query, $inboxIds, $reader));
    }

    /**
     * @param  JournalBuilder<Message>  $query
     * @param  list<string>  $inboxIds
     * @return array<string, int>
     */
    private static function readUnreadCountsIn(
        JournalBuilder $query,
        array $inboxIds,
        MessageParticipant $reader,
    ): array {
        return $query->inInboxes($inboxIds)->unreadBy($reader)
            ->countUnreadPerInbox()
            ->limit(count($inboxIds))
            ->pluck('unread_count', 'inbox_id')
            ->map(fn (mixed $count) => intval($count))
            ->all();
    }

    /**
     * The inboxes that hold messages the reader has not read, a page after the given inbox.
     *
     * @return MessageResolver<list<string>>
     */
    protected static function scopeUnreadInboxIds(MessageParticipant $reader, string|null $after, int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readUnreadInboxIds($query, $reader, $after, $limit));
    }

    /**
     * @param  JournalBuilder<Message>  $query
     * @return list<string>
     */
    private static function readUnreadInboxIds(
        JournalBuilder $query,
        MessageParticipant $reader,
        string|null $after,
        int $limit,
    ): array {
        $inboxes = $query->unreadBy($reader)->unreadInboxPage($after)->limit($limit)
            ->pluck('inbox_id')->all();

        return array_values($inboxes);
    }

    /**
     * A page of the messages the reader may still answer, after the cursor.
     *
     * @return MessageResolver<list<Message>>
     */
    protected static function scopeGrantedUnansweredAfter(
        MessageParticipant $reader,
        ReplyRecoveryCursor|null $after,
        int $limit,
    ): self {
        return self::reading(
            static fn (JournalBuilder $query) => self::readGrantedUnansweredAfter($query, $reader, $after, $limit),
        );
    }

    /**
     * @param  JournalBuilder<Message>  $query
     * @return list<Message>
     */
    private static function readGrantedUnansweredAfter(
        JournalBuilder $query,
        MessageParticipant $reader,
        ReplyRecoveryCursor|null $after,
        int $limit,
    ): array {
        return array_values($query->grantedUnansweredBy($reader)->replyPage($after)->limit($limit)->get()->all());
    }

    /**
     * How many messages in the inbox the reader has not read.
     *
     * @return MessageResolver<int>
     */
    protected static function scopeCountUnreadIn(string $inboxId, MessageParticipant $reader): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountUnreadIn($query, $inboxId, $reader));
    }

    /**
     * @param  JournalBuilder<Message>  $query
     */
    private static function readCountUnreadIn(JournalBuilder $query, string $inboxId, MessageParticipant $reader): int
    {
        return $query->inInbox($inboxId)->unreadBy($reader)->count();
    }

    /**
     * The messages waiting for the reader.
     *
     * @return MessageResolver<EloquentCollection<int, Message>>
     */
    protected static function scopeAwaitingDeliveryInTurn(MessageParticipant $reader, string $turnId, int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAwaitingDeliveryInTurn($query, $reader, $turnId, $limit));
    }

    /**
     * @param  JournalBuilder<Message>  $query
     * @return EloquentCollection<int, Message>
     */
    private static function readAwaitingDeliveryInTurn(
        JournalBuilder $query,
        MessageParticipant $reader,
        string $turnId,
        int $limit,
    ): EloquentCollection {
        return $query->locked()->unreadBy($reader)->awaitingDelivery()
            ->ofTurnOrigins($reader, $turnId)->limit($limit)->get();
    }

    /**
     * Locks the messages in id order, so two readers of the same messages never wait on each other.
     *
     * @param  EloquentCollection<int, Message>  $messages
     * @return MessageResolver<EloquentCollection<int, Message>>
     */
    protected static function scopeAmongInIdOrder(EloquentCollection $messages): self
    {
        return self::reading(
            static fn (JournalBuilder $query) => $query->whereKey($messages->modelKeys())->inIdOrder()->get(['id']),
        );
    }

    /**
     * The inbox's message with this number.
     *
     * @return ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>>
     */
    protected static function scopeNumberedIn(string $inboxId, int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inInbox($inboxId)->withNumber($number));
    }

    /**
     * Whether the reader has not read the message yet.
     *
     * @return MessageResolver<bool>
     */
    protected static function scopeIsUnreadBy(MessageParticipant $reader, string $messageId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsUnreadBy($query, $reader, $messageId));
    }

    /**
     * @param  JournalBuilder<Message>  $query
     */
    private static function readIsUnreadBy(JournalBuilder $query, MessageParticipant $reader, string $messageId): bool
    {
        return $query->unreadBy($reader)->whereKey($messageId)->exists();
    }

    /**
     * How many messages the reader has not read.
     *
     * @return MessageResolver<int>
     */
    protected static function scopeUnreadCountFor(MessageParticipant $reader): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readUnreadCountFor($query, $reader));
    }

    /**
     * @param  JournalBuilder<Message>  $query
     */
    private static function readUnreadCountFor(JournalBuilder $query, MessageParticipant $reader): int
    {
        return $query->unreadBy($reader)->count();
    }

    /**
     * These messages, of those in the actor's inboxes.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>>
     */
    protected static function scopeInInboxesForAmong(ActorReference $actor, array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inInboxesOf($actor)->whereKey($ids));
    }

    /**
     * The message with this id in this inbox.
     *
     * @return ScopedRecordSelection<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>>
     */
    protected static function scopeInInboxWithId(string $inboxId, string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inInbox($inboxId)->whereKey($id));
    }

    /**
     * The messages the reader has not read yet, at most this many.
     *
     * @return MessageResolver<EloquentCollection<int, Message>>
     */
    protected static function scopeUnreadBy(MessageParticipant $reader, int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readUnreadBy($query, $reader, $limit));
    }

    /**
     * @param  JournalBuilder<Message>  $query
     * @return EloquentCollection<int, Message>
     */
    private static function readUnreadBy(
        JournalBuilder $query,
        MessageParticipant $reader,
        int $limit,
    ): EloquentCollection {
        return $query->unreadBy($reader)->limit($limit)->get();
    }

    /**
     * Which of these messages another member replied to.
     *
     * @param  list<string>  $ids
     * @return MessageResolver<list<string>>
     */
    protected static function scopeIdsRepliedToByOthers(MessageParticipant $reader, array $ids): self
    {
        return self::reading(
            static fn (JournalBuilder $query) => self::readIdsRepliedToByOthers($query, $reader, $ids),
        );
    }

    /**
     * @param  JournalBuilder<Message>  $query
     * @param  list<string>  $messageIds
     * @return list<string>
     */
    private static function readIdsRepliedToByOthers(
        JournalBuilder $query,
        MessageParticipant $reader,
        array $messageIds,
    ): array {
        $ids = $query->replying($messageIds)->whereNotSender($reader)->pluck('target_message_id')->all();

        return self::idsOf($ids);
    }
}
