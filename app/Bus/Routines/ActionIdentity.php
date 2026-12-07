<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Enums\ActionDirection;

final readonly class ActionIdentity
{
    public function __construct(public string $entryId, public ActionDirection $direction) {}

    public function key(): string
    {
        return $this->entryId.'/'.$this->direction->value;
    }
}
