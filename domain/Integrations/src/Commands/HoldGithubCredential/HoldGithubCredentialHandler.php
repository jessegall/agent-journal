<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HoldGithubCredential;

use App\Bus\Contracts\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationCredentialStore;

final readonly class HoldGithubCredentialHandler implements CommandHandler
{
    public function __construct(private IntegrationCredentialStore $credentials) {}

    public function handle(HoldGithubCredentialCommand $command): string
    {
        $account = IntegrationAccount::githubOf($command->owner);

        if ($account === null) {
            return IntegrationAccount::connectGithub($command->owner, $command->credential)->id;
        }

        $replaced = $account->credential_ref;
        $account->hold($command->credential);
        $this->credentials->erase($replaced);

        return $account->id;
    }
}
