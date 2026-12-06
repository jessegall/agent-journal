<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Enums\PositionPurpose;
use App\Processes\Models\ReaderPosition;
use App\Processes\Models\ReaderRevision;
use App\Processes\Models\SegmentRun;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ReaderPosition records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ReaderPosition>
 *
 * @method ReaderPositionResolver one(string $id)
 * @method ReaderPositionResolver option(string $id)
 * @method ReaderPositionResolver collection(string ...$ids)
 * @method ReaderPositionResolver paginator(RecordPage $page, string ...$ids)
 * @method ReaderPositionResolver forPurpose(SegmentRun $segment, ReaderRevision $revision, PositionPurpose $purpose)
 * @method ScopedRecordSelection newestForSegment(string $runId)
 * @method ScopedRecordSelection liveForSegment(string $runId)
 */
class ReaderPositionResolver extends ModelResolver
{
    /**
     * @return class-string<ReaderPosition>
     */
    public static function modelClass(): string
    {
        return ReaderPosition::class;
    }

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
     * @return ScopedRecordSelection<ReaderPosition>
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
     * @return ScopedRecordSelection<ReaderPosition>
     */
    protected static function scopeLiveForSegment(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofSegmentRun($runId)
            ->withPurpose(PositionPurpose::Live));
    }
}
