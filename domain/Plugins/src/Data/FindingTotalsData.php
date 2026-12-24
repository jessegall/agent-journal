<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a check found in all: its findings, the files and the rules they are of, and how it differs from the check
 * before.
 */
#[TypeScript]
final class FindingTotalsData extends JournalData
{
    /**
     * @param  int  $findings
     * @param  int  $files
     * @param  int  $rules
     * @param  Option<int>  $new
     * @param  Option<int>  $gone  none without a check to compare with
     */
    public function __construct(
        public readonly int $findings,
        public readonly int $files,
        public readonly int $rules,
        public readonly Option $new,
        public readonly Option $gone,
    ) {}
}
