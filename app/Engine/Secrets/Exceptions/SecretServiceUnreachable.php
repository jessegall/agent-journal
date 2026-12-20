<?php

declare(strict_types=1);

namespace App\Engine\Secrets\Exceptions;

use App\Engine\Http\Exceptions\TransportFailure;
use RuntimeException;

/**
 * Thrown when the credentials container does not answer an operation.
 */
final class SecretServiceUnreachable extends RuntimeException
{
    /**
     * The failure for an operation the container did not answer.
     */
    public static function during(string $operation, TransportFailure $cause): self
    {
        return new self("The credentials container did not answer the {$operation} operation.", previous: $cause);
    }

    /**
     * The failure for an operation the container answered with an error status.
     */
    public static function failedWith(string $operation, int $status): self
    {
        return new self("The credentials container failed the {$operation} operation with status {$status}.");
    }
}
