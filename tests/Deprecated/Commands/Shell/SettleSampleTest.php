<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Processes\Dtos\SegmentEnd;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\ApproveSample\ApproveSampleCommand;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Deprecated\Shell\Commands\SettleSample\SettleSampleCommand;
use App\Deprecated\Shell\Commands\StartSample\StartSampleCommand;
use App\Deprecated\Shell\Data\SampleOutcome;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Exceptions\SampleRefused;
use App\Deprecated\Shell\Models\EvidencePermit;
use App\Deprecated\Shell\Models\ShellRequest;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\ProcessOutputDisk;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * An approved sample runs once and leaves the request awaiting proof with the run; a failed capture gives the request
 * back to the owner.
 */
#[TestsCommand(SettleSampleCommand::class)]
final class SettleSampleTest extends TestCase
{
    use RefreshHookDatabase;

    private TestStart $start;

    private string $requestId;

    protected function setUp(): void
    {
        parent::setUp();

        ProcessOutputDisk::fake();
        $this->start = $this->journal->signedStart('Test agent');
        $this->requestId = $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new OpenShellRequestCommand(
            operation: 'acme verify',
            bindingDigest: str_repeat('a', 64),
            line: 'acme verify',
            workingFolder: sys_get_temp_dir(),
            reason: RequestPauseReason::UnknownCommand,
            projectSelectionKey: ProjectSelection::all()->key(),
        ))->get()->id;
        $this->journal->runAsStart(
            $this->start,
            new ProposeShellRuleCommand($this->requestId, 'request-1', AcmeDeclaration::proposedVerify()),
        );
    }

    public function test_the_approved_sample_runs_once_and_the_request_awaits_proof_with_the_run(): void
    {
        $permitId = $this->journal->actAsUserId(TestId::of(7))->runUnkeyed($this->approval())->get()->id;
        $this->assertSame(RequestStatus::ReadyForSample, $this->request()->status);

        $runId = $this->journal->runAsStart(
            $this->start,
            new StartSampleCommand($this->requestId, $permitId, 'first'),
        )->get()->id;
        $actual = $this->journal->runAsStart($this->start, new StartSampleCommand($this->requestId, $permitId, 'first'))->get()->id;
        $this->assertSame(
            $runId,
            $actual,
        );
        $this->assertSame(RequestStatus::CapturingSample, $this->request()->status);
        $this->assertThrows(
            fn () => $this->journal->runAsStart(
                $this->start,
                new StartSampleCommand($this->requestId, $permitId, 'second'),
            ),
            SampleRefused::class,
        );

        $this->endRun($runId, 0);
        $outcome = $this->settle();

        $this->assertSame(RequestStatus::AwaitingProof, $outcome->status);
        $this->assertSame($runId, $outcome->runId);
        $this->assertSame([1], $outcome->unsampledStatuses);
        $this->assertSame($runId, EvidencePermit::query()->findOrFail($permitId)->process_run_id);
    }

    public function test_a_failed_capture_returns_the_request_to_the_owner(): void
    {
        $permitId = $this->journal->actAsUserId(TestId::of(7))->runUnkeyed($this->approval())->get()->id;
        $runId = $this->journal->runAsStart(
            $this->start,
            new StartSampleCommand($this->requestId, $permitId, 'first'),
        )->get()->id;

        $segment = $this->segment($runId);
        $segment->start('host', 1);
        $segment->finishProcess(SegmentEnd::exited(0));
        $segment->finishDraining();

        $this->assertSame(RequestStatus::AwaitingSampleApproval, $this->settle()->status);
    }

    private function approval(): ApproveSampleCommand
    {
        return new ApproveSampleCommand($this->requestId, 1, $this->request()->source_digest);
    }

    private function settle(): SampleOutcome
    {
        return $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new SettleSampleCommand($this->requestId))->get();
    }

    private function endRun(string $runId, int $status): void
    {
        $segment = $this->segment($runId);
        $segment->start('host', 1);
        $this->journal->segmentOutput($segment, OutputStream::Stdout, <<<'TEXT'
        ok first
        done 1 0

        TEXT);
        $segment->finishProcess(SegmentEnd::exited($status));
        $segment->finishDraining();
        $this->journal->segmentCaptureMarked($segment);
    }

    private function segment(string $runId): SegmentRun
    {
        return ProcessRun::query()->withoutGlobalScopes()->findOrFail($runId)->createSegmentRun(new SegmentKey(1, 1, 'acme verify'));
    }

    private function request(): ShellRequest
    {
        return ShellRequest::query()->findOrFail($this->requestId);
    }
}
