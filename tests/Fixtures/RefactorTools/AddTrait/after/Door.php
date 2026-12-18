<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\AddTrait;

use Stringable;
use Tests\Fixtures\RefactorTools\AddTrait\Concerns\RingsBell;

/**
 * A door without the trait.
 */
final class Door implements Stringable
{
    use RingsBell;
    public function __toString(): string
    {
        return 'door';
    }
}
