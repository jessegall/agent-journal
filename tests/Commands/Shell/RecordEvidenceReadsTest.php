<?php

declare(strict_types=1);

namespace Tests\Commands\Shell;

use App\Actors\ActorReference;
use App\Agents\Dtos\EvidenceRange;
use App\Agents\Models\Agent;
use App\Processes\Dtos\CapturedChunk;
use App\Processes\Dtos\SegmentEnd;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\RunMode;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\OutputRecorder;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Resolvers\Shell\EvidenceReadResolver;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Shell\Commands\RecordEvidenceReads\RecordEvidenceReadsCommand;
use App\Shell\Enums\EvidenceSource;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Models\ShellRequest;
use Carbon\CarbonImmutable;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Processes\ProcessOutputDisk;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestRunAdmissionFactory;
use Tests\TestCase;

/**
 * A sample's evidence counts as read only after its envelope and every written stream were read; stream reads without
 * the envelope do not count.
 */
#[TestsCommand(RecordEvidenceReadsCommand::class)]
final class RecordEvidenceReadsTest extends TestCase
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
        ))->get();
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
        $this->journal->runAsStart($this->start, new RecordEvidenceReadsCommand($run->id, [$range], 0));
    }

    private function segmentOf(ProcessRun $run): string
    {
        return SegmentRun::query()->where('process_run_id', $run->id)->sole()->id;
    }

    private function sampleRun(): ProcessRun
    {
        $run = ProcessRun::create(
            ActorReference::ofClass(Agent::class, $this->start->agent->id),
            TestRunAdmissionFactory::of(
                admissionId: 'sample',
                mode: RunMode::Evidence,
                projectId: $this->request->project_id,
            ),
        );
        $segment = SegmentRun::create($run, new SegmentKey(1, 1, self::OPERATION));
        $segment->start('host', 1);
        $recorder = $this->app->make(OutputRecorder::class);
        $now = CarbonImmutable::now();
        $recorder->append(new CapturedChunk($segment, OutputStream::Stdout, <<<'TEXT'
        ok first
        done 1 0

        TEXT, $now));
        $recorder->append(new CapturedChunk($segment, OutputStream::Stderr, "warning\n", $now));
        $segment->finishProcess(SegmentEnd::exited(0));
        $segment->finishDraining();

        return $run;
    }

    private function hasReadEvidence(ProcessRun $run): bool
    {
        $reads = EvidenceReadResolver::forRunReadBy($run, $this->request->actor(), 1_000)->many()->resolve();
        $segments = SegmentRunResolver::forRunAtMost($run->id, ProcessRun::SEGMENT_LIMIT)->many()->resolve();

        return $this->request->hasReadEvidence($reads, $segments);
    }
}
