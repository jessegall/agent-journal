<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One rule as its plugin describes it, with what a check found of it.
 */
#[TypeScript]
final class FindingRuleData extends JournalData
{
    /**
     * @param  string  $code
     * @param  string  $name
     * @param  Option<string>  $meaning
     * @param  Option<string>  $repair
     * @param  Option<string>  $skill
     * @param  Option<string>  $wrong
     * @param  Option<string>  $right
     * @param  int  $count
     * @param  int  $files
     * @param  int  $new
     * @param  Option<int>  $gone
     */
    public function __construct(
        public readonly string $code,
        public readonly string $name,
        public readonly Option $meaning,
        public readonly Option $repair,
        public readonly Option $skill,
        public readonly Option $wrong,
        public readonly Option $right,
        public readonly int $count,
        public readonly int $files,
        public readonly int $new,
        public readonly Option $gone,
    ) {}
}
