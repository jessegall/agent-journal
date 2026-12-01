<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SignInAgain;

use App\Accounts\AccountSignInService;
use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\Account;

final readonly class SignInAgainHandler implements CommandHandler
{
    public function __construct(private AccountSignInService $signIns) {}

    public function handle(SignInAgainCommand $command): string
    {
        $account = Account::query()->findOrFail($command->accountId);

        return $this->signIns->start($account->driver, $account->sign_in_method, $account)->id;
    }
}
