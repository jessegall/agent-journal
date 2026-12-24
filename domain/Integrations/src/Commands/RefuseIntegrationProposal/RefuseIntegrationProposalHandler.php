<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RefuseIntegrationProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Jobs\WriteProposalOutcome;
use Domain\Integrations\Models\IntegrationProposal;
use Generator;

#[Handles(RefuseIntegrationProposalCommand::class)]
final readonly class RefuseIntegrationProposalHandler extends CommandHandler
{
    /**
     * Ends the proposal and writes so to its agent; only the user it waits for may.
     *
     * @param  IntegrationProposal  $proposal
     * @param  Actor  $actor
     * @return Generator<mixed, WriteProposalOutcome, mixed, IntegrationProposal>
     */
    public function handle(IntegrationProposal $proposal, Actor $actor): Generator
    {
        $proposal->refuse($actor);

        yield new WriteProposalOutcome($proposal->id);

        return $proposal;
    }
}
