<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Actors\ActorReference;

/**
 * A command as the fixtures see it: it names who acts.
 */
interface Command
{
    public function actor(): ActorReference;
}
