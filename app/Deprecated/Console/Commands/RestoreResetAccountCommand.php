<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Access\Commands\RestoreFactoryResetOwner\RestoreFactoryResetOwnerCommand;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Installation\Data\FactoryResetAccount;
use App\Deprecated\Installation\FactoryResetAccountFile;
use Illuminate\Console\Command;
use Illuminate\Contracts\Session\Session;

/**
 * @deprecated
 */
final class RestoreResetAccountCommand extends Command
{
    protected $signature = 'installation:restore-reset-account';

    protected $description = 'Restore the account and browser login after a factory reset';

    public function handle(FactoryResetAccountFile $file, JournalCommandDispatcher $commands, Session $session): int
    {
        $pending = $file->awaitingRestoration();

        if ($pending->isEmpty()) {
            return self::SUCCESS;
        }

        $account = $pending->get();
        $this->restoreOwner($account, $commands);
        $this->restoreSession($account, $session);
        $file->finishRestoration();

        return self::SUCCESS;
    }

    private function restoreOwner(FactoryResetAccount $account, JournalCommandDispatcher $commands): void
    {
        $command = new RestoreFactoryResetOwnerCommand(
            $account->userId,
            $account->name,
            $account->email,
            $account->passwordHash,
            $account->verifiedAt?->toIso8601String(),
        );

        $commands->run(RestoreFactoryResetOwnerCommand::WORK, $command);
    }

    private function restoreSession(FactoryResetAccount $account, Session $session): void
    {
        $session->setId($account->sessionId);
        $session->put($account->sessionKey, $account->userId);
        $session->put('_token', $account->csrfToken);
        $session->save();
    }
}
