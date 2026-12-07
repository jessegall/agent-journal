<?php

declare(strict_types=1);

namespace App\Bus\Routines\Contracts;

use App\Bus\Routines\ActionIdentity;

interface DurableAction
{
    public function resourceKey(ActionIdentity $identity): string;
}
