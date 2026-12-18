<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\AddTrait;

use Stringable;

/**
 * A door without the trait.
 */
final class Door implements Stringable
{
    public function __toString(): string
    {
        return 'door';
    }
}
