<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;

/**
 * Reads one user by id and one through a scope maker, each marked locked().
 */
final readonly class LockedUserReader
{
    public function userWithId(string $id): User
    {
        return UserResolver::one($id)->locked()->resolve();
    }

    public function userWithEmail(string $email): User
    {
        return UserResolver::withEmail($email)->locked()->one()->resolve();
    }
}
