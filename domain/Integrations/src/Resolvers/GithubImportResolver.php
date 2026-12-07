<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @method GithubImportResolver<GithubImport> one(string $id)
 * @method GithubImportResolver<Option<GithubImport>> option(string $id)
 * @method GithubImportResolver collection(string ...$ids)
 * @method GithubImportResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection latestFor(ActorReference $owner)
 * @method ScopedRecordSelection cloningByDigest(string $credentialDigest)
 * @method GithubImportResolver<list<string>> reservedExports(ActorReference $owner, list $ids)
 *
 * @phpstan-method GithubImportResolver<Collection<int, GithubImport>> collection(string ...$ids)
 * @phpstan-method GithubImportResolver<LengthAwarePaginator<int, GithubImport>> paginator(RecordPage $page, string ...$ids)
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
}
