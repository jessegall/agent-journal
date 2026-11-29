<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\RetryIntegration;

use App\Bus\Contracts\CommandHandler;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationRevocation;
use Carbon\CarbonImmutable;

/**
 * Brings every pending revocation of the owner's account forward; the next cleanup round tries them.
 */
final readonly class RetryIntegrationHandler implements CommandHandler
{
    public function handle(RetryIntegrationCommand $command): void
    {
        $account = IntegrationAccount::findOfOwner($command->accountId, $command->dispatchedBy());
        $now = CarbonImmutable::now();

        foreach (IntegrationRevocation::findPendingOfAccount($account->id) as $revocation) {
            $revocation->dueNow($now);
        }
    }
}
