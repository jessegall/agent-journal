<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Connections\Integrations\ReconcileIntegrations;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationRevocation;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Runs one background round of Connect now and prints how many attempts ended each way, accounts stand in each
 * status and revocations wait, as counts only, so an operator sees them without reading anyone's data.
 */
final class ReconcileIntegrationsCommand extends Command
{
    protected $signature = 'integrations:reconcile';

    protected $description = 'Settle what Connect left behind and print counts of attempts, accounts and cleanup';

    public function handle(ReconcileIntegrations $reconcile): int
    {
        $reconcile->reconcile(CarbonImmutable::now());

        $this->table(['Attempts ended', 'Count'], array_map(
            fn (AttemptPhase $phase) => [
                $phase->value,
                ConnectAttempt::countIn($phase),
            ],
            AttemptPhase::ended(),
        ));

        $this->table(['Accounts', 'Count'], array_map(
            fn (IntegrationAccountStatus $status) => [
                $status->value,
                IntegrationAccount::countInStatus($status),
            ],
            IntegrationAccountStatus::cases(),
        ));

        $this->line('Remote cleanup waiting: '.IntegrationRevocation::countPending());

        return self::SUCCESS;
    }
}
