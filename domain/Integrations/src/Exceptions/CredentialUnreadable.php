<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use RuntimeException;

/**
 * A sealed credential that is gone or no longer opens with the journal's key, so its account must be connected again.
 *
 * @deprecated
 */
final class CredentialUnreadable extends RuntimeException
{
    public static function at(string $reference): self
    {
        return new self("The sealed credential {$reference} cannot be opened; connect the account again.");
    }
}
