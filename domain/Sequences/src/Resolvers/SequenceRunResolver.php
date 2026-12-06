<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\ActorScope;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordResolver;
use Domain\Sequences\Exceptions\SequenceRunMissing;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\Generated\SequenceRunResolverMakers;
use Exception;

/**
 * The SequenceRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SequenceRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SequenceRun>
 */
class SequenceRunResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SequenceRunResolverMakers<T>
     */
    use SequenceRunResolverMakers;

    /**
     * The run of this number among those the caller may read.
     *
     * @return SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>
     */
    public static function numbered(int $number): SequenceRunResolver&RecordResolver
    {
        return self::makeRecord(static fn (JournalBuilder $query) => $query->forActor()->numberedInJournal($number)
            ->firstOr(SequenceRunMissing::throwing()->forNumber($number)));
    }

    /**
     * The journal's own read of a run the actor follows, outside that actor's requests.
     *
     * @return SequenceRunResolver<SequenceRun> & RecordResolver<SequenceRun>
     */
    public static function followedBy(ActorReference $follower, string $runId): SequenceRunResolver&RecordResolver
    {
        return self::makeRecord(static fn (JournalBuilder $query) => $query->ownedBy($follower)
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
    public static function lockedById(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedById($query, $id));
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
}
