<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\OutputChunk;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Processes\Generated\OutputChunkResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use PhpOption\Option;

/**
 * The OutputChunk records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in OutputChunkResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<OutputChunk>
 *
 * @method static ScopedRecords<OutputChunk, OutputChunkResolver<OutputChunk> & RecordResolver<OutputChunk>, OutputChunkResolver<Option<OutputChunk>> & OptionResolver<OutputChunk>, OutputChunkResolver<\Illuminate\Support\Collection<int, OutputChunk>> & CollectionResolver<OutputChunk>, OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>> & PaginatorResolver<OutputChunk>> newestOfSegment(string $segmentRunId)
 * @method static ScopedRecords<OutputChunk, OutputChunkResolver<OutputChunk> & RecordResolver<OutputChunk>, OutputChunkResolver<Option<OutputChunk>> & OptionResolver<OutputChunk>, OutputChunkResolver<\Illuminate\Support\Collection<int, OutputChunk>> & CollectionResolver<OutputChunk>, OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>> & PaginatorResolver<OutputChunk>> ofSegmentRunsAtMost(list<string> $segmentRunIds, int $limit)
 */
class OutputChunkResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use OutputChunkResolverMakers<T>
     */
    use OutputChunkResolverMakers;

    /**
     * The most chunks one page of a pass over every chunk holds.
     */
    private const int PAGE_SIZE_LIMIT = 500;

    /**
     * The next page of every recorded chunk after the id, in the order of their ids, for a pass over all of them.
     *
     * @return OutputChunkResolver<Collection<int, OutputChunk>>
     */
    public static function pageAfter(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readPageAfter($query, $id));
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
     * @return ScopedRecords<OutputChunk, OutputChunkResolver<OutputChunk> & RecordResolver<OutputChunk>, OutputChunkResolver<Option<OutputChunk>> & OptionResolver<OutputChunk>, OutputChunkResolver<\Illuminate\Support\Collection<int, OutputChunk>> & CollectionResolver<OutputChunk>, OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>> & PaginatorResolver<OutputChunk>>
     */
    protected static function scopeNewestOfSegment(string $segmentRunId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSegmentRun($segmentRunId)->byOffsetDescending());
    }

    /**
     * The output chunks of these segments, at most this many.
     *
     * @param  list<string>  $segmentRunIds
     * @return ScopedRecords<OutputChunk, OutputChunkResolver<OutputChunk> & RecordResolver<OutputChunk>, OutputChunkResolver<Option<OutputChunk>> & OptionResolver<OutputChunk>, OutputChunkResolver<\Illuminate\Support\Collection<int, OutputChunk>> & CollectionResolver<OutputChunk>, OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>> & PaginatorResolver<OutputChunk>>
     */
    protected static function scopeOfSegmentRunsAtMost(array $segmentRunIds, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofSegmentRuns($segmentRunIds)
            ->limit($limit));
    }
}
