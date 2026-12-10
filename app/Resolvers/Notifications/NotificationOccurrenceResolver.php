<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Notifications\Models\NotificationOccurrence;
use App\Resolvers\Notifications\Concerns\NotificationOccurrenceResolverIdeSupport;
use App\Resolvers\Notifications\Scopes\NotificationOccurrenceResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The NotificationOccurrence records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NotificationOccurrence>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static NotificationOccurrenceResolver<NotificationOccurrence> one(string $id)
 * @method static NotificationOccurrenceResolver<Option<NotificationOccurrence>> option(string $id)
 * @method static NotificationOccurrenceResolver<Collection<int, NotificationOccurrence>> collection(string|iterable ...$ids)
 * @method NotificationOccurrenceResolver<T> byId(string $id)
 * @method NotificationOccurrenceResolver<T> byIds(list<string> $ids)
 * @method NotificationOccurrenceResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method NotificationOccurrenceResolver<T> ignoringMissing()
 * @method NotificationOccurrenceResolver<T> keyed(string $key)
 * @method NotificationOccurrenceResolver<T> createdBefore(CarbonImmutable $moment)
 * @method NotificationOccurrenceResolver<T> createdAfter(CarbonImmutable $moment)
 * @method NotificationOccurrenceResolver<T> oldestFirst()
 * @method NotificationOccurrenceResolver<T> newestFirst()
 * @method NotificationOccurrenceResolver<T> updatedSince(CarbonImmutable $moment)
 */
class NotificationOccurrenceResolver extends ModelResolver
{
    /**
     * @return class-string<NotificationOccurrence>
     */
    public static function modelClass(): string
    {
        return NotificationOccurrence::class;
    }
}
