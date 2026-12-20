<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

use Tests\Fixtures\RefactorTools\FactAttributes\Marks\WireFact;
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
        return WireFact::of(RedWire::class)->colour.WireFact::of($wire)->length;
    }
}
