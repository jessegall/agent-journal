<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Messages\Contracts\MessageParticipant;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Messages\Models\Message;
use App\Messages\Models\MessageReadEntry;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The MessageReadEntry records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, MessageReadEntry>
 *
 * @method MessageReadEntryResolver one(string $id)
 * @method MessageReadEntryResolver option(string $id)
 * @method MessageReadEntryResolver collection(string ...$ids)
 * @method MessageReadEntryResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forReader(Message $message, MessageSender&MessageReceiver $reader)
 * @method MessageReadEntryResolver messageIdsReadBy(MessageParticipant $reader, list $ids)
 * @method MessageReadEntryResolver messageIdsReadByOthers(MessageParticipant $reader, list $ids)
 * @method ScopedRecordSelection forMessages(list $ids)
 */
class MessageReadEntryResolver extends ModelResolver
{
    /**
     * @return class-string<MessageReadEntry>
     */
    public static function modelClass(): string
    {
        return MessageReadEntry::class;
    }

    /**
     * The reader's entry for the message; none before the first read.
     *
     * @return ScopedRecordSelection<MessageReadEntry>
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
     * @return ScopedRecordSelection<MessageReadEntry>
     */
    protected static function scopeForMessages(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofMessages($ids)
            ->select(['message_id', 'reader_type', 'reader_id']));
    }
}
