<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use Spatie\LaravelData\Data;

final class ContainerCredential extends Data implements RoutineData
{
    public function __construct(
        public readonly string $purpose,
        public readonly string $owner,
        public readonly string $generation,
    ) {}
}
