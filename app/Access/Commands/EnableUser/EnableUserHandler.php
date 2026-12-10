<?php

declare(strict_types=1);

namespace App\Access\Commands\EnableUser;

use App\Access\Commands\Support\AccessCommandHandler;
use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

/**
 * Locks the account and lets it sign in again.
 */
final readonly class EnableUserHandler extends AccessCommandHandler
{
    /**
     * @param  UserResolver<User>  $user
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Scoped(UserResolver::WITH_EMAIL, 'email')]
        private UserResolver $user,

    ) {}

    public function handle(EnableUserCommand $command): void
    {
        $user = $this->user->resolve();

        $user->enable();
    }
}
