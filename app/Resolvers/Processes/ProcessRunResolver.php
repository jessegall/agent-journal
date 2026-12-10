<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Models\Support\JournalBuilder;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\Concerns\ProcessRunResolverIdeSupport;
use App\Resolvers\Processes\Scopes\ProcessRunResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The ProcessRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProcessRun>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ProcessRunResolver<ProcessRun> one(string $id)
 * @method static ProcessRunResolver<Option<ProcessRun>> option(string $id)
 * @method static ProcessRunResolver<Collection<int, ProcessRun>> collection(string|iterable ...$ids)
 * @method ProcessRunResolver<T> byId(string $id)
 * @method ProcessRunResolver<T> byIds(list<string> $ids)
 * @method ProcessRunResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ProcessRunResolver<T> ignoringMissing()
 * @method ProcessRunResolver<T> holdingRecentlyWrittenSegments()
 * @method ProcessRunResolver<T> holdingOutputNumbered(int $number)
 * @method ProcessRunResolver<T> cleaningBatch(string|list<string> ...$ids)
 * @method ProcessRunResolver<T> anyActorAmong(string|list<string> ...$ids)
 * @method ProcessRunResolver<T> withAllSegments()
 * @method ProcessRunResolver<T> newestFirst()
 * @method ProcessRunResolver<T> unfinishedInProject(string $projectId)
 * @method ProcessRunResolver<T> lostCandidates(int $limit)
 * @method ProcessRunResolver<T> terminalOf(string $actorId)
 * @method ProcessRunResolver<T> ofAdmission(string $admissionId)
 * @method ProcessRunResolver<T> acrossActors()
 * @method ProcessRunResolver<T> ownedBy(ActorReference $actor)
 * @method ProcessRunResolver<T> byActor(ActorReference $actor)
 * @method ProcessRunResolver<T> acrossOwners()
 * @method ProcessRunResolver<T> acrossProjects()
 * @method ProcessRunResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ProcessRunResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ProcessRunResolver<T> oldestFirst()
 * @method ProcessRunResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ProcessRunResolver<T> ofProject(string $projectId)
 */
class ProcessRunResolver extends ModelResolver
{
    /**
     * @return class-string<ProcessRun>
     */
    public static function modelClass(): string
    {
        return ProcessRun::class;
    }
    /**
     * Whether the actor-and-project policy lets the reader read the whole run.
     *
     * @return ProcessRunResolver<bool>
     */
    public static function isFullyReadable(string $runId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsFullyReadable($query, $runId));
    }

    /**
     * @param  JournalBuilder<ProcessRun>  $query
     */
    private static function readIsFullyReadable(JournalBuilder $query, string $runId): bool
    {
        return $query->forActor()->whereKey($runId)->exists();
    }
}
