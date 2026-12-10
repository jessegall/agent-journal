<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Projects;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProjectExportAttempt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProjectExportAttempt>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ProjectExportAttemptResolver<T> byId(string $id)
 * @method ProjectExportAttemptResolver<T> byIds(list<string> $ids)
 * @method ProjectExportAttemptResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ProjectExportAttemptResolver<T> ignoringMissing()
 * @method ProjectExportAttemptResolver<T> waitingOn(string $codeDigest)
 * @method ProjectExportAttemptResolver<T> waitingOnCodeOfAnyActor(string $digest)
 * @method ProjectExportAttemptResolver<T> openBatch()
 * @method ProjectExportAttemptResolver<T> newestFirst()
 * @method ProjectExportAttemptResolver<T> reportedWith(string $codeDigest)
 * @method ProjectExportAttemptResolver<T> acrossActors()
 * @method ProjectExportAttemptResolver<T> ownedBy(ActorReference $actor)
 * @method ProjectExportAttemptResolver<T> byActor(ActorReference $actor)
 * @method ProjectExportAttemptResolver<T> acrossOwners()
 * @method ProjectExportAttemptResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ProjectExportAttemptResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ProjectExportAttemptResolver<T> oldestFirst()
 * @method ProjectExportAttemptResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class ProjectExportAttemptResolver extends ModelResolver
{
    /**
     * @return class-string<ProjectExportAttempt>
     */
    public static function modelClass(): string
    {
        return ProjectExportAttempt::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ProjectExportAttemptResolver<ProjectExportAttempt>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ProjectExportAttemptResolver<Option<ProjectExportAttempt>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProjectExportAttemptResolver<LengthAwarePaginator<int, ProjectExportAttempt>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * A request that is not there has ended: its folder was confirmed, refused or given up.
     */
    protected static function missing(string $id): Exception
    {
        return ProjectFolderRefused::attemptEnded();
    }

    /**
     * The acting owner's newest request that still waits, which the Projects page shows.
     *
     * @return ProjectExportAttemptResolver<ProjectExportAttempt|null>
     */
    public static function liveForActor(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLiveForActor($query));
    }

    /**
     * @param  JournalBuilder<ProjectExportAttempt>  $query
     */
    private static function readLiveForActor(JournalBuilder $query): ProjectExportAttempt|null
    {
        $newest = $query->newestFirst()->first();

        if (self::isLiveAttempt($newest)) {
            return $newest;
        }

        return null;
    }

    /** @phpstan-assert-if-true !=null $attempt */
    private static function isLiveAttempt(ProjectExportAttempt|null $attempt = null): bool
    {
        return $attempt !== null && $attempt->isLive();
    }
}
