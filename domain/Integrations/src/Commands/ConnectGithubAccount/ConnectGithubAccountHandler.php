<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ConnectGithubAccount;

use App\Bus\Contracts\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationCredentialStore;

final readonly class ConnectGithubAccountHandler implements CommandHandler
{
    public function __construct(private IntegrationCredentialStore $credentials) {}

    public function handle(ConnectGithubAccountCommand $command): string
    {
        $owner = $command->dispatchedBy();
        $account = IntegrationAccount::githubOf($owner);

        if ($account === null) {
            return IntegrationAccount::connectGithub($owner, $command->credential)->id;
        }

        $replaced = $account->credential_ref;
        $account->hold($command->credential);
        $this->credentials->erase($replaced);

        return $account->id;
    }
}
