<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Data;

use App\Bus\Routines\RoutineData;
use Spatie\LaravelData\Data;

final class ContainerReference extends Data implements RoutineData
{
    public function __construct(
        public readonly string $id,
        public readonly StoredContainerStart $start,
        public readonly string|null $createdBy,
    ) {}

    public function digest(): string
    {
        return $this->start->digest();
    }
}
