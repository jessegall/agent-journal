<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\Actors\ActorReference;
use App\Shell\Data\CommandPermissions;

/**
 * What the current session, or a given actor, may run.
 */
interface CommandPermissionLookup
{
    /**
     * The commands the current session may run.
     */
    public function forCurrentSession(): CommandPermissions;

    /**
     * The commands the actor may run.
     */
    public function forActor(ActorReference $actor): CommandPermissions;
}
