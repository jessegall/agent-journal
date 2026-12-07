<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use Spatie\LaravelData\Data;

final class ProbeNotice extends Data implements RoutineData
{
    public function __construct(public readonly string $containerId) {}
}
