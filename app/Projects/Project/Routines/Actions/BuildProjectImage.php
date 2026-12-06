<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Actions;

use App\Bus\Routines\RoutineData;
use Spatie\LaravelData\Data;

final class BuildProjectImage extends Data implements RoutineData
{
    public function __construct(public readonly string $image) {}
}
