<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\InstallShippedReader;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Shell\ShellRequestResolver;
use App\Deprecated\Shell\ActiveRuleSet;
use App\Deprecated\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Commands\ProposeReader\ProposeReaderCommand;
use App\Deprecated\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Deprecated\Shell\Commands\ProveReader\ProveReaderCommand;
use App\Deprecated\Shell\Commands\RecordShippedSample\RecordShippedSampleCommand;
use App\Deprecated\Shell\Concerns\ResolvesProjectRules;
use App\Deprecated\Shell\Data\ReaderApproval;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\OwnerApproval;
use App\Deprecated\Shell\Dtos\ProofSample;
use App\Deprecated\Shell\Dtos\ShippedReader;
use App\Deprecated\Shell\Enums\ProposalStatus;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Exceptions\ShippedReaderUnmatched;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Deprecated\Support\Data\RecordIdentity;
use Generator;
use App\Deprecated\Shell\Commands\InstallShippedReader\InstallShippedReaderCommand;

/**
 * Opens the reader's request, proposes the core rule with the shipped contract, records each sample that proves a
 * branch, proposes and proves the reader, then approves the rule unless the proof already did; all or nothing.
 *
 * @deprecated
 */
#[Atomic]
final readonly class InstallShippedReaderHandler implements CommandHandler
{
    use InteractsWithBus;
    use ResolvesProjectRules;

    public function __construct(
        private ShellRuleRegistry $startupRules,
        private ActiveRuleSet $activeRules,
        private AgentTextRenderer $texts,
    ) {}

    /**
     * @return Generator<int, OpenShellRequestCommand|ProposeShellRuleCommand|RecordShippedSampleCommand|ProposeReaderCommand|ProveReaderCommand|ApproveRuleProposalCommand, mixed, bool>
     *
     * @throws ShippedReaderUnmatched
     */
    public function handle(InstallShippedReaderCommand $command): Generator
    {
        $reader = $command->reader;

        $core = $reader->coreRuleIn($this->startupRules);

        if ($this->hasApprovedRule($core)) {
            return false;
        }

        $request = yield from $this->childResult($this->requestFor($command));
        yield $this->proposalFor($reader, $core, $request->id);

        $runs = [];

        foreach ($this->branchSamples($reader) as $sample) {
            $runs[] = (yield from $this->childResult(new RecordShippedSampleCommand($request->id, $reader, $sample)))->id;
        }

        $revision = yield from $this->childResult(
            new ProposeReaderCommand($request->id, declarationRevision: 1, definition: $reader->reader),
        );
        $proof = yield from $this->childResult(new ProveReaderCommand($request->id, $revision->id, $runs));

        if (($approval = $this->approvalFor($request, $revision, $proof)) !== null) {
            yield $approval;
        }

        return true;
    }

    private function requestFor(InstallShippedReaderCommand $command): OpenShellRequestCommand
    {
        $invocation = $command->reader->invocation;
        $bindingDigest = hash('sha256', $invocation);

        return new OpenShellRequestCommand(
            operation: $invocation,
            bindingDigest: $bindingDigest,
            line: $invocation,
            workingFolder: $command->folder,
            reason: RequestPauseReason::ReaderRequired,
            projectSelectionKey: $command->projectSelectionKey,
        );
    }

    private function proposalFor(ShippedReader $reader, ShellRule $core, string $requestId): ProposeShellRuleCommand
    {
        $draftKey = "shipped-{$reader->tool}-{$reader->version}";
        $proposal = $reader->proposalReplacing($core);

        return new ProposeShellRuleCommand($requestId, $draftKey, $proposal);
    }

    /** @return iterable<ProofSample> */
    private function branchSamples(ShippedReader $reader): iterable
    {
        return array_filter($reader->samples(), static fn (ProofSample $sample): bool => $sample->provesABranch());
    }

    private function approvalFor(
        RecordIdentity $request,
        RecordIdentity $revision,
        RecordIdentity $proof,
    ): ApproveRuleProposalCommand|null {
        $proposal = ShellRequestResolver::one($request->id)->resolve()->ruleProposal;

        if ($proposal->status === ProposalStatus::Approved) {
            return null;
        }

        $approvedReader = ReaderApproval::from(['reader_revision_id' => $revision->id, 'proof_id' => $proof->id]);
        $approval = new OwnerApproval(1, 0, [$approvedReader], 'Core ships this reader.');

        return new ApproveRuleProposalCommand($proposal->id, $approval);
    }

    private function hasApprovedRule(ShellRule $core): bool
    {
        return $this->approvedRevisionsFor($core->operation()) !== [];
    }
}
