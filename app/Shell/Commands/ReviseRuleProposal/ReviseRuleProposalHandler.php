<?php

declare(strict_types=1);

namespace App\Shell\Commands\ReviseRuleProposal;

use App\Bus\Contracts\CommandHandler;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;
use App\Shell\ProposalChecks;
use App\Shell\ShellRuleProposalService;

/**
 * Adds the author's next revision; the request the proposal answers starts collecting again from it.
 */
final readonly class ReviseRuleProposalHandler implements CommandHandler
{
    public function __construct(private ProposalChecks $checks, private ShellRuleProposalService $proposals) {}

    /**
     * @throws RuleProposalRefused
     * @throws RequestTransitionRefused
     */
    public function handle(ReviseRuleProposalCommand $command): ProposalReceipt
    {
        $actor = $command->dispatchedBy();
        $proposal = RuleProposal::ownedForUpdate($command->proposalId);
        $request = $proposal->shellRequest()->locked()->first();
        $this->checks->assertCanBeProposed($command->proposed->rule, $request !== null && $request->pause_reason->needsReader());
        $this->proposals->revise($proposal, $command->expectedRevision, $command->proposed, $actor);

        if ($request !== null) {
            $request->replyWith($proposal);
        }

        return ProposalReceipt::of($proposal, $command->proposed);
    }
}
