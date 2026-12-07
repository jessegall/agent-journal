<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HoldGithubCredential;

use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\ActorScope;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Contracts\GithubCredentialClient;
use Domain\Integrations\Data\HeldCredentialData;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\IntegrationAccountResolver;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(IntegrationAccount::class, [new ActorScope('owner'), new PredicateScope('of', IntegrationProvider::Github)])]

final readonly class HoldGithubCredentialHandler extends IntegrationCommandHandler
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

    public function handle(HoldGithubCredentialCommand $command): IntegrationAccount
    {
        $found = $this->account->resolve();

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
