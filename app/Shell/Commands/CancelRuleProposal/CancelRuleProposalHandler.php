<?php

declare(strict_types=1);

namespace App\Shell\Commands\CancelRuleProposal;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

final readonly class CancelRuleProposalHandler implements CommandHandler
{
    /**
     * @param  RuleProposalResolver<RuleProposal>  $proposal
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private RuleProposalResolver $proposal,

    ) {}

    /**
     * @throws RuleProposalRefused
     */
    public function handle(CancelRuleProposalCommand $command): RuleProposal
    {
        $proposal = $this->proposal->resolve();

        $proposal->cancelEdition();

        return $proposal;
    }
}
