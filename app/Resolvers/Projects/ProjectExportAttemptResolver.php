<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Models\Support\JournalBuilder;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\Concerns\ProjectExportAttemptResolverIdeSupport;
use App\Resolvers\Projects\Scopes\ProjectExportAttemptResolverScopes;
use App\Support\Resolver\ModelResolver;
use Exception;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The ProjectExportAttempt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProjectExportAttempt>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ProjectExportAttemptResolver<ProjectExportAttempt> one(string $id)
 * @method static ProjectExportAttemptResolver<Option<ProjectExportAttempt>> option(string $id)
 * @method static ProjectExportAttemptResolver<Collection<int, ProjectExportAttempt>> collection(string|iterable ...$ids)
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
