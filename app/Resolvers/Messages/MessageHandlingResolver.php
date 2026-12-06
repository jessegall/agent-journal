<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Actors\ActorReference;
use App\Messages\Models\MessageHandling;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Messages\Generated\MessageHandlingResolverMakers;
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
 * The MessageHandling records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in MessageHandlingResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<MessageHandling>
 *
 * @method static MessageHandlingResolver<MessageHandling> & RecordResolver<MessageHandling> oneById(string $id)
 * @method static MessageHandlingResolver<Option<MessageHandling>> & OptionResolver<MessageHandling> optionalById(string $id)
 * @method static MessageHandlingResolver<Collection<int, MessageHandling>> & CollectionResolver<MessageHandling> manyById(string ...$ids)
 * @method static MessageHandlingResolver<LengthAwarePaginator<int, MessageHandling>> & PaginatorResolver<MessageHandling> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<MessageHandling, MessageHandlingResolver<MessageHandling> & RecordResolver<MessageHandling>, MessageHandlingResolver<Option<MessageHandling>> & OptionResolver<MessageHandling>, MessageHandlingResolver<Collection<int, MessageHandling>> & CollectionResolver<MessageHandling>, MessageHandlingResolver<LengthAwarePaginator<int, MessageHandling>> & PaginatorResolver<MessageHandling>> forMessageAndReader(string $messageId, ActorReference $reader)
 */
class MessageHandlingResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use MessageHandlingResolverMakers<T>
     */
    use MessageHandlingResolverMakers;

    /**
     * The reader's grant of the message; none before one was made.
     *
     * @return ScopedRecordSelection<MessageHandling, MessageHandlingResolver<MessageHandling> & RecordResolver<MessageHandling>, MessageHandlingResolver<Option<MessageHandling>> & OptionResolver<MessageHandling>, MessageHandlingResolver<Collection<int, MessageHandling>> & CollectionResolver<MessageHandling>, MessageHandlingResolver<LengthAwarePaginator<int, MessageHandling>> & PaginatorResolver<MessageHandling>>
     */
    protected static function scopeForMessageAndReader(string $messageId, ActorReference $reader): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofMessage($messageId)->ofReader($reader));
    }
}
