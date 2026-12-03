<?php

declare(strict_types=1);

namespace App\Processes;

use App\Bus\Contracts\ResultReceipts;
use App\Processes\Data\OutputProblem;
use App\Processes\Dtos\PartSummary;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\Run\PartResult;
use App\Shell\ActiveRules;
use App\Shell\Models\ShellRequest;

/**
 * Describes each part of a run: how it ended and its result as the one receipt gate answers it, never a pass read
 * from the exit.
 */
final readonly class OutputSummaries
{
    public function __construct(
        private ResultReceipts $receipts,
        private ActiveRules $rules,
        private PartAssessments $assessments,
    ) {}

    /**
     * How one part of the run ended and its result, without recording it as read.
     */
    public function partOf(ProcessRun $run, PartRun $part): PartSummary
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
        if (! $run->canReply()) {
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

            $request = ShellRequest::findOpenOfOperation($part->operation);

            if ($this->rules->registry()->needsReader($part->operation) && $request !== null) {
                return PartResult::noReader($request->id);
            }

            return PartResult::unread();
        }

        $codes = array_map(fn (OutputProblem $problem) => $problem->code->value, $result->problems->items());

        return PartResult::unavailable($codes);
    }
}
