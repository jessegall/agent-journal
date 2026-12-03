<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DisconnectGithubAccount;

use App\Bus\Contracts\CommandHandler;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationCredentialStore;

final readonly class DisconnectGithubAccountHandler implements CommandHandler
{
    public function __construct(private IntegrationCredentialStore $credentials) {}

    /**
     * @throws IntegrationNotConnected
     */
    public function handle(DisconnectGithubAccountCommand $command): void
    {
        $account = IntegrationAccount::findConnectedGithubOf($command->dispatchedBy());
        $reference = $account->credential_ref;

        $account->disconnect();
        $this->credentials->erase($reference);
    }
}
