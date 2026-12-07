<?php

declare(strict_types=1);

namespace App\Bus\Routines\Contracts;

use App\Bus\Routines\ActionIdentity;

interface GuardedAction
{
    public function dependsOn(): ActionIdentity;
}
