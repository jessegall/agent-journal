<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agents and free memory of a machine, and the limit its owner sets.
 */
#[TypeScript]
final class MachineRoomLineData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $line
     * @param  int  $agentsAtOnce
     * @param  Option<PageActionData>  $changeLimit
     */
    public function __construct(
        public readonly string $id,
        public readonly string $line,
        public readonly int $agentsAtOnce,
        public readonly Option $changeLimit,
    ) {}
}
