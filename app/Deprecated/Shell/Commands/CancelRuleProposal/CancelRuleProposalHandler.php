<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\CancelRuleProposal;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Shell\RuleProposalResolver;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Shell\Commands\CancelRuleProposal\CancelRuleProposalCommand;

/**
 * @deprecated
 */
final readonly class CancelRuleProposalHandler implements CommandHandler
{
    /**
     * @param  RuleProposalResolver<RuleProposal>  $proposal
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private RuleProposalResolver $proposal,

    ) {}

    /**
     * @throws RuleProposalRefused
     */
    public function handle(CancelRuleProposalCommand $command): RuleProposal
    {
        $proposal = $this->proposal->byId($command->proposalId)->resolve();

        $proposal->cancelEdition();

        return $proposal;
    }
}
