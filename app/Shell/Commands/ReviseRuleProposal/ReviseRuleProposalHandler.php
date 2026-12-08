<?php

declare(strict_types=1);

namespace App\Shell\Commands\ReviseRuleProposal;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Dtos\ProposedRule;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\ShellRequest;
use App\Shell\ProposalCheck;
use App\Shell\ShellRuleProposalService;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * Adds the author's next revision; the request the proposal answers starts collecting again from it.
 */
final readonly class ReviseRuleProposalHandler implements CommandHandler
{
    /**
     * @param  RuleProposalResolver<RuleProposal>  $proposal
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('shellRequest')]
        private RuleProposalResolver $proposal,

        // ----------[ Dependencies ]----------

        private ProposalCheck $checks,
        private ShellRuleProposalService $proposals,

    ) {}

    /**
     * @throws RuleProposalRefused
     * @throws RequestTransitionRefused
     */
    public function handle(ReviseRuleProposalCommand $command): ProposalReceipt
    {
        $proposed = $command->proposed;

        $proposal = $this->proposal->resolve();

        $request = $proposal->shellRequest;

        $this->assertCanRevise($proposed, $request);
        $this->proposals->revise($proposal, $command->expectedRevision, $proposed, $command->actor());

        if ($request !== null) {
            $request->replyWith($proposal);
        }

        return ProposalReceipt::of($proposal, $proposed);
    }

    private function assertCanRevise(ProposedRule $proposed, ShellRequest|null $request = null): void
    {
        $this->checks->assertCanBeProposed($proposed->rule, $request !== null && $request->pause_reason->needsReader());
    }
}
