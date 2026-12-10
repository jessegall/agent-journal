<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class MachineCapacity extends Data
{
    public function __construct(
        #[MapInputName('NCPU')]
        public readonly int $cores,
        #[MapInputName('MemTotal')]
        public readonly int $memoryBytes,
    ) {}
}
