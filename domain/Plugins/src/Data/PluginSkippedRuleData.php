<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A rule a check did not judge for a file, or for the whole project when it names no file, with why.
 */
#[TypeScript]
final class PluginSkippedRuleData extends JournalData
{
    public function __construct(
        public readonly string $rule,
        public readonly string $file,
        public readonly string $reason,
    ) {}
}
