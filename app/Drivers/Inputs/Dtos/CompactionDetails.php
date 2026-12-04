<?php

declare(strict_types=1);

namespace App\Drivers\Inputs\Dtos;

use App\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Dto;

final class CompactionDetails extends Dto
{
    public function __construct(
        #[ExternalId('the driver')]
        public readonly string $compactionId,
    ) {}
}
