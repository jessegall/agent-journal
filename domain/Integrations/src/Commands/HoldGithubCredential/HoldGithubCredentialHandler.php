<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HoldGithubCredential;

use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Contracts\GithubCredentialClient;
use Domain\Integrations\Data\HeldCredentialData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\IntegrationAccountResolver;

final readonly class HoldGithubCredentialHandler extends IntegrationCommandHandler
{
    public function __construct(private GithubCredentialClient $credentials) {}

    public function handle(HoldGithubCredentialCommand $command): string
    {
        $account = IntegrationAccountResolver::githubOf($command->owner)->optional()->resolve()->getOrElse(null);

        if ($account === null) {
            return IntegrationAccount::create($command->owner, $command->credential)->id;
        }

        $replaced = HeldCredentialData::ofAccount($account);
        $account->hold($command->credential);
        $this->credentials->erase($replaced);

        return $account->id;
    }
}
