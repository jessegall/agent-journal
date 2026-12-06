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
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\Generated\GithubImportResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The GithubImport records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in GithubImportResolverMakers, which make:resolver rewrites.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<GithubImport>
 */
class GithubImportResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use GithubImportResolverMakers<T>
     */
    use GithubImportResolverMakers;

    /**
     * The GithubImport records named latestOf.
     *
     * @return ScopedRecords<GithubImport, GithubImportResolver<GithubImport> & RecordResolver<GithubImport>, GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>, GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>, GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>>
     */
    public static function latestOf(ActorReference $owner): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner)->newestFirst());
    }

    /**
     * The GithubImport records named latestForRepository.
     *
     * @return ScopedRecords<GithubImport, GithubImportResolver<GithubImport> & RecordResolver<GithubImport>, GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>, GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>, GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>>
     */
    public static function latestForRepository(ActorReference $owner, string $repositoryId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner)->ofRepository($repositoryId)->newestFirst()->locked());
    }

    /**
     * The GithubImport records named ofAnyone.
     *
     * @return ScopedRecords<GithubImport, GithubImportResolver<GithubImport> & RecordResolver<GithubImport>, GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>, GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>, GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>>
     */
    public static function ofAnyone(string $importId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->whereKey($importId)->locked());
    }

    /**
     * The clone running with the credential of this digest, whoever asked for it.
     *
     * @return ScopedRecords<GithubImport, GithubImportResolver<GithubImport> & RecordResolver<GithubImport>, GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>, GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>, GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>>
     */
    public static function cloningByDigest(string $credentialDigest): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->cloningWith($credentialDigest));
    }
}
