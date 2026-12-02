<?php

declare(strict_types=1);

namespace App\Drivers\Inputs\Data;

use App\Sessions\Enums\SessionEndReason;
use Spatie\LaravelData\Dto;

final class SessionEndDetails extends Dto
{
    public function __construct(
        public readonly SessionEndReason $reason,
    ) {}
}
