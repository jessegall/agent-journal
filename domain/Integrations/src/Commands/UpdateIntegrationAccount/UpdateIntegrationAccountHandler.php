<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateIntegrationAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\GithubTokenSealer;

#[Handles(UpdateIntegrationAccountCommand::class)]
final readonly class UpdateIntegrationAccountHandler extends CommandHandler
{
    public function __construct(private GithubTokenSealer $sealer) {}

    /**
     * Asks GitHub who the token belongs to, seals the token and connects the account with both.
     */
    public function handle(IntegrationAccount $account, UpdateIntegrationAccountData $data): IntegrationAccount
    {
        $account->assertAcceptsCode($data->code);

        $sealed = $this->sealer->seal($data->token, $account->secretOwner());

        $account->updateWith($data, $sealed->identity, $sealed->reference);

        return $account;
    }
}
