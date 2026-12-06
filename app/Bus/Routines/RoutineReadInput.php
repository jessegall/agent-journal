<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class RoutineReadInput
{
    public function __construct(public object $selection) {}
}
