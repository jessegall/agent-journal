<?php

declare(strict_types=1);

namespace Domain\Instructions\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Instructions\Models\ShippedInstruction;

/**
 * Something that happened to a piece of instructions the journal ships.
 */
#[PlacedIn(ShippedInstruction::class, 'shippedInstructionId')]
interface ShippedInstructionEvent extends BusMessage
{
    /**
     * The id of the piece the event is about.
     */
    public string $shippedInstructionId { get; }
}
