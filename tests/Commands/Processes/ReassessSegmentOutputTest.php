<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Access\Exceptions\ActorNotAllowed;
use App\Processes\Commands\AssessSegmentOutput\AssessSegmentOutputCommand;
use App\Processes\Commands\ReassessSegmentOutput\ReassessSegmentOutputCommand;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\RunMode;
use App\Processes\Exceptions\ReplayRefused;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\ResultReceipt;
use App\Processes\Models\SegmentRun;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Processes\StartsWithApprovedAcmePair;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestId;
use Tests\TestCase;

/**
 * A replay of an ended segment appends a linked assessment and runs nothing again; an evidence run and an unended segment
 * are not replayed, and an agent that did not run it is refused.
 */
#[TestsCommand(ReassessSegmentOutputCommand::class)]
final class ReassessSegmentOutputTest extends TestCase
{
    use RefreshHookDatabase;
    use StartsWithApprovedAcmePair;

    public function test_a_replay_appends_a_linked_assessment_and_runs_nothing_again(): void
    {
        $segment = $this->normalRun(0, self::PASSED_OUTPUT);
        $first = $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new AssessSegmentOutputCommand($segment->process_run_id, $segment->id))->get()->id;
        $runs = ProcessRun::query()->withoutGlobalScopes()->count();

        $second = $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(new ReassessSegmentOutputCommand($segment->process_run_id, $segment->id))->get()->id;

        $assessments = OutputAssessment::query()
            ->where('segment_run_id', $segment->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $this->assertSame($assessments[0]->id, $assessments[1]->replaces_assessment_id);
        $this->assertSame($second, ResultReceipt::query()->findOrFail($first)->superseded_by_id);
        $this->assertSame($runs, ProcessRun::query()->withoutGlobalScopes()->count());
        $this->assertSame(1, SegmentRun::query()->where('process_run_id', $segment->process_run_id)->count());
    }

    public function test_an_agent_that_did_not_run_it_is_refused(): void
    {
        $segment = $this->normalRun(0, self::PASSED_OUTPUT);

        $this->journal->agent('Other')->actAs('Other')->assertRefused(
            ActorNotAllowed::class,
            fn () => $this->journal->runUnkeyed(new ReassessSegmentOutputCommand($segment->process_run_id, $segment->id)),
        );
    }

    public function test_an_evidence_run_and_an_open_segment_are_not_replayed(): void
    {
        $evidence = $this->normalRun(0, self::PASSED_OUTPUT, RunMode::Evidence);
        $this->assertThrows(
            fn () => $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(new ReassessSegmentOutputCommand($evidence->process_run_id, $evidence->id)),
            ReplayRefused::class,
        );

        $running = ProcessRun::query()->withoutGlobalScopes()->findOrFail($evidence->process_run_id)->createSegmentRun(new SegmentKey(2, 1, 'acme verify'));
        $this->assertThrows(
            fn () => $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(new ReassessSegmentOutputCommand($running->process_run_id, $running->id)),
            ReplayRefused::class,
        );
    }
}
