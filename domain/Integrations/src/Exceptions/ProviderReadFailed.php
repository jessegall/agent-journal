<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown to a screen when the service did not give what was read for it.
 */
final class ProviderReadFailed extends DomainRefusal
{
    /**
     * The refusal with the message of the service.
     */
    public static function because(string $message): self
    {
        return new self('provider_read.failed', $message);
    }
}
