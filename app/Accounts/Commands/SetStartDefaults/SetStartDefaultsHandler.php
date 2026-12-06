<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SetStartDefaults;

use App\Accounts\Models\Account;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\AccountResolver;

final readonly class SetStartDefaultsHandler implements CommandHandler
{
    /**
     * A new default account of a driver takes the place of the one before it.
     */
    public function handle(SetStartDefaultsCommand $command): void
    {
        $account = Account::query()->findOrFail($command->accountId);

        if ($command->isDefault) {
            foreach (array_values(AccountResolver::defaultsOf($account->driver)->many()->resolve()->all()) as $default) {
                if ($default->id !== $account->id) {
                    $default->setStartDefaults($default->start_model, $default->start_effort, false);
                }
            }
        }

        $account->setStartDefaults($command->model, $command->effort, $command->isDefault);
    }
}
