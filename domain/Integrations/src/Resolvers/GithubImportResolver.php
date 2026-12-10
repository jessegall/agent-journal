<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Models\GithubImport;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The GithubImport records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GithubImport>
 *
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return GithubImportResolver<GithubImport>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return GithubImportResolver<Option<GithubImport>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return GithubImportResolver<Collection<int, GithubImport>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return GithubImportResolver<LengthAwarePaginator<int, GithubImport>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * An import that is gone was cleaned up after its clone ended.
     */
    protected static function missing(string $id): Exception
    {
        return GithubImportRefused::ended($id);
    }
}
