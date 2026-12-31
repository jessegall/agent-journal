<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One process a start waits for, with the button that stops it.
 */
#[TypeScript]
final class AgentStartHoldData extends JournalData
{
    public function __construct(
        public readonly string $line,
        public readonly PageActionData $stop,
    ) {}
}
