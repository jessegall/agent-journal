<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DisconnectGithubAccount;

use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Support\GithubRepositories;
use Domain\Integrations\Support\IntegrationCredentialStore;

final readonly class DisconnectGithubAccountHandler extends IntegrationCommandHandler
{
    public function __construct(private IntegrationCredentialStore $credentials, private GithubRepositories $repositories) {}

    /**
     * @throws IntegrationNotConnected
     */
    public function handle(DisconnectGithubAccountCommand $command): void
    {
        $account = $this->repositories->connectedAccountOf($command->dispatchedBy());
        $reference = $account->credential_ref;

        $account->disconnect();
        $this->credentials->erase($reference);
    }
}
