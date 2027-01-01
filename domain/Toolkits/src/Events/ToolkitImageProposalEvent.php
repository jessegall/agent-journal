<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Toolkits\Models\ToolkitImageProposal;

/**
 * Something happened to a change an agent proposed to an image.
 */
#[PlacedIn(ToolkitImageProposal::class, 'proposalId')]
interface ToolkitImageProposalEvent extends BusMessage
{
    /**
     * The id of the proposal the event is about.
     */
    public string $proposalId { get; }
}
