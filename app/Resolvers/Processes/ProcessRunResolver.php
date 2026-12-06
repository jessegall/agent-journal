<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Actors\ActorReference;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\Generated\ProcessRunResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProcessRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProcessRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ProcessRun>
 *
 * @method static ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun> oneById(string $id)
 * @method static ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun> optionalById(string $id)
 * @method static ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun> manyById(string ...$ids)
 * @method static ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>> forAnyoneWithId(string $runId)
 * @method static ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>> newestForActor(string $actorId, int $limit)
 * @method static ProcessRunResolver<ProcessRun> lockedForAnyActor(string $id)
 * @method static ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>> unfinishedInProject(string $projectId, int $limit)
 * @method static ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>> silentSince(CarbonImmutable $moment, int $limit)
 * @method static ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>> silentSinceWithId(CarbonImmutable $moment, string $runId)
 * @method static ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>> ownedAmong(ActorReference $actor, list<string> $ids, int $limit)
 * @method static ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>> forAdmission(ActorReference $actor, string $requestKey)
 * @method static ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>> withAllSegmentsAmong(list<string> $ids)
 * @method static ProcessRunResolver<list<string>> callerIdsAmong(list<string> $ids)
 * @method static ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>> ownedWithId(ActorReference $actor, string $id)
 * @method static ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>> forAnyoneInProjectWithId(string $runId)
 * @method static ProcessRunResolver<bool> isFullyReadable(string $runId)
 * @method static ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>> forAnyoneAmong(list<string> $ids, int $limit)
 * @method static ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>> withAllSegmentsById(list<string> $ids)
 */
class ProcessRunResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProcessRunResolverMakers<T>
     */
    use ProcessRunResolverMakers;

    /**
     * The run of this id locked for a change, whoever started it; the system stops and moves any actor's runs.
     *
     * @return ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>>
     */
    protected static function scopeForAnyoneWithId(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->acrossActors()
            ->acrossProjects()
            ->whereKey($runId));
    }

    /**
     * The actor's newest runs, with their segments, newest first.
     *
     * @return ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>>
     */
    protected static function scopeNewestForActor(string $actorId, int $limit): ScopedRecordSelection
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
    protected static function scopeLockedForAnyActor(string $id): self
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
     * The project's unfinished runs, whoever started them, at most the limit.
     *
     * @return ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>>
     */
    protected static function scopeUnfinishedInProject(string $projectId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->acrossActors()
            ->inProject($projectId)
            ->unfinished()
            ->limit($limit));
    }

    /**
     * The runs of any actor that sent nothing since the moment, at most the limit.
     *
     * @return ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>>
     */
    protected static function scopeSilentSince(CarbonImmutable $moment, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->acrossActors()
            ->silentSince($moment)
            ->limit($limit));
    }

    /**
     * The run, of any actor, when it still sent nothing since the moment.
     *
     * @return ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>>
     */
    protected static function scopeSilentSinceWithId(CarbonImmutable $moment, string $runId): ScopedRecordSelection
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
     * @return ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>>
     */
    protected static function scopeOwnedAmong(ActorReference $actor, array $ids, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ownedBy($actor)
            ->whereKey($ids)
            ->limit($limit));
    }

    /**
     * The actor's run admitted under this request key.
     *
     * @return ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>>
     */
    protected static function scopeForAdmission(ActorReference $actor, string $requestKey): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($actor)->ofAdmission($requestKey));
    }

    /**
     * These runs of any actor, with all their segments.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>>
     */
    protected static function scopeWithAllSegmentsAmong(array $ids): ScopedRecordSelection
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
    protected static function scopeCallerIdsAmong(array $ids): self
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
     * @return ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>>
     */
    protected static function scopeOwnedWithId(ActorReference $actor, string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($actor)->whereKey($id));
    }

    /**
     * The run with this id whichever actor started it, within the chosen project.
     *
     * @return ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>>
     */
    protected static function scopeForAnyoneInProjectWithId(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->whereKey($runId));
    }

    /**
     * Whether the actor-and-project policy lets the reader read the whole run.
     *
     * @return ProcessRunResolver<bool>
     */
    protected static function scopeIsFullyReadable(string $runId): self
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
     * @return ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>>
     */
    protected static function scopeForAnyoneAmong(array $ids, int $limit): ScopedRecordSelection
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
     * @return ScopedRecordSelection<ProcessRun, ProcessRunResolver<ProcessRun> & RecordResolver<ProcessRun>, ProcessRunResolver<Option<ProcessRun>> & OptionResolver<ProcessRun>, ProcessRunResolver<Collection<int, ProcessRun>> & CollectionResolver<ProcessRun>, ProcessRunResolver<LengthAwarePaginator<int, ProcessRun>> & PaginatorResolver<ProcessRun>>
     */
    protected static function scopeWithAllSegmentsById(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withAllSegments()->whereKey($ids));
    }
}
