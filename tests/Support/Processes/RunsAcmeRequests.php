<?php

declare(strict_types=1);

namespace Tests\Support\Processes;

use App\Actors\ActorReference;
use App\Agents\Dtos\EvidenceRange;
use App\Agents\Models\Agent;
use App\Processes\Commands\ReadOutputTail\ReadOutputTailCommand;
use App\Processes\Dtos\CapturedChunk;
use App\Processes\Dtos\PartEnd;
use App\Processes\Dtos\PartKey;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\RunMode;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\RunOutcome;
use App\Processes\OutputRecorder;
use App\Records\Enums\RecordRole;
use App\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Shell\Commands\ApproveSample\ApproveSampleCommand;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Commands\ProposeReader\ProposeReaderCommand;
use App\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Shell\Commands\ProveReader\ProveReaderCommand;
use App\Shell\Commands\RecordEvidenceReads\RecordEvidenceReadsCommand;
use App\Shell\Commands\SettleSample\SettleSampleCommand;
use App\Shell\Commands\StartSample\StartSampleCommand;
use App\Shell\Data\ReaderApproval;
use App\Shell\Data\ReaderDefinition;
use App\Shell\Data\RecordRule;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\ShellRequest;
use Carbon\CarbonImmutable;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Processes\AcmeDeclarations;
use Tests\Support\TestIds;
use Tests\Support\TestRunAdmissions;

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

    private function openAcmeRequest(): void
    {
        ProcessOutputDisk::fake();
        $this->start = $this->journal->signedStart('Acme agent');
        $this->requestId = $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new OpenShellRequestCommand(
            'acme verify',
            str_repeat('a', 64),
            'acme verify',
            sys_get_temp_dir(),
            RequestPauseReason::UnknownCommand,
        ));
        $this->journal->runAsStart(
            $this->start,
            new ProposeShellRuleCommand($this->requestId, 'request-1', AcmeDeclarations::proposedVerify()),
        );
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
            new ProposeReaderCommand($this->requestId, 1, $definition),
        );
    }

    /**
     * One owner-approved sample that ended with the status and wrote the output, read by the agent when asked.
     */
    private function sample(int $status, string $output, bool $isRead): string
    {
        $permit = $this->journal->actAsUserId(TestIds::of(7))->runUnkeyed(new ApproveSampleCommand($this->requestId, 1, $this->request()->source_digest));
        $runId = $this->journal->runAsStart(
            $this->start,
            new StartSampleCommand($this->requestId, $permit, "sample-{$status}"),
        );
        $part = PartRun::create(
            ProcessRun::query()->withoutGlobalScopes()->findOrFail($runId),
            new PartKey(1, 1, 'acme verify'),
        );
        $part->start('host', 1);
        $recorder = $this->app->make(OutputRecorder::class);
        $recorder->append(new CapturedChunk($part, OutputStream::Stdout, $output, CarbonImmutable::now()));
        $part->finishProcess(PartEnd::exited($status));
        $part->finishDraining();
        $recorder->finish($part, PartEnd::exited($status));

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
        $parts = ProcessRun::query()->withoutGlobalScopes()->findOrFail($runId)->parts()->pluck('id');
        $envelopes = array_values($parts->map(EvidenceRange::envelope(...))->all());
        $shown = RunOutcome::resolveVersionOf($runId);
        $this->journal->runAsStart($this->start, new RecordEvidenceReadsCommand($runId, $envelopes, $shown));
        $this->journal->runAsStart($this->start, new ReadOutputTailCommand($runId, 1, OutputStream::Stdout, 50));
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
        );
        $approval = new OwnerApproval(1, 0, [new ReaderApproval($reader, $proof)], 'proven');

        $this->journal->actAsUserId(TestIds::of(7))->runUnkeyed(new ApproveRuleProposalCommand(RuleProposal::query()->sole()->id, $approval));
    }

    private function normalRun(int $status, string $output, RunMode $mode = RunMode::Normal): PartRun
    {
        $actor = ActorReference::ofClass(Agent::class, $this->start->agent->id);
        $run = ProcessRun::create($actor, TestRunAdmissions::of(mode: $mode));
        $part = PartRun::create($run, new PartKey(1, 1, 'acme verify'));
        $part->start('host', 1);
        $recorder = $this->app->make(OutputRecorder::class);
        $recorder->append(new CapturedChunk($part, OutputStream::Stdout, $output, CarbonImmutable::now()));
        $part->finishProcess(PartEnd::exited($status));
        $part->finishDraining();
        $recorder->finish($part, PartEnd::exited($status));

        return $part->refresh();
    }
}
