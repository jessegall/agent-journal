<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One right of a machine, with what starts or stops it.
 */
#[TypeScript]
final class MachineRightData extends JournalData
{
    /**
     * @param  bool  $isOn
     * @param  Option<PageActionData>  $connect
     * @param  Option<PageActionData>  $stop
     */
    public function __construct(
        public readonly bool $isOn,
        public readonly Option $connect,
        public readonly Option $stop,
    ) {}
}
