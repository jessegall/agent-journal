<?php

declare(strict_types=1);

namespace App\Engine\Utils\Exceptions;

use RuntimeException;

/**
 * Thrown when a shared value changes each time it is about to be written.
 */
final class SharedValueContended extends RuntimeException
{
    /**
     * Every try to write the value of the key met a newer one.
     *
     * @param  string  $key
     * @return self
     */
    public static function changedEveryTime(string $key): self
    {
        return new self("The value of {$key} was changed by others each time.");
    }
}
