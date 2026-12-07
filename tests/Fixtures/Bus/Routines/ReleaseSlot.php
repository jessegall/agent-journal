<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\Contracts\GuardedAction;

final readonly class ReleaseSlot implements GuardedAction
{
    public function __construct(private ActionIdentity $dependency) {}

    public function dependsOn(): ActionIdentity
    {
        return $this->dependency;
    }
}
