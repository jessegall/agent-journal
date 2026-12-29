<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\DeleteAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Jobs\EraseAccountLogin;
use App\Engine\Drivers\Accounts\Models\Account;
use Generator;

#[Handles(DeleteAccountCommand::class)]
final readonly class DeleteAccountHandler extends CommandHandler
{
    /**
     * Deletes the account, and has its login erased so no driver can use it any more.
     *
     * @param  DeleteAccountCommand  $command
     * @param  Account  $account
     * @return Generator<int, EraseAccountLogin>
     */
    public function handle(DeleteAccountCommand $command, Account $account): Generator
    {
        $account->delete();

        yield new EraseAccountLogin($command->accountId, $account->provider->key());
    }
}
