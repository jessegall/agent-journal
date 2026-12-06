<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class AttemptSelection
{
    public function __construct(public ActionIdentity $identity, public int $generation) {}
}
