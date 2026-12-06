<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class ReceiptKey
{
    public function __construct(public ActionIdentity $identity, public RoutineType $command) {}
}
