<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The name of a machine, with the button that renames one whose name means a place.
 */
#[TypeScript]
final class MachineNameData extends JournalData
{
    /**
     * @param  string  $name
     * @param  Option<PageActionData>  $rename
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $rename,
    ) {}
}
