<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

use Countable;
use Tests\Fixtures\RefactorTools\FactAttributes\Marks\Fragile;

/**
 * A lamp of glass.
 */
#[Fragile]
final class GlassLamp extends Lamp implements Countable
{
    public function count(): int
    {
        return 1;
    }
}
