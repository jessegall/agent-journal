<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a press that waits for the program stands, with the button that presses again once it failed.
 */
#[TypeScript]
final class MachineProgramWaitData extends JournalData
{
    /**
     * @param  string  $text
     * @param  Option<PageActionData>  $retry
     */
    public function __construct(public readonly string $text, public readonly Option $retry) {}
}
