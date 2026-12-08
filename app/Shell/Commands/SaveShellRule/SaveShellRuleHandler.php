<?php

declare(strict_types=1);

namespace App\Shell\Commands\SaveShellRule;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Projects\SelectedProject;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Shell\Commands\OpenRuleProposal\OpenRuleProposalCommand;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Exceptions\ApprovalRefused;
use App\Shell\Models\RuleProposal;
use App\Shell\ProposalCheck;
use Generator;

#[Atomic]
final readonly class SaveShellRuleHandler implements CommandHandler
{
    use InteractsWithBus;

    public function __construct(
        private ProposalCheck $checks,
        private SelectedProject $projects,
    ) {}

    /**
     * @return Generator<int, OpenRuleProposalCommand|ApproveRuleProposalCommand, mixed, ApprovalReceipt>
     *
     * @throws ApprovalRefused
     */
    public function handle(SaveShellRuleCommand $command): Generator
    {
        $open = $this->openCommandFor($command);

        $opened = yield from $this->childResult($open);

        $proposal = RuleProposalResolver::one($opened->id)->resolve();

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

    /**
     * The opening of the owner's proposal, once the rule is one the owner may save without a request.
     *
     * @throws ApprovalRefused
     */
    private function openCommandFor(SaveShellRuleCommand $command): OpenRuleProposalCommand
    {
        $proposed = $command->proposed;
        $rule = $proposed->rule;

        if ($rule->hasContract()) {
            throw ApprovalRefused::checkWithoutRequest($rule->id);
        }

        $this->checks->assertCanBeProposed($rule, false);
        $project = $this->projects->find();

        return new OpenRuleProposalCommand($project->id, $command->requestId, $command->actor(), $proposed);
    }

    private function approvedReceipt(RuleProposal $proposal): ApprovalReceipt
    {
        $declaration = $proposal->revisions()->numbered($proposal->current_revision)->sole();

        $approved = $declaration->getRuleRevision();

        return ApprovalReceipt::of($approved);
    }
}
