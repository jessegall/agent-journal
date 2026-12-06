<?php

declare(strict_types=1);

namespace App\Bus\Routines;

interface GuardedAction
{
    public function dependsOn(): ActionIdentity;
}
