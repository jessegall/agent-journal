<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class StreamResult
{
    public function __construct(public HistoryPosition $position, public RoutineOutcome $outcome) {}
}
