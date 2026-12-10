<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Inputs\Dtos;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class CompactionDetail extends Dto
{
    public function __construct(
        #[ExternalId('the driver')]
        public readonly string $compactionId,
    ) {}
}
