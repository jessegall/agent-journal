<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Inputs\Dtos;

use App\Deprecated\Sessions\Enums\SessionEndReason;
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
