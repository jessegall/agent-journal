<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\DisconnectIntegration;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Connections\Integrations\IntegrationRevocations;
use App\Models\Connections\IntegrationAccount;
use Carbon\CarbonImmutable;

/**
 * Fences the owner's account under its lock and queues the revocation of its grant, before any remote call.
 */
final readonly class DisconnectIntegrationHandler implements CommandHandler
{
    public function __construct(private IntegrationRevocations $revocations) {}

    public function handle(DisconnectIntegrationCommand $command): IntegrationAccountStatus
    {
        $account = IntegrationAccount::findLockedOfOwner($command->accountId, $command->dispatchedBy());
        $this->revocations->disconnect($account, $command->generation, CarbonImmutable::now());

        return $account->status;
    }
}
