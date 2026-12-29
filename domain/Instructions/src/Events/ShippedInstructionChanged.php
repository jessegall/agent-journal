<?php

declare(strict_types=1);

namespace Domain\Instructions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A piece of instructions the journal ships was taken over, changed or reset.
 */
final readonly class ShippedInstructionChanged implements BusMessage
{
    public function __construct(public string $shippedInstructionId) {}
}
