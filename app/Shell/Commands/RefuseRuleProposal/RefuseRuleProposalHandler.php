<?php

declare(strict_types=1);

namespace App\Shell\Commands\RefuseRuleProposal;

use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Shell\Events\ProposedRuleRefused;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;
use Generator;

/**
 * @deprecated
 */
final readonly class RefuseRuleProposalHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, AfterCommit, null, RuleProposal>
     *
     * @throws RuleProposalRefused
     * @throws RequestTransitionRefused
     */
    public function handle(RefuseRuleProposalCommand $command): Generator
    {
        $proposal = RuleProposal::ownedForUpdate($command->proposalId);

        $proposal->markRefused();

        $request = $proposal->shellRequest;

        if ($request !== null) {
            $request->markRefused();
        }

        $refused = ProposedRuleRefused::forProposal($proposal, $command->reason);

        yield $this->afterCommit($refused);

        return $proposal;
    }
}
