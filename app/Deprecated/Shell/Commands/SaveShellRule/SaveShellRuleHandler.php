<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\SaveShellRule;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Resolvers\Shell\RuleProposalResolver;
use App\Deprecated\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Deprecated\Shell\Commands\OpenRuleProposal\OpenRuleProposalCommand;
use App\Deprecated\Shell\Data\ApprovalReceipt;
use App\Deprecated\Shell\Dtos\OwnerApproval;
use App\Deprecated\Shell\Enums\ProposalStatus;
use App\Deprecated\Shell\Exceptions\ApprovalRefused;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\ProposalValidator;
use Generator;
use App\Deprecated\Shell\Commands\SaveShellRule\SaveShellRuleCommand;

/**
 * @deprecated
 */
#[Atomic]
final readonly class SaveShellRuleHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ProjectResolver $project,

        // ----------[ Dependencies ]----------

        private ProposalValidator $validations,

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
            throw ApprovalRefused::validateWithoutRequest($rule->id);
        }

        $this->validations->assertCanBeProposed($rule, false);
        $project = $this->project->selectedBy($command->projectSelectionKey)->resolve();

        return new OpenRuleProposalCommand($project->id, $command->requestId, $command->actor(), $proposed);
    }

    private function approvedReceipt(RuleProposal $proposal): ApprovalReceipt
    {
        $declaration = $proposal->revisions()->numbered($proposal->current_revision)->sole();

        $approved = $declaration->getRuleRevision();

        return ApprovalReceipt::of($approved);
    }
}
