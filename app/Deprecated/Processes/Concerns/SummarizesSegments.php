<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Concerns;

use App\Deprecated\Processes\Dtos\SegmentSummary;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\Run\SegmentResult;
use App\Deprecated\Resolvers\Shell\PendingOperationRequestResolver;
use PhpOption\Option;
use App\Deprecated\Processes\Concerns\FindsApprovedPairs;

/**
 * Describes each segment of a run: how it ended and its result as its published receipt answers it, never a pass read
 * from the exit. The class using it takes what ResolvesProjectRules names.
 *
 * @deprecated
 */
trait SummarizesSegments
{
    use FindsApprovedPairs;

    /**
     * How one segment of the run ended and its result, without recording it as read.
     */
    private function segmentSummaryOf(ProcessRun $run, SegmentRun $segment): SegmentSummary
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
            'result' => $this->segmentResultOf($run, $segment),
        ]);
    }

    /**
     * The segment's result as its published receipt answers it, or why there is none.
     */
    private function segmentResultOf(ProcessRun $run, SegmentRun $segment): SegmentResult
    {
        if (! $run->canReply()) {
            return SegmentResult::evidenceOnly();
        }

        $receipt = $run->currentReceiptOf($segment->id);

        if ($receipt->isDefined()) {
            $published = $receipt->get()->published_result;

            return SegmentResult::recorded($published->outcome->value, $published->receiptId);
        }

        $found = $segment->currentAssessment();

        if ($found->isDefined()) {
            $codes = [];

            foreach ($found->get()->problems->items() as $problem) {
                $codes[] = $problem->code->value;
            }

            return SegmentResult::unavailable($codes);
        }

        if ($this->hasApprovedPair($segment)) {
            return SegmentResult::reading();
        }

        $request = PendingOperationRequestResolver::of($segment->operation)->resolve();

        if ($this->hasUnapprovedReaderRequest($segment, $request)) {
            return SegmentResult::noReader($request->get()->id);
        }

        return SegmentResult::unread();
    }

    /**
     * @param  Option<*>  $request
     */
    private function hasUnapprovedReaderRequest(SegmentRun $segment, Option $request): bool
    {
        return $this->projectRuleRegistry()->needsReader($segment->operation) && $request->isDefined();
    }

    private function hasApprovedPair(SegmentRun $segment): bool
    {
        return $this->approvedPairOf($segment) !== [];
    }
}
