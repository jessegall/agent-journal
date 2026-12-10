<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Processes;

use App\Actors\ActorReference;
use App\Agents\Dtos\EvidenceRange;
use App\Agents\Models\Agent;
use App\Processes\Commands\ReadOutputTail\ReadOutputTailCommand;
use App\Processes\Dtos\SegmentEnd;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\RunMode;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Projects\Dtos\ProjectSelection;
use App\Records\Enums\RecordRole;
use App\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Shell\Commands\ApproveSample\ApproveSampleCommand;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Commands\ProposeReader\ProposeReaderCommand;
use App\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Shell\Commands\ProveReader\ProveReaderCommand;
use App\Shell\Commands\RecordEvidenceViews\RecordEvidenceViewsCommand;
use App\Shell\Commands\SettleSample\SettleSampleCommand;
use App\Shell\Commands\StartSample\StartSampleCommand;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Data\ReaderApproval;
use App\Shell\Data\ReaderDefinition;
use App\Shell\Data\RecordRule;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\ShellRequest;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Support\TestRunAdmissionFactory;
use Tests\Deprecated\Support\Processes\ProcessOutputDisk;

/**
 * Walks an acme verify command request through its workflow in a test: an agent's request and declaration,
 * owner-approved samples that ended with a status and an output, the agent's reads, and a draft reader.
 */
trait RunsAcmeRequests
{
    private const string PASSED_OUTPUT = <<<'TEXT'
    {"test":"a","status":"ok"}
    {"passed":1,"failed":0}

    TEXT;

    private const string RESULTS_OUTPUT = <<<'TEXT'
    {"test":"a","status":"fail"}
    {"passed":0,"failed":1}

    TEXT;

    private TestStart $start;

    private string $requestId;

    private function openAcmeRequest(): ProposalReceipt
    {
        ProcessOutputDisk::fake();
        $this->start = $this->journal->signedStart('Acme agent');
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

        return $this->journal->runAsStart(
            $this->start,
            new ProposeShellRuleCommand($this->requestId, 'request-1', AcmeDeclaration::proposedVerify()),
        )->get();
    }

    /**
     * A draft reader for the acme verify output: one outcome rule per status and the summary with its failures.
     */
    private function reader(): string
    {
        $definition = new ReaderDefinition([
            RecordRule::of(RecordRole::Outcome, "test='{name:word}' status='ok'"),
            RecordRule::of(RecordRole::Outcome, "test='{name:word}' status='fail'"),
            RecordRule::of(RecordRole::Summary, 'passed={passed:int} failed={failed:int}'),
        ], failureField: 'failed');

        return $this->journal->runAsStart(
            $this->start,
            new ProposeReaderCommand($this->requestId, declarationRevision: 1, definition: $definition),
        )->get()->id;
    }

    /**
     * One owner-approved sample that ended with the status and wrote the output, read by the agent when asked.
     */
    private function sample(int $status, string $output, bool $isRead): string
    {
        $permit = $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(
            new ApproveSampleCommand($this->requestId, 1, $this->request()->source_digest),
        )->get()->id;
        $runId = $this->journal->runAsStart(
            $this->start,
            new StartSampleCommand($this->requestId, $permit, "sample-{$status}"),
        )->get()->id;
        $segment = ProcessRun::query()->withoutGlobalScopes()->findOrFail($runId)->createSegmentRun(new SegmentKey(1, 1, 'acme verify'));
        $segment->start('host', 1);
        $this->journal->segmentOutput($segment, OutputStream::Stdout, $output);
        $segment->finishProcess(SegmentEnd::exited($status));
        $segment->finishDraining();
        $this->journal->segmentCaptureMarked($segment);

        if ($isRead) {
            $this->readAsAuthor($runId);
        }

        $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new SettleSampleCommand($this->requestId));

        return $runId;
    }

    /**
     * The sample's author reads its summary and the last lines of its output, as the outputs tool reads them.
     */
    private function readAsAuthor(string $runId): void
    {
        $this->journal->actAsAgentIds($this->start->agent->id, $this->start->session->id);
        $run = ProcessRun::query()->acrossActors()->findOrFail($runId);
        $segments = $run->segments()->pluck('id');
        $envelopes = array_values($segments->map(EvidenceRange::message(...))->all());
        $shown = $run->outcome_version;
        $this->journal->runAsStart($this->start, new RecordEvidenceViewsCommand($runId, $envelopes, $shown));
        $this->journal->runAsStart(
            $this->start,
            new ReadOutputTailCommand($runId, segment: 1, stream: OutputStream::Stdout, lines: 50),
        );
    }

    private function request(): ShellRequest
    {
        return ShellRequest::query()->findOrFail($this->requestId);
    }

    private function approvePair(): void
    {
        $passed = $this->sample(0, self::PASSED_OUTPUT, isRead: true);
        $results = $this->sample(1, self::RESULTS_OUTPUT, isRead: true);
        $reader = $this->reader();
        $proof = $this->journal->runAsStart(
            $this->start,
            new ProveReaderCommand($this->requestId, $reader, [$passed, $results]),
        )->get()->id;
        $approval = new OwnerApproval(1, 0, [new ReaderApproval($reader, $proof)], 'proven');

        $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(
            new ApproveRuleProposalCommand(RuleProposal::query()->sole()->id, $approval),
        );
    }

    private function normalRun(int $status, string $output, RunMode $mode = RunMode::Normal): SegmentRun
    {
        $actor = ActorReference::ofClass(Agent::class, $this->start->agent->id);
        $run = ProcessRun::create($actor, TestRunAdmissionFactory::of(mode: $mode));

        return $this->endedSegmentOf($run, $status, $output);
    }

    /**
     * The run's acme verify segment, ended with the status after it wrote the output and its capture was marked.
     */
    private function endedSegmentOf(ProcessRun $run, int $status, string $output): SegmentRun
    {
        $segment = $run->createSegmentRun(new SegmentKey(1, 1, 'acme verify'));
        $segment->start('host', 1);
        $this->journal->segmentOutput($segment, OutputStream::Stdout, $output);
        $segment->finishProcess(SegmentEnd::exited($status));
        $segment->finishDraining();
        $this->journal->segmentCaptureMarked($segment);

        return $segment->refresh();
    }
}
