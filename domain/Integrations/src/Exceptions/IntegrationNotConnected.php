<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use Domain\Integrations\Enums\IntegrationProvider;
use RuntimeException;

/**
 * The owner has no account of the service connected, so there is nothing to read with or disconnect.
 *
 * @deprecated
 */
final class IntegrationNotConnected extends RuntimeException implements CommandRefusal
{
    public static function of(IntegrationProvider $provider): self
    {
        return new self("No {$provider->label()} account is connected.");
    }
}
