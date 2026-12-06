<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class RoutineSubject
{
    public function __construct(public RoutineType $type, public string $key) {}
}
