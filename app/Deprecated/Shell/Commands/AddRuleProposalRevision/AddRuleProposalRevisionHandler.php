<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\AddRuleProposalRevision;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Shell\RuleProposalResolver;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\RuleProposalRevision;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Shell\Commands\AddRuleProposalRevision\AddRuleProposalRevisionCommand;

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
