<?php

declare(strict_types=1);

namespace App\Access\Policies;

use App\Access\Contracts\OwnerPolicy;
use App\Access\Models\User;

/**
 * Who may disable a user account: only the owner holds the access.
 */
final readonly class UserAccountPolicy implements OwnerPolicy
{
    public static function model(): string
    {
        return User::class;
    }
}
