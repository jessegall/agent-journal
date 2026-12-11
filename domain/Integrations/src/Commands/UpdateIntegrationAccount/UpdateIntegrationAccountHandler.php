<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateIntegrationAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\GithubClient;

#[Handles(UpdateIntegrationAccountCommand::class)]
final readonly class UpdateIntegrationAccountHandler extends CommandHandler
{
    public function __construct(private GithubClient $github, private SecretStorage $secrets) {}

    /**
     * Asks GitHub who the token belongs to, seals the token and connects the account with both.
     */
    public function handle(IntegrationAccount $account, UpdateIntegrationAccountData $data): IntegrationAccount
    {
        $account->assertAcceptsCode($data->code);

        $identity = $this->github->identityOf($data->token);
        $reference = $this->secrets->seal($data->token, $account->secretOwner());

        $account->updateWith($data, $identity, $reference);

        return $account;
    }
}
