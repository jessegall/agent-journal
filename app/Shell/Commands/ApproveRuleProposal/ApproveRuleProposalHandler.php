<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveRuleProposal;

use App\Bus\Contracts\CommandHandler;
use App\Shell\Resources\ApprovalReceipt;
use App\Shell\Models\RuleProposal;
use App\Shell\RuleApprovals;

final readonly class ApproveRuleProposalHandler implements CommandHandler
{
    public function __construct(private RuleApprovals $approvals) {}

    public function handle(ApproveRuleProposalCommand $command): ApprovalReceipt
    {
        $proposal = RuleProposal::query()
            ->whereKey($command->proposalId)
            ->lockForUpdate()
            ->sole();

        return $this->approvals->approve($proposal, $command->approval, $command->dispatchedBy());
    }
}
