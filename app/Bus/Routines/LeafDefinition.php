<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class LeafDefinition
{
    public function __construct(public RoutineTypeSet $input, public RoutineTypeSet $output) {}
}
