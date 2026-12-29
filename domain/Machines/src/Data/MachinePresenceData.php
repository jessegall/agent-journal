<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What is up of a machine now, for each of its rights.
 */
#[TypeScript]
final class MachinePresenceData extends JournalData
{
    /**
     * @param  string  $id
     * @param  Option<MachineStatusData>  $hostsAgents
     * @param  Option<MachineStatusData>  $runsProcesses
     * @param  Option<string>  $updateNotice
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $hostsAgents,
        public readonly Option $runsProcesses,
        public readonly Option $updateNotice,
    ) {}
}
