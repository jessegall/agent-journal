<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Messages\Contracts\MessageParticipant;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Messages\Models\Message;
use App\Messages\Models\MessageReadEntry;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Messages\Generated\MessageReadEntryResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The MessageReadEntry records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in MessageReadEntryResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<MessageReadEntry>
 *
 * @method static MessageReadEntryResolver<MessageReadEntry> & RecordResolver<MessageReadEntry> oneById(string $id)
 * @method static MessageReadEntryResolver<Option<MessageReadEntry>> & OptionResolver<MessageReadEntry> optionalById(string $id)
 * @method static MessageReadEntryResolver<Collection<int, MessageReadEntry>> & CollectionResolver<MessageReadEntry> manyById(string ...$ids)
 * @method static MessageReadEntryResolver<LengthAwarePaginator<int, MessageReadEntry>> & PaginatorResolver<MessageReadEntry> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<MessageReadEntry, MessageReadEntryResolver<MessageReadEntry> & RecordResolver<MessageReadEntry>, MessageReadEntryResolver<Option<MessageReadEntry>> & OptionResolver<MessageReadEntry>, MessageReadEntryResolver<Collection<int, MessageReadEntry>> & CollectionResolver<MessageReadEntry>, MessageReadEntryResolver<LengthAwarePaginator<int, MessageReadEntry>> & PaginatorResolver<MessageReadEntry>> forReader(Message $message, MessageSender&MessageReceiver $reader)
 * @method static MessageReadEntryResolver<list<string>> messageIdsReadBy(MessageParticipant $reader, list<string> $ids)
 * @method static MessageReadEntryResolver<list<string>> messageIdsReadByOthers(MessageParticipant $reader, list<string> $ids)
 * @method static ScopedRecordSelection<MessageReadEntry, MessageReadEntryResolver<MessageReadEntry> & RecordResolver<MessageReadEntry>, MessageReadEntryResolver<Option<MessageReadEntry>> & OptionResolver<MessageReadEntry>, MessageReadEntryResolver<Collection<int, MessageReadEntry>> & CollectionResolver<MessageReadEntry>, MessageReadEntryResolver<LengthAwarePaginator<int, MessageReadEntry>> & PaginatorResolver<MessageReadEntry>> forMessages(list<string> $ids)
 */
class MessageReadEntryResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use MessageReadEntryResolverMakers<T>
     */
    use MessageReadEntryResolverMakers;

    /**
     * The reader's entry for the message; none before the first read.
     *
     * @return ScopedRecordSelection<MessageReadEntry, MessageReadEntryResolver<MessageReadEntry> & RecordResolver<MessageReadEntry>, MessageReadEntryResolver<Option<MessageReadEntry>> & OptionResolver<MessageReadEntry>, MessageReadEntryResolver<Collection<int, MessageReadEntry>> & CollectionResolver<MessageReadEntry>, MessageReadEntryResolver<LengthAwarePaginator<int, MessageReadEntry>> & PaginatorResolver<MessageReadEntry>>
     */
    protected static function scopeForReader(Message $message, MessageSender&MessageReceiver $reader): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofMessages([$message->id])
            ->ofReader($reader));
    }

    /**
     * Which of these messages the reader read.
     *
     * @param  list<string>  $ids
     * @return MessageReadEntryResolver<list<string>>
     */
    protected static function scopeMessageIdsReadBy(MessageParticipant $reader, array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readMessageIdsReadBy($query, $reader, $ids));
    }

    /**
     * @param  JournalBuilder<MessageReadEntry>  $query
     * @param  list<string>  $messageIds
     * @return list<string>
     */
    private static function readMessageIdsReadBy(
        JournalBuilder $query,
        MessageParticipant $reader,
        array $messageIds,
    ): array {
        $ids = $query->ofReader($reader)->ofMessages($messageIds)->pluck('message_id')->all();

        return self::idsOf($ids);
    }

    /**
     * Which of these messages another member read.
     *
     * @param  list<string>  $ids
     * @return MessageReadEntryResolver<list<string>>
     */
    protected static function scopeMessageIdsReadByOthers(MessageParticipant $reader, array $ids): self
    {
        return self::reading(
            static fn (JournalBuilder $query) => self::readMessageIdsReadByOthers($query, $reader, $ids),
        );
    }

    /**
     * @param  JournalBuilder<MessageReadEntry>  $query
     * @param  list<string>  $messageIds
     * @return list<string>
     */
    private static function readMessageIdsReadByOthers(
        JournalBuilder $query,
        MessageParticipant $reader,
        array $messageIds,
    ): array {
        $ids = $query->ofMessages($messageIds)->notOfReader($reader)->pluck('message_id')->all();

        return self::idsOf($ids);
    }

    /**
     * Who read these messages, with only the message and the reader.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<MessageReadEntry, MessageReadEntryResolver<MessageReadEntry> & RecordResolver<MessageReadEntry>, MessageReadEntryResolver<Option<MessageReadEntry>> & OptionResolver<MessageReadEntry>, MessageReadEntryResolver<Collection<int, MessageReadEntry>> & CollectionResolver<MessageReadEntry>, MessageReadEntryResolver<LengthAwarePaginator<int, MessageReadEntry>> & PaginatorResolver<MessageReadEntry>>
     */
    protected static function scopeForMessages(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofMessages($ids)
            ->select(['message_id', 'reader_type', 'reader_id']));
    }
}
