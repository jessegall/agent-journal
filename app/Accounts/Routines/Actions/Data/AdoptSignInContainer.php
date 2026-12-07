<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions\Data;

use App\Accounts\Routines\Data\SignInHost;
use App\Accounts\Routines\Data\SignInPlan;
use App\Bus\Routines\Contracts\RoutineData;
use Spatie\LaravelData\Data;

final class AdoptSignInContainer extends Data implements RoutineData
{
    public function __construct(
        public readonly SignInPlan $plan,
        public readonly SignInHost $found,
    ) {}
}
