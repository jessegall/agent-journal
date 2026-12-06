<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Messages\Models\Message;
use App\Messages\Models\MessageReadEntry;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Messages\Generated\MessageReadEntryResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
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
 * @implements ResolvesRecordsContract<MessageReadEntry>
 *
 * @method static ScopedRecords<MessageReadEntry, MessageReadEntryResolver<MessageReadEntry> & RecordResolver<MessageReadEntry>, MessageReadEntryResolver<Option<MessageReadEntry>> & OptionResolver<MessageReadEntry>, MessageReadEntryResolver<Collection<int, MessageReadEntry>> & CollectionResolver<MessageReadEntry>, MessageReadEntryResolver<LengthAwarePaginator<int, MessageReadEntry>> & PaginatorResolver<MessageReadEntry>> ofReader(Message $message, MessageSender&MessageReceiver $reader)
 */
class MessageReadEntryResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use MessageReadEntryResolverMakers<T>
     */
    use MessageReadEntryResolverMakers;

    /**
     * The reader's entry for the message; none before the first read.
     *
     * @return ScopedRecords<MessageReadEntry, MessageReadEntryResolver<MessageReadEntry> & RecordResolver<MessageReadEntry>, MessageReadEntryResolver<Option<MessageReadEntry>> & OptionResolver<MessageReadEntry>, MessageReadEntryResolver<Collection<int, MessageReadEntry>> & CollectionResolver<MessageReadEntry>, MessageReadEntryResolver<LengthAwarePaginator<int, MessageReadEntry>> & PaginatorResolver<MessageReadEntry>>
     */
    protected static function scopeOfReader(Message $message, MessageSender&MessageReceiver $reader): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofMessages([$message->id])->ofReader($reader));
    }
}
