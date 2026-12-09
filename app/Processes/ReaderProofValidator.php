<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Data\OutputProblem;
use App\Processes\Data\ProvenBranch;
use App\Processes\Declarations\Data\VerificationContract;
use App\Processes\Dtos\ProofSample;
use App\Processes\Dtos\ReaderResult;
use App\Processes\Resources\ReaderRevisionResource;
use App\Processes\Resources\SegmentRunResource;
use App\Shell\Data\ExitBranch;
use App\Shell\Exceptions\ReaderProofFailed;

/**
 * The journal's own proof of a draft reader: every run is a complete run of the request's actor, a permitted sample or
 * its own ordinary run of the command, replayed over its stored bytes, where the reader accounts for every record,
 * claims what the exit branch means and honours the empty policy. Every exit branch of the contract needs a run.
 */
final readonly class ReaderProofValidator
{
    public function __construct(
        private ReaderReplay $replays,
        private ManifestCheck $manifests,
    ) {}

    /**
     * The exit branches the samples prove; refused with every failure when a sample fails or a branch of the
     * contract has no sample.
     *
     * @param  list<ProofSample>  $samples
     * @return list<ProvenBranch>
     *
     * @throws ReaderProofFailed
     */
    public function validate(ReaderRevisionResource $reader, VerificationContract $contract, array $samples): array
    {
        $failures = [];
        $proven = [];

        foreach ($samples as $sample) {
            $sampleFailures = $this->sampleFailures($reader, $contract, $sample);

            $isCleanSample = $sampleFailures === [] && $sample->segment !== null;

            if ($isCleanSample) {
                $proven[] = $this->branchOf($contract, $sample->segment, $sample->manifestDigests);
            }

            array_push($failures, ...$sampleFailures);
        }

        $unproven = $this->unprovenStatuses($contract, $proven);

        if ($this->hasMissingProof($failures, $unproven)) {
            throw ReaderProofFailed::because($failures, $unproven);
        }

        return $proven;
    }

    /**
     * @return list<string>
     */
    private function sampleFailures(
        ReaderRevisionResource $reader,
        VerificationContract $contract,
        ProofSample $sample,
    ): array {
        if ($this->isIncompleteSample($sample)) {
            return $sample->failures;
        }

        if (! $this->manifests->isCaptureComplete($sample->segment, $sample->chunks)) {
            return ["run {$sample->runId}: its captured output is not complete"];
        }

        $replayFailures = $this->replayFailures($reader, $contract, $sample);

        return array_map(static fn (string $failure) => "run {$sample->runId}: {$failure}", $replayFailures);
    }

    /**
     * @param  array<string, string>  $manifests
     */
    private function branchOf(
        VerificationContract $contract,
        SegmentRunResource $segment,
        array $manifests,
    ): ProvenBranch {
        $outcome = $contract->exits->outcomeOf($segment->endCode);

        return new ProvenBranch($segment->endCode, $outcome, $segment->processRunId, $segment->id, $manifests);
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
     * @return list<string>
     */
    private function replayFailures(
        ReaderRevisionResource $reader,
        VerificationContract $contract,
        ProofSample $sample,
    ): array {
        $endCode = $sample->segment->endCode;
        $result = $this->replays->replay($reader, $contract, $sample->outputs, $sample->end)->result;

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

        $outcome = $contract->exits->outcomeOf($endCode);

        if (! $outcome->acceptsClaim($result->claimed)) {
            $claimed = $result->claimed->value;
            $failures[] = "the reader claims {$claimed} for exit {$endCode}, which means {$outcome->value}";
        }

        if ($this->hasRefusedEmptyOutput($result, $contract)) {
            $failures[] = 'the reader found no record and the contract does not allow an empty output';
        }

        return $failures;
    }

    private function hasRefusedEmptyOutput(
        ReaderResult $result,
        VerificationContract $contract,
    ): bool {
        return $result->records === [] && $contract->output->isEmptyRefused();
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

    private function isIncompleteSample(ProofSample $sample): bool
    {
        return $sample->failures !== [] || $sample->segment === null || $sample->end === null;
    }
}
