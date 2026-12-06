<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Chat\Models\MessagePin;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The MessagePin records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, MessagePin>
 *
 * @method MessagePinResolver one(string $id)
 * @method MessagePinResolver option(string $id)
 * @method MessagePinResolver collection(string ...$ids)
 * @method MessagePinResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection ownedForMessage(ActorReference $owner, string $inboxId, string $messageId)
 * @method ScopedRecordSelection newestOwned(ActorReference $owner, int $limit)
 */
class MessagePinResolver extends ModelResolver
{
    /**
     * @return class-string<MessagePin>
     */
    public static function modelClass(): string
    {
        return MessagePin::class;
    }

    /**
     * The owner's pin of the message; none before it.
     *
     * @return ScopedRecordSelection<MessagePin>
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
     * @return ScopedRecordSelection<MessagePin>
     */
    protected static function scopeNewestOwned(ActorReference $owner, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ownedBy($owner)
            ->newestPinnedFirst()
            ->limit($limit));
    }
}
