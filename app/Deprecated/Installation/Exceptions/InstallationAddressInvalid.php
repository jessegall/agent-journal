<?php

declare(strict_types=1);

namespace App\Deprecated\Installation\Exceptions;

use RuntimeException;

/**
 * The installation's address (app.url) names no host, so where the journal is reached cannot be told.
 *
 * @deprecated
 */
final class InstallationAddressInvalid extends RuntimeException
{
    public static function withoutHost(string $address): self
    {
        return new self("The journal's address {$address} names no host; set APP_URL to the address it is reached at.");
    }
}
