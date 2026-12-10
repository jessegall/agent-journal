<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Bus\Contracts\ResultReceiptGate;
use App\Deprecated\Processes\Commands\RecordSegmentAssessment\RecordSegmentAssessmentCommand;
use App\Deprecated\Processes\Data\OutputProblem;
use App\Deprecated\Processes\Enums\ProblemCode;
use App\Deprecated\Processes\Enums\ResultOutcome;
use App\Deprecated\Processes\Enums\RunMode;
use App\Deprecated\Processes\Events\EvidenceFoundInvalid;
use App\Deprecated\Processes\Models\ResultReceipt;
use App\Deprecated\Processes\Models\SegmentRun;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\StartsWithApprovedAcmePair;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A check's run gets a result receipt only through the evidence validator, from a valid assessment by its approved
 * reader; anything else is a stored assessment with problem codes and no result.
 */
#[TestsCommand(RecordSegmentAssessmentCommand::class)]
final class RecordSegmentAssessmentTest extends TestCase
{
    use RefreshHookDatabase;
    use StartsWithApprovedAcmePair;

    public function test_a_valid_passing_run_gets_a_receipt_bound_to_its_revisions(): void
    {
        $segment = $this->normalRun(0, self::PASSED_OUTPUT);

        $receiptId = $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new RecordSegmentAssessmentCommand($segment->process_run_id, $segment->id))->get()->id;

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

        $reply = $this->journal->runAsStart($this->start, new RecordSegmentAssessmentCommand($segment->process_run_id, $segment->id));

        $this->assertTrue($reply->isEmpty());

        $this->assertContains(ProblemCode::OutputUnrecognized, $this->codesOf($segment));
        $this->assertFalse($segment->resultReceipts()->exists());
        Event::assertDispatched(EvidenceFoundInvalid::class);
    }

    public function test_an_exit_that_disagrees_with_the_output_is_an_outcome_conflict(): void
    {
        $segment = $this->normalRun(0, self::RESULTS_OUTPUT);

        $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new RecordSegmentAssessmentCommand($segment->process_run_id, $segment->id));

        $this->assertContains(ProblemCode::OutcomeConflict, $this->codesOf($segment));
    }

    public function test_an_undeclared_exit_status_is_an_execution_error_not_results(): void
    {
        $segment = $this->normalRun(3, self::RESULTS_OUTPUT);

        $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new RecordSegmentAssessmentCommand($segment->process_run_id, $segment->id));

        $this->assertContains(ProblemCode::ExecutionError, $this->codesOf($segment));
        $result = $segment->assessments()->sole();
        $this->assertSame(ResultOutcome::Unavailable, $result->outcome);
    }

    public function test_an_evidence_run_never_gets_a_receipt(): void
    {
        $segment = $this->normalRun(0, self::PASSED_OUTPUT, RunMode::Evidence);

        $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new RecordSegmentAssessmentCommand($segment->process_run_id, $segment->id));

        $this->assertContains(ProblemCode::NotNormalRun, $this->codesOf($segment));
        $this->assertFalse($segment->resultReceipts()->exists());
    }

    public function test_a_replay_appends_an_result_and_supersedes_the_previous_receipt(): void
    {
        $segment = $this->normalRun(0, self::PASSED_OUTPUT);
        $first = $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new RecordSegmentAssessmentCommand($segment->process_run_id, $segment->id))->get()->id;

        $second = $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new RecordSegmentAssessmentCommand($segment->process_run_id, $segment->id))->get()->id;

        $assessments = $segment->assessments()->oldestFirst()->get();
        $this->assertCount(2, $assessments);
        $this->assertSame($assessments[0]->id, $assessments[1]->replaces_assessment_id);
        $this->assertSame($second, ResultReceipt::query()->findOrFail($first)->superseded_by_id);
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
