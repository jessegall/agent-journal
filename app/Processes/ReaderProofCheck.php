<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Data\OutputProblem;
use App\Processes\Data\ProvenBranch;
use App\Processes\Declarations\Data\VerificationContract;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\ReaderRevision;
use App\Shell\Data\ExitBranch;
use App\Shell\Exceptions\ReaderProofFailed;
use App\Shell\Models\ShellRequest;

/**
 * The journal's own proof of a draft reader: every run is a complete run of the request's actor, a permitted sample or
 * its own ordinary run of the command, replayed over its stored bytes, where the reader accounts for every record,
 * claims what the exit branch means and honours the empty policy. Every exit branch of the contract needs a run.
 */
final readonly class ReaderProofCheck
{
    public function __construct(private ReaderReplay $replays, private ManifestCheck $manifests) {}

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
        $runs = ProcessRun::query()->ownedBy($request->actor())->whereKey($runIds)->limit(100)->get()->keyBy('id');
        $failures = [];
        $proven = [];

        foreach ($runIds as $runId) {
            $run = $runs->get($runId);

            if ($run === null) {
                $failures[] = "run {$runId} is no run of the request's actor";

                continue;
            }

            $part = $this->samplePart($request, $run);
            $runFailures = $this->runFailures($request, $run, $part);

            if ($runFailures === []) {
                $runFailures = $this->replayFailures($reader, $contract, $part);
            }

            if ($runFailures === []) {
                $proven[] = $this->branchOf($contract, $part);
            }

            foreach ($runFailures as $failure) {
                $failures[] = "run {$runId}: {$failure}";
            }
        }

        $unproven = $this->unprovenStatuses($contract, $proven);

        if ($failures !== [] || $unproven !== []) {
            throw ReaderProofFailed::because($failures, $unproven);
        }

        return $proven;
    }

    private function samplePart(ShellRequest $request, ProcessRun $run): PartRun|null
    {
        return $run->parts()->ofOperation($request->operation)->lastAttemptFirst()->first();
    }

    /**
     * @return list<string>
     */
    private function runFailures(ShellRequest $request, ProcessRun $run, PartRun|null $part): array
    {
        if ($part === null) {
            return ["no part of the run is {$request->operation}"];
        }

        if (! $run->hasEnded() || ! $part->end->hasStatus()) {
            return ['the run has not ended with its own exit status'];
        }

        $manifest = $this->manifests->stateOf($part);

        if (! $part->capture_state->isComplete() || ! $manifest->isComplete()) {
            return ['its captured output is not complete'];
        }

        if (! $request->hasReadEvidence($run)) {
            return ["the request's actor has not read its envelope and every stream it wrote"];
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private function replayFailures(ReaderRevision $reader, VerificationContract $contract, PartRun $part): array
    {
        $result = $this->replays->replay($reader, $contract, $part)->result;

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

        $outcome = $contract->exits->outcomeOf($part->end_code);

        if (! $outcome->acceptsClaim($result->claimed)) {
            $claimed = $result->claimed->value;
            $failures[] = "the reader claims {$claimed} for exit {$part->end_code}, which means {$outcome->value}";
        }

        if ($result->records === [] && $contract->output->isEmptyRefused()) {
            $failures[] = 'the reader found no record and the contract does not allow an empty output';
        }

        return $failures;
    }

    private function branchOf(VerificationContract $contract, PartRun $part): ProvenBranch
    {
        $partResource = $part->asResource();

        $outcome = $contract->exits->outcomeOf($part->end_code);

        return new ProvenBranch(
            $partResource->endCode,
            $outcome,
            $partResource->processRunId,
            $partResource->id,
            $part->manifestDigests(),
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
}
