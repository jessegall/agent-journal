<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Processes\Generated\SegmentRunResolverMakers;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\ShellRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SegmentRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SegmentRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SegmentRun>
 *
 * @method static ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> withOutputSince(CarbonImmutable $since, int $limit)
 * @method static ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> endedUnassessedOf(ProcessRun $run, int $limit)
 * @method static ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> ofRunAtMost(string $runId, int $limit)
 * @method static ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> ofRunsAtMost(list<string> $runIds, int $limit)
 * @method static ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> ofRunAt(string $runId, int $node, int $attempt)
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

    /**
     * The segments that wrote output since the moment, at most the limit.
     *
     * @return ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>>
     */
    protected static function scopeWithOutputSince(CarbonImmutable $since, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withOutputSince($since)->limit($limit));
    }

    /**
     * The run's ended segments whose output nobody assessed yet, at most the limit.
     *
     * @return ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>>
     */
    protected static function scopeEndedUnassessedOf(ProcessRun $run, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->endedUnassessedOf($run)->limit($limit));
    }

    /**
     * The canonical operation of the segment.
     *
     * @return SegmentRunResolver<string>
     */
    public static function operationOf(string $segmentRunId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readOperationOf($query, $segmentRunId));
    }

    /**
     * @param  JournalBuilder<SegmentRun>  $query
     */
    private static function readOperationOf(JournalBuilder $query, string $segmentRunId): string
    {
        return (string) $query->whereKey($segmentRunId)->value('operation');
    }

    /**
     * The run's segments, at most this many.
     *
     * @return ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>>
     */
    protected static function scopeOfRunAtMost(string $runId, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRuns([$runId])->limit($limit));
    }

    /**
     * The exit codes the request's complete samples ended with so far.
     *
     * @return SegmentRunResolver<list<int>>
     */
    public static function sampledEndCodesOf(ShellRequest $request): self
    {
        return new self(static fn (JournalBuilder $query) => self::readSampledEndCodesOf($query, $request));
    }

    /**
     * @param  JournalBuilder<SegmentRun>  $query
     * @return list<int>
     */
    private static function readSampledEndCodesOf(JournalBuilder $query, ShellRequest $request): array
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
     * The segments of these runs, at most this many.
     *
     * @param  list<string>  $runIds
     * @return ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>>
     */
    protected static function scopeOfRunsAtMost(array $runIds, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRuns($runIds)->limit($limit));
    }

    /**
     * The run's segment at this node and attempt.
     *
     * @return ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>>
     */
    protected static function scopeOfRunAt(string $runId, int $node, int $attempt): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofProcessRun($runId)
            ->atNode($node)
            ->withAttempt($attempt));
    }
}
