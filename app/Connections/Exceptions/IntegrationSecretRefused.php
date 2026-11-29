<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Sealed integration credentials the journal will not write or open; the message never holds a secret.
 */
final class IntegrationSecretRefused extends RuntimeException
{
    public static function noKey(): self
    {
        return new self('No integration secrets key is configured, so no credential can be sealed or opened.');
    }

    public static function notAReference(): self
    {
        return new self('A secret reference holds a character outside lower-case letters, digits and dashes.');
    }

    public static function serialized(): self
    {
        return new self('A grant bundle is never serialized; pass its secret reference instead.');
    }

    public static function unopenable(Throwable|null $cause = null): self
    {
        $reason = 'The sealed credentials do not open under this reference, registration and generation.';

        return new self($reason, previous: $cause);
    }
}
