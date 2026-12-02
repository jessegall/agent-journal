<?php

declare(strict_types=1);

namespace App\CommandRules\Commands\CancelRuleProposal;

use App\Bus\Contracts\CommandHandler;
use App\CommandRules\Exceptions\RuleProposalRefused;
use App\CommandRules\Models\RuleProposal;

final readonly class CancelRuleProposalHandler implements CommandHandler
{
    /**
     * @throws RuleProposalRefused
     */
    public function handle(CancelRuleProposalCommand $command): string
    {
        $proposal = RuleProposal::query()->whereKey($command->proposalId)->lockForUpdate()->sole();
        $proposal->cancelEdition($command->dispatchedBy());

        return $proposal->getKey();
    }
}
