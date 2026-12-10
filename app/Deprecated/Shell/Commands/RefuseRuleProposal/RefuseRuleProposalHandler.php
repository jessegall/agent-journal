<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\RefuseRuleProposal;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Shell\Events\ProposedRuleRefused;
use App\Deprecated\Shell\Exceptions\RequestTransitionRefused;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\Models\RuleProposal;
use Generator;
use App\Deprecated\Shell\Commands\RefuseRuleProposal\RefuseRuleProposalCommand;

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
