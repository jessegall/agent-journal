<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions\Data;

use App\Accounts\Routines\Data\SignInInput;
use App\Bus\Routines\Contracts\RoutineData;
use App\Drivers\Routines\Data\ContainerReference;
use Spatie\LaravelData\Data;

final class RecordSignInObservation extends Data implements RoutineData
{
    public function __construct(
        public readonly SignInInput $attempt,
        public readonly ContainerReference $container,
    ) {}
}
