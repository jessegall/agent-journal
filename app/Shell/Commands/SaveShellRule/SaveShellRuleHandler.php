<?php

declare(strict_types=1);

namespace App\Shell\Commands\SaveShellRule;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Projects\SelectedProject;
use App\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Exceptions\ApprovalRefused;
use App\Shell\Models\RuleProposal;
use App\Shell\ProposalCheck;
use App\Shell\ShellRuleProposalService;
use Generator;

#[Atomic]
final readonly class SaveShellRuleHandler implements CommandHandler
{
    use InteractsWithBus;

    public function __construct(

        // ----------[ Resolvers ]----------

        // ----------[ Dependencies ]----------

        private ProposalCheck $checks,
        private SelectedProject $projects,
        private ShellRuleProposalService $proposals,

    ) {}

    /**
     * @return Generator<int, ApproveRuleProposalCommand, ApprovalReceipt, ApprovalReceipt>
     *
     * @throws ApprovalRefused
     */
    public function handle(SaveShellRuleCommand $command): Generator
    {
        $proposal = $this->proposeRule($command);

        if ($proposal->status === ProposalStatus::Approved) {
            return $this->approvedReceipt($proposal);
        }

        $approval = $this->approvalFor($proposal, $command);

        return yield from $this->childResult($approval);
    }

    private function approvalFor(RuleProposal $proposal, SaveShellRuleCommand $command): ApproveRuleProposalCommand
    {
        $expected = $command->expectedActiveRevision;
        $approval = new OwnerApproval($proposal->current_revision, $expected, [], $command->reason);

        return new ApproveRuleProposalCommand($proposal->id, $approval);
    }

    private function proposeRule(SaveShellRuleCommand $command): RuleProposal
    {
        $owner = $command->actor();
        $proposed = $command->proposed;
        $rule = $proposed->rule;

        if ($rule->hasContract()) {
            throw ApprovalRefused::checkWithoutRequest($rule->id);
        }

        $this->checks->assertCanBeProposed($rule, false);
        $project = $this->projects->find();

        return $this->proposals->open($project, $owner, $command->requestId, $proposed);
    }

    private function approvedReceipt(RuleProposal $proposal): ApprovalReceipt
    {
        $declaration = $proposal->revisions()->numbered($proposal->current_revision)->sole();

        $approved = $declaration->getRuleRevision();

        return ApprovalReceipt::of($approved);
    }
}
