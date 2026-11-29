<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use RuntimeException;

/**
 * An instance address the journal will not connect to, or an endpoint it cannot build for one, refused before any
 * attempt, tunnel or request starts.
 */
final class InstanceAddressRefused extends RuntimeException
{
    public static function notHttps(): self
    {
        return new self('A service address must be an https address with a host name.');
    }

    public static function malformed(string $part): self
    {
        return new self("A service address may not hold {$part}.");
    }

    public static function hostedOnly(string $module): self
    {
        return new self("The {$module} service has no self-hosted variant; it connects to its hosted address only.");
    }

    public static function missingParameter(string $name): self
    {
        return new self("The endpoint needs a value for {$name}.");
    }

    public static function otherInstance(): self
    {
        return new self('The repository is not on the instance this account was connected at.');
    }
}
