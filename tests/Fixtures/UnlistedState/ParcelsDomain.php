<?php

declare(strict_types=1);

namespace Tests\Fixtures\UnlistedState;

use App\Engine\Domains\Attributes\Registers;

#[Registers(states: [ParcelRootState::class, ...self::WAITS])]
final class ParcelsDomain
{
    private const array WAITS = [ParcelWaitState::class];
}
