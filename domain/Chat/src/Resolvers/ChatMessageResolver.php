<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Messages\Models\Message;
use App\Records\Contracts\AuthoredModel;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ChatMessage;
use Domain\Questions\Dtos\QuestionNotificationKey;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ChatMessage records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ChatMessage>
 */
class ChatMessageResolver extends ModelResolver
{
    /**
     * @return class-string<ChatMessage>
     */
    public static function modelClass(): string
    {
        return ChatMessage::class;
    }

    /**
     * The ChatMessage of the id; a missing one is refused by name.
     *
     * @return ChatMessageResolver<ChatMessage>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ChatMessage of the id, or none.
     *
     * @return ChatMessageResolver<Option<ChatMessage>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ChatMessage of the ids, in key order; a missing one is refused by name.
     *
     * @return ChatMessageResolver<Collection<int, ChatMessage>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The entry that shows the source, or none while it is not recorded yet.
     *
     * @return ScopedRecordSelection<ChatMessage>
     */
    public static function forSource(AuthoredModel $source): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forSource($source));
    }

    /**
     * The entry that shows the message, or none while it is not recorded yet.
     *
     * @return ScopedRecordSelection<ChatMessage>
     */
    public static function forMessage(string $messageId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->forSourceKey(Message::linkType(), $messageId));
    }

    /**
     * The card that shows the question, or none while it is not recorded yet.
     *
     * @return ScopedRecordSelection<ChatMessage>
     */
    public static function forQuestion(string $questionId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->forSourceKey(QuestionNotificationKey::target(), $questionId));
    }

    /**
     * The inbox's newest entry, locked so the next entry's group is worked out from it alone; none in an empty inbox.
     *
     * @return ScopedRecordSelection<ChatMessage>
     */
    public static function newestInInbox(string $inboxId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->newestInInbox($inboxId));
    }

    /**
     * Whether the entry is still in the inbox's chat.
     *
     * @return ChatMessageResolver<bool>
     */
    public static function isInInbox(string $inboxId, string $entryId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsInInbox($query, $inboxId, $entryId));
    }

    /**
     * @param  JournalBuilder<ChatMessage>  $query
     */
    private static function readIsInInbox(JournalBuilder $query, string $inboxId, string $entryId): bool
    {
        return $query->forInbox($inboxId)->whereKey($entryId)->exists();
    }

    /**
     * The inbox's chat entry with this id.
     *
     * @return ScopedRecordSelection<ChatMessage>
     */
    public static function inInboxWithId(string $inboxId, string $entryId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forInbox($inboxId)->whereKey($entryId));
    }

    /**
     * The inbox's chat entry with this id, with its source.
     *
     * @return ScopedRecordSelection<ChatMessage>
     */
    public static function inInboxWithIdAndSource(string $inboxId, string $entryId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->forInbox($inboxId)
            ->withSource()
            ->whereKey($entryId));
    }

    /**
     * The chat items after the cursor, with their sources, at most this many.
     *
     * @return ScopedRecordSelection<ChatMessage>
     */
    public static function pageAfterWithSource(ChatMessage $cursor, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->pageAfter($cursor)
            ->withSource()
            ->limit($limit));
    }

    /**
     * The inbox's chat items before the cursor, or the newest, with their sources, at most this many.
     *
     * @return ScopedRecordSelection<ChatMessage>
     */
    public static function pageBeforeWithSource(
        string $inboxId,
        ChatMessage|null $cursor,
        int $limit,
    ): ScopedRecordSelection {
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
     * @return ScopedRecordSelection<ChatMessage>
     */
    public static function entriesOrMessagesIn(
        string $inboxId,
        array $entryIds,
        array $messageIds,
    ): ScopedRecordSelection {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->forInbox($inboxId)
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
    public static function newestQuestionSourceIds(array $inboxIds, int $limit): self
    {
        return self::reading(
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
        $questions = $query->forInboxes($inboxIds)->ofType(ChatMessageType::Question)->newestCreatedFirst();
        $newest = $questions->limit($limit);

        return self::idsOf($newest->pluck('source_id')->all());
    }
}
