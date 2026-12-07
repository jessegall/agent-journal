<?php

declare(strict_types=1);

namespace App\Projects\Data;

use App\Bus\Routines\Contracts\RoutineData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class CloneProgressData extends Data implements RoutineData
{
    public function __construct(
        public readonly int $percent,
        public readonly string $received,
    ) {}
}
