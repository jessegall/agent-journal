<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateIntegrationAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationTokenSealer;

#[Handles(UpdateIntegrationAccountCommand::class)]
final readonly class UpdateIntegrationAccountHandler extends CommandHandler
{
    public function __construct(private IntegrationTokenSealer $sealer) {}

    /**
     * Reads from the account's service who the token belongs to, seals the token and connects the account with both.
     */
    public function handle(IntegrationAccount $account, UpdateIntegrationAccountData $data): IntegrationAccount
    {
        $waiting = $account->acceptingCode($data);
        $sealed = $this->sealer->seal($waiting->service(), $data->token, $waiting->secretOwner());

        $account->updateWith($data, $sealed);

        return $account;
    }
}
