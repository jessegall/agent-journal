<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Problems\Models\ProblemChange;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProblemChange records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProblemChange>
 *
 * @method ProblemChangeResolver one(string $id)
 * @method ProblemChangeResolver option(string $id)
 * @method ProblemChangeResolver collection(string ...$ids)
 * @method ProblemChangeResolver paginator(RecordPage $page, string ...$ids)
 * @method ProblemChangeResolver nextSequence()
 * @method ProblemChangeResolver latestSequence()
 * @method ScopedRecordSelection afterSequence(int $sequence, int $limit)
 * @method ProblemChangeResolver oldestSequence()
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
     * The number the next change takes; the caller holds the installation's revision lock until it commits, so no
     * reader sees a later number before an earlier one.
     *
     * @return ProblemChangeResolver<int>
     */
    protected static function scopeNextSequence(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNextSequence($query));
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
    protected static function scopeLatestSequence(): self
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
    protected static function scopeAfterSequence(int $sequence, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->afterSequence($sequence)->limit($limit));
    }

    /**
     * The sequence of the oldest change still kept, 0 when none is.
     *
     * @return ProblemChangeResolver<int>
     */
    protected static function scopeOldestSequence(): self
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
