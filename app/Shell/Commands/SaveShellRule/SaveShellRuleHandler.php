<?php

declare(strict_types=1);

namespace App\Shell\Commands\SaveShellRule;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Projects\SelectedProject;
use App\Resolvers\Shell\RuleRevisionResolver;
use App\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Exceptions\ApprovalRefused;
use App\Shell\Models\RuleProposal;
use App\Shell\ProposalCheck;
use App\Shell\ShellRuleProposalService;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

#[AtomicChildren('Saving the rule includes its approval.')]
final readonly class SaveShellRuleHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private RuleRevisionResolver $revision,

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
        $owner = $command->dispatchedBy();
        $rule = $command->proposed->rule;

        if ($rule->hasContract()) {
            throw ApprovalRefused::checkWithoutRequest($rule->id);
        }

        $this->checks->assertCanBeProposed($rule, false);
        $project = $this->projects->find();
        $proposal = $this->proposals->open($project, $owner, $command->requestId, $command->proposed, null);

        if ($proposal->status === ProposalStatus::Approved) {
            $declaration = $proposal->revisions()->numbered($proposal->current_revision)->sole();

            $approved = $this->revision->forProposalRevision($declaration->id)->one()->resolve();

            return ApprovalReceipt::of($approved);
        }

        return (yield from Child::run($this->approvalFor($proposal, $command)))->get();
    }

    private function approvalFor(RuleProposal $proposal, SaveShellRuleCommand $command): ApproveRuleProposalCommand
    {
        $expected = $command->expectedActiveRevision;
        $approval = new OwnerApproval($proposal->current_revision, $expected, [], $command->reason);

        return new ApproveRuleProposalCommand($proposal->id, $approval);
    }
}
