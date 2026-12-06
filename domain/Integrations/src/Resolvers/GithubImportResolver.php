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
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\Generated\GithubImportResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The GithubImport records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in GithubImportResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<GithubImport>
 *
 * @method static GithubImportResolver<GithubImport> & RecordResolver<GithubImport> oneById(string $id)
 * @method static GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport> optionalById(string $id)
 * @method static GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport> manyById(string ...$ids)
 * @method static GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<GithubImport, GithubImportResolver<GithubImport> & RecordResolver<GithubImport>, GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>, GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>, GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>> latestFor(ActorReference $owner)
 * @method static ScopedRecordSelection<GithubImport, GithubImportResolver<GithubImport> & RecordResolver<GithubImport>, GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>, GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>, GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>> latestForRepository(ActorReference $owner, string $repositoryId)
 * @method static ScopedRecordSelection<GithubImport, GithubImportResolver<GithubImport> & RecordResolver<GithubImport>, GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>, GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>, GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>> forAnyoneWithId(string $importId)
 * @method static ScopedRecordSelection<GithubImport, GithubImportResolver<GithubImport> & RecordResolver<GithubImport>, GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>, GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>, GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>> cloningByDigest(string $credentialDigest)
 * @method static GithubImportResolver<list<string>> reservedExports(ActorReference $owner, list<string> $ids)
 * @method static GithubImportResolver<GithubImport> ownedByWithId(ActorReference $owner, string $importId)
 */
class GithubImportResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use GithubImportResolverMakers<T>
     */
    use GithubImportResolverMakers;

    /**
     * The GithubImport records named latestOf.
     *
     * @return ScopedRecordSelection<GithubImport, GithubImportResolver<GithubImport> & RecordResolver<GithubImport>, GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>, GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>, GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>>
     */
    protected static function scopeLatestFor(ActorReference $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner)->newestFirst());
    }

    /**
     * The GithubImport records named latestForRepository.
     *
     * @return ScopedRecordSelection<GithubImport, GithubImportResolver<GithubImport> & RecordResolver<GithubImport>, GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>, GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>, GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>>
     */
    protected static function scopeLatestForRepository(ActorReference $owner, string $repositoryId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ownedBy($owner)
            ->ofRepository($repositoryId)
            ->newestFirst()
            ->locked());
    }

    /**
     * The GithubImport records named ofAnyone.
     *
     * @return ScopedRecordSelection<GithubImport, GithubImportResolver<GithubImport> & RecordResolver<GithubImport>, GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>, GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>, GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>>
     */
    protected static function scopeForAnyoneWithId(string $importId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->acrossActors()
            ->whereKey($importId)
            ->locked());
    }

    /**
     * The clone running with the credential of this digest, whoever asked for it.
     *
     * @return ScopedRecordSelection<GithubImport, GithubImportResolver<GithubImport> & RecordResolver<GithubImport>, GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>, GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>, GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>>
     */
    protected static function scopeCloningByDigest(string $credentialDigest): ScopedRecordSelection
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
    protected static function scopeReservedExports(ActorReference $owner, array $ids): self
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

    /**
     * The owner's import with this id, locked.
     *
     * @return GithubImportResolver<GithubImport>
     */
    protected static function scopeOwnedByWithId(ActorReference $owner, string $importId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOwnedByWithId($query, $owner, $importId));
    }

    /**
     * @param  JournalBuilder<GithubImport>  $query
     */
    private static function readOwnedByWithId(JournalBuilder $query, ActorReference $owner, string $importId): GithubImport
    {
        return $query->ownedBy($owner)->whereKey($importId)->firstOrFail();
    }
}
