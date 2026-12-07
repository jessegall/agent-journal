<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Problems\Models\ProblemChange;

/**
 * The ProblemChange records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProblemChange>
 */
class ProblemChangeResolver extends ModelResolver
{
    /**
     * @return class-string<ProblemChange>
     */
    public static function modelClass(): string
    {
        return ProblemChange::class;
    }

    /**
     * The newest number given out, the cursor a first visit starts from; none before the first change.
     *
     * @return ProblemChangeResolver<int>
     */
    public static function latestSequence(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLatestSequence($query));
    }

    /**
     * @param  JournalBuilder<ProblemChange>  $query
     */
    private static function readLatestSequence(JournalBuilder $query): int
    {
        return (int) $query->max('sequence');
    }

    /**
     * The changes after this sequence, at most the limit.
     *
     * @return ScopedRecordSelection<ProblemChange>
     */
    public static function afterSequence(int $sequence, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->afterSequence($sequence)->limit($limit));
    }

    /**
     * The sequence of the oldest change still kept, 0 when none is.
     *
     * @return ProblemChangeResolver<int>
     */
    public static function oldestSequence(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOldestSequence($query));
    }

    /**
     * @param  JournalBuilder<ProblemChange>  $query
     */
    private static function readOldestSequence(JournalBuilder $query): int
    {
        return (int) $query->min('sequence');
    }
}
