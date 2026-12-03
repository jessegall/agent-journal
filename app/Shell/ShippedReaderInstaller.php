<?php

declare(strict_types=1);

namespace App\Shell;

use App\Agents\Data\EvidenceRange;
use App\Bus\Contracts\CommandBus;
use App\Processes\Data\CapturedChunk;
use App\Processes\Data\PartKey;
use App\Processes\Declarations\VerificationContract;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\RunOutcome;
use App\Processes\OutputRecorder;
use App\Processes\OutputSummaries;
use App\Projects\CurrentProject;
use App\Projects\Data\ProjectSelection;
use App\Projects\Models\Project;
use App\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Shell\Commands\ApproveSample\ApproveSampleCommand;
use App\Shell\Commands\OpenCommandRequest\OpenCommandRequestCommand;
use App\Shell\Commands\ProposeCommandRule\ProposeCommandRuleCommand;
use App\Shell\Commands\ProposeReader\ProposeReaderCommand;
use App\Shell\Commands\ProveReader\ProveReaderCommand;
use App\Shell\Commands\RecordEvidenceReads\RecordEvidenceReadsCommand;
use App\Shell\Commands\SettleSample\SettleSampleCommand;
use App\Shell\Commands\StartSample\StartSampleCommand;
use App\Shell\Data\CommandRule;
use App\Shell\Data\OwnerApproval;
use App\Shell\Data\ProgressPolicy;
use App\Shell\Data\ProofSample;
use App\Shell\Data\ProposedRule;
use App\Shell\Data\ReaderApproval;
use App\Shell\Data\ReaderReference;
use App\Shell\Data\RuleExample;
use App\Shell\Data\RuleReference;
use App\Shell\Data\RuleScope;
use App\Shell\Data\ShippedReader;
use App\Shell\Data\ToolVersions;
use App\Shell\Enums\EvidenceSource;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Exceptions\ShippedReaderUnmatched;
use App\Shell\Models\CommandRequest;
use App\Shell\Models\RuleProposal;
use App\Shell\Rules\ShippedReaders;
use App\Skills\Contracts\Work\StackTransactionRunner;
use Carbon\CarbonImmutable;

/**
 * Approves the readers Core ships for the project's installed tools: for each tool at the version a reader was proven
 * on, it walks the owner's workflow from request to approval with the stored samples. A tool at another version, or one
 * with an approved reader already, is left alone.
 */
final readonly class ShippedReaderInstaller
{
    public function __construct(
        private ShippedReaders $readers,
        private CommandRuleRegistry $coreRules,
        private CommandBus $commands,
        private StackTransactionRunner $transaction,
        private OutputRecorder $recorder,
        private OutputSummaries $summaries,
        private ActiveRules $rules,
        private CurrentProject $projects,
    ) {}

    /**
     * The tools installed, by the shipped readers that matched them, approved into the project alone.
     *
     * @return list<string>
     */
    public function install(ToolVersions $installed, string $folder, Project $project): array
    {
        $selection = ProjectSelection::of($project->id);

        return $this->projects->within(
            $selection,
            fn () => $this->installMatching($installed, $folder),
        );
    }

    /**
     * @return list<string>
     */
    private function installMatching(ToolVersions $installed, string $folder): array
    {
        $done = [];

        foreach ($this->readers->all() as $reader) {
            $matches = $installed->hasInstalled($reader->versionSource, $reader->version);

            if ($matches && $this->rules->approvedFor($this->coreRule($reader)->operation()) === []) {
                $this->approve($reader, $folder);
                $done[] = $reader->tool;
            }
        }

        return $done;
    }

    private function approve(ShippedReader $reader, string $folder): void
    {
        $core = $this->coreRule($reader);

        $bindingDigest = hash('sha256', $reader->invocation);

        $requestId = $this->commands->run(new OpenCommandRequestCommand(
            $reader->invocation,
            $bindingDigest,
            $reader->invocation,
            $folder,
            RequestPauseReason::ReaderRequired,
        ));

        $rule = $this->replacingRule($reader, $core);

        $proposed = new ProposedRule(
            $rule,
            "Core ships a reader proven on {$reader->tool} {$reader->version} ({$reader->versionSource}).",
            [RuleExample::positive($reader->invocation, $core->classes)],
        );

        $draftKey = "shipped-{$reader->tool}-{$reader->version}";
        $this->commands->run(new ProposeCommandRuleCommand($requestId, $draftKey, $proposed));
        $runs = [];

        foreach ($reader->samples() as $sample) {
            if ($sample->provesABranch()) {
                $runs[] = $this->recordSample($requestId, $reader, $sample);
            }
        }

        $readerId = $this->commands->run(new ProposeReaderCommand($requestId, 1, $reader->reader));
        $proofId = $this->commands->run(new ProveReaderCommand($requestId, $readerId, $runs));

        $approval = new OwnerApproval(1, 0, [ReaderApproval::from([
            'reader_revision_id' => $readerId,
            'proof_id' => $proofId,
        ])], 'Core ships this reader.');

        $proposal = RuleProposal::query()->ofCommandRequest($requestId)->sole();
        $this->commands->run(new ApproveRuleProposalCommand($proposal->id, $approval));
    }

    private function coreRule(ShippedReader $reader): CommandRule
    {
        $rules = array_filter(
            $this->coreRules->declaredRules(),
            fn (CommandRule $rule) => $rule->id === $reader->operation,
        );

        return array_values($rules)[0] ?? throw ShippedReaderUnmatched::forRule($reader->operation);
    }

    /**
     * The core rule with the shipped contract, as a project rule that replaces it.
     */
    private function replacingRule(ShippedReader $reader, CommandRule $core): CommandRule
    {
        $contract = new VerificationContract(
            $core->operation(),
            $core->contracts[0]->tool,
            $core->binding,
            $reader->contract,
            $reader->exits,
            ProgressPolicy::indeterminate(),
            ReaderReference::required(),
        );

        $replaced = RuleReference::from([
            'scope' => RuleScope::core(),
            'id' => $core->id,
            'revision' => $core->revision,
        ]);

        return $core->verifiedBy($contract)
            ->ownedBy(RuleScope::project(), 1)
            ->replacing($replaced);
    }

    /**
     * One stored sample recorded as an owner-approved sample run of the request, and the request settled after it.
     */
    private function recordSample(string $requestId, ShippedReader $reader, ProofSample $sample): string
    {
        $request = CommandRequest::query()->findOrFail($requestId);
        $permit = $this->commands->run(new ApproveSampleCommand($requestId, 1, $request->source_digest));

        $runId = $this->commands->run(
            new StartSampleCommand($requestId, $permit, "shipped-{$reader->tool}-{$sample->file}"),
        );

        $run = ProcessRun::findForAnyActor($runId);
        $bytes = $reader->outputOf($sample);

        $part = $this->transaction->run(function () use ($run, $reader, $sample, $bytes): PartRun {
            $part = PartRun::create($run, new PartKey(1, 1, $reader->invocation));
            $part->start('shipped');
            $this->recorder->append(new CapturedChunk($part, OutputStream::Stdout, $bytes, CarbonImmutable::now()));
            $part->finishProcess($sample->end());
            $part->finishDraining();
            $this->recorder->finish($part, $sample->end());

            return $part;
        });

        $this->summaries->of($run);
        $read = EvidenceRange::whole($part->id, EvidenceSource::of(OutputStream::Stdout), $bytes);
        $this->commands->run(new RecordEvidenceReadsCommand($run->id, [$read], RunOutcome::resolveVersionOf($run->id)));
        $this->commands->run(new SettleSampleCommand($requestId));

        return $runId;
    }
}
