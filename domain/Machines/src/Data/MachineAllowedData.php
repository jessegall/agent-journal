<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a machine allows and what stands around what runs there.
 */
#[TypeScript]
final class MachineAllowedData extends JournalData
{
    /**
     * @param  Option<string>  $allowed
     * @param  Option<string>  $walls
     * @param  Option<string>  $asks  what the machine reports above what was approved
     * @param  Option<PageActionData>  $allow  the owner's yes to it
     */
    public function __construct(
        public readonly Option $allowed,
        public readonly Option $walls,
        public readonly Option $asks,
        public readonly Option $allow,
    ) {}
}
