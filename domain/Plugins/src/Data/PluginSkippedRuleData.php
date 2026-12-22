<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A rule a check did not judge for a file, or for the whole project when it names no file, with why.
 */
#[TypeScript]
final class PluginSkippedRuleData extends JournalData
{
    /**
     * @param  Option<string>  $rule
     * @param  Option<string>  $file
     * @param  Option<string>  $reason
     */
    public function __construct(
        public readonly Option $rule,
        public readonly Option $file,
        public readonly Option $reason,
    ) {}
}
