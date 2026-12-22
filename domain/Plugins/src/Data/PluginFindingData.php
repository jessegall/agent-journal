<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One finding of a check in a file: its line, its rule and what the checker says about it, as plain text.
 */
#[TypeScript]
final class PluginFindingData extends JournalData
{
    /**
     * @param  int  $line
     * @param  Option<string>  $rule
     * @param  Option<string>  $text
     */
    public function __construct(
        public readonly int $line,
        public readonly Option $rule,
        public readonly Option $text,
    ) {}
}
