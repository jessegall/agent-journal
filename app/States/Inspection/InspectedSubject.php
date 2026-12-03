<?php

declare(strict_types=1);

namespace App\States\Inspection;

use Spatie\LaravelData\Dto;

final class InspectedSubject extends Dto
{
    public function __construct(
        public readonly string $id,
        public readonly int $runNumber,
    ) {}
}
