<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The line that takes a sign-in over from a machine, while the journal waits for it.
 */
#[TypeScript]
final class MachineLineData extends JournalData
{
    /**
     * @param  string  $command
     * @param  string  $question  the question in the terminal
     * @param  string  $expiresAt  when the line stops working, as an ISO 8601 time
     * @param  PageActionData  $cancel
     */
    public function __construct(
        public readonly string $command,
        public readonly string $question,
        public readonly string $expiresAt,
        public readonly PageActionData $cancel,
    ) {}
}
