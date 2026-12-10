<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Notifications;

use App\Deprecated\Notifications\Models\NotificationOccurrence;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The NotificationOccurrence records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NotificationOccurrence>
 *
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return NotificationOccurrenceResolver<NotificationOccurrence>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return NotificationOccurrenceResolver<Option<NotificationOccurrence>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return NotificationOccurrenceResolver<Collection<int, NotificationOccurrence>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return NotificationOccurrenceResolver<LengthAwarePaginator<int, NotificationOccurrence>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
