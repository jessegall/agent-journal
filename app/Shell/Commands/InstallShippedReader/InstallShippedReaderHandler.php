<?php

declare(strict_types=1);

namespace App\Shell\Commands\InstallShippedReader;

use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\ActiveRuleSet;
use App\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Commands\ProposeReader\ProposeReaderCommand;
use App\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Shell\Commands\ProveReader\ProveReaderCommand;
use App\Shell\Commands\RecordShippedSample\RecordShippedSampleCommand;
use App\Shell\Concerns\ResolvesProjectRules;
use App\Shell\Data\ReaderApproval;
use App\Shell\Data\ShellRule;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\Dtos\ProofSample;
use App\Shell\Dtos\ShippedReader;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Exceptions\ShippedReaderUnmatched;
use App\Shell\ShellRuleRegistry;
use App\Support\Data\RecordIdentity;
use Generator;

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
