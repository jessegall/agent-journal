<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One finding in a list: its file, its line and the name of its rule.
 */
#[TypeScript]
final class FindingLocationData extends JournalData
{
    public function __construct(
        public readonly string $id,
        public readonly string $path,
        public readonly int $line,
        public readonly string $rule,
    ) {}
}
