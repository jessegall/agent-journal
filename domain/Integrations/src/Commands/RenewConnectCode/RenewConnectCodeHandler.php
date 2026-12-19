<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RenewConnectCode;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;

#[Handles(RenewConnectCodeCommand::class)]
final readonly class RenewConnectCodeHandler extends CommandHandler
{
    /**
     * Gives the account its new code.
     */
    public function handle(IntegrationAccount $account): IntegrationAccount
    {
        $account->renewConnectCode();

        return $account;
    }
}
