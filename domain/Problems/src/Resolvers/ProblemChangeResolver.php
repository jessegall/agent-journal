<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Resolvers\Generated\ProblemChangeResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProblemChange records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProblemChangeResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProblemChange>
 *
 * @method static ScopedRecords<ProblemChange, ProblemChangeResolver<ProblemChange> & RecordResolver<ProblemChange>, ProblemChangeResolver<Option<ProblemChange>> & OptionResolver<ProblemChange>, ProblemChangeResolver<Collection<int, ProblemChange>> & CollectionResolver<ProblemChange>, ProblemChangeResolver<LengthAwarePaginator<int, ProblemChange>> & PaginatorResolver<ProblemChange>> afterSequence(int $sequence, int $limit)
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

    /**
     * The changes after this sequence, at most the limit.
     *
     * @return ScopedRecords<ProblemChange, ProblemChangeResolver<ProblemChange> & RecordResolver<ProblemChange>, ProblemChangeResolver<Option<ProblemChange>> & OptionResolver<ProblemChange>, ProblemChangeResolver<Collection<int, ProblemChange>> & CollectionResolver<ProblemChange>, ProblemChangeResolver<LengthAwarePaginator<int, ProblemChange>> & PaginatorResolver<ProblemChange>>
     */
    protected static function scopeAfterSequence(int $sequence, int $limit): ScopedRecords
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
        return new self(static fn (JournalBuilder $query) => self::readOldestSequence($query));
    }

    /**
     * @param  JournalBuilder<ProblemChange>  $query
     */
    private static function readOldestSequence(JournalBuilder $query): int
    {
        return (int) $query->min('sequence');
    }
}
