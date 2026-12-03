<?php

declare(strict_types=1);

namespace App\Projects\Policies;

use App\Access\Contracts\OwnerPolicy;
use App\Projects\Models\Project;

/**
 * Who may manage the journal's projects: the owner alone.
 */
final readonly class ConnectionsPolicy implements OwnerPolicy
{
    public static function model(): string
    {
        return Project::class;
    }
}
