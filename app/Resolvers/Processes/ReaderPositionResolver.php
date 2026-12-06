<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Enums\PositionPurpose;
use App\Processes\Models\ReaderPosition;
use App\Processes\Models\ReaderRevision;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\Generated\ReaderPositionResolverMakers;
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
 * The ReaderPosition records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ReaderPositionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ReaderPosition>
 *
 * @method static ReaderPositionResolver<ReaderPosition> & RecordResolver<ReaderPosition> oneById(string $id)
 * @method static ReaderPositionResolver<Option<ReaderPosition>> & OptionResolver<ReaderPosition> optionalById(string $id)
 * @method static ReaderPositionResolver<Collection<int, ReaderPosition>> & CollectionResolver<ReaderPosition> manyById(string ...$ids)
 * @method static ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>> & PaginatorResolver<ReaderPosition> pageById(RecordPage $page, string ...$ids)
 * @method static ReaderPositionResolver<ReaderPosition> forPurpose(SegmentRun $segment, ReaderRevision $revision, PositionPurpose $purpose)
 * @method static ScopedRecordSelection<ReaderPosition, ReaderPositionResolver<ReaderPosition> & RecordResolver<ReaderPosition>, ReaderPositionResolver<Option<ReaderPosition>> & OptionResolver<ReaderPosition>, ReaderPositionResolver<Collection<int, ReaderPosition>> & CollectionResolver<ReaderPosition>, ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>> & PaginatorResolver<ReaderPosition>> newestForSegment(string $runId)
 * @method static ScopedRecordSelection<ReaderPosition, ReaderPositionResolver<ReaderPosition> & RecordResolver<ReaderPosition>, ReaderPositionResolver<Option<ReaderPosition>> & OptionResolver<ReaderPosition>, ReaderPositionResolver<Collection<int, ReaderPosition>> & CollectionResolver<ReaderPosition>, ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>> & PaginatorResolver<ReaderPosition>> liveForSegment(string $runId)
 */
class ReaderPositionResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeForPurpose(SegmentRun $segment, ReaderRevision $revision, PositionPurpose $purpose): self
    {
        return self::reading(static fn (JournalBuilder $query) => $query->forPurpose($segment, $revision, $purpose)->sole());
    }

    /**
     * The segment's most recently updated reader position.
     *
     * @return ScopedRecordSelection<ReaderPosition, ReaderPositionResolver<ReaderPosition> & RecordResolver<ReaderPosition>, ReaderPositionResolver<Option<ReaderPosition>> & OptionResolver<ReaderPosition>, ReaderPositionResolver<Collection<int, ReaderPosition>> & CollectionResolver<ReaderPosition>, ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>> & PaginatorResolver<ReaderPosition>>
     */
    protected static function scopeNewestForSegment(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofSegmentRun($runId)
            ->newestUpdatedFirst());
    }

    /**
     * The segment's live reader position.
     *
     * @return ScopedRecordSelection<ReaderPosition, ReaderPositionResolver<ReaderPosition> & RecordResolver<ReaderPosition>, ReaderPositionResolver<Option<ReaderPosition>> & OptionResolver<ReaderPosition>, ReaderPositionResolver<Collection<int, ReaderPosition>> & CollectionResolver<ReaderPosition>, ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>> & PaginatorResolver<ReaderPosition>>
     */
    protected static function scopeLiveForSegment(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofSegmentRun($runId)
            ->withPurpose(PositionPurpose::Live));
    }
}
