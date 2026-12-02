<?php

declare(strict_types=1);

namespace App\Processes;

use App\Agents\Data\EvidenceRange;
use App\Api\Processes\OutputSummary;
use App\Api\Processes\PartSummary;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\ResultReceipts;
use App\CommandRules\ActiveRules;
use App\CommandRules\Commands\RecordEvidenceReads\RecordEvidenceReadsCommand;
use App\CommandRules\Models\CommandRequest;
use App\Processes\Data\OutputProblem;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\RunOutcome;
use App\Processes\Run\PartResult;

/**
 * Builds a run's output summary and records it as evidence read: each part with how it ended and its result as the
 * one receipt gate answers it, never a pass read from the exit.
 */
final readonly class OutputSummaries
{
    public function __construct(
        private ResultReceipts $receipts,
        private CommandBus $commands,
        private ActiveRules $rules,
        private PartAssessments $assessments,
    ) {}

    public function of(ProcessRun $run): OutputSummary
    {
        $parts = $run->parts()->bySyntaxNodeThenAttempt()->limit(ProcessRun::PART_LIMIT)->get();
        $envelopes = $parts->map(fn (PartRun $part) => EvidenceRange::envelope($part->id))->all();
        $shown = RunOutcome::resolveVersionOf($run->id);
        $this->commands->run(new RecordEvidenceReadsCommand($run->id, array_values($envelopes), $shown));

        return OutputSummary::from([
            'label' => 'diagnostic output',
            'mode' => $run->mode->value,
            'lifecycle' => $run->lifecycle->value,
            'parts' => array_values($parts->map(fn (PartRun $part) => $this->partOf($run, $part))->all()),
        ]);
    }

    private function partOf(ProcessRun $run, PartRun $part): PartSummary
    {
        return PartSummary::from([
            'node' => $part->syntax_node,
            'attempt' => $part->attempt,
            'operation' => $part->operation,
            'lifecycle' => $part->lifecycle->value,
            'end' => $part->end_type->value,
            'code' => $part->end->hasStatus() ? $part->end_code : null,
            'capture' => $part->capture_state->value,
            'bytes' => $part->stream_offsets,
            'result' => $this->resultOf($run, $part)->toArray(),
        ]);
    }

    /**
     * The part's result as the one receipt gate answers it, or why there is none.
     */
    private function resultOf(ProcessRun $run, PartRun $part): PartResult
    {
        if (! $run->canAnswer()) {
            return PartResult::evidenceOnly();
        }

        $receipt = $this->receipts->forPart($part->id);

        if ($receipt->isDefined()) {
            return PartResult::receipted($receipt->get()->outcome->value, $receipt->get()->receiptId);
        }

        $result = OutputAssessment::findLatestOf($part);

        if ($result === null) {
            if ($this->assessments->pairOf($part) !== []) {
                return PartResult::reading();
            }

            $request = CommandRequest::findOpenOfOperation($part->operation);

            if ($this->rules->registry()->needsReader($part->operation) && $request !== null) {
                return PartResult::noReader($request->id);
            }

            return PartResult::unread();
        }

        $codes = array_map(fn (OutputProblem $problem) => $problem->code->value, $result->problems->items());

        return PartResult::unavailable($codes);
    }
}
