<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Bus\Contracts\ResultReceiptGate;
use App\Deprecated\Processes\Commands\AssessSegmentOutput\AssessSegmentOutputCommand;
use App\Deprecated\Processes\Data\OutputProblem;
use App\Deprecated\Processes\Enums\ProblemCode;
use App\Deprecated\Processes\Enums\ResultOutcome;
use App\Deprecated\Processes\Events\EvidenceFoundInvalid;
use App\Deprecated\Processes\Models\ResultReceipt;
use App\Deprecated\Processes\Models\SegmentRun;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\StartsWithApprovedAcmePair;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An agent's ended check gets a result receipt from a valid assessment by its approved reader, and an invalid one is
 * stored with its problem codes, no receipt and a notice of the invalid evidence.
 */
#[TestsCommand(AssessSegmentOutputCommand::class)]
final class AssessSegmentOutputTest extends TestCase
{
    use RefreshHookDatabase;
    use StartsWithApprovedAcmePair;

    public function test_a_valid_passing_run_gets_a_receipt_bound_to_its_revisions(): void
    {
        $segment = $this->normalRun(0, self::PASSED_OUTPUT);

        $receiptId = $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new AssessSegmentOutputCommand($segment->process_run_id, $segment->id))->get()->id;

        $receipt = ResultReceipt::query()->findOrFail($receiptId);
        $this->assertSame(ResultOutcome::Passed, $receipt->outcome);
        $this->assertSame($segment->id, $receipt->segment_run_id);
        $published = $this->app->make(ResultReceiptGate::class)->forSegment($segment->process_run_id, $segment->id);
        $this->assertSame($receiptId, $published->get()->receiptId);
    }

    public function test_unrecognized_bytes_give_no_receipt_and_the_invalid_evidence_is_notified(): void
    {
        Event::fake([EvidenceFoundInvalid::class]);
        $segment = $this->normalRun(0, "error: disk full\n".self::PASSED_OUTPUT);

        $reply = $this->journal->runAsStart($this->start, new AssessSegmentOutputCommand($segment->process_run_id, $segment->id));

        $this->assertTrue($reply->isEmpty());

        $this->assertContains(ProblemCode::OutputUnrecognized, $this->codesOf($segment));
        $this->assertFalse($segment->resultReceipts()->exists());
        Event::assertDispatched(EvidenceFoundInvalid::class);
    }

    /**
     * @return list<ProblemCode>
     */
    private function codesOf(SegmentRun $segment): array
    {
        $result = $segment->currentAssessment()->get();

        return array_map(fn (OutputProblem $problem): ProblemCode => $problem->code, $result->problems->items());
    }
}
