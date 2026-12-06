<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Resolvers\Generated\ProblemChangeResolverMakers;

/**
 * The ProblemChange records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProblemChangeResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProblemChange>
 */
class ProblemChangeResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProblemChangeResolverMakers<T>
     */
    use ProblemChangeResolverMakers;

    /**
     * The number the next change takes; the caller holds the installation's revision lock until it commits, so no
     * reader sees a later number before an earlier one.
     *
     * @return ProblemChangeResolver<int>
     */
    public static function nextSequence(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNextSequence($query));
    }

    /**
     * @param  JournalBuilder<ProblemChange>  $query
     */
    private static function readNextSequence(JournalBuilder $query): int
    {
        return (int) $query->max('sequence') + 1;
    }

    /**
     * The newest number given out, the cursor a first visit starts from; none before the first change.
     *
     * @return ProblemChangeResolver<int>
     */
    public static function latestSequence(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLatestSequence($query));
    }

    /**
     * @param  JournalBuilder<ProblemChange>  $query
     */
    private static function readLatestSequence(JournalBuilder $query): int
    {
        return (int) $query->max('sequence');
    }
}
