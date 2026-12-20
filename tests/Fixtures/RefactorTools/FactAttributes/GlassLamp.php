<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

use Countable;
use Tests\Fixtures\RefactorTools\FactAttributes\Contracts\Fragile;

/**
 * A lamp of glass.
 */
final class GlassLamp extends Lamp implements Countable, Fragile
{
    public function count(): int
    {
        return 1;
    }
}
