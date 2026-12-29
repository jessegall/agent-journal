<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ReleaseSignInRenewal;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;

#[Handles(ReleaseSignInRenewalCommand::class)]
final readonly class ReleaseSignInRenewalHandler extends CommandHandler
{
    /**
     * Gives the renewal of a sign-in free again, after it failed.
     */
    public function handle(ReleaseSignInRenewalCommand $command, IntegrationAccount $account): void
    {
        $account->releaseRenewal($command->reference);
    }
}
