<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\Actors\ActorReference;
use App\Shell\Dtos\ShellPermission;

/**
 * What the current session, or a given actor, may run.
 *
 * @deprecated
 */
interface CommandPermissionQuery
{
    /**
     * The commands the current session may run.
     */
    public function forCurrentSession(): ShellPermission;

    /**
     * The commands the actor may run.
     */
    public function forActor(ActorReference $actor): ShellPermission;
}
