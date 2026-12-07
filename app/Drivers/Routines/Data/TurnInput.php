<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

final class TurnInput extends Data implements RoutineData
{
    public function __construct(#[Ulid]
        public readonly string $turnId, #[Ulid]
        public readonly string $sessionId) {}
}
