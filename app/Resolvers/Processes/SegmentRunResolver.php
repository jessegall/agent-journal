<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Models\Support\JournalBuilder;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\Scopes\SegmentRunResolverScopes;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SegmentRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SegmentRun>
 */
class SegmentRunResolver extends ModelResolver
{
    use SegmentRunResolverScopes;

    /**
     * @return class-string<SegmentRun>
     */
    public static function modelClass(): string
    {
        return SegmentRun::class;
    }

    /**
     * The SegmentRun of the id; a missing one is refused by name.
     *
     * @return SegmentRunResolver<SegmentRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SegmentRun of the id, or none.
     *
     * @return SegmentRunResolver<Option<SegmentRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SegmentRun of the ids, in key order; a missing one is refused by name.
     *
     * @return SegmentRunResolver<Collection<int, SegmentRun>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The canonical operation of the segment.
     *
     * @return SegmentRunResolver<string>
     */
    public static function operationFor(string $runId): self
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
    public static function forRunAtMost(string $runId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRuns([$runId])->limit($limit));
    }

    /**
     * The exit codes the request's complete samples ended with so far.
     *
     * @return SegmentRunResolver<list<int>>
     */
    public static function sampledEndCodesFor(ShellRequest $request): self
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
    public static function forRunAt(string $runId, int $node, int $attempt): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofProcessRun($runId)
            ->atNode($node)
            ->withAttempt($attempt));
    }
}
