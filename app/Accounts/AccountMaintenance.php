<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Commands\MaintainAccount\MaintainAccountCommand;
use App\Accounts\Values\MaintenanceProgress;
use App\Bus\Contracts\CommandBus;
use App\Models\Accounts\Account;

/**
 * Takes an account through maintenance in separate commits, so no account lock is held while Core handles each
 * agent and start: it settles once no sign-in writes its folder. Run again until it is settled.
 */
final readonly class AccountMaintenance
{
    public function __construct(private CommandBus $commands) {}

    public function advance(string $accountId): MaintenanceProgress
    {
        $this->commands->run(new MaintainAccountCommand($accountId));
        $account = Account::query()->findOrFail($accountId);
        $isWriting = $account->hasLiveWriter();

        return new MaintenanceProgress([], 0, $isWriting, ! $isWriting);
    }
}
