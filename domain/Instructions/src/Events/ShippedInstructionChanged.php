<?php

declare(strict_types=1);

namespace Domain\Instructions\Events;

/**
 * A piece of instructions the journal ships was taken over, changed or reset.
 */
final readonly class ShippedInstructionChanged implements ShippedInstructionEvent
{
    public function __construct(public string $shippedInstructionId) {}
}
