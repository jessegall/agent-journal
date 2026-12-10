<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Exceptions;

use RuntimeException;

/**
 * A model's save of its own row returned false, so the transition stops before it raises any fact.
 *
 * @deprecated
 */
final class RecordWriteRefused extends RuntimeException
{
    public static function for(string $model): self
    {
        return new self("The save of a {$model} row was refused, so it raised no fact.");
    }
}
