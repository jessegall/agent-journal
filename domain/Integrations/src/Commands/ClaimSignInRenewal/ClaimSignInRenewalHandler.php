<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ClaimSignInRenewal;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;

#[Handles(ClaimSignInRenewalCommand::class)]
final readonly class ClaimSignInRenewalHandler extends CommandHandler
{
    /**
     * Takes the renewal of the sign-in the reference names for one caller; whether it was free.
     */
    public function handle(ClaimSignInRenewalCommand $command, IntegrationAccount $account): bool
    {
        return $account->claimRenewal($command->reference);
    }
}
