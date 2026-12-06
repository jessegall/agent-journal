<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Installation\Data\FactoryResetAccount;
use App\Installation\FactoryResetAccountFile;
use Illuminate\Console\Command;
use Illuminate\Contracts\Session\Session;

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
        User::createForFactoryReset($account->userId, $account->name, $account->email, $account->passwordHash, $account->verifiedAt);

        $commands->runAsJournal(
            CommandEntry::HostControl,
            'restore reset account',
            new ProvisionActorInboxCommand(ActorReference::forUser($account->userId), $account->name),
        );
    }

    private function restoreSession(FactoryResetAccount $account, Session $session): void
    {
        $session->setId($account->sessionId);
        $session->put($account->sessionKey, $account->userId);
        $session->put('_token', $account->csrfToken);
        $session->save();
    }
}
