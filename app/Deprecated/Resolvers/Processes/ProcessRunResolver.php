<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Processes;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProcessRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProcessRun>
 *
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return ProcessRunResolver<ProcessRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ProcessRunResolver<Option<ProcessRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProcessRunResolver<Collection<int, ProcessRun>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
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
