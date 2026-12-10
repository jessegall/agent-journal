<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Services\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class MachineUsage extends Data
{
    public function __construct(
        public readonly float|null $cpuPercent,
        public readonly int $memoryTotal,
        public readonly int $memoryUsed,
        public readonly int $diskTotal,
        public readonly int $diskUsed,
    ) {}
}
