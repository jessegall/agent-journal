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
 * @implements SubjectResolver<SegmentRun>
 *
 * @method static SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun> oneById(string $id)
 * @method static SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun> optionalById(string $id)
 * @method static SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun> manyById(string ...$ids)
 * @method static SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun> pageById(RecordPage $page, string ...$ids)
 * @method static SegmentRunResolver<bool> hasAnyOf(string $runId)
 * @method static SegmentRunResolver<int> newestNodeOf(string $runId)
 * @method static ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> withOutputSince(CarbonImmutable $since, int $limit)
 * @method static ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> endedUnassessedOf(ProcessRun $run, int $limit)
 * @method static SegmentRunResolver<string> operationOf(string $runId)
 * @method static ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> ofRunAtMost(string $runId, int $limit)
 * @method static SegmentRunResolver<list<int>> sampledEndCodesOf(ShellRequest $request)
 * @method static ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> ofRunsAtMost(list<string> $ids, int $limit)
 * @method static ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> ofRunAt(string $runId, int $node, int $attempt)
 * @method static ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>> latestAttemptAt(string $runId, int $node)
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
    protected static function scopeHasAnyOf(string $runId): self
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
    protected static function scopeNewestNodeOf(string $runId): self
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
    protected static function scopeOperationOf(string $runId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readOperationOf($query, $runId));
    }

    /**
     * @param  JournalBuilder<SegmentRun>  $query
     */
    private static function readOperationOf(JournalBuilder $query, string $runId): string
    {
        return (string) $query->whereKey($runId)->value('operation');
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
    protected static function scopeSampledEndCodesOf(ShellRequest $request): self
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
     * @param  list<string>  $ids
     * @return ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>>
     */
    protected static function scopeOfRunsAtMost(array $ids, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRuns($ids)->limit($limit));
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

    /**
     * The newest attempt of the run's segment at this node.
     *
     * @return ScopedRecords<SegmentRun, SegmentRunResolver<SegmentRun> & RecordResolver<SegmentRun>, SegmentRunResolver<Option<SegmentRun>> & OptionResolver<SegmentRun>, SegmentRunResolver<Collection<int, SegmentRun>> & CollectionResolver<SegmentRun>, SegmentRunResolver<LengthAwarePaginator<int, SegmentRun>> & PaginatorResolver<SegmentRun>>
     */
    protected static function scopeLatestAttemptAt(string $runId, int $node): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProcessRun($runId)->atNode($node)->newestAttemptFirst());
    }
}
