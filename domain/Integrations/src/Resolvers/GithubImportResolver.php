<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\Concerns\GithubImportResolverIdeSupport;
use Domain\Integrations\Resolvers\Scopes\GithubImportResolverScopes;
use Exception;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The GithubImport records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GithubImport>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static GithubImportResolver<GithubImport> one(string $id)
 * @method static GithubImportResolver<Option<GithubImport>> option(string $id)
 * @method static GithubImportResolver<Collection<int, GithubImport>> collection(string|iterable ...$ids)
 * @method GithubImportResolver<T> byId(string $id)
 * @method GithubImportResolver<T> byIds(list<string> $ids)
 * @method GithubImportResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method GithubImportResolver<T> ignoringMissing()
 * @method GithubImportResolver<T> newestFirst()
 * @method GithubImportResolver<T> ofRepository(string $repositoryId)
 * @method GithubImportResolver<T> pendingExports(string|list<string> ...$ids)
 * @method GithubImportResolver<T> anyCloningWith(string $credentialDigest)
 * @method GithubImportResolver<T> acrossActors()
 * @method GithubImportResolver<T> ownedBy(ActorReference $actor)
 * @method GithubImportResolver<T> byActor(ActorReference $actor)
 * @method GithubImportResolver<T> acrossOwners()
 * @method GithubImportResolver<T> createdBefore(CarbonImmutable $moment)
 * @method GithubImportResolver<T> createdAfter(CarbonImmutable $moment)
 * @method GithubImportResolver<T> oldestFirst()
 * @method GithubImportResolver<T> updatedSince(CarbonImmutable $moment)
 */
class GithubImportResolver extends ModelResolver
{
    /**
     * @return class-string<GithubImport>
     */
    public static function modelClass(): string
    {
        return GithubImport::class;
    }
    /**
     * An import that is gone was cleaned up after its clone ended.
     */
    protected static function missing(string $id): Exception
    {
        return GithubImportRefused::ended($id);
    }
}
