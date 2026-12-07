<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Data;

final class WorkHost extends Data implements RoutineData
{
    public function __construct(
        public readonly int $generation,
        #[ExternalId('Docker')]
        public readonly string $id,
        public readonly string|null $createdBy = null,
    ) {}
}
