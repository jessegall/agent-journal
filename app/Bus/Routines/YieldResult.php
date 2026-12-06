<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class YieldResult
{
    public function __construct(public string $entryId, public RoutineOutcome $outcome) {}
}
