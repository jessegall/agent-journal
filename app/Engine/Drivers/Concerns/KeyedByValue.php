<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Concerns;

/**
 * Gives a string-backed enum's value as its key.
 */
trait KeyedByValue
{
    /**
     * The value the case is stored and passed under, such as sonnet.
     */
    public function key(): string
    {
        return $this->value;
    }
}
