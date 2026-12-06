<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Integrations\Models\GithubImport;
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
 * @method GithubImportResolver one(string $id)
 * @method GithubImportResolver option(string $id)
 * @method GithubImportResolver collection(string ...$ids)
 * @method GithubImportResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection latestFor(ActorReference $owner)
 * @method ScopedRecordSelection latestForRepository(ActorReference $owner, string $repositoryId)
 * @method ScopedRecordSelection forAnyoneWithId(string $importId)
 * @method ScopedRecordSelection cloningByDigest(string $credentialDigest)
 * @method GithubImportResolver reservedExports(ActorReference $owner, list $ids)
 * @method GithubImportResolver ownedByWithId(ActorReference $owner, string $importId)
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
     * The GithubImport records named latestOf.
     *
     * @return ScopedRecordSelection<GithubImport>
     */
    protected static function scopeLatestFor(ActorReference $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner)->newestFirst());
    }

    /**
     * The GithubImport records named latestForRepository.
     *
     * @return ScopedRecordSelection<GithubImport>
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
     * @return ScopedRecordSelection<GithubImport>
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
     * @return ScopedRecordSelection<GithubImport>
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
