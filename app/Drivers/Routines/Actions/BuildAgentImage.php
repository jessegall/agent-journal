<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\RoutineData;
use Spatie\LaravelData\Data;

final class BuildAgentImage extends Data implements RoutineData
{
    public function __construct(public readonly string $sessionId) {}
}
