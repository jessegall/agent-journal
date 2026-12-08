<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveRuleProposal;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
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
    use InteractsWithBus;

    /**
     * @return Generator<int, RecordRuleApprovalCommand, mixed, ApprovalReceipt>
     */
    public function handle(ApproveRuleProposalCommand $command): Generator
    {
        return yield from $this->childResult(new RecordRuleApprovalCommand($command->proposalId, $command->approval));
    }
}
