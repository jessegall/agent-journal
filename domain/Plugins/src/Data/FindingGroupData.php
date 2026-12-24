<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The findings of one rule or one folder: how many, how many of them are new, and how many of the check before are
 * gone.
 */
#[TypeScript]
final class FindingGroupData extends JournalData
{
    /**
     * @param  string  $value
     * @param  string  $label
     * @param  int  $count
     * @param  int  $new
     * @param  Option<int>  $gone  none when it cannot be told for what is shown
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly int $count,
        public readonly int $new,
        public readonly Option $gone,
    ) {}
}
