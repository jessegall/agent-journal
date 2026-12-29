<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The two rights of a machine and the button that removes it.
 */
#[TypeScript]
final class MachineRightsData extends JournalData
{
    /**
     * @param  MachineRightData  $hostsAgents
     * @param  MachineRightData  $runsProcesses
     * @param  PageActionData  $remove
     */
    public function __construct(
        public readonly MachineRightData $hostsAgents,
        public readonly MachineRightData $runsProcesses,
        public readonly PageActionData $remove,
    ) {}
}
