<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DeleteIntegrationAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;

#[Handles(DeleteIntegrationAccountCommand::class)]
final readonly class DeleteIntegrationAccountHandler extends CommandHandler
{
    /**
     * Deletes the account.
     */
    public function handle(IntegrationAccount $account): void
    {
        $account->delete();
    }
}
