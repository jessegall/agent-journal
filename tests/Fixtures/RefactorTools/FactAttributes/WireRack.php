<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

/**
 * A rack that asks its wires.
 */
final class WireRack
{
    /**
     * The colour of the red wire with the length of another.
     */
    public function label(Wire $wire): string
    {
        return RedWire::colour().$wire->length();
    }
}
