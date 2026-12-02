<?php

declare(strict_types=1);

namespace App\Agents\Inputs\Data;

use Spatie\LaravelData\Dto;

final class CompactionDetails extends Dto
{
    public function __construct(
        public readonly string $compactionId,
    ) {}
}
