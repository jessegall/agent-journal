<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Dtos\EvidenceRange;
use App\Agents\Models\Agent;
use App\Deprecated\Processes\Dtos\SegmentEnd;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Enums\RunMode;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Deprecated\Shell\Commands\RecordEvidenceViews\RecordEvidenceViewsCommand;
use App\Deprecated\Shell\Enums\EvidenceSource;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Models\ShellRequest;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\ProcessOutputDisk;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestRunAdmissionFactory;
use Tests\Deprecated\TestCase;

/**
 * A sample's evidence counts as read only after its envelope and every written stream were read; stream reads without
 * the envelope do not count.
 */
#[TestsCommand(RecordEvidenceViewsCommand::class)]
final class RecordEvidenceViewsTest extends TestCase
{
    use RefreshHookDatabase;

    private TestStart $start;

    private const string OPERATION = 'acme verify';

    private ShellRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->idleAgent('Test agent')->startSession('Test agent', 'Test agent');
        $this->start = $this->journal->testStartCalled('Test agent');

        ProcessOutputDisk::fake();
        $requestId = $this->journal->actAs('Test agent')->run(new OpenShellRequestCommand(
            operation: self::OPERATION,
            bindingDigest: str_repeat('a', 64),
            line: self::OPERATION,
            workingFolder: '/projects/acme',
            reason: RequestPauseReason::UnknownCommand,
            projectSelectionKey: ProjectSelection::all()->key(),
        ))->get()->id;
        $this->journal->actAs('Test agent')->run(
            new ProposeShellRuleCommand($requestId, 'request-1', AcmeDeclaration::proposedVerify()),
        );
        $this->request = ShellRequest::query()->findOrFail($requestId);
    }

    public function test_the_evidence_counts_as_read_only_after_the_message_and_every_written_stream(): void
    {
        $run = $this->sampleRun();
        $this->assertFalse($this->hasReadEvidence($run));

        $this->read($run, EvidenceRange::message($this->segmentOf($run)));
        $this->read($run, EvidenceRange::bytes($this->segmentOf($run), EvidenceSource::Stdout, 0, 5));
        $this->assertFalse($this->hasReadEvidence($run));

        $this->read($run, EvidenceRange::bytes($this->segmentOf($run), EvidenceSource::Stderr, 0, 5));
        $this->assertTrue($this->hasReadEvidence($run));
    }

    public function test_stream_reads_without_the_message_do_not_count(): void
    {
        $run = $this->sampleRun();

        $this->read($run, EvidenceRange::bytes($this->segmentOf($run), EvidenceSource::Stdout, 0, 5));
        $this->read($run, EvidenceRange::bytes($this->segmentOf($run), EvidenceSource::Stderr, 0, 5));

        $this->assertFalse($this->hasReadEvidence($run));
    }

    /**
     * The agent reads this range of the run's output, as an output read does.
     */
    private function read(ProcessRun $run, EvidenceRange $range): void
    {
        $this->journal->runAsStart($this->start, new RecordEvidenceViewsCommand($run->id, [$range], 0));
    }

    private function segmentOf(ProcessRun $run): string
    {
        return SegmentRun::query()->where('process_run_id', $run->id)->sole()->id;
    }

    private function sampleRun(): ProcessRun
    {
        $actor = ActorReference::ofClass(Agent::class, $this->start->agent->id);
        $admission = TestRunAdmissionFactory::of(
            admissionId: 'sample',
            mode: RunMode::Evidence,
            projectId: $this->request->project_id,
        );
        $run = ProcessRun::create(
            $actor,
            $admission,
        );
        $segment = $run->createSegmentRun(new SegmentKey(1, 1, self::OPERATION));
        $segment->start('host', 1);
        $this->journal->segmentOutput($segment, OutputStream::Stdout, <<<'TEXT'
        ok first
        done 1 0

        TEXT);
        $this->journal->segmentOutput($segment, OutputStream::Stderr, "warning\n");
        $segment->finishProcess(SegmentEnd::exited(0));
        $segment->finishDraining();

        return $run;
    }

    private function hasReadEvidence(ProcessRun $run): bool
    {
        $reads = $run->readsBy($this->request->actor(), 1_000);
        $segments = $run->segment_batch;

        return $this->request->hasReadEvidence($reads, $segments);
    }
}
