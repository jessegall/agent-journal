<?php

declare(strict_types=1);

namespace App\Shell\Commands\AddRuleProposalRevision;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\RuleProposalRevision;
use App\Support\Resolver\Attributes\Lock;

/**
 * Saves the revision as its own row, and the proposal then makes it current.
 *
 * @deprecated
 */
final readonly class AddRuleProposalRevisionHandler implements CommandHandler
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
    public function handle(AddRuleProposalRevisionCommand $command): RuleProposalRevision
    {
        $proposed = $command->proposed;

        $proposal = $this->proposal->byId($command->proposalId)->resolve();

        $proposal->assertAcceptsRevision();

        $revision = $proposal->createRuleProposalRevision($proposed, $command->author);

        $proposal->adopt($revision, $proposed);

        return $revision;
    }
}
