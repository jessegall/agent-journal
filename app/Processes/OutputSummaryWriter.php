<?php

declare(strict_types=1);

namespace App\Processes;

use App\Bus\Contracts\ResultReceiptGate;
use App\Processes\Data\OutputProblem;
use App\Processes\Dtos\SegmentSummary;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\Run\SegmentResult;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\ActiveRuleSet;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Describes each segment of a run: how it ended and its result as the one receipt gate answers it, never a pass read
 * from the exit.
 */
final readonly class OutputSummaryWriter
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShellRequestResolver $request,

        // ----------[ Dependencies ]----------

        private ResultReceiptGate $receipts,
        private ActiveRuleSet $rules,
        private SegmentAssessor $assessments,

    ) {}

    /**
     * How one segment of the run ended and its result, without recording it as read.
     */
    public function segmentOf(ProcessRun $run, SegmentRun $segment): SegmentSummary
    {
        return SegmentSummary::from([
            'node' => $segment->syntax_node,
            'attempt' => $segment->attempt,
            'operation' => $segment->operation,
            'lifecycle' => $segment->lifecycle,
            'end' => $segment->end_type,
            'code' => $segment->end->hasStatus() ? $segment->end_code : null,
            'capture' => $segment->capture_state,
            'bytes' => $segment->stream_offsets,
            'result' => $this->resultOf($run, $segment),
        ]);
    }

    /**
     * The segment's result as the one receipt gate answers it, or why there is none.
     */
    private function resultOf(ProcessRun $run, SegmentRun $segment): SegmentResult
    {
        if (! $run->canReply()) {
            return SegmentResult::evidenceOnly();
        }

        $receipt = $this->receipts->forSegment($segment->id);

        if ($receipt->isDefined()) {
            return SegmentResult::recorded($receipt->get()->outcome->value, $receipt->get()->receiptId);
        }

        $found = $segment->currentAssessment();

        if ($found->isEmpty()) {
            if ($this->hasAssessment($segment)) {
                return SegmentResult::reading();
            }

            $request = $this->request->openForOperation($segment->operation)->optional()->resolve();

            if ($this->hasUnapprovedReaderRequest($segment, $request)) {
                return SegmentResult::noReader($request->get()->id);
            }

            return SegmentResult::unread();
        }

        $result = $found->get();

        $codes = array_map(fn (OutputProblem $problem) => $problem->code->value, $result->problems->items());

        return SegmentResult::unavailable($codes);
    }

    private function hasAssessment(\App\Processes\Models\SegmentRun $segment): bool
    {
        return $this->assessments->pairOf($segment) !== [];
    }

    /** @param  \PhpOption\Option<*>  $request */
    private function hasUnapprovedReaderRequest(
        \App\Processes\Models\SegmentRun $segment,
        \PhpOption\Option $request,
    ): bool
    {
        return $this->rules->registry()->needsReader($segment->operation) && $request->isDefined();
    }
}
