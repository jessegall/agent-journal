<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\CurrentActor;
use App\Models\User;

/**
 * Whether the signed-in user is an owner, who manages the users.
 */
final readonly class OwnerCheck
{
    public function __construct(private CurrentActor $current) {}

    public function passes(): bool
    {
        return User::query()->whereKey($this->current->actor()->actorId())->where('is_owner', true)->exists();
    }
}
