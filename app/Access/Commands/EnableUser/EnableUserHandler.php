<?php

declare(strict_types=1);

namespace App\Access\Commands\EnableUser;

use App\Access\Commands\Support\AccessCommandHandler;
use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Lock;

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
