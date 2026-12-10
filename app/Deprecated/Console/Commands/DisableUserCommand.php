<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Access\Commands\DisableUser\DisableUserCommand as DisableUser;
use App\Deprecated\Access\Commands\EnableUser\EnableUserCommand;
use App\Deprecated\Bus\Contracts\OwnerCommandDispatcher;
use Illuminate\Console\Command;

/**
 * @deprecated
 */
final class DisableUserCommand extends Command
{
    protected $signature = 'access:user-disable
        {email : The address of the account}
        {--enable : Enable the account again instead}';

    protected $description = 'Disable a user account so it is admitted nowhere, or enable it again';

    public function handle(OwnerCommandDispatcher $commands): int
    {
        $email = (string) $this->argument('email');

        if ($this->option('enable') === true) {
            $commands->run(new EnableUserCommand($email));
            $this->info("Enabled {$email}.");

            return self::SUCCESS;
        }

        $commands->run(new DisableUser($email));
        $this->info("Disabled {$email}.");

        return self::SUCCESS;
    }
}
