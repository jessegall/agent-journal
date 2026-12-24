<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Machine\Dto\MachineDivision;
use App\Engine\Machine\MachineShares;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How one amount of memory for Docker is divided, in megabytes.
 */
#[TypeScript]
final class ResourceDivisionData extends JournalData
{
    public function __construct(
        public readonly int $total,
        public readonly int $services,
        public readonly int $free,
        public readonly int $agents,
    ) {}

    /**
     * The division in megabytes.
     */
    public static function of(MachineDivision $division): self
    {
        return self::from([
            'total' => intdiv($division->totalBytes, MachineShares::MEGABYTE),
            'services' => intdiv($division->serviceBytes, MachineShares::MEGABYTE),
            'free' => intdiv($division->freeBytes, MachineShares::MEGABYTE),
            'agents' => intdiv($division->agentBytes(), MachineShares::MEGABYTE),
        ]);
    }
}
