<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Resolvers\Access\UserResolver;

/**
 * Reads one user by id and one optional user by id, each marked locked().
 */
final readonly class LockedUserReader
{
    public function userWithId(string $id): User
    {
        return UserResolver::one($id)->locked()->resolve();
    }

    public function optionalUserWithId(string $id): User
    {
        return UserResolver::option($id)->locked()->resolve()->get();
    }
}
