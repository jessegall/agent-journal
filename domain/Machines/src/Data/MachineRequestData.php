<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A machine that asks to run processes, with the four words to compare.
 */
#[TypeScript]
final class MachineRequestData extends JournalData
{
    /**
     * @param  string  $name
     * @param  list<string>  $words
     * @param  string  $from
     * @param  string  $allowed
     * @param  PageActionData  $approve
     */
    public function __construct(
        public readonly string $name,
        public readonly array $words,
        public readonly string $from,
        public readonly string $allowed,
        public readonly PageActionData $approve,
    ) {}
}
