<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Commands\EnableUser;

use App\Deprecated\Access\Commands\Support\AccessCommandHandler;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Access\Commands\EnableUser\EnableUserCommand;

/**
 * Locks the account and lets it sign in again.
 *
 * @deprecated
 */
final readonly class EnableUserHandler extends AccessCommandHandler
{
    /**
     * @param  UserResolver<User>  $user
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private UserResolver $user,

    ) {}

    public function handle(EnableUserCommand $command): void
    {
        $user = $this->user->withEmail($command->email)->resolve();

        $user->enable();
    }
}
