<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class RoutineRecordId
{
    public function __construct(public string $id) {}
}
