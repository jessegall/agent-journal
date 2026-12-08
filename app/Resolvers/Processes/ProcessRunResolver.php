<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\Scopes\ProcessRunResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProcessRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProcessRun>
 */
class ProcessRunResolver extends ModelResolver
{
    use ProcessRunResolverScopes;

    /**
     * @return class-string<ProcessRun>
     */
    public static function modelClass(): string
    {
        return ProcessRun::class;
    }

    /**
     * The ProcessRun of the id; a missing one is refused by name.
     *
     * @return ProcessRunResolver<ProcessRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProcessRun of the id, or none.
     *
     * @return ProcessRunResolver<Option<ProcessRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProcessRun of the ids, in key order; a missing one is refused by name.
     *
     * @return ProcessRunResolver<Collection<int, ProcessRun>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The run of this id locked for a change, whoever started it; the system stops and moves any actor's runs.
     *
     * @return ScopedRecordSelection<ProcessRun>
     */
    public static function forAnyoneWithId(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->acrossActors()
            ->acrossProjects()
            ->whereKey($runId));
    }

    /**
     * The actor's newest runs, with their segments, newest first.
     *
     * @return ScopedRecordSelection<ProcessRun>
     */
    public static function newestForActor(string $actorId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->acrossActors()
            ->ofActorId($actorId)
            ->newestFirst()
            ->withAllSegments()
            ->limit($limit));
    }

    /**
     * The run under its row lock, whichever actor owns it, so its result and its output are each recorded once.
     *
     * @return ProcessRunResolver<ProcessRun>
     */
    public static function lockedForAnyActor(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLockedForAnyActor($query, $id));
    }

    /**
     * @param  JournalBuilder<ProcessRun>  $query
     */
    private static function readLockedForAnyActor(JournalBuilder $query, string $id): ProcessRun
    {
        return $query->locked()->acrossActors()->acrossProjects()->whereKey($id)->firstOrFail();
    }

    /**
     * The runs of any actor that sent nothing since the moment, at most the limit.
     *
     * @return ScopedRecordSelection<ProcessRun>
     */
    public static function silentSince(CarbonImmutable $moment, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->acrossActors()
            ->silentSince($moment)
            ->limit($limit));
    }

    /**
     * The run, of any actor, when it still sent nothing since the moment.
     *
     * @return ScopedRecordSelection<ProcessRun>
     */
    public static function silentSinceWithId(CarbonImmutable $moment, string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->acrossActors()
            ->silentSince($moment)
            ->whereKey($runId));
    }

    /**
     * The actor's own runs among these, at most the limit.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<ProcessRun>
     */
    public static function ownedAmong(ActorReference $actor, array $ids, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ownedBy($actor)
            ->whereKey($ids)
            ->limit($limit));
    }

    /**
     * The actor's run admitted under this request key.
     *
     * @return ScopedRecordSelection<ProcessRun>
     */
    public static function forAdmission(ActorReference $actor, string $requestKey): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($actor)->ofAdmission($requestKey));
    }

    /**
     * These runs of any actor, with all their segments.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<ProcessRun>
     */
    public static function withAllSegmentsAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->acrossActors()
            ->withAllSegments()
            ->whereKey($ids)
            ->limit(count($ids)));
    }

    /**
     * Which of these runs belong to the caller.
     *
     * @param  list<string>  $ids
     * @return ProcessRunResolver<list<string>>
     */
    public static function callerIdsAmong(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCallerIdsAmong($query, $ids));
    }

    /**
     * @param  JournalBuilder<ProcessRun>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readCallerIdsAmong(JournalBuilder $query, array $ids): array
    {
        $runIds = $query->whereKey($ids)->limit(count($ids))->pluck('id')->all();

        return self::idsOf($runIds);
    }

    /**
     * The actor's own run with this id.
     *
     * @return ScopedRecordSelection<ProcessRun>
     */
    public static function ownedWithId(ActorReference $actor, string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($actor)->whereKey($id));
    }

    /**
     * The run with this id whichever actor started it, within the chosen project.
     *
     * @return ScopedRecordSelection<ProcessRun>
     */
    public static function forAnyoneInProjectWithId(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->whereKey($runId));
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

    /**
     * These runs whoever started them, at most this many.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<ProcessRun>
     */
    public static function forAnyoneAmong(array $ids, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->acrossActors()
            ->whereKey($ids)
            ->limit($limit));
    }

    /**
     * These runs with all their segments.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<ProcessRun>
     */
    public static function withAllSegmentsById(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withAllSegments()->whereKey($ids));
    }
}
