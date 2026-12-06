<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\SegmentRun;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Processes\Generated\SegmentRunResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * The SegmentRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SegmentRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SegmentRun>
 */
class SegmentRunResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SegmentRunResolverMakers<T>
     */
    use SegmentRunResolverMakers;

    /**
     * Whether the run ran any segment at all.
     *
     * @return SegmentRunResolver<bool>
     */
    public static function hasAnyOf(string $runId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasAnyOf($query, $runId));
    }

    /**
     * @param  JournalBuilder<SegmentRun>  $query
     */
    private static function readHasAnyOf(JournalBuilder $query, string $runId): bool
    {
        return $query->ofProcessRun($runId)->exists();
    }

    /**
     * The syntax node of the segment of the run that started last, the command a reader means when it names none.
     *
     * @return SegmentRunResolver<int>
     *
     * @throws ModelNotFoundException
     */
    public static function newestNodeOf(string $runId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNewestNodeOf($query, $runId));
    }

    /**
     * @param  JournalBuilder<SegmentRun>  $query
     *
     * @throws ModelNotFoundException
     */
    private static function readNewestNodeOf(JournalBuilder $query, string $runId): int
    {
        return $query->ofProcessRun($runId)->startedLastFirst()->firstOrFail()->syntax_node;
    }
}
