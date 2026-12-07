<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The IntegrationAccount records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, IntegrationAccount>
 *
 * @method IntegrationAccountResolver<IntegrationAccount> one(string $id)
 * @method IntegrationAccountResolver<Option<IntegrationAccount>> option(string $id)
 * @method IntegrationAccountResolver collection(string ...$ids)
 * @method IntegrationAccountResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection githubFor(ActorReference $owner)
 *
 * @phpstan-method IntegrationAccountResolver<Collection<int, IntegrationAccount>> collection(string ...$ids)
 * @phpstan-method IntegrationAccountResolver<LengthAwarePaginator<int, IntegrationAccount>> paginator(RecordPage $page, string ...$ids)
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

    /**
     * The owner's GitHub account, when one is connected.
     *
     * @return ScopedRecordSelection<IntegrationAccount>
     */
    protected static function scopeGithubFor(ActorReference $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner)->of(IntegrationProvider::Github));
    }
}
