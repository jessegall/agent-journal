<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One version of a script as its Versions panel shows it: its number, who saved it and when, its text and the text of the
 * version before it.
 */
#[TypeScript]
final class ScriptVersionData extends JournalData
{
    /**
     * @param  int  $number
     * @param  string  $savedBy
     * @param  string|null  $savedAt
     * @param  string  $source
     * @param  bool  $isCurrent
     * @param  Option<string>  $sourceBefore  the text of the version before it; none for the first version
     */
    public function __construct(
        public readonly int $number,
        public readonly string $savedBy,
        public readonly string|null $savedAt,
        public readonly string $source,
        public readonly bool $isCurrent,
        public readonly Option $sourceBefore = new None(),
    ) {}
}
