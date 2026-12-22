<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One finding of a check in a file: its line, its rule and what the checker says about it, as plain text.
 */
#[TypeScript]
final class PluginFindingData extends JournalData
{
    public function __construct(
        public readonly int $line,
        public readonly string $rule,
        public readonly string $text,
    ) {}
}
