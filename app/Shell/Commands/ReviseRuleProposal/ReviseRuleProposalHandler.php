<?php

declare(strict_types=1);

namespace App\Shell\Commands\ReviseRuleProposal;

use App\Actors\ActorReference;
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

        #[Bind, Lock]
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
        $actor = $command->actor();

        $proposal = $this->proposal->resolve();

        $request = $proposal->lockedShellRequest;

        $proposed = $command->proposed;

        $this->reviseProposal($proposal, $proposed, $request, $command->expectedRevision, $actor);

        if ($request !== null) {
            $request->replyWith($proposal);
        }

        return ProposalReceipt::of($proposal, $proposed);
    }

    private function reviseProposal(
        RuleProposal $proposal,
        ProposedRule $proposed,
        ShellRequest|null $request,
        int $expectedRevision,
        ActorReference $actor,
    ): void {
        $this->checks->assertCanBeProposed($proposed->rule, $request !== null && $request->pause_reason->needsReader());
        $this->proposals->revise($proposal, $expectedRevision, $proposed, $actor);
    }
}
