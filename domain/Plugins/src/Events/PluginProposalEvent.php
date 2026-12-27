<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Plugins\Models\PluginProposal;

/**
 * Something happened to a plugin an agent proposed.
 */
#[PlacedIn(PluginProposal::class, 'proposalId')]
interface PluginProposalEvent extends BusMessage
{
    /**
     * The id of the proposal the event is about.
     */
    public string $proposalId { get; }
}
