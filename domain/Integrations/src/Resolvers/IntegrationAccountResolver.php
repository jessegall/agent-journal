<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\Concerns\IntegrationAccountResolverIdeSupport;
use Domain\Integrations\Resolvers\Scopes\IntegrationAccountResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Domain\Integrations\Enums\IntegrationProvider;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The IntegrationAccount records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, IntegrationAccount>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static IntegrationAccountResolver<IntegrationAccount> one(string $id)
 * @method static IntegrationAccountResolver<Option<IntegrationAccount>> option(string $id)
 * @method static IntegrationAccountResolver<Collection<int, IntegrationAccount>> collection(string|iterable ...$ids)
 * @method IntegrationAccountResolver<T> byId(string $id)
 * @method IntegrationAccountResolver<T> byIds(list<string> $ids)
 * @method IntegrationAccountResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method IntegrationAccountResolver<T> ignoringMissing()
 * @method IntegrationAccountResolver<T> of(IntegrationProvider $provider)
 * @method IntegrationAccountResolver<T> acrossActors()
 * @method IntegrationAccountResolver<T> ownedBy(ActorReference $actor)
 * @method IntegrationAccountResolver<T> byActor(ActorReference $actor)
 * @method IntegrationAccountResolver<T> acrossOwners()
 * @method IntegrationAccountResolver<T> createdBefore(CarbonImmutable $moment)
 * @method IntegrationAccountResolver<T> createdAfter(CarbonImmutable $moment)
 * @method IntegrationAccountResolver<T> oldestFirst()
 * @method IntegrationAccountResolver<T> newestFirst()
 * @method IntegrationAccountResolver<T> updatedSince(CarbonImmutable $moment)
 */
class IntegrationAccountResolver extends ModelResolver
{
    /**
     * @return class-string<IntegrationAccount>
     */
    public static function modelClass(): string
    {
        return IntegrationAccount::class;
    }
}
