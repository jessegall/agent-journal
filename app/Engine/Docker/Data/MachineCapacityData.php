<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class MachineCapacityData extends JournalData
{
    public function __construct(
        #[MapInputName('NCPU')]
        public readonly int $cores,
        #[MapInputName('MemTotal')]
        public readonly int $memoryBytes,
        #[MapInputName('CPUShares')]
        public readonly bool $hasCpuShares = false,
        #[MapInputName('CpuCfsQuota')]
        public readonly bool $hasCpuQuota = false,
    ) {}
}
