<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * A class given the user resolver under a lock by the container, reading one user by id and one by a scope maker.
 */
final readonly class LockedUserReader
{
    public function __construct(#[Resolver(lock: true)] private UserResolver $userResolver) {}

    public function userWithId(string $id): User
    {
        return $this->userResolver->oneById($id)->resolve();
    }

    public function userWithEmail(string $email): User
    {
        return $this->userResolver->withEmail($email)->one()->resolve();
    }
}
