<?php

declare(strict_types=1);

namespace App\Shell\Commands\RefuseRuleProposal;

use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Events\ProposedRuleRefused;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;
use Generator;

final readonly class RefuseRuleProposalHandler implements CommandHandler
{
    /**
     * @return Generator<int, AfterCommit, null, string>
     *
     * @throws RuleProposalRefused
     * @throws RequestTransitionRefused
     */
    public function handle(RefuseRuleProposalCommand $command): Generator
    {
        $proposal = RuleProposal::query()
            ->whereKey($command->proposalId)
            ->lockForUpdate()
            ->sole();

        $proposal->markRefused();
        $request = $proposal->commandRequest()->lockForUpdate()->first();

        if ($request !== null) {
            $request->markRefused();
        }

        $refused = ProposedRuleRefused::forProposal($proposal, $command->reason);

        yield new AfterCommit($refused);

        return $proposal->getKey();
    }
}
