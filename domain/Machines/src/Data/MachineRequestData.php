<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A machine that asks to run processes, with the four words to compare.
 */
#[TypeScript]
final class MachineRequestData extends JournalData
{
    /**
     * @param  Option<string>  $name
     * @param  list<string>  $words
     * @param  Option<string>  $from  the address that answered
     * @param  string  $allowed
     * @param  PageActionData  $approve
     */
    public function __construct(
        public readonly Option $name,
        public readonly array $words,
        public readonly Option $from,
        public readonly string $allowed,
        public readonly PageActionData $approve,
    ) {}
}
