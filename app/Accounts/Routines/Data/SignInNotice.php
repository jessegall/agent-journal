<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

final class SignInNotice extends Data implements RoutineData
{
    public function __construct(#[Ulid]
        public readonly string $attemptId, public readonly string $digest) {}
}
