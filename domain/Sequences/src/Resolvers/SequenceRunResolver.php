<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Actors\ActorReference;
use App\Support\Eloquent\ActorScope;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Sequences\Exceptions\SequenceRunMissing;
use Domain\Sequences\Models\SequenceRun;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SequenceRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SequenceRun>
 *
 * @method SequenceRunResolver<SequenceRun> one(string $id)
 * @method SequenceRunResolver<Option<SequenceRun>> option(string $id)
 * @method SequenceRunResolver collection(string ...$ids)
 * @method SequenceRunResolver paginator(RecordPage $page, string ...$ids)
 * @method SequenceRunResolver<SequenceRun> numbered(int $number)
 * @method SequenceRunResolver<SequenceRun> followedBy(ActorReference $follower, string $runId)
 * @method SequenceRunResolver<SequenceRun> lockedById(string $id)
 * @method ScopedRecordSelection forAnyoneWithId(string $id)
 * @method ScopedRecordSelection forAnyoneAmong(list $ids)
 *
 * @phpstan-method SequenceRunResolver<Collection<int, SequenceRun>> collection(string ...$ids)
 * @phpstan-method SequenceRunResolver<LengthAwarePaginator<int, SequenceRun>> paginator(RecordPage $page, string ...$ids)
 */
class SequenceRunResolver extends ModelResolver
{
    /**
     * @return class-string<SequenceRun>
     */
    public static function modelClass(): string
    {
        return SequenceRun::class;
    }

    /**
     * The run of this number among those the caller may read.
     *
     * @return SequenceRunResolver<SequenceRun>
     */
    protected static function scopeNumbered(int $number): SequenceRunResolver
    {
        return self::reading(static fn (JournalBuilder $query) => $query->forActor()->numberedInJournal($number)
            ->firstOr(SequenceRunMissing::throwing()->forNumber($number)));
    }

    /**
     * The journal's own read of a run the actor follows, outside that actor's requests.
     *
     * @return SequenceRunResolver<SequenceRun>
     */
    protected static function scopeFollowedBy(ActorReference $follower, string $runId): SequenceRunResolver
    {
        return self::reading(static fn (JournalBuilder $query) => $query->ownedBy($follower)
            ->findOr($runId, SequenceRunMissing::throwing()->forId($runId)));
    }

    protected static function missing(string $id): Exception
    {
        return SequenceRunMissing::forId($id);
    }

    /**
     * The run locked for a change that must happen once, among the actor's own runs or the runs nobody follows yet:
     * a run belongs to no actor until it is started, so its start may also take a run nobody follows.
     *
     * @return SequenceRunResolver<SequenceRun>
     */
    protected static function scopeLockedById(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLockedById($query, $id));
    }

    /**
     * @param  JournalBuilder<SequenceRun>  $query
     *
     * @throws SequenceRunMissing
     */
    private static function readLockedById(JournalBuilder $query, string $id): SequenceRun
    {
        $unassigned = $query->clone()->locked()->withoutGlobalScope(ActorScope::class)->whereNull('actor_id')->whereKey($id);
        $missing = SequenceRunMissing::throwing()->forId($id);

        return $query->clone()->locked()->forActor()->whereKey($id)->firstOr(static fn () => $unassigned->firstOr($missing));
    }

    /**
     * The run with this id, whoever follows it.
     *
     * @return ScopedRecordSelection<SequenceRun>
     */
    protected static function scopeForAnyoneWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->whereKey($id));
    }

    /**
     * The runs among these, whoever follows them.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<SequenceRun>
     */
    protected static function scopeForAnyoneAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->whereKey($ids));
    }
}
