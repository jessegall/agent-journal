<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Routines\Data\SignInInput;
use App\Bus\Routines\RoutineData;
use Spatie\LaravelData\Data;

final class PrepareSignInAttempt extends Data implements RoutineData
{
    public function __construct(
        public readonly SignInInput $attempt,
    ) {}
}
