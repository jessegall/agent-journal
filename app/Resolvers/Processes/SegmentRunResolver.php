<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\Generated\SegmentRunResolverMakers;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\ShellRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<SegmentRun>
 *
 * @method static SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun> oneById(string $id)
 * @method static SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun> optionalById(string $id)
 * @method static SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun> manyById(string ...$ids)
 * @method static SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun> pageById(RecordPage $page, string ...$ids)
 * @method static SegmentRunResolver<bool> hasAnyFor(string $runId)
 * @method static SegmentRunResolver<int> newestNodeFor(string $runId)
 * @method static ScopedRecordSelection<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> withOutputSince(CarbonImmutable $since, int $limit)
 * @method static ScopedRecordSelection<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> endedUnassessedFor(ProcessRun $run, int $limit)
 * @method static SegmentRunResolver<string> operationFor(string $runId)
 * @method static ScopedRecordSelection<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> forRunAtMost(string $runId, int $limit)
 * @method static SegmentRunResolver<list<int>> sampledEndCodesFor(ShellRequest $request)
 * @method static ScopedRecordSelection<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> forRunsAtMost(list<string> $ids, int $limit)
 * @method static ScopedRecordSelection<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> forRunAt(string $runId, int $node, int $attempt)
 * @method static ScopedRecordSelection<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> latestAttemptAt(string $runId, int $node)
 */
class SegmentRunResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeHasAnyFor(string $runId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasAnyFor($query, $runId));
    }

    /**
     * @param  JournalBuilder<SegmentRun>  $query
     */
    private static function readHasAnyFor(JournalBuilder $query, string $runId): bool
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
    protected static function scopeNewestNodeFor(string $runId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNewestNodeFor($query, $runId));
    }

    /**
     * @param  JournalBuilder<SegmentRun>  $query
     *
     * @throws ModelNotFoundException
     */
    private static function readNewestNodeFor(JournalBuilder $query, string $runId): int
    {
        return $query->ofProcessRun($runId)->startedLastFirst()->firstOrFail()->syntax_node;
    }

    /**
     * The segments that wrote output since the moment, at most the limit.
     *
     * @return ScopedRecordSelection<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>>
     */
    protected static function scopeWithOutputSince(CarbonImmutable $since, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withOutputSince($since)->limit($limit));
    }

    /**
     * The run's ended segments whose output nobody assessed yet, at most the limit.
     *
     * @return ScopedRecordSelection<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>>
     */
    protected static function scopeEndedUnassessedFor(ProcessRun $run, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->endedUnassessedOf($run)->limit($limit));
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
     * @return ScopedRecordSelection<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>>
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
     * The segments of these runs, at most this many.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>>
     */
    protected static function scopeForRunsAtMost(array $ids, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRuns($ids)->limit($limit));
    }

    /**
     * The run's segment at this node and attempt.
     *
     * @return ScopedRecordSelection<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>>
     */
    protected static function scopeForRunAt(string $runId, int $node, int $attempt): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofProcessRun($runId)
            ->atNode($node)
            ->withAttempt($attempt));
    }

    /**
     * The newest attempt of the run's segment at this node.
     *
     * @return ScopedRecordSelection<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>>
     */
    protected static function scopeLatestAttemptAt(string $runId, int $node): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProcessRun($runId)->atNode($node)->newestAttemptFirst());
    }
}
