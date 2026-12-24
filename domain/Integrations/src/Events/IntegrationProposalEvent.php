<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Integrations\Models\IntegrationProposal;

/**
 * Something that happened to an integration an agent proposed.
 */
#[PlacedIn(IntegrationProposal::class, 'proposalId')]
interface IntegrationProposalEvent extends BusMessage
{
    public string $proposalId { get; }

    public string $actorId { get; }
}
