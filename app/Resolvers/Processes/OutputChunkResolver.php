<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\OutputChunk;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The OutputChunk records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, OutputChunk>
 *
 * @method OutputChunkResolver one(string $id)
 * @method OutputChunkResolver option(string $id)
 * @method OutputChunkResolver collection(string ...$ids)
 * @method OutputChunkResolver paginator(RecordPage $page, string ...$ids)
 * @method OutputChunkResolver pageAfter(string $id)
 * @method ScopedRecordSelection newestForSegment(string $runId)
 * @method ScopedRecordSelection forSegmentRunsAtMost(list $ids, int $limit)
 */
class OutputChunkResolver extends ModelResolver
{
    /**
     * @return class-string<OutputChunk>
     */
    public static function modelClass(): string
    {
        return OutputChunk::class;
    }

    /**
     * The most chunks one page of a pass over every chunk holds.
     */
    private const int PAGE_SIZE_LIMIT = 500;

    /**
     * The next page of every recorded chunk after the id, in the order of their ids, for a pass over all of them.
     *
     * @return OutputChunkResolver<Collection<int, OutputChunk>>
     */
    protected static function scopePageAfter(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readPageAfter($query, $id));
    }

    /**
     * @param  JournalBuilder<OutputChunk>  $query
     * @return Collection<int, OutputChunk>
     */
    private static function readPageAfter(JournalBuilder $query, string $id): Collection
    {
        return $query->afterId($id)->limit(self::PAGE_SIZE_LIMIT)->get();
    }

    /**
     * The segment's chunk with the highest offset.
     *
     * @return ScopedRecordSelection<OutputChunk>
     */
    protected static function scopeNewestForSegment(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSegmentRun($runId)->byOffsetDescending());
    }

    /**
     * The output chunks of these segments, at most this many.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<OutputChunk>
     */
    protected static function scopeForSegmentRunsAtMost(array $ids, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofSegmentRuns($ids)
            ->limit($limit));
    }
}
