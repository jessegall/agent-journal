<?php

declare(strict_types=1);

namespace App\Bus\Routines\Contracts;

use App\Bus\Routines\ActionIdentity;

interface DurableAction
{
    /**
     * The key of the resource this attempt of the action works on, so two attempts on one resource never run at once.
     */
    public function resourceKey(ActionIdentity $identity): string;
}
