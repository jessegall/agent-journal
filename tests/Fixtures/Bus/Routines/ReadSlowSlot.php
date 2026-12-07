<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\Contracts\DurableAction;

final readonly class ReadSlowSlot implements DurableAction
{
    public function __construct(public string $slot) {}

    public function resourceKey(ActionIdentity $identity): string
    {
        return $this->slot.'/'.$identity->key();
    }
}
