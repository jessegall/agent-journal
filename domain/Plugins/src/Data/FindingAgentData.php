<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent findings can be given to.
 */
#[TypeScript]
final class FindingAgentData extends JournalData
{
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly DriverMarkData $mark,
    ) {}
}
