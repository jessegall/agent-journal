<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use RuntimeException;

/**
 * A Connect attempt that cannot receive its provider's return yet, refused before any consent opens.
 */
final class CallbackIngressRefused extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self('No callback origin is configured, so a provider has nowhere to send the browser back to.');
    }

    public static function noGateway(): self
    {
        return new self('No gateway is set for the tunnel, so there is nothing to start or stop.');
    }

    public static function notOpenYet(): self
    {
        return new self('The callback gateway is still opening; try Connect again in a moment.');
    }

    public static function addressChanged(string $expected, string $served): self
    {
        return new self("The callback gateway serves {$served} instead of {$expected}, so no consent opens.");
    }
}
