<?php

declare(strict_types=1);

namespace App\Shell\Commands\CancelRuleProposal;

use App\Bus\Contracts\CommandHandler;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;

final readonly class CancelRuleProposalHandler implements CommandHandler
{
    /**
     * @throws RuleProposalRefused
     */
    public function handle(CancelRuleProposalCommand $command): string
    {
        $proposal = RuleProposal::ownedForUpdate($command->proposalId);
        $proposal->cancelEdition($command->dispatchedBy());

        return $proposal->getKey();
    }
}
