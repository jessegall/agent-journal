<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RenameIntegrationAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\RenameIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;

#[Handles(RenameIntegrationAccountCommand::class)]
final readonly class RenameIntegrationAccountHandler extends CommandHandler
{
    /**
     * Renames the account; refused for anyone but its owner.
     */
    public function handle(
        IntegrationAccount $account,
        Actor $actor,
        RenameIntegrationAccountData $data,
    ): IntegrationAccount {
        $account->rename($data, $actor);

        return $account;
    }
}
