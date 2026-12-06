<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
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
        User::restoreAfterFactoryReset($account->userId, $account->name, $account->email, $account->passwordHash, $account->verifiedAt);
        $commands->runAsJournal(
            CommandEntry::HostControl,
            'restore reset account',
            new ProvisionActorInboxCommand(ActorReference::forUser($account->userId), $account->name),
        );
        $session->setId($account->sessionId);
        $session->put($account->sessionKey, $account->userId);
        $session->put('_token', $account->csrfToken);
        $session->save();
        $file->finishRestoration();

        return self::SUCCESS;
    }
}
