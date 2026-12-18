<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\AddTrait;

use Tests\Fixtures\RefactorTools\AddTrait\Concerns\RingsBell;

/**
 * A gate that has the trait.
 */
final class Gate
{
    use RingsBell;
}
