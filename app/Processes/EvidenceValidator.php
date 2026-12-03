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
use App\Processes\Enums\PartEndType;
use App\Processes\Enums\ProblemCode;
use App\Processes\Enums\ResultOutcome;
use App\Processes\Enums\RunMode;
use App\Processes\Exceptions\EvidenceRefused;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Shell\Enums\Outcome;
use App\Shell\Models\RuleRevision;

/**
 * The one boundary between a run and a result: a normal run with its own exit, a complete verified capture, a reader
 * that consumed every byte and claimed what the exit means, and a held empty policy. Anything else is a problem with a
 * stable code.
 */
final readonly class EvidenceValidator
{
    public function __construct(private ManifestCheck $manifests) {}

    public function validate(
        PartRun $part,
        ReaderResult $read,
        ReaderCheckpoint $consumed,
        VerificationContract $contract,
    ): OutputValidation {
        $run = ProcessRun::findForAnyActor($part->process_run_id);

        $problems = [
            ...$this->runProblems($run, $part),
            ...$read->problems,
        ];

        if ($consumed->offsets != $part->stream_offsets) {
            $problems[] = $this->problem(ProblemCode::OutputIncomplete, 'The reader left captured bytes unread.');
        }

        if ($part->end_type !== PartEndType::Exited) {
            return new OutputValidation($problems, ResultOutcome::Unavailable);
        }

        $outcome = $contract->exits->outcomeOf($part->end_code);

        if ($outcome === Outcome::ExecutionError) {
            $problems[] = $this->problem(ProblemCode::ExecutionError, "Exit {$part->end_code} is no declared branch.");
        } elseif (! $outcome->acceptsClaim($read->claimed)) {
            $claim = "The output claims {$read->claimed->value} but exit {$part->end_code} means {$outcome->value}.";
            $problems[] = $this->problem(ProblemCode::OutcomeConflict, $claim);
        }

        $empty = $read->records === [];

        if ($empty && $contract->output->isEmptyRefused()) {
            $problems[] = $this->problem(ProblemCode::OutputMissing, 'The contract does not allow an empty output.');
        }

        if ($problems !== []) {
            return new OutputValidation($problems, ResultOutcome::Unavailable);
        }

        return new OutputValidation([], $this->resultOutcome($empty, $outcome));
    }

    /**
     * The verified output of a stored valid assessment, after reading its part and run again.
     *
     * @throws EvidenceRefused
     */
    public function verify(OutputAssessment $result): VerifiedOutput
    {
        $part = PartRun::query()->findOrFail($result->part_run_id);
        $run = ProcessRun::findForAnyActor($part->process_run_id);

        if (! $result->isValid() || $this->runProblems($run, $part) !== []) {
            throw EvidenceRefused::notValid($result->id);
        }

        $declaration = RuleRevision::query()->findOrFail($result->rule_revision_id);
        $manifest = hash('sha256', json_encode($part->manifestDigests(), JSON_THROW_ON_ERROR));

        return new VerifiedOutput($run, $part, $declaration, $result, $manifest);
    }

    /**
     * @return list<OutputProblem>
     */
    private function runProblems(ProcessRun $run, PartRun $part): array
    {
        $problems = [];

        if ($run->mode !== RunMode::Normal) {
            $problems[] = $this->problem(ProblemCode::NotNormalRun, 'An evidence sample never gives a result.');
        }

        if ($part->lifecycle !== LifecycleStatus::Ended || $part->end_type !== PartEndType::Exited) {
            $problems[] = $this->problem(ProblemCode::ExitUnavailable, 'The part did not end with its own exit.');
        }

        $manifest = $this->manifests->stateOf($part);

        if (! $part->capture_state->isComplete() || ! $manifest->isComplete()) {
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
}
