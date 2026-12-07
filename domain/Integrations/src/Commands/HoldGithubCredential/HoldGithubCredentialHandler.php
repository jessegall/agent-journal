<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HoldGithubCredential;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Contracts\GithubCredentialClient;
use Domain\Integrations\Data\HeldCredentialData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\IntegrationAccountResolver;

final readonly class HoldGithubCredentialHandler extends IntegrationCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private IntegrationAccountResolver $account,

        // ----------[ Dependencies ]----------

        private GithubCredentialClient $credentials,

    ) {}

    public function handle(HoldGithubCredentialCommand $command): IntegrationAccount
    {
        $found = $this->account->githubFor($command->owner)->optional()->resolve();

        if ($found->isEmpty()) {
            return IntegrationAccount::create($command->owner, $command->credential);
        }

        $account = $found->get();

        $replaced = HeldCredentialData::ofAccount($account);
        $account->hold($command->credential);
        $this->credentials->erase($replaced);

        return $account;
    }
}
