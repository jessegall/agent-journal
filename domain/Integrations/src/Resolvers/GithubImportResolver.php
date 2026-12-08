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
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\Scopes\GithubImportResolverScopes;
use Exception;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The GithubImport records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GithubImport>
 */
class GithubImportResolver extends ModelResolver
{
    use GithubImportResolverScopes;

    /**
     * @return class-string<GithubImport>
     */
    public static function modelClass(): string
    {
        return GithubImport::class;
    }

    /**
     * The GithubImport of the id; a missing one is refused by name.
     *
     * @return GithubImportResolver<GithubImport>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The GithubImport of the id, or none.
     *
     * @return GithubImportResolver<Option<GithubImport>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every GithubImport of the ids, in key order; a missing one is refused by name.
     *
     * @return GithubImportResolver<Collection<int, GithubImport>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * An import that is gone was cleaned up after its clone ended.
     */
    protected static function missing(string $id): Exception
    {
        return GithubImportRefused::ended($id);
    }

    /**
     * The GithubImport records named latestOf.
     *
     * @return ScopedRecordSelection<GithubImport>
     */
    public static function latestFor(ActorReference $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner)->newestFirst());
    }

    /**
     * The clone running with the credential of this digest, whoever asked for it.
     *
     * @return ScopedRecordSelection<GithubImport>
     */
    public static function cloningByDigest(string $credentialDigest): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->acrossActors()
            ->cloningWith($credentialDigest));
    }

    /**
     * The exports among these that the owner's imports have reserved.
     *
     * @param  list<string>  $ids
     * @return GithubImportResolver<list<string>>
     */
    public static function reservedExports(ActorReference $owner, array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readReservedExports($query, $owner, $ids));
    }

    /**
     * @param  JournalBuilder<GithubImport>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readReservedExports(JournalBuilder $query, ActorReference $owner, array $ids): array
    {
        $exports = $query->ownedBy($owner)->pendingExports($ids)->pluck('export_id')->all();

        $unique = array_unique($exports);

        return array_values($unique);
    }
}
