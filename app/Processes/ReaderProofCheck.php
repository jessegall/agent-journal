<?php

declare(strict_types=1);

namespace App\Processes;

use App\Actors\ActorReference;
use App\Processes\Data\OutputProblem;
use App\Processes\Data\ProvenBranch;
use App\Processes\Declarations\Data\VerificationContract;
use App\Processes\Dtos\ReaderResult;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\ReaderRevision;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Shell\Data\ExitBranch;
use App\Shell\Exceptions\ReaderProofFailed;
use App\Shell\Models\ShellRequest;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The journal's own proof of a draft reader: every run is a complete run of the request's actor, a permitted sample or
 * its own ordinary run of the command, replayed over its stored bytes, where the reader accounts for every record,
 * claims what the exit branch means and honours the empty policy. Every exit branch of the contract needs a run.
 */
final readonly class ReaderProofCheck
{
    public function __construct(
        private ReaderReplay $replays,
        private ManifestCheck $manifests,
    ) {}

    /**
     * @param  list<string>  $runIds
     * @return list<ProvenBranch>
     *
     * @throws ReaderProofFailed
     */
    public function prove(
        ShellRequest $request,
        ReaderRevision $reader,
        VerificationContract $contract,
        array $runIds,
    ): array {
        // A sample is a run of the request's actor: one an owner's permit allowed, or one of its own ordinary runs of
        // the command, which runs with no reader; the checks below hold either to the same proof.
        $actor = $request->actor();
        $runs = self::ownRunsOf($actor, $runIds);

        return $this->proveSamples($request, $reader, $contract, $runIds, $runs);
    }

    /**
     * The actor's own runs among the ids, by id; an id of no run or of another actor's run is left out.
     *
     * @param  list<string>  $runIds
     * @return Collection<string, ProcessRun>
     */
    private static function ownRunsOf(ActorReference $actor, array $runIds): Collection
    {
        $runs = [];

        foreach ($runIds as $runId) {
            $run = self::ownRunOf($actor, $runId);

            if ($run->isDefined()) {
                $runs[$runId] = $run->get();
            }
        }

        return collect($runs);
    }

    /**
     * The actor's run of the id; none when there is no such run or another actor's.
     *
     * @return Option<ProcessRun>
     */
    private static function ownRunOf(ActorReference $actor, string $runId): Option
    {
        $run = ProcessRunResolver::option($runId)->acrossOwners()->resolve();

        return $run->filter(static fn (ProcessRun $found) => $found->isOwnedBy($actor));
    }

    private function sampleSegment(ShellRequest $request, ProcessRun $run): SegmentRun|null
    {
        return $run->segments()->ofOperation($request->operation)->lastAttemptFirst()->first();
    }

    /**
     * @return list<string>
     */
    private function runFailures(ShellRequest $request, ProcessRun $run, SegmentRun|null $segment = null): array
    {
        if ($segment === null) {
            return ["no segment of the run is {$request->operation}"];
        }

        if ($this->hasIncompleteExitEvidence($run, $segment)) {
            return ['the run has not ended with its own exit status'];
        }

        if (! $this->manifests->isCaptureComplete($segment)) {
            return ['its captured output is not complete'];
        }

        $reads = $run->readsBy($request->actor(), 1_000);
        $segments = $run->segment_batch;

        if (! $request->hasReadEvidence($reads, $segments)) {
            return ["the request's actor has not read its envelope and every stream it wrote"];
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private function replayFailures(ReaderRevision $reader, VerificationContract $contract, SegmentRun $segment): array
    {
        $result = $this->replays->replay($reader, $contract, $segment)->result;

        $failures = array_map(
            fn (OutputProblem $problem) => sprintf(
                '%s at %s bytes %s-%s: %s',
                $problem->code->value,
                $problem->stream?->value,
                $problem->start,
                $problem->end,
                $problem->explanation,
            ),
            $result->problems,
        );

        $outcome = $contract->exits->outcomeOf($segment->end_code);

        if (! $outcome->acceptsClaim($result->claimed)) {
            $claimed = $result->claimed->value;
            $failures[] = "the reader claims {$claimed} for exit {$segment->end_code}, which means {$outcome->value}";
        }

        if ($this->hasRefusedEmptyOutput($result, $contract)) {
            $failures[] = 'the reader found no record and the contract does not allow an empty output';
        }

        return $failures;
    }

    private function branchOf(VerificationContract $contract, SegmentRun $segment): ProvenBranch
    {
        $segmentResource = $segment->asResource();

        $outcome = $contract->exits->outcomeOf($segmentResource->endCode);

        return new ProvenBranch(
            $segmentResource->endCode,
            $outcome,
            $segmentResource->processRunId,
            $segmentResource->id,
            $segment->manifestDigests(),
        );
    }

    /**
     * @param  list<ProvenBranch>  $proven
     * @return list<int>
     */
    private function unprovenStatuses(VerificationContract $contract, array $proven): array
    {
        $covered = array_map(fn (ProvenBranch $branch) => $branch->status, $proven);
        $missing = $contract->exits->branchesMissing($covered);

        return array_map(fn (ExitBranch $branch) => $branch->status, $missing);
    }

    /**
     * @param  list<string>  $runIds
     * @param  Collection<string, ProcessRun>  $runs
     * @return list<ProvenBranch>
     */
    private function proveSamples(
        ShellRequest $request,
        ReaderRevision $reader,
        VerificationContract $contract,
        array $runIds,
        Collection $runs,
    ): array {
        $failures = [];
        $proven = [];

        foreach ($runIds as $runId) {
            $run = $runs->get($runId);

            if ($run === null) {
                $failures[] = "run {$runId} is no run of the request's actor";

                continue;
            }

            $segment = $this->sampleSegment($request, $run);
            $runFailures = $this->runFailures($request, $run, $segment);

            if ($this->hasNoRunFailures($runFailures)) {
                $runFailures = $this->replayFailures($reader, $contract, $segment);
            }

            if ($this->hasNoRunFailures($runFailures)) {
                $proven[] = $this->branchOf($contract, $segment);
            }

            foreach ($runFailures as $failure) {
                $failures[] = "run {$runId}: {$failure}";
            }
        }

        $unproven = $this->unprovenStatuses($contract, $proven);

        if ($this->hasMissingProof($failures, $unproven)) {
            throw ReaderProofFailed::because($failures, $unproven);
        }

        return $proven;
    }

    private function hasIncompleteExitEvidence(
        ProcessRun $run,
        SegmentRun $segment,
    ): bool {
        return ! $run->hasEnded() || ! $segment->end->hasStatus();
    }

    private function hasRefusedEmptyOutput(
        ReaderResult $result,
        VerificationContract $contract,
    ): bool {
        return $result->records === [] && $contract->output->isEmptyRefused();
    }

    /**
     * @param  array<array-key, mixed>  $failures
     *
     * @phpstan-assert-if-true array{} $failures
     */
    private function hasNoRunFailures(array $failures): bool
    {
        return $failures === [];
    }

    /**
     * @param  array<array-key, mixed>  $failures
     * @param  array<array-key, mixed>  $unproven
     *
     * @phpstan-assert-if-false =array{} $failures
     * @phpstan-assert-if-false =array{} $unproven
     */
    private function hasMissingProof(array $failures, array $unproven): bool
    {
        return $failures !== [] || $unproven !== [];
    }
}
