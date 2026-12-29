<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A machine as the list names it.
 */
#[TypeScript]
final class MachineRowData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  Option<string>  $href
     * @param  PageActionData  $remove
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly Option $href,
        public readonly PageActionData $remove,
    ) {}
}
