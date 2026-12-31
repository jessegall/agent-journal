<?php

declare(strict_types=1);

namespace App\Engine\Updates\Exceptions;

use RuntimeException;

/**
 * Thrown when a request for the updater did not reach its file whole.
 */
final class UpdateRequestNotWritten extends RuntimeException
{
    /**
     * The failure to write the request of that name.
     */
    public static function named(string $name): self
    {
        return new self("The updater's request {$name} was not written whole.");
    }
}
