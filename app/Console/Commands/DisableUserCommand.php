<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Access\Commands\DisableUser\DisableUserCommand as DisableUser;
use App\Access\Models\User;
use App\Bus\Contracts\OwnerCommandDispatcher;
use App\Resolvers\Access\RegisteredUserResolver;
use Illuminate\Console\Command;

final class DisableUserCommand extends Command
{
    protected $signature = 'access:user-disable
        {email : The address of the account}
        {--enable : Enable the account again instead}';

    protected $description = 'Disable a user account so it is admitted nowhere, or enable it again';

    public function handle(OwnerCommandDispatcher $commands): int
    {
        $email = (string) $this->argument('email');
        $user = RegisteredUserResolver::withEmail($email)->resolve();

        if ($this->option('enable') === true) {
            $this->enableUser($user);

            return self::SUCCESS;
        }

        $this->disableUser($commands, $user);

        return self::SUCCESS;
    }

    private function enableUser(User $user): void
    {
        $user->enable();
        $this->info("Enabled {$user->email}.");
    }

    private function disableUser(OwnerCommandDispatcher $commands, User $user): void
    {
        $commands->run(new DisableUser($user->id));
        $this->info("Disabled {$user->email}.");
    }
}
