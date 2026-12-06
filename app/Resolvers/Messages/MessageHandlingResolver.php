<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Actors\ActorReference;
use App\Messages\Models\MessageHandling;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Messages\Generated\MessageHandlingResolverMakers;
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
 * The MessageHandling records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in MessageHandlingResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<MessageHandling>
 *
 * @method static ScopedRecords<MessageHandling, MessageHandlingResolver<MessageHandling> & RecordResolver<MessageHandling>, MessageHandlingResolver<Option<MessageHandling>> & OptionResolver<MessageHandling>, MessageHandlingResolver<Collection<int, MessageHandling>> & CollectionResolver<MessageHandling>, MessageHandlingResolver<LengthAwarePaginator<int, MessageHandling>> & PaginatorResolver<MessageHandling>> ofReader(string $messageId, ActorReference $reader)
 */
class MessageHandlingResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use MessageHandlingResolverMakers<T>
     */
    use MessageHandlingResolverMakers;

    /**
     * The reader's grant of the message; none before one was made.
     *
     * @return ScopedRecords<MessageHandling, MessageHandlingResolver<MessageHandling> & RecordResolver<MessageHandling>, MessageHandlingResolver<Option<MessageHandling>> & OptionResolver<MessageHandling>, MessageHandlingResolver<Collection<int, MessageHandling>> & CollectionResolver<MessageHandling>, MessageHandlingResolver<LengthAwarePaginator<int, MessageHandling>> & PaginatorResolver<MessageHandling>>
     */
    protected static function scopeOfReader(string $messageId, ActorReference $reader): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofMessage($messageId)->ofReader($reader));
    }
}
