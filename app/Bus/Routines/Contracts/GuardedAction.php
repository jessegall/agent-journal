<?php

declare(strict_types=1);

namespace App\Bus\Routines\Contracts;

use App\Bus\Routines\ActionIdentity;

interface GuardedAction
{
    /**
     * The action whose attempt must have finished sending before this one may be sent.
     */
    public function dependsOn(): ActionIdentity;
}
