<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveRuleProposal;

use App\Bus\Contracts\CommandHandler;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Models\RuleProposal;
use App\Shell\RuleProposalApprover;

final readonly class ApproveRuleProposalHandler implements CommandHandler
{
    public function __construct(private RuleProposalApprover $approvals) {}

    public function handle(ApproveRuleProposalCommand $command): ApprovalReceipt
    {
        $proposal = RuleProposal::ownedForUpdate($command->proposalId);

        return $this->approvals->approve($proposal, $command->approval, $command->dispatchedBy());
    }
}
