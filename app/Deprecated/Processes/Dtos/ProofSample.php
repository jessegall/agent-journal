<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\Resources\OutputChunkResource;
use App\Deprecated\Processes\Resources\SegmentRunResource;
use App\Deprecated\Shell\Models\ShellRequest;
use Spatie\LaravelData\Dto;
use App\Deprecated\Processes\Dtos\SegmentEnd;

/**
 * One run offered as a sample to prove a draft reader: what its records already refuse, and otherwise its segment of
 * the request's command with the stored output a replay reads.
 *
 * @deprecated
 */
final class ProofSample extends Dto
{
    /**
     * @param  list<string>  $failures
     * @param  iterable<OutputChunkResource>  $chunks
     * @param  list<OutputWindow>  $outputs
     * @param  array<string, string>  $manifestDigests
     */
    public function __construct(
        public readonly string $runId,
        public readonly array $failures,
        public readonly SegmentRunResource|null $segment = null,
        public readonly SegmentEnd|null $end = null,
        public readonly iterable $chunks = [],
        public readonly array $outputs = [],
        public readonly array $manifestDigests = [],
    ) {}

    /**
     * The sample of the run the id names: refused when it is no run of the request's actor, has no segment of the
     * request's command, has not ended with its own exit or was not read by the actor in full.
     */
    public static function ofRun(string $runId, ProcessRun|null $run, ShellRequest $request): self
    {
        if (self::isUnownedRun($run, $request)) {
            return new self($runId, ["run {$runId} is no run of the request's actor"]);
        }

        $segment = $run->segments()->ofOperation($request->operation)->lastAttemptFirst()->first();

        if ($segment === null) {
            return new self($runId, ["run {$runId}: no segment of the run is {$request->operation}"]);
        }

        $failures = self::recordFailures($run, $segment, $request);
        $resource = $segment->load('chunks')->asResource();

        return new self(
            $runId,
            $failures,
            $resource,
            $segment->end,
            $resource->chunks,
            $segment->recordedOutputs(),
            $segment->manifestDigests(),
        );
    }

    /**
     * @return list<string>
     */
    private static function recordFailures(ProcessRun $run, SegmentRun $segment, ShellRequest $request): array
    {
        if (self::hasNoEndStatus($run, $segment)) {
            return ["run {$run->id}: the run has not ended with its own exit status"];
        }

        $reads = $run->readsBy($request->actor(), 1_000);

        if (! $request->hasReadEvidence($reads, $run->segment_batch)) {
            return ["run {$run->id}: the request's actor has not read its envelope and every stream it wrote"];
        }

        return [];
    }

    /**
     * @phpstan-assert-if-false !=null $run
     */
    private static function isUnownedRun(
        ProcessRun|null $run,
        ShellRequest $request,
    ): bool {
        return $run === null || ! $run->isOwnedBy($request->actor());
    }

    private static function hasNoEndStatus(
        ProcessRun $run,
        SegmentRun $segment,
    ): bool {
        return ! $run->hasEnded() || ! $segment->end->hasStatus();
    }
}
