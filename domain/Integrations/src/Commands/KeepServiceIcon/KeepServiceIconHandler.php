<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\KeepServiceIcon;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ServiceIcon;

#[Handles(KeepServiceIconCommand::class)]
final readonly class KeepServiceIconHandler extends CommandHandler
{
    /**
     * Gives the account the icon; accounts at one host share it.
     */
    public function handle(KeepServiceIconCommand $command, IntegrationAccount $account): IntegrationAccount
    {
        $account->noteIcon($command->found->map(ServiceIcon::keep(...)));

        return $account;
    }
}
