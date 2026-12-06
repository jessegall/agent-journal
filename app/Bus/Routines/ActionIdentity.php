<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class ActionIdentity
{
    public function __construct(public string $entryId, public ActionDirection $direction) {}
    
    public function key(): string
    {
        return $this->entryId.'/'.$this->direction->value;
    }
}
