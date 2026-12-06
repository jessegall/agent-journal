<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\OutputChunk;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
