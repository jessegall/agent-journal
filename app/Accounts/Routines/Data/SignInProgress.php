<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Data;

use App\Accounts\Enums\SignInStatus;
use App\Bus\Routines\Contracts\RoutineData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

final class SignInProgress extends Data implements RoutineData
{
    public function __construct(
        public readonly SignInStatus $status,
        public readonly string|null $digest = null,
        #[Ulid]
        public readonly string|null $accountId = null,
    ) {}
}
