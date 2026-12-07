<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveRuleProposal;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Shell\Commands\RecordRuleApproval\RecordRuleApprovalCommand;
use App\Shell\Data\ApprovalReceipt;
use Generator;

// ----------[ Attributes ]----------

#[Atomic]

/**
 * An owner approves a proposal's current revision.
 */
final readonly class ApproveRuleProposalHandler implements CommandHandler
{
    /**
     * @return Generator<int, RecordRuleApprovalCommand, mixed, ApprovalReceipt>
     */
    public function handle(ApproveRuleProposalCommand $command): Generator
    {
        return yield from Child::result(new RecordRuleApprovalCommand($command->proposalId, $command->approval));
    }
}
