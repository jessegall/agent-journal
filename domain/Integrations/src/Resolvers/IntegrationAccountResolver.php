<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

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
 * @implements SubjectResolver<IntegrationAccount>
 *
 * @method static IntegrationAccountResolver<IntegrationAccount> & RecordResolver<IntegrationAccount> oneById(string $id)
 * @method static IntegrationAccountResolver<Option<IntegrationAccount>> & OptionResolver<IntegrationAccount> optionalById(string $id)
 * @method static IntegrationAccountResolver<Collection<int, IntegrationAccount>> & CollectionResolver<IntegrationAccount> manyById(string ...$ids)
 * @method static IntegrationAccountResolver<LengthAwarePaginator<int, IntegrationAccount>> & PaginatorResolver<IntegrationAccount> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<IntegrationAccount, IntegrationAccountResolver<IntegrationAccount> & RecordResolver<IntegrationAccount>, IntegrationAccountResolver<Option<IntegrationAccount>> & OptionResolver<IntegrationAccount>, IntegrationAccountResolver<Collection<int, IntegrationAccount>> & CollectionResolver<IntegrationAccount>, IntegrationAccountResolver<LengthAwarePaginator<int, IntegrationAccount>> & PaginatorResolver<IntegrationAccount>> githubFor(ActorReference $owner)
 */
class IntegrationAccountResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use IntegrationAccountResolverMakers<T>
     */
    use IntegrationAccountResolverMakers;

    /**
     * The owner's GitHub account, when one is connected.
     *
     * @return ScopedRecordSelection<IntegrationAccount, IntegrationAccountResolver<IntegrationAccount> & RecordResolver<IntegrationAccount>, IntegrationAccountResolver<Option<IntegrationAccount>> & OptionResolver<IntegrationAccount>, IntegrationAccountResolver<Collection<int, IntegrationAccount>> & CollectionResolver<IntegrationAccount>, IntegrationAccountResolver<LengthAwarePaginator<int, IntegrationAccount>> & PaginatorResolver<IntegrationAccount>>
     */
    protected static function scopeGithubFor(ActorReference $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner)->of(IntegrationProvider::Github));
    }
}
