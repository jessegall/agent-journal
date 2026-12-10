<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Notifications;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Notifications\Models\NotificationScope;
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
 * The NotificationScope records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NotificationScope>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method NotificationScopeResolver<T> byId(string $id)
 * @method NotificationScopeResolver<T> byIds(list<string> $ids)
 * @method NotificationScopeResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method NotificationScopeResolver<T> ignoringMissing()
 * @method NotificationScopeResolver<T> pendingMarkAll()
 * @method NotificationScopeResolver<T> ofRecipient(string $key, ActorReference $recipient)
 * @method NotificationScopeResolver<T> ofUsers()
 * @method NotificationScopeResolver<T> createdBefore(CarbonImmutable $moment)
 * @method NotificationScopeResolver<T> createdAfter(CarbonImmutable $moment)
 * @method NotificationScopeResolver<T> oldestFirst()
 * @method NotificationScopeResolver<T> newestFirst()
 * @method NotificationScopeResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class NotificationScopeResolver extends ModelResolver
{
    /**
     * @return class-string<NotificationScope>
     */
    public static function modelClass(): string
    {
        return NotificationScope::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return NotificationScopeResolver<NotificationScope>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return NotificationScopeResolver<Option<NotificationScope>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return NotificationScopeResolver<Collection<int, NotificationScope>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return NotificationScopeResolver<LengthAwarePaginator<int, NotificationScope>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
