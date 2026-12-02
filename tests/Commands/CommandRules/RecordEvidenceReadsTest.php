<?php

declare(strict_types=1);

namespace Tests\Commands\CommandRules;

use App\Agents\Data\EvidenceRange;
use App\Agents\Models\Agent;
use App\CommandRules\Commands\OpenCommandRequest\OpenCommandRequestCommand;
use App\CommandRules\Commands\ProposeCommandRule\ProposeCommandRuleCommand;
use App\CommandRules\Commands\RecordEvidenceReads\RecordEvidenceReadsCommand;
use App\CommandRules\Enums\EvidenceSource;
use App\CommandRules\Enums\RequestPauseReason;
use App\CommandRules\Models\CommandRequest;
use App\Processes\Data\CapturedChunk;
use App\Processes\Data\PartEnd;
use App\Processes\Data\PartKey;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\RunMode;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\OutputRecorder;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Processes\AcmeDeclarations;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Processes\ProcessOutputDisk;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestRunAdmissions;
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

    private CommandRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->idleAgent('Test agent')->startSession('Test agent', 'Test agent');
        $this->start = $this->journal->testStartCalled('Test agent');

        ProcessOutputDisk::fake();
        $requestId = $this->journal->actAs('Test agent')->run(new OpenCommandRequestCommand(
            self::OPERATION,
            str_repeat('a', 64),
            self::OPERATION,
            '/projects/acme',
            RequestPauseReason::UnknownCommand,
        ));
        $this->journal->actAs('Test agent')->run(
            new ProposeCommandRuleCommand($requestId, 'request-1', AcmeDeclarations::proposedVerify()),
        );
        $this->request = CommandRequest::query()->findOrFail($requestId);
    }

    public function test_the_evidence_counts_as_read_only_after_the_envelope_and_every_written_stream(): void
    {
        $run = $this->sampleRun();
        $this->assertFalse($this->request->hasReadEvidence($run));

        $this->read($run, EvidenceRange::envelope($this->partOf($run)));
        $this->read($run, EvidenceRange::bytes($this->partOf($run), EvidenceSource::Stdout, 0, 5));
        $this->assertFalse($this->request->hasReadEvidence($run));

        $this->read($run, EvidenceRange::bytes($this->partOf($run), EvidenceSource::Stderr, 0, 5));
        $this->assertTrue($this->request->hasReadEvidence($run));
    }

    public function test_stream_reads_without_the_envelope_do_not_count(): void
    {
        $run = $this->sampleRun();

        $this->read($run, EvidenceRange::bytes($this->partOf($run), EvidenceSource::Stdout, 0, 5));
        $this->read($run, EvidenceRange::bytes($this->partOf($run), EvidenceSource::Stderr, 0, 5));

        $this->assertFalse($this->request->hasReadEvidence($run));
    }

    /**
     * The agent reads this range of the run's output, as an output read does.
     */
    private function read(ProcessRun $run, EvidenceRange $range): void
    {
        $this->journal->runAsStart($this->start, new RecordEvidenceReadsCommand($run->id, [$range], 0));
    }

    private function partOf(ProcessRun $run): string
    {
        return PartRun::query()->where('process_run_id', $run->id)->sole()->id;
    }

    private function sampleRun(): ProcessRun
    {
        $run = ProcessRun::create(
            ActorReference::ofClass(Agent::class, $this->start->agent->id),
            TestRunAdmissions::of(
                admissionId: 'sample',
                mode: RunMode::Evidence,
                projectId: $this->request->project_id,
            ),
        );
        $part = PartRun::create($run, new PartKey(1, 1, self::OPERATION));
        $part->start('host', 1);
        $recorder = $this->app->make(OutputRecorder::class);
        $now = CarbonImmutable::now();
        $recorder->append(new CapturedChunk($part, OutputStream::Stdout, <<<'TEXT'
        ok first
        done 1 0

        TEXT, $now));
        $recorder->append(new CapturedChunk($part, OutputStream::Stderr, "warning\n", $now));
        $part->finishProcess(PartEnd::exited(0));
        $part->finishDraining();

        return $run;
    }
}
