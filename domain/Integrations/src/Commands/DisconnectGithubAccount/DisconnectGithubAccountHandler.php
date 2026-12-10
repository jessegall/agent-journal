<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DisconnectGithubAccount;

use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Contracts\GithubCredentialClient;
use Domain\Integrations\Data\HeldCredentialData;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\IntegrationAccountResolver;
use PhpOption\Option;

/**
 * @deprecated
 */
final readonly class DisconnectGithubAccountHandler extends IntegrationCommandHandler
{
    /**
     * @param  IntegrationAccountResolver<Option<IntegrationAccount>>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private IntegrationAccountResolver $account,

        // ----------[ Dependencies ]----------

        private GithubCredentialClient $credentials,

    ) {}

    /**
     * @throws IntegrationNotConnected
     */
    public function handle(DisconnectGithubAccountCommand $command): void
    {
        $found = $this->account->ownedBy($command->actor())->of($command->provider())->resolve();

        if ($found->isEmpty()) {
            throw IntegrationNotConnected::of(IntegrationProvider::Github);
        }

        $account = $found->get();
        $held = HeldCredentialData::ofAccount($account);

        $account->disconnect();
        $this->credentials->erase($held);
    }
}
