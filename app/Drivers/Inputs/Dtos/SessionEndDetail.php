<?php

declare(strict_types=1);

namespace App\Drivers\Inputs\Dtos;

use App\Sessions\Enums\SessionEndReason;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class SessionEndDetail extends Dto
{
    public function __construct(
        public readonly SessionEndReason $reason,
    ) {}
}
