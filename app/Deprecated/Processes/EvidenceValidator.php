<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Deprecated\Processes\Data\OutputProblem;
use App\Deprecated\Processes\Data\ReaderCheckpoint;
use App\Deprecated\Processes\Declarations\Data\VerificationContract;
use App\Deprecated\Processes\Dtos\CapturedSegment;
use App\Deprecated\Processes\Dtos\OutputValidation;
use App\Deprecated\Processes\Dtos\ReaderResult;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Processes\Enums\ProblemCode;
use App\Deprecated\Processes\Enums\ResultOutcome;
use App\Deprecated\Processes\Enums\RunMode;
use App\Deprecated\Processes\Enums\SegmentEndType;
use App\Deprecated\Processes\Exceptions\EvidenceRefused;
use App\Deprecated\Processes\Resources\SegmentRunResource;
use App\Deprecated\Shell\Enums\Outcome;
use App\Deprecated\Processes\ManifestValidator;

/**
 * The one boundary between a run and a result: a normal run with its own exit, a complete verified capture, a reader
 * that consumed every byte and claimed what the exit means, and a held empty policy. Anything else is a problem with a
 * stable code.
 *
 * @deprecated
 */
final readonly class EvidenceValidator
{
    public function __construct(
        private ManifestValidator $manifests,
    ) {}

    public function validate(
        CapturedSegment $captured,
        ReaderResult $read,
        ReaderCheckpoint $consumed,
        VerificationContract $contract,
    ): OutputValidation {
        $segment = $captured->segment;

        $problems = [
            ...$this->runProblems($captured),
            ...$read->problems,
        ];

        $hasMovedOffsets = $consumed->offsets != $segment->streamOffsets;

        if ($hasMovedOffsets) {
            $problems[] = $this->problem(ProblemCode::OutputIncomplete, 'The reader left captured bytes unread.');
        }

        if ($segment->endType !== SegmentEndType::Exited) {
            return new OutputValidation($problems, ResultOutcome::Unavailable);
        }

        return $this->validateExit($segment, $read, $contract, $problems);
    }

    /**
     * Refuses a receipt from an assessment whose run evidence no longer holds: a run that is not normal, a segment
     * that did not exit by itself, or a capture that is not complete.
     *
     * @throws EvidenceRefused
     */
    public function assertRunEvidence(CapturedSegment $captured, string $assessmentId): void
    {
        if ($this->hasRunProblems($captured)) {
            throw EvidenceRefused::notValid($assessmentId);
        }
    }

    /**
     * @return list<OutputProblem>
     */
    private function runProblems(CapturedSegment $captured): array
    {
        $segment = $captured->segment;
        $problems = [];

        if ($captured->run->mode !== RunMode::Normal) {
            $problems[] = $this->problem(ProblemCode::NotNormalRun, 'An evidence sample never gives a result.');
        }

        $hasNotExited = $segment->lifecycle !== LifecycleStatus::Ended || $segment->endType !== SegmentEndType::Exited;

        if ($hasNotExited) {
            $problems[] = $this->problem(ProblemCode::ExitUnavailable, 'The segment did not end with its own exit.');
        }

        if (! $this->manifests->isCaptureComplete($segment, $captured->chunks)) {
            $problems[] = $this->problem(ProblemCode::OutputIncomplete, 'The captured output is not complete.');
        }

        return $problems;
    }

    private function problem(ProblemCode $code, string $explanation): OutputProblem
    {
        return OutputProblem::ofWholeOutput($code, '', $explanation);
    }

    private function resultOutcome(bool $isEmpty, Outcome $outcome): ResultOutcome
    {
        if ($isEmpty) {
            return ResultOutcome::AllowedEmpty;
        }

        return ResultOutcome::of($outcome);
    }

    /** @param list<OutputProblem> $problems */
    private function validateExit(
        SegmentRunResource $segment,
        ReaderResult $read,
        VerificationContract $contract,
        array $problems,
    ): OutputValidation {
        $outcome = $contract->exits->outcomeOf($segment->endCode);

        if ($outcome === Outcome::ExecutionError) {
            $problems[] = $this->problem(ProblemCode::ExecutionError, "Exit {$segment->endCode} is no declared branch.");
        } elseif (! $outcome->acceptsClaim($read->claimed)) {
            $claim = "The output claims {$read->claimed->value} but exit {$segment->endCode} means {$outcome->value}.";
            $problems[] = $this->problem(ProblemCode::OutcomeConflict, $claim);
        }

        $empty = $read->records === [];

        if ($this->hasRefusedEmptyOutput($empty, $contract)) {
            $problems[] = $this->problem(ProblemCode::OutputMissing, 'The contract does not allow an empty output.');
        }

        if ($this->hasProblems($problems)) {
            return new OutputValidation($problems, ResultOutcome::Unavailable);
        }

        return new OutputValidation([], $this->resultOutcome($empty, $outcome));
    }

    /**
     * @param  array<array-key, mixed>  $problems
     *
     * @phpstan-assert-if-true !array{} $problems
     */
    private function hasProblems(array $problems): bool
    {
        return $problems !== [];
    }

    private function hasRefusedEmptyOutput(
        bool $isEmpty,
        VerificationContract $contract,
    ): bool {
        return $isEmpty && $contract->output->isEmptyRefused();
    }

    private function hasRunProblems(CapturedSegment $captured): bool
    {
        return $this->runProblems($captured) !== [];
    }
}
