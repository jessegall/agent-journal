<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\Generated\IntegrationAccountResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The IntegrationAccount records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in IntegrationAccountResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<IntegrationAccount>
 *
 * @method static ScopedRecords<IntegrationAccount, IntegrationAccountResolver<IntegrationAccount> & RecordResolver<IntegrationAccount>, IntegrationAccountResolver<Option<IntegrationAccount>> & OptionResolver<IntegrationAccount>, IntegrationAccountResolver<Collection<int, IntegrationAccount>> & CollectionResolver<IntegrationAccount>, IntegrationAccountResolver<LengthAwarePaginator<int, IntegrationAccount>> & PaginatorResolver<IntegrationAccount>> githubOf(ActorReference $owner)
 */
class IntegrationAccountResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use IntegrationAccountResolverMakers<T>
     */
    use IntegrationAccountResolverMakers;

    /**
     * The owner's GitHub account, when one is connected.
     *
     * @return ScopedRecords<IntegrationAccount, IntegrationAccountResolver<IntegrationAccount> & RecordResolver<IntegrationAccount>, IntegrationAccountResolver<Option<IntegrationAccount>> & OptionResolver<IntegrationAccount>, IntegrationAccountResolver<Collection<int, IntegrationAccount>> & CollectionResolver<IntegrationAccount>, IntegrationAccountResolver<LengthAwarePaginator<int, IntegrationAccount>> & PaginatorResolver<IntegrationAccount>>
     */
    protected static function scopeGithubOf(ActorReference $owner): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner)->of(IntegrationProvider::Github));
    }
}
