<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Problems\Models\ProblemChange;
use Illuminate\Pagination\LengthAwarePaginator;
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
 * @method ProblemChangeResolver<ProblemChange> one(string $id)
 * @method ProblemChangeResolver<Option<ProblemChange>> option(string $id)
 * @method ProblemChangeResolver collection(string ...$ids)
 * @method ProblemChangeResolver paginator(RecordPage $page, string ...$ids)
 * @method ProblemChangeResolver<int> latestSequence()
 * @method ScopedRecordSelection afterSequence(int $sequence, int $limit)
 * @method ProblemChangeResolver<int> oldestSequence()
 *
 * @phpstan-method ProblemChangeResolver<Collection<int, ProblemChange>> collection(string ...$ids)
 * @phpstan-method ProblemChangeResolver<LengthAwarePaginator<int, ProblemChange>> paginator(RecordPage $page, string ...$ids)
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
