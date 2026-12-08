<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\Scopes\IntegrationAccountResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The IntegrationAccount records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, IntegrationAccount>
 */
class IntegrationAccountResolver extends ModelResolver
{
    use IntegrationAccountResolverScopes;

    /**
     * @return class-string<IntegrationAccount>
     */
    public static function modelClass(): string
    {
        return IntegrationAccount::class;
    }

    /**
     * The IntegrationAccount of the id; a missing one is refused by name.
     *
     * @return IntegrationAccountResolver<IntegrationAccount>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The IntegrationAccount of the id, or none.
     *
     * @return IntegrationAccountResolver<Option<IntegrationAccount>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every IntegrationAccount of the ids, in key order; a missing one is refused by name.
     *
     * @return IntegrationAccountResolver<Collection<int, IntegrationAccount>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The owner's GitHub account, when one is connected.
     *
     * @return ScopedRecordSelection<IntegrationAccount>
     */
    public static function githubFor(ActorReference $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner)->of(IntegrationProvider::Github));
    }
}
