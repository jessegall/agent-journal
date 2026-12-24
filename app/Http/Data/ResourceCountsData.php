<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How many agents and commands run at once from that much memory for them on, in megabytes.
 */
#[TypeScript]
final class ResourceCountsData extends JournalData
{
    public function __construct(
        public readonly int $memory,
        public readonly int $agents,
        public readonly int $commands,
    ) {}
}
