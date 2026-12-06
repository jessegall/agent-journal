<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DisconnectGithubAccount;

use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Contracts\GithubCredentialClient;
use Domain\Integrations\Data\HeldCredentialData;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Support\GithubRepositoryReader;

final readonly class DisconnectGithubAccountHandler extends IntegrationCommandHandler
{
    public function __construct(
        private GithubCredentialClient $credentials,
        private GithubRepositoryReader $repositories,
    ) {}

    /**
     * @throws IntegrationNotConnected
     */
    public function handle(DisconnectGithubAccountCommand $command): void
    {
        $account = $this->repositories->connectedAccountOf($command->dispatchedBy());
        $held = HeldCredentialData::ofAccount($account);

        $account->disconnect();
        $this->credentials->erase($held);
    }
}
