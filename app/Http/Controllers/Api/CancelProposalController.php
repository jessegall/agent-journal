<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Api\Processes\ProposalStateChanged;
use App\Api\Processes\CancelProposalPayload;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\CommandRules\Commands\CancelRuleProposal\CancelRuleProposalCommand;

/**
 * Withdraws a proposal.
 */
final readonly class CancelProposalController
{
    #[Dispatches(CancelRuleProposalCommand::class)]
    public function __invoke(CancelProposalPayload $call, CommandBus $commands): ProposalStateChanged
    {
        $cancelled = $commands->run(new CancelRuleProposalCommand($call->proposal));

        return ProposalStateChanged::from(['proposalId' => $cancelled, 'state' => 'withdrawn']);
    }
}
