<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The lines that wait for a machine and the request that answered one.
 */
#[TypeScript]
final class MachineLinesData extends JournalData
{
    /**
     * @param  Option<ConnectLineData>  $hostsAgents
     * @param  Option<ConnectLineData>  $runsProcesses
     * @param  Option<MachineRequestData>  $request
     * @param  Option<MachineProgramWaitData>  $program
     */
    public function __construct(
        public readonly Option $hostsAgents,
        public readonly Option $runsProcesses,
        public readonly Option $request,
        public readonly Option $program,
    ) {}
}
