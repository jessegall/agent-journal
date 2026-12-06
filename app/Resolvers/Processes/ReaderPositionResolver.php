<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Enums\PositionPurpose;
use App\Processes\Models\ReaderPosition;
use App\Processes\Models\ReaderRevision;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Processes\Generated\ReaderPositionResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ReaderPosition records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ReaderPositionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ReaderPosition>
 *
 * @method static ScopedRecords<ReaderPosition, ReaderPositionResolver<ReaderPosition> & RecordResolver<ReaderPosition>, ReaderPositionResolver<Option<ReaderPosition>> & OptionResolver<ReaderPosition>, ReaderPositionResolver<Collection<int, ReaderPosition>> & CollectionResolver<ReaderPosition>, ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>> & PaginatorResolver<ReaderPosition>> newestOfSegment(string $segmentRunId)
 * @method static ScopedRecords<ReaderPosition, ReaderPositionResolver<ReaderPosition> & RecordResolver<ReaderPosition>, ReaderPositionResolver<Option<ReaderPosition>> & OptionResolver<ReaderPosition>, ReaderPositionResolver<Collection<int, ReaderPosition>> & CollectionResolver<ReaderPosition>, ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>> & PaginatorResolver<ReaderPosition>> liveOfSegment(string $segmentRunId)
 */
class ReaderPositionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ReaderPositionResolverMakers<T>
     */
    use ReaderPositionResolverMakers;

    /**
     * The reader revision's position of the purpose in the segment.
     *
     * @return ReaderPositionResolver<ReaderPosition>
     */
    public static function forPurpose(SegmentRun $segment, ReaderRevision $revision, PositionPurpose $purpose): self
    {
        return new self(static fn (JournalBuilder $query) => $query->forPurpose($segment, $revision, $purpose)->sole());
    }

    /**
     * The segment's most recently updated reader position.
     *
     * @return ScopedRecords<ReaderPosition, ReaderPositionResolver<ReaderPosition> & RecordResolver<ReaderPosition>, ReaderPositionResolver<Option<ReaderPosition>> & OptionResolver<ReaderPosition>, ReaderPositionResolver<Collection<int, ReaderPosition>> & CollectionResolver<ReaderPosition>, ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>> & PaginatorResolver<ReaderPosition>>
     */
    protected static function scopeNewestOfSegment(string $segmentRunId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofSegmentRun($segmentRunId)
            ->newestUpdatedFirst());
    }

    /**
     * The segment's live reader position.
     *
     * @return ScopedRecords<ReaderPosition, ReaderPositionResolver<ReaderPosition> & RecordResolver<ReaderPosition>, ReaderPositionResolver<Option<ReaderPosition>> & OptionResolver<ReaderPosition>, ReaderPositionResolver<Collection<int, ReaderPosition>> & CollectionResolver<ReaderPosition>, ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>> & PaginatorResolver<ReaderPosition>>
     */
    protected static function scopeLiveOfSegment(string $segmentRunId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofSegmentRun($segmentRunId)
            ->withPurpose(PositionPurpose::Live));
    }
}
