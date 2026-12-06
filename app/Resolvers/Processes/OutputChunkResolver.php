<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\OutputChunk;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Processes\Generated\OutputChunkResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The OutputChunk records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in OutputChunkResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<OutputChunk>
 *
 * @method OutputChunkResolver oneById(string $id)
 * @method OutputChunkResolver optionalById(string $id)
 * @method OutputChunkResolver manyById(string ...$ids)
 * @method OutputChunkResolver pageById(RecordPage $page, string ...$ids)
 * @method OutputChunkResolver pageAfter(string $id)
 * @method ScopedRecordSelection newestForSegment(string $runId)
 * @method ScopedRecordSelection forSegmentRunsAtMost(list $ids, int $limit)
 */
class OutputChunkResolver extends ModelResolver implements TargetResolver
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
     * @return ScopedRecordSelection<OutputChunk, OutputChunkResolver<OutputChunk> & RecordResolver<OutputChunk>, OutputChunkResolver<Option<OutputChunk>> & OptionResolver<OutputChunk>, OutputChunkResolver<Collection<int, OutputChunk>> & CollectionResolver<OutputChunk>, OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>> & PaginatorResolver<OutputChunk>>
     */
    protected static function scopeNewestForSegment(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSegmentRun($runId)->byOffsetDescending());
    }

    /**
     * The output chunks of these segments, at most this many.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<OutputChunk, OutputChunkResolver<OutputChunk> & RecordResolver<OutputChunk>, OutputChunkResolver<Option<OutputChunk>> & OptionResolver<OutputChunk>, OutputChunkResolver<Collection<int, OutputChunk>> & CollectionResolver<OutputChunk>, OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>> & PaginatorResolver<OutputChunk>>
     */
    protected static function scopeForSegmentRunsAtMost(array $ids, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofSegmentRuns($ids)
            ->limit($limit));
    }
}
