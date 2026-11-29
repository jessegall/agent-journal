<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Connections\Integrations\ModuleHooks;
use App\Contracts\Events\Listener;
use App\Events\Connections\IntegrationAccountChanged;
use App\Models\Connections\IntegrationAccount;

/**
 * Once an account is connected and the change committed, the modules' hooks for it run.
 */
final readonly class RunModuleHooks implements Listener
{
    public function __construct(private ModuleHooks $hooks) {}

    public function handle(IntegrationAccountChanged $fact): void
    {
        if ($fact->status !== IntegrationAccountStatus::Active) {
            return;
        }

        $account = IntegrationAccount::query()->findOrFail($fact->accountId);
        $this->hooks->afterConnected($account);
    }
}
