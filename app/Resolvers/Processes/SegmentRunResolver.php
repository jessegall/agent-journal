<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\SegmentRun;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\ShellRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SegmentRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SegmentRun>
 *
 * @method SegmentRunResolver<SegmentRun> one(string $id)
 * @method SegmentRunResolver<Option<SegmentRun>> option(string $id)
 * @method SegmentRunResolver collection(string ...$ids)
 * @method SegmentRunResolver paginator(RecordPage $page, string ...$ids)
 * @method SegmentRunResolver<string> operationFor(string $runId)
 * @method ScopedRecordSelection forRunAtMost(string $runId, int $limit)
 * @method SegmentRunResolver<list<int>> sampledEndCodesFor(ShellRequest $request)
 * @method ScopedRecordSelection forRunAt(string $runId, int $node, int $attempt)
 *
 * @phpstan-method SegmentRunResolver<Collection<int, SegmentRun>> collection(string ...$ids)
 * @phpstan-method SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> paginator(RecordPage $page, string ...$ids)
 */
class SegmentRunResolver extends ModelResolver
{
    /**
     * @return class-string<SegmentRun>
     */
    public static function modelClass(): string
    {
        return SegmentRun::class;
    }

    /**
     * The canonical operation of the segment.
     *
     * @return SegmentRunResolver<string>
     */
    protected static function scopeOperationFor(string $runId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOperationFor($query, $runId));
    }

    /**
     * @param  JournalBuilder<SegmentRun>  $query
     */
    private static function readOperationFor(JournalBuilder $query, string $runId): string
    {
        return (string) $query->whereKey($runId)->value('operation');
    }

    /**
     * The run's segments, at most this many.
     *
     * @return ScopedRecordSelection<SegmentRun>
     */
    protected static function scopeForRunAtMost(string $runId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRuns([$runId])->limit($limit));
    }

    /**
     * The exit codes the request's complete samples ended with so far.
     *
     * @return SegmentRunResolver<list<int>>
     */
    protected static function scopeSampledEndCodesFor(ShellRequest $request): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readSampledEndCodesFor($query, $request));
    }

    /**
     * @param  JournalBuilder<SegmentRun>  $query
     * @return list<int>
     */
    private static function readSampledEndCodesFor(JournalBuilder $query, ShellRequest $request): array
    {
        return self::endCodesOfSamples($query, $request);
    }

    /**
     * The exit codes of the request's operation in the runs its sampling permits started, for the segments that ended
     * with their own status.
     *
     * @param  JournalBuilder<SegmentRun>  $query
     * @return list<int>
     */
    private static function endCodesOfSamples(JournalBuilder $query, ShellRequest $request): array
    {
        $permits = EvidencePermit::query()->sampling($request)->limit(100)->get();
        $runIds = array_values(array_filter($permits->map(self::runIdOf(...))->all()));
        $segments = $query->ofRuns($runIds)->ofOperation($request->operation)->limit(500)->get();
        $ended = $segments->filter(static fn (SegmentRun $segment): bool => $segment->end->hasStatus());

        return array_values($ended->map(static fn (SegmentRun $segment): int => $segment->end_code)->all());
    }

    private static function runIdOf(EvidencePermit $permit): string|null
    {
        return $permit->process_run_id;
    }

    /**
     * The run's segment at this node and attempt.
     *
     * @return ScopedRecordSelection<SegmentRun>
     */
    protected static function scopeForRunAt(string $runId, int $node, int $attempt): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofProcessRun($runId)
            ->atNode($node)
            ->withAttempt($attempt));
    }
}
