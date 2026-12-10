<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\Concerns\NotificationScopeResolverIdeSupport;
use App\Resolvers\Notifications\Scopes\NotificationScopeResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The NotificationScope records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NotificationScope>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static NotificationScopeResolver<NotificationScope> one(string $id)
 * @method static NotificationScopeResolver<Option<NotificationScope>> option(string $id)
 * @method static NotificationScopeResolver<Collection<int, NotificationScope>> collection(string|iterable ...$ids)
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
}
