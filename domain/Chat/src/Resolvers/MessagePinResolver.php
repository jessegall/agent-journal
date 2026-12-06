<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Chat\Models\MessagePin;
use Domain\Chat\Resolvers\Generated\MessagePinResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The MessagePin records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in MessagePinResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<MessagePin>
 *
 * @method static MessagePinResolver<MessagePin> & RecordResolver<MessagePin> oneById(string $id)
 * @method static MessagePinResolver<Option<MessagePin>> & OptionResolver<MessagePin> optionalById(string $id)
 * @method static MessagePinResolver<Collection<int, MessagePin>> & CollectionResolver<MessagePin> manyById(string ...$ids)
 * @method static MessagePinResolver<LengthAwarePaginator<int, MessagePin>> & PaginatorResolver<MessagePin> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<MessagePin, MessagePinResolver<MessagePin> & RecordResolver<MessagePin>, MessagePinResolver<Option<MessagePin>> & OptionResolver<MessagePin>, MessagePinResolver<Collection<int, MessagePin>> & CollectionResolver<MessagePin>, MessagePinResolver<LengthAwarePaginator<int, MessagePin>> & PaginatorResolver<MessagePin>> ownedForMessage(ActorReference $owner, string $inboxId, string $messageId)
 * @method static ScopedRecordSelection<MessagePin, MessagePinResolver<MessagePin> & RecordResolver<MessagePin>, MessagePinResolver<Option<MessagePin>> & OptionResolver<MessagePin>, MessagePinResolver<Collection<int, MessagePin>> & CollectionResolver<MessagePin>, MessagePinResolver<LengthAwarePaginator<int, MessagePin>> & PaginatorResolver<MessagePin>> newestOwned(ActorReference $owner, int $limit)
 */
class MessagePinResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use MessagePinResolverMakers<T>
     */
    use MessagePinResolverMakers;

    /**
     * The owner's pin of the message; none before it.
     *
     * @return ScopedRecordSelection<MessagePin, MessagePinResolver<MessagePin> & RecordResolver<MessagePin>, MessagePinResolver<Option<MessagePin>> & OptionResolver<MessagePin>, MessagePinResolver<Collection<int, MessagePin>> & CollectionResolver<MessagePin>, MessagePinResolver<LengthAwarePaginator<int, MessagePin>> & PaginatorResolver<MessagePin>>
     */
    protected static function scopeOwnedForMessage(
        ActorReference $owner,
        string $inboxId,
        string $messageId,
    ): ScopedRecordSelection {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ownedBy($owner)
            ->ofMessage($inboxId, $messageId));
    }

    /**
     * The owner's pins, newest first, at most this many.
     *
     * @return ScopedRecordSelection<MessagePin, MessagePinResolver<MessagePin> & RecordResolver<MessagePin>, MessagePinResolver<Option<MessagePin>> & OptionResolver<MessagePin>, MessagePinResolver<Collection<int, MessagePin>> & CollectionResolver<MessagePin>, MessagePinResolver<LengthAwarePaginator<int, MessagePin>> & PaginatorResolver<MessagePin>>
     */
    protected static function scopeNewestOwned(ActorReference $owner, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ownedBy($owner)
            ->newestPinnedFirst()
            ->limit($limit));
    }
}
