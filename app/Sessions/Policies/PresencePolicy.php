<?php

declare(strict_types=1);

namespace App\Sessions\Policies;

use App\Access\Contracts\OwnerPolicy;
use App\Sessions\Models\UserPresence;

/**
 * Who may work with presence: every granted actor, so the grants decide.
 */
final readonly class PresencePolicy implements OwnerPolicy
{
    public static function model(): string
    {
        return UserPresence::class;
    }
}
