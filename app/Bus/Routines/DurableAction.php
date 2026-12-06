<?php

declare(strict_types=1);

namespace App\Bus\Routines;

interface DurableAction
{
    public function resourceKey(ActionIdentity $identity): string;
}
