<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Integrations\Dto\GitLogin;
use Domain\Integrations\Dto\KeyPermit;

/**
 * Reads what Git signs in with for an account.
 */
final readonly class GitLoginReader
{
    public function __construct(
        private IntegrationSecretReader $credentials,
        private VersionControlFinder $services,
    ) {}

    /**
     * The login of the account of the permit at the server; refused for a server its key may not go to.
     */
    public function loginAt(string $host, KeyPermit $permit): GitLogin
    {
        $key = $this->credentials->open($permit, $host);

        return $this->services->get($permit->provider)->loginWith($permit, $key);
    }
}
