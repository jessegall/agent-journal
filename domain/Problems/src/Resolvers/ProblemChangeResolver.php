<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<ProblemChange>
 *
 * @method static ProblemChangeResolver<ProblemChange> & RecordResolver<ProblemChange> oneById(string $id)
 * @method static ProblemChangeResolver<Option<ProblemChange>> & OptionResolver<ProblemChange> optionalById(string $id)
 * @method static ProblemChangeResolver<Collection<int, ProblemChange>> & CollectionResolver<ProblemChange> manyById(string ...$ids)
 * @method static ProblemChangeResolver<LengthAwarePaginator<int, ProblemChange>> & PaginatorResolver<ProblemChange> pageById(RecordPage $page, string ...$ids)
 * @method static ProblemChangeResolver<int> nextSequence()
 * @method static ProblemChangeResolver<int> latestSequence()
 * @method static ScopedRecordSelection<ProblemChange, ProblemChangeResolver<ProblemChange> & RecordResolver<ProblemChange>, ProblemChangeResolver<Option<ProblemChange>> & OptionResolver<ProblemChange>, ProblemChangeResolver<Collection<int, ProblemChange>> & CollectionResolver<ProblemChange>, ProblemChangeResolver<LengthAwarePaginator<int, ProblemChange>> & PaginatorResolver<ProblemChange>> afterSequence(int $sequence, int $limit)
 * @method static ProblemChangeResolver<int> oldestSequence()
 */
class ProblemChangeResolver extends ModelResolver implements SubjectResolver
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
     * @return ScopedRecordSelection<ProblemChange, ProblemChangeResolver<ProblemChange> & RecordResolver<ProblemChange>, ProblemChangeResolver<Option<ProblemChange>> & OptionResolver<ProblemChange>, ProblemChangeResolver<Collection<int, ProblemChange>> & CollectionResolver<ProblemChange>, ProblemChangeResolver<LengthAwarePaginator<int, ProblemChange>> & PaginatorResolver<ProblemChange>>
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
