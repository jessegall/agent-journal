<?php

declare(strict_types=1);

namespace App\CommandRules\Commands\RejectRuleProposal;

use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\CommandRules\Exceptions\RequestTransitionRefused;
use App\CommandRules\Exceptions\RuleProposalRefused;
use App\Events\Processes\RuleRejected;
use App\Models\CommandRules\RuleProposal;
use Generator;

final readonly class RejectRuleProposalHandler implements CommandHandler
{
    /**
     * @return Generator<int, AfterCommit, null, string>
     *
     * @throws RuleProposalRefused
     * @throws RequestTransitionRefused
     */
    public function handle(RejectRuleProposalCommand $command): Generator
    {
        $proposal = RuleProposal::query()
            ->whereKey($command->proposalId)
            ->lockForUpdate()
            ->sole();

        $proposal->reject();
        $request = $proposal->commandRequest()->lockForUpdate()->first();

        if ($request !== null) {
            $request->reject();
        }

        $rejected = RuleRejected::forProposal($proposal, $command->reason);

        yield new AfterCommit($rejected);

        return $proposal->getKey();
    }
}
