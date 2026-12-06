<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Messages\Models\Message;
use App\Records\Contracts\AuthoredModel;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\Generated\ChatMessageResolverMakers;
use Domain\Questions\Dtos\QuestionNotificationKeys;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ChatMessage records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ChatMessageResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ChatMessage>
 *
 * @method static ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage> oneById(string $id)
 * @method static ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage> optionalById(string $id)
 * @method static ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage> manyById(string ...$ids)
 * @method static ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>> forSource(AuthoredModel $source)
 * @method static ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>> forSourceKey(string $sourceType, string $sourceId)
 * @method static ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>> forMessage(string $messageId)
 * @method static ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>> forQuestion(string $questionId)
 * @method static ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>> forEvent(AuthoredModel $record)
 * @method static ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>> newestInInbox(string $inboxId)
 * @method static ChatMessageResolver<bool> isInInbox(string $inboxId, string $entryId)
 * @method static ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>> inInboxWithId(string $inboxId, string $entryId)
 * @method static ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>> inInboxWithSource(string $inboxId, string $entryId)
 * @method static ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>> pageAfterWithSource(ChatMessage $cursor, int $limit)
 * @method static ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>> pageBeforeWithSource(string $inboxId, ChatMessage|null $cursor, int $limit)
 * @method static ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>> entriesOrMessagesIn(string $inboxId, list<string> $entryIds, list<string> $messageIds)
 * @method static ChatMessageResolver<list<string>> newestQuestionSourceIds(list<string> $inboxIds, int $limit)
 */
class ChatMessageResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ChatMessageResolverMakers<T>
     */
    use ChatMessageResolverMakers;

    /**
     * The entry that shows the source, or none while it is not recorded yet.
     *
     * @return ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>>
     */
    protected static function scopeForSource(AuthoredModel $source): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forSource($source));
    }

    /**
     * The entry that shows the record of this type and id, or none while it is not recorded yet.
     *
     * @return ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>>
     */
    protected static function scopeForSourceKey(string $sourceType, string $sourceId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forSourceKey($sourceType, $sourceId));
    }

    /**
     * The entry that shows the message, or none while it is not recorded yet.
     *
     * @return ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>>
     */
    protected static function scopeForMessage(string $messageId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->forSourceKey(Message::linkType(), $messageId));
    }

    /**
     * The card that shows the question, or none while it is not recorded yet.
     *
     * @return ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>>
     */
    protected static function scopeForQuestion(string $questionId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->forSourceKey(QuestionNotificationKeys::target(), $questionId));
    }

    /**
     * The event that shows the record, or none while it is not recorded yet.
     *
     * @return ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>>
     */
    protected static function scopeForEvent(AuthoredModel $record): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->forSource($record)
            ->ofType(ChatMessageType::Event));
    }

    /**
     * The inbox's newest entry, locked so the next entry's group is worked out from it alone; none in an empty inbox.
     *
     * @return ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>>
     */
    protected static function scopeNewestInInbox(string $inboxId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->newestInInbox($inboxId));
    }

    /**
     * Whether the entry is still in the inbox's chat.
     *
     * @return ChatMessageResolver<bool>
     */
    protected static function scopeIsInInbox(string $inboxId, string $entryId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsInInbox($query, $inboxId, $entryId));
    }

    /**
     * @param  JournalBuilder<ChatMessage>  $query
     */
    private static function readIsInInbox(JournalBuilder $query, string $inboxId, string $entryId): bool
    {
        return $query->ofInbox($inboxId)->whereKey($entryId)->exists();
    }

    /**
     * The inbox's chat entry with this id.
     *
     * @return ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>>
     */
    protected static function scopeInInboxWithId(string $inboxId, string $entryId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofInbox($inboxId)->whereKey($entryId));
    }

    /**
     * The inbox's chat entry with this id, with its source.
     *
     * @return ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>>
     */
    protected static function scopeInInboxWithSource(string $inboxId, string $entryId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofInbox($inboxId)
            ->withSource()
            ->whereKey($entryId));
    }

    /**
     * The chat items after the cursor, with their sources, at most this many.
     *
     * @return ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>>
     */
    protected static function scopePageAfterWithSource(ChatMessage $cursor, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->pageAfter($cursor)
            ->withSource()
            ->limit($limit));
    }

    /**
     * The inbox's chat items before the cursor, or the newest, with their sources, at most this many.
     *
     * @return ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>>
     */
    protected static function scopePageBeforeWithSource(
        string $inboxId,
        ChatMessage|null $cursor,
        int $limit,
    ): ScopedRecords {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->pageBefore($inboxId, $cursor)
            ->withSource()
            ->limit($limit));
    }

    /**
     * The inbox's chat items for these entries or messages, with their sources.
     *
     * @param  list<string>  $entryIds
     * @param  list<string>  $messageIds
     * @return ScopedRecords<ChatMessage, ChatMessageResolver<ChatMessage> & RecordResolver<ChatMessage>, ChatMessageResolver<Option<ChatMessage>> & OptionResolver<ChatMessage>, ChatMessageResolver<Collection<int, ChatMessage>> & CollectionResolver<ChatMessage>, ChatMessageResolver<LengthAwarePaginator<int, ChatMessage>> & PaginatorResolver<ChatMessage>>
     */
    protected static function scopeEntriesOrMessagesIn(
        string $inboxId,
        array $entryIds,
        array $messageIds,
    ): ScopedRecords {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofInbox($inboxId)
            ->entriesOrMessages($entryIds, $messageIds)
            ->withSource()
            ->limit(count($entryIds) + count($messageIds)));
    }

    /**
     * The ids of the newest questions asked in these inboxes, at most this many.
     *
     * @param  list<string>  $inboxIds
     * @return ChatMessageResolver<list<string>>
     */
    protected static function scopeNewestQuestionSourceIds(array $inboxIds, int $limit): self
    {
        return new self(
            static fn (JournalBuilder $query) => self::readNewestQuestionSourceIds($query, $inboxIds, $limit),
        );
    }

    /**
     * @param  JournalBuilder<ChatMessage>  $query
     * @param  list<string>  $inboxIds
     * @return list<string>
     */
    private static function readNewestQuestionSourceIds(JournalBuilder $query, array $inboxIds, int $limit): array
    {
        $questions = $query->ofInboxes($inboxIds)->ofType(ChatMessageType::Question)->newestCreatedFirst();
        $newest = $questions->limit($limit);

        return self::idsOf($newest->pluck('source_id')->all());
    }
}
