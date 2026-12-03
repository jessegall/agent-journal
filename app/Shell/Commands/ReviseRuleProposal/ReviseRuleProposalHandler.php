<?php

declare(strict_types=1);

namespace App\Shell\Commands\ReviseRuleProposal;

use App\Bus\Contracts\CommandHandler;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;
use App\Shell\ProposalChecks;
use App\Shell\RuleProposals;

/**
 * Adds the author's next revision; the request the proposal answers starts collecting again from it.
 */
final readonly class ReviseRuleProposalHandler implements CommandHandler
{
    public function __construct(private ProposalChecks $checks, private RuleProposals $proposals) {}

    /**
     * @throws RuleProposalRefused
     * @throws RequestTransitionRefused
     */
    public function handle(ReviseRuleProposalCommand $command): ProposalReceipt
    {
        $actor = $command->dispatchedBy();
        $proposal = RuleProposal::query()->whereKey($command->proposalId)->lockForUpdate()->sole();
        $request = $proposal->shellRequest()->lockForUpdate()->first();
        $this->checks->assertProposable($command->proposed->rule, $request !== null && $request->pause_reason->needsReader());
        $this->proposals->revise($proposal, $command->expectedRevision, $command->proposed, $actor);

        if ($request !== null) {
            $request->answerWith($proposal);
        }

        return ProposalReceipt::of($proposal, $command->proposed);
    }
}
