<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Data\OutputProblem;
use App\Processes\Data\ReaderCheckpoint;
use App\Processes\Declarations\Data\VerificationContract;
use App\Processes\Dtos\OutputValidation;
use App\Processes\Dtos\ReaderResult;
use App\Processes\Dtos\VerifiedOutput;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\ProblemCode;
use App\Processes\Enums\ResultOutcome;
use App\Processes\Enums\RunMode;
use App\Processes\Enums\SegmentEndType;
use App\Processes\Exceptions\EvidenceRefused;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Shell\Enums\Outcome;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The one boundary between a run and a result: a normal run with its own exit, a complete verified capture, a reader
 * that consumed every byte and claimed what the exit means, and a held empty policy. Anything else is a problem with a
 * stable code.
 */
final readonly class EvidenceValidator
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ManifestCheck $manifests,

    ) {}

    public function validate(
        SegmentRun $segment,
        ReaderResult $read,
        ReaderCheckpoint $consumed,
        VerificationContract $contract,
    ): OutputValidation {
        $run = $this->run->forAnyoneWithId($segment->process_run_id)->one()->resolve();

        $problems = [
            ...$this->runProblems($run, $segment),
            ...$read->problems,
        ];

        if ($this->recordsDifferentOffsets($consumed, $segment)) {
            $problems[] = $this->problem(ProblemCode::OutputIncomplete, 'The reader left captured bytes unread.');
        }

        if ($segment->end_type !== SegmentEndType::Exited) {
            return new OutputValidation($problems, ResultOutcome::Unavailable);
        }

        return $this->validateExit($segment, $read, $contract, $problems);
    }

    /**
     * The verified output of a stored valid assessment, after reading its segment and run again.
     *
     * @throws EvidenceRefused
     */
    public function verify(OutputAssessment $result): VerifiedOutput
    {
        $segment = SegmentRunResolver::one($result->segment_run_id)->resolve();
        $run = $this->run->forAnyoneWithId($segment->process_run_id)->one()->resolve();

        if ($this->hasInvalidRunEvidence($result, $run, $segment)) {
            throw EvidenceRefused::notValid($result->id);
        }

        $result->assertHasRuleRevision();
        $declaration = $result->ruleRevision;
        $manifest = hash('sha256', json_encode($segment->manifestDigests(), JSON_THROW_ON_ERROR));

        return new VerifiedOutput($run, $segment, $declaration, $result, $manifest);
    }

    /**
     * @return list<OutputProblem>
     */
    private function runProblems(ProcessRun $run, SegmentRun $segment): array
    {
        $problems = [];

        if ($run->mode !== RunMode::Normal) {
            $problems[] = $this->problem(ProblemCode::NotNormalRun, 'An evidence sample never gives a result.');
        }

        if ($this->hasNotExited($segment)) {
            $problems[] = $this->problem(ProblemCode::ExitUnavailable, 'The segment did not end with its own exit.');
        }

        if (! $this->manifests->isCaptureComplete($segment)) {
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
        SegmentRun $segment,
        ReaderResult $read,
        VerificationContract $contract,
        array $problems,
    ): OutputValidation {
        $outcome = $contract->exits->outcomeOf($segment->end_code);

        if ($outcome === Outcome::ExecutionError) {
            $problems[] = $this->problem(ProblemCode::ExecutionError, "Exit {$segment->end_code} is no declared branch.");
        } elseif (! $outcome->acceptsClaim($read->claimed)) {
            $claim = "The output claims {$read->claimed->value} but exit {$segment->end_code} means {$outcome->value}.";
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

    private function recordsDifferentOffsets(
        \App\Processes\Data\ReaderCheckpoint $consumed,
        \App\Processes\Models\SegmentRun $segment,
    ): bool
    {
        return $consumed->offsets != $segment->stream_offsets;
    }

    private function hasInvalidRunEvidence(
        \App\Processes\Models\OutputAssessment $result,
        \App\Processes\Models\ProcessRun $run,
        \App\Processes\Models\SegmentRun $segment,
    ): bool
    {
        return ! $result->isValid() || $this->runProblems($run, $segment) !== [];
    }

    private function hasNotExited(\App\Processes\Models\SegmentRun $segment): bool
    {
        return $segment->lifecycle !== LifecycleStatus::Ended || $segment->end_type !== SegmentEndType::Exited;
    }

    private function hasRefusedEmptyOutput(
        bool $empty,
        \App\Processes\Declarations\Data\VerificationContract $contract,
    ): bool
    {
        return $empty && $contract->output->isEmptyRefused();
    }
}
