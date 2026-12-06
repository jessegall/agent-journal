<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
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
}
