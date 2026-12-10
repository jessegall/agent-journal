<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use RuntimeException;

/**
 * The installation has no credentials key of 32 bytes, so no credential is sealed or opened until the installer or the
 * updater writes one.
 *
 * @deprecated
 */
final class CredentialKeyMissing extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The journal has no credentials key: run the updater, which writes INTEGRATION_CREDENTIALS_KEY.');
    }
}
