<?php

declare(strict_types=1);

namespace App\Accounts\Commands\AddAccount;

use App\Accounts\AccountLoginService;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Models\Accounts\Account;

final readonly class AddAccountHandler implements CommandHandler
{
    public function __construct(private DriverService $drivers, private AccountLoginService $logins) {}

    public function handle(AddAccountCommand $command): string
    {
        $driver = $this->drivers->get($command->driver);
        $account = Account::create($driver->key(), $command->label);
        $this->logins->write($account->id, $driver, $command->login);

        return $account->id;
    }
}
