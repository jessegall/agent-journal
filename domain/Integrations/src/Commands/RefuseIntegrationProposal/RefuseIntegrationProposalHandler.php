<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RefuseIntegrationProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationProposal;

#[Handles(RefuseIntegrationProposalCommand::class)]
final readonly class RefuseIntegrationProposalHandler extends CommandHandler
{
    /**
     * Ends the proposal; only the user it waits for may.
     */
    public function handle(IntegrationProposal $proposal, Actor $actor): IntegrationProposal
    {
        $proposal->refuse($actor);

        return $proposal;
    }
}
